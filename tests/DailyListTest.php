<?php

declare(strict_types=1);

// Tests of lib/daily_list.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks what is in the daily list, and that it is sent once. */
#[RunTestsInSeparateProcesses]
final class DailyListTest extends DatabaseTestCase
{
    private FakeNtfy $ntfy;

    /** Set up a list that is due today, on a server that accepts it. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->ntfy = new FakeNtfy();
        save_row('notifications', 0, [
            'server' => $this->ntfy->server, 'topic' => 'garden', 'daily' => 1, 'send_at' => '00:00',
            'starts_on' => '2026-01-01',
        ]);
    }

    /** Stop the fake server. */
    protected function tearDown(): void
    {
        $this->ntfy->stop();
    }

    /** The date a number of days from today. */
    private static function day(int $offset): string
    {
        return days_after(date('Y-m-d'), $offset);
    }

    /** A date as the list shows it. */
    private static function shown(int $offset): string
    {
        return date('M j', (int) strtotime(self::day($offset)));
    }

    /**
     * Add a one-time task.
     *
     * @param array<string, int|string|null> $values
     */
    private static function addTask(string $title, ?int $dueIn, array $values = []): int
    {
        $dueDate = $dueIn === null ? null : self::day($dueIn);
        return save_row('tasks', 0, $values + ['title' => $title, 'due_date' => $dueDate]);
    }

    /** Add a plant with a seeding range, counted in days from today. */
    private static function addSeeding(string $name, int $from, int $until): int
    {
        $range = ['seed_from' => self::day($from), 'seed_until' => self::day($until)];
        $id = save_row('plants', 0, ['name' => $name] + $range);
        update_seeding_task($id);
        return $id;
    }

    /**
     * The text of each message that arrived.
     *
     * @return list<string>
     */
    private function messages(): array
    {
        return array_map(fn ($request) => $request['body']['message'], $this->ntfy->requests());
    }

    /** Three due tasks arrive as one message that names all three (AC-12). */
    public function testSendsOneMessageForThreeTasks(): void
    {
        $plant = save_row('plants', 0, ['name' => 'Tomato']);
        self::addTask('Water', 0, ['plant_id' => $plant]);
        self::addTask('Fertilize', -5, ['plant_id' => $plant]);
        self::addTask('Clean the shed', 0);

        send_daily_list();

        self::assertSame(
            ['- Fertilize (Tomato), overdue since ' . self::shown(-5) . "\n- Water (Tomato)\n- Clean the shed"],
            $this->messages()
        );
        self::assertSame('3 garden tasks today', $this->ntfy->requests()[0]['body']['title']);
    }

    /** Later, undated, finished and waiting tasks stay out, and so do those of plants that are no longer active. */
    public function testLeavesOutWhatIsNotDue(): void
    {
        self::addTask('Tomorrow', 1);
        self::addTask('No date', null);
        self::addTask('Blank date', null, ['due_date' => '']);
        self::addTask('Done', 0, ['status' => 'completed']);
        self::addTask('Gone', 0, ['plant_id' => save_row('plants', 0, ['name' => 'Old', 'status' => 'archived'])]);
        self::addSeeding('Not yet', 1, 5);
        self::addSeeding('Open for a while', -3, 5);

        self::assertStringContainsString('Nothing to do', (string) send_daily_list());
        self::assertSame([], $this->messages());
    }

    /** A seeding range is listed on the day it opens, on its last day, and once it is overdue. */
    #[DataProvider('ranges')]
    public function testListsASeedingRange(int $from, int $until, string $expected): void
    {
        self::addSeeding('spinach', $from, $until);

        send_daily_list();

        $shown = str_replace('UNTIL', self::shown($until), $expected);
        self::assertSame(["- Plant spinach, $shown"], $this->messages());
    }

    /** @return array<string, array{int, int, string}> */
    public static function ranges(): array
    {
        return [
            'opens today' => [0, 10, 'any day until UNTIL'],
            'closes today' => [-10, 0, 'last day'],
            'closed' => [-10, -2, 'overdue since UNTIL'],
        ];
    }

    /** A range that opened while no list could be sent is in the next one. */
    public function testListsARangeThatOpenedSinceTheLastList(): void
    {
        self::addSeeding('spinach', -2, 10);
        save_row('notifications', 1, ['finished_on' => self::day(-3)]);

        send_daily_list();

        self::assertCount(1, $this->messages());
    }

    /** The same day's list is sent once, even with new tasks and after a restart. */
    public function testSendsOnceADay(): void
    {
        self::addTask('Water', 0);
        send_daily_list();
        self::addTask('Weed', 0);

        self::assertNull(send_daily_list());
        self::assertCount(1, $this->messages());

        save_row('notifications', 1, ['finished_on' => self::day(-1)]);
        send_daily_list();
        self::assertCount(2, $this->messages());
    }

    /** A day that starts with nothing to do sends nothing later either. */
    public function testAnEmptyDayIsFinished(): void
    {
        send_daily_list();
        self::addTask('Water', 0);

        self::assertNull(send_daily_list());
        self::assertSame([], $this->messages());
    }

    /** After a failure it waits a little, then sends the list the same day (AC-18). */
    public function testTriesAgainAfterAFailure(): void
    {
        self::addTask('Water', 0);
        $this->ntfy->answer(500, '');
        self::assertStringContainsString('HTTP 500', (string) send_daily_list());

        $this->ntfy->answer(200);
        self::assertNull(send_daily_list());
        self::assertCount(1, $this->ntfy->requests());

        save_row('notifications', 1, ['failed_at' => time() - LIST_RETRY_SECONDS]);
        self::assertStringContainsString('Sent', (string) send_daily_list());
        self::assertCount(2, $this->ntfy->requests());
        self::assertNull(notification_settings()['failed_at'] ?? null);
    }

    /** The list waits for its time, its first day and being turned on. */
    public function testIsDueOnlyAtItsTime(): void
    {
        $now = (int) strtotime('2026-06-10 08:00');
        $settings = [
            'daily' => 1, 'starts_on' => '2026-06-10', 'send_at' => '08:00', 'finished_on' => '2026-06-09',
            'failed_at' => null,
        ];

        self::assertTrue(is_list_due($settings, $now));
        self::assertTrue(is_list_due($settings, (int) strtotime('2026-06-10 23:59')));
        self::assertFalse(is_list_due($settings, $now - 1));
        self::assertFalse(is_list_due(['daily' => 0] + $settings, $now));
        self::assertFalse(is_list_due(['starts_on' => '2026-06-11'] + $settings, $now));
        self::assertFalse(is_list_due(['finished_on' => '2026-06-10'] + $settings, $now));
        self::assertFalse(is_list_due(['failed_at' => $now - 10] + $settings, $now));
    }

    /** Nothing happens before notifications are set up. */
    public function testDoesNothingWithoutSettings(): void
    {
        db()->exec('DELETE FROM notifications');
        self::addTask('Water', 0);

        self::assertNull(send_daily_list());
    }

    /** A list that is too long says how many tasks were left out, and stays under ntfy's limit. */
    public function testShortensALongList(): void
    {
        for ($number = 1; $number <= 60; $number++)
        {
            self::addTask(str_repeat('é', 100), 0);
        }
        send_daily_list();

        [$message] = $this->messages();
        self::assertLessThan(4096, strlen($message));
        $listed = substr_count($message, "\n");
        self::assertStringEndsWith('And ' . (60 - $listed) . ' more in the app', $message);
        self::assertSame('60 garden tasks today', $this->ntfy->requests()[0]['body']['title']);
    }
}
