<?php

declare(strict_types=1);

// Tests of lib/tasks.php and lib/schedule.php: repeating tasks.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks when repeating tasks are due. Dates are counted from today, because "ended" depends on it. */
#[RunTestsInSeparateProcesses]
final class TasksTest extends DatabaseTestCase
{
    /** "Fertilize from 2 weeks after planting, every 4 weeks, until 1 week before harvest". */
    private const FERTILIZE = [
        'schedule' => 'offsets', 'start_offset' => '2', 'start_offset_unit' => 'weeks', 'interval' => '28',
        'end_offset' => '1', 'end_offset_unit' => 'weeks',
    ];

    /** Every test has one plant that is harvested after 90 days. */
    protected function setUp(): void
    {
        parent::setUp();
        db()->exec("INSERT INTO plants (id, name, duration_days) VALUES (1, 'Tomato', 90)");
    }

    /** The 90-day example is due on days 14, 42 and 70 only, however the interval is counted (AC-9). */
    #[DataProvider('intervalChoices')]
    public function testFollowsThePlantUntilTheCutoff(string $intervalFrom): void
    {
        $this->plantedDaysAgo(80);
        $this->addTask(['interval_from' => $intervalFrom] + self::FERTILIZE, 100);

        foreach ([14, 42, 70] as $day)
        {
            self::assertSame(['pending', $day], [$this->open()['status'], $this->dueDay()]);
            $this->completeOnDay($day);
        }
        self::assertSame('ended', $this->open()['status']);
        self::assertSame(3, db()->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetchColumn());
    }

    /** @return array<string, array{string}> */
    public static function intervalChoices(): array
    {
        return ['last done' => ['done'], 'fixed schedule' => ['schedule']];
    }

    /** Counting from last done, a week late moves the next one back a week. */
    public function testCountsFromLastDone(): void
    {
        $this->plantedDaysAgo(60);
        $this->addTask(self::FERTILIZE, 100);
        $this->completeOnDay(21);

        self::assertSame(49, $this->dueDay());
    }

    /** On a fixed schedule, done on day 50 skips day 42 and moves on to day 70 (AC-13). */
    public function testSkipsMissedDatesOnAFixedSchedule(): void
    {
        $this->plantedDaysAgo(60);
        $this->addTask(['interval_from' => 'schedule'] + self::FERTILIZE, 100);
        $this->completeOnDay(50);

        self::assertSame(70, $this->dueDay());
    }

    /** On a fixed schedule, doing a task early does not ask for the same date again. */
    public function testDoesNotRepeatADateThatWasDoneEarly(): void
    {
        $this->plantedDaysAgo(12);
        $this->addTask(['interval_from' => 'schedule'] + self::FERTILIZE, 100);
        $this->completeOnDay(10);

        self::assertSame(42, $this->dueDay());
    }

    /** A task stays on its last day, and is gone the day after instead of overdue (AC-10). */
    public function testDisappearsAfterTheCutoff(): void
    {
        $this->plantedDaysAgo(83);
        $this->addTask(self::FERTILIZE, 100);
        self::assertSame('pending', $this->open()['status']);

        // As if a day went by without anyone opening the app.
        db()->exec("UPDATE tasks SET ends_on = date(ends_on, '-1 day')");
        refresh_tasks();
        self::assertSame('ended', $this->open()['status']);
    }

    /** Before planting, the task waits and has no due date. */
    public function testWaitsUntilPlanted(): void
    {
        $this->addTask(self::FERTILIZE, 0);
        self::assertSame(['waiting', null], [$this->open()['status'], $this->open()['due_date']]);
        self::assertSame('Starts 2 weeks after planting', show_inactive($this->open()));

        $this->plantedDaysAgo(0);
        self::assertSame(['pending', 14], [$this->open()['status'], $this->dueDay()]);
    }

    /** Correcting the planted date or the duration moves the open task, and completed ones keep their dates (AC-14). */
    public function testFollowsCorrections(): void
    {
        $this->plantedDaysAgo(30);
        $this->addTask(['interval_from' => 'schedule'] + self::FERTILIZE, 100);
        $this->completeOnDay(14);
        $done = db()->query("SELECT due_date FROM tasks WHERE status = 'completed'")->fetchColumn();

        $plantedOn = days_after(date('Y-m-d'), -27);
        save_planting(plantings(1)[0]['id'], 1, $plantedOn);
        self::assertSame(days_after($plantedOn, 42), $this->open()['due_date']);
        self::assertSame(days_after($plantedOn, 83), $this->open()['ends_on']);
        self::assertSame($done, db()->query("SELECT due_date FROM tasks WHERE status = 'completed'")->fetchColumn());

        save_row('plants', 1, ['duration_days' => 100]);
        reschedule_plant(1);
        self::assertSame(days_after($plantedOn, 93), $this->open()['ends_on']);

        save_row('plants', 1, ['duration_days' => 45]);
        reschedule_plant(1);
        self::assertSame('ended', $this->open()['status']);
    }

    /** With no duration, the task keeps going. */
    public function testRepeatsForeverWithoutADuration(): void
    {
        save_row('plants', 1, ['duration_days' => null]);
        $this->plantedDaysAgo(2000);
        $this->addTask(self::FERTILIZE, 2000);
        $this->completeOnDay(1999);

        self::assertSame(['pending', null, 2027], [$this->open()['status'], $this->open()['ends_on'], $this->dueDay()]);
    }

    /** A task can use its own duration and start date instead of the plant's. */
    public function testAcceptsNumbersInsteadOfThePlantsValues(): void
    {
        $today = date('Y-m-d');
        $this->addTask(
            ['start_at' => 'date', 'starts_on' => $today, 'duration_type' => 'days', 'duration' => '30']
                + self::FERTILIZE,
            0
        );

        self::assertSame(days_after($today, 14), $this->open()['due_date']);
        self::assertSame(days_after($today, 23), $this->open()['ends_on']);
    }

    /** A task added to a plant that is already growing starts at its next date, not in the past. */
    public function testStartsANewTaskAtItsNextDate(): void
    {
        $this->plantedDaysAgo(30);
        $this->addTask(self::FERTILIZE, 0);

        self::assertSame(42, $this->dueDay());
    }

    /** A task without a plant repeats from a date. */
    public function testRepeatsFromADateWithoutAPlant(): void
    {
        $today = date('Y-m-d');
        $_POST = ['schedule' => 'interval', 'starts_on' => $today, 'interval' => '3'];
        save_task(0, ['title' => 'Clean tools', 'task_type' => 'general', 'plant_id' => null] + posted_schedule(null));
        self::assertSame($today, $this->open()['due_date']);

        complete_task($this->open()['id']);
        self::assertSame(days_after($today, 3), $this->open()['due_date']);
    }

    /** Reopening puts the due date back, leaves one open task and keeps changes made since. */
    public function testReopensTheLastCompletedTask(): void
    {
        $this->plantedDaysAgo(20);
        $this->addTask(self::FERTILIZE, 100);
        complete_task($this->open()['id']);
        save_row('tasks', $this->open()['id'], ['title' => 'Feed']);

        reopen_task($this->completed()[0]);

        self::assertSame([], $this->completed());
        self::assertSame(['Feed', 14], [$this->open()['title'], $this->dueDay()]);
        self::assertNull(find_row('plants', 1)['last_fertilized_at']);
    }

    /** An older completed task cannot be reopened, which would leave two open ones. */
    public function testRefusesToReopenAnOlderTask(): void
    {
        $this->plantedDaysAgo(60);
        $this->addTask(self::FERTILIZE, 100);
        $this->completeOnDay(14);
        $this->completeOnDay(42);

        $this->expectException(FormError::class);
        reopen_task($this->completed()[0]);
    }

    /** Completing the same task twice, such as with a double click, adds only one next task. */
    public function testCompletesATaskOnlyOnce(): void
    {
        $this->plantedDaysAgo(20);
        $this->addTask(self::FERTILIZE, 100);
        $id = $this->open()['id'];
        complete_task($id);
        complete_task($id);

        self::assertSame(2, db()->query('SELECT COUNT(*) FROM tasks')->fetchColumn());
    }

    /** Switching to a one-time task stops the repeating. */
    public function testStopsRepeatingWhenSwitchedToOneTime(): void
    {
        $this->plantedDaysAgo(20);
        $this->addTask(self::FERTILIZE, 100);
        $_POST = ['schedule' => 'once', 'due_date' => '2030-01-01'];
        save_task($this->open()['id'], posted_schedule(1));
        self::assertSame(['once', '2030-01-01', null], [
            $this->open()['schedule'], $this->open()['due_date'], $this->open()['ends_on'],
        ]);

        complete_task($this->open()['id']);
        self::assertSame(1, db()->query('SELECT COUNT(*) FROM tasks')->fetchColumn());
    }

    /** The form shows a saved task the way it was typed. */
    public function testFillsTheFormFromASavedTask(): void
    {
        $this->addTask(self::FERTILIZE, 0);
        $fields = task_form_values($this->open());

        self::assertSame([2, 'weeks'], [$fields['start_offset'], $fields['start_offset_unit']]);
        self::assertSame([4, 'weeks'], [$fields['interval'], $fields['interval_unit']]);
        self::assertSame(['seed', 'plant', null], [$fields['start_at'], $fields['duration_type'], $fields['duration']]);
    }

    /** Every category can use every schedule (AC-16). */
    #[DataProvider('categoriesAndSchedules')]
    public function testSavesAnyScheduleInAnyCategory(string $category, string $schedule): void
    {
        $today = date('Y-m-d');
        $_POST = [
            'schedule' => $schedule, 'due_date' => $today, 'starts_on' => $today, 'interval' => '7',
            'range_from' => $today, 'range_until' => $today,
        ];
        save_planting(0, 1, $today);
        save_task(0, ['title' => 'Task', 'task_type' => $category, 'plant_id' => 1] + posted_schedule(1));

        self::assertSame(
            [$category, $schedule, 'pending', $today],
            [$this->open()['task_type'], $this->open()['schedule'], $this->open()['status'], $this->open()['due_date']]
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function categoriesAndSchedules(): iterable
    {
        foreach (array_keys(CATEGORIES) as $category)
        {
            foreach (array_keys(SCHEDULES) as $schedule)
            {
                yield "$category, $schedule" => [$category, $schedule];
            }
        }
    }

    /** What a category fills in can be saved as it is; only seeding still needs its dates. */
    public function testCategorySetupsAreValid(): void
    {
        $schedules = [];
        foreach (array_keys(CATEGORIES) as $category)
        {
            $_POST = array_map(strval(...), category_setup($category)) + ['range_from' => '2026-03-15'];
            $schedules[$category] = posted_schedule(1)['schedule'];
        }

        self::assertSame(
            ['general' => 'once', 'water' => 'interval', 'fertilize' => 'offsets', 'seed' => 'yearly'],
            $schedules
        );
    }

    /**
     * Schedules that make no sense are refused.
     *
     * @param array<string, string> $posted
     */
    #[DataProvider('badSchedules')]
    public function testRefusesABadSchedule(array $posted, ?int $plantId): void
    {
        $_POST = $posted;
        $this->expectException(FormError::class);
        posted_schedule($plantId);
    }

    /** @return array<string, array{array<string, string>, int|null}> */
    public static function badSchedules(): array
    {
        return [
            'unknown schedule' => [['schedule' => 'sometimes'], 1],
            'no plant to follow' => [self::FERTILIZE, null],
            'no interval' => [['schedule' => 'interval', 'starts_on' => '2026-05-01'], 1],
            'interval of zero' => [['schedule' => 'interval', 'starts_on' => '2026-05-01', 'interval' => '0'], 1],
            'no start date' => [['schedule' => 'interval', 'interval' => '3'], 1],
            'unknown unit' => [['interval_unit' => 'years'] + self::FERTILIZE, 1],
            'over ten years' => [['interval' => '522', 'interval_unit' => 'weeks'] + self::FERTILIZE, 1],
            'ends before it starts' => [['end_offset' => '11'] + self::FERTILIZE, 1],
        ];
    }

    /** Record that the plant was planted this many days ago. */
    private function plantedDaysAgo(int $days): void
    {
        save_planting(0, 1, days_after(date('Y-m-d'), -$days));
    }

    /**
     * Add a fertilizing task from form fields, as if it was set up some days ago.
     *
     * @param array<string, string> $posted
     */
    private function addTask(array $posted, int $daysAgo): void
    {
        $_POST = $posted;
        $id = save_task(0, ['title' => 'Fertilize', 'task_type' => 'fertilize', 'plant_id' => 1] + posted_schedule(1));
        save_row('tasks', $id, ['created_on' => days_after(date('Y-m-d'), -$daysAgo)]);
        reschedule($id);
    }

    /** Complete the open task as if it was done this many days after planting. */
    private function completeOnDay(int $day): void
    {
        $id = $this->open()['id'];
        complete_task($id);
        save_row('tasks', $id, ['completed_at' => days_after(newest_planting(1)['planted_on'], $day) . ' 12:00:00']);
        reschedule($this->open()['id']);
    }

    /**
     * The one task that is not completed.
     *
     * @return array<string, mixed>
     */
    private function open(): array
    {
        $tasks = db()->query("SELECT * FROM tasks WHERE status <> 'completed'")->fetchAll();
        self::assertCount(1, $tasks);
        return $tasks[0];
    }

    /** How many days after planting the open task is due. */
    private function dueDay(): int
    {
        return days_between(newest_planting(1)['planted_on'], $this->open()['due_date']);
    }

    /** @return list<int> the ids of the completed tasks, oldest first */
    private function completed(): array
    {
        return db()->query("SELECT id FROM tasks WHERE status = 'completed' ORDER BY completed_at, id")
            ->fetchAll(PDO::FETCH_COLUMN);
    }
}
