<?php

declare(strict_types=1);

// Tests of yearly seeding: the ranges in lib/schedule.php, and the tasks they make in lib/plantings.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks seeding ranges. Dates are counted from today, because which season is open depends on it. */
#[RunTestsInSeparateProcesses]
final class SeedingTest extends DatabaseTestCase
{
    /** Every test has one plant that is harvested after 60 days. */
    protected function setUp(): void
    {
        parent::setUp();
        db()->exec("INSERT INTO plants (id, name, duration_days) VALUES (1, 'Spinach', 60)");
    }

    /** March 15 to April 10 opens on March 15 each year, whichever day it is now (AC-11). */
    #[DataProvider('seasons')]
    public function testFindsTheSeason(string $from, string $until, string $today, string $opens, string $closes): void
    {
        $year = latest_season($from, first_season($from, $until, $today), $today);

        self::assertSame([$opens, $closes], [same_day_in($from, $year), season_closes($from, $until, $year)]);
    }

    /** @return array<string, array{string, string, string, string, string}> */
    public static function seasons(): array
    {
        $spring = ['2026-03-15', '2026-04-10'];
        $winter = ['2026-11-15', '2027-01-10'];
        return [
            'before it opens' => [...$spring, '2027-03-14', '2027-03-15', '2027-04-10'],
            'the day it opens' => [...$spring, '2027-03-15', '2027-03-15', '2027-04-10'],
            'the day it closes' => [...$spring, '2027-04-10', '2027-03-15', '2027-04-10'],
            'after it closes' => [...$spring, '2027-04-11', '2028-03-15', '2028-04-10'],
            'across the new year, in December' => [...$winter, '2028-12-31', '2028-11-15', '2029-01-10'],
            'across the new year, in January' => [...$winter, '2029-01-10', '2028-11-15', '2029-01-10'],
            'across the new year, after it closes' => [...$winter, '2029-01-11', '2029-11-15', '2030-01-10'],
            'February 29 in another year' => ['2028-02-29', '2028-03-05', '2029-02-28', '2029-02-28', '2029-03-05'],
            'February 29 in a leap year' => ['2028-02-29', '2028-03-05', '2032-02-28', '2032-02-29', '2032-03-05'],
        ];
    }

    /** An open range puts a task on the to-do list and on the homepage, due the day it closes. */
    public function testAddsATaskWhileTheRangeIsOpen(): void
    {
        $this->setRange(-5, 30);
        $task = $this->open();

        self::assertSame(
            ['Plant Spinach', 'pending', self::day(30)],
            [$task['title'], $task['status'], $task['due_date']]
        );
        self::assertSame(['Plant Spinach'], array_column(home_week_tasks()[0], 'title'));
    }

    /** Before it opens the task waits, and it appears on the first day. */
    public function testWaitsUntilTheRangeOpens(): void
    {
        $this->setRange(1, 30);
        self::assertSame('waiting', $this->open()['status']);
        self::assertSame([], home_week_tasks()[0]);

        $this->daysPass(1);
        self::assertSame('pending', $this->open()['status']);
    }

    /** Planting records the date, starts the season's tasks from it, and brings the task back next year. */
    public function testStartsTheSeasonFromThePlantedDate(): void
    {
        $this->setRange(-10, 10);
        $this->addFertilizing();
        self::assertSame('waiting', $this->fertilizing()['status']);

        save_planting(0, 1, self::day(-3), $this->open()['id']);

        self::assertSame([self::day(-3)], array_column(plantings(1), 'planted_on'));
        self::assertSame(self::day(11), $this->fertilizing()['due_date']);
        self::assertSame('waiting', $this->open()['status']);
        self::assertSame(same_day_in(self::day(-10), year_of(self::day(-10)) + 1), $this->open()['opens_on']);
    }

    /** Next year the task appears again, and planting restarts the season's tasks and keeps both dates (AC-15). */
    public function testPlantingAgainReplacesLastSeasonsTasks(): void
    {
        $this->setRange(-10, 10);
        $this->addFertilizing();
        save_planting(0, 1, self::day(-3), $this->open()['id']);
        $this->daysPass(366);
        self::assertSame(['pending', 'ended'], [$this->open()['status'], $this->fertilizing()['status']]);

        save_planting(0, 1, self::day(-1), $this->open()['id']);

        self::assertSame([self::day(-1), self::day(-369)], array_column(plantings(1), 'planted_on'));
        self::assertSame('pending', $this->fertilizing()['status']);
        self::assertSame(self::day(13), $this->fertilizing()['due_date']);
    }

    /** Not planted by the last day, the task stays and is overdue, until the range opens again a year later. */
    public function testStaysOverdueUntilTheNextSeason(): void
    {
        $this->setRange(-10, 10);
        $this->daysPass(20);
        self::assertSame(['pending', self::day(-10)], [$this->open()['status'], $this->open()['due_date']]);

        $this->daysPass(347);
        self::assertSame('pending', $this->open()['status']);
        self::assertGreaterThan(self::day(0), $this->open()['due_date']);
    }

    /** Skipping moves the task to next year without a planted date. */
    public function testSkipsAYear(): void
    {
        $this->setRange(-10, 10);
        skip_task($this->open()['id']);

        self::assertSame('waiting', $this->open()['status']);
        self::assertSame([], plantings(1));
        update_seeding_task(1);
        self::assertSame('waiting', $this->open()['status']);
    }

    /** A range without "every year" is over once it is planted or skipped. */
    public function testDoesNotRepeatAOneYearRange(): void
    {
        $this->setRange(-10, 10, false);
        skip_task($this->open()['id']);
        update_seeding_task(1);
        reschedule_plant(1);
        self::assertSame('ended', $this->open()['status']);

        save_planting(0, 1, self::day(-3));
        update_seeding_task(1);
        self::assertNull(seeding_task(1));
    }

    /** "Mark as planted" on the plant completes the open task, also when planted a little early. */
    #[DataProvider('plantedDays')]
    public function testMarkingThePlantCompletesTheTask(int $opens, int $planted, bool $yearly): void
    {
        $this->setRange($opens, $opens + 20, $yearly);
        $id = $this->open()['id'];
        save_planting(0, 1, self::day($planted));
        update_seeding_task(1);

        self::assertSame('completed', find_row('tasks', $id)['status']);
        self::assertCount(1, plantings(1));
        self::assertSame($yearly ? 'waiting' : null, seeding_task(1)['status'] ?? null);
    }

    /** @return array<string, array{int, int, bool}> */
    public static function plantedDays(): array
    {
        return [
            'in the range' => [-10, -3, true],
            'before it opens' => [5, 0, true],
            'one year, in the range' => [-10, -3, false],
            'one year, before it opens' => [5, 0, false],
        ];
    }

    /** Planting after the range closed still completes that season's overdue task. */
    public function testMarkingThePlantCompletesAnOverdueTask(): void
    {
        $this->setRange(-10, 10);
        $this->daysPass(40);
        $id = $this->open()['id'];
        save_planting(0, 1, self::day(0));

        self::assertSame('completed', find_row('tasks', $id)['status']);
        self::assertSame('waiting', $this->open()['status']);
    }

    /** Adding an earlier season's date leaves this season's task open. */
    public function testKeepsTheTaskWhenAddingAnOldDate(): void
    {
        $this->setRange(-10, 10);
        save_planting(0, 1, self::day(-400));

        self::assertSame('pending', $this->open()['status']);
        self::assertCount(1, plantings(1));
    }

    /** Reopening the task, or clearing the date it recorded, undoes the planting. */
    #[DataProvider('waysToUndo')]
    public function testUndoesAPlanting(bool $byReopening): void
    {
        $this->setRange(-10, 10);
        $this->addFertilizing();
        $id = $this->open()['id'];
        save_planting(0, 1, self::day(-3), $id);

        $byReopening ? reopen_task($id) : save_planting(plantings(1)[0]['id'], 1, null);

        self::assertSame([], plantings(1));
        self::assertSame(['pending', self::day(10)], [$this->open()['status'], $this->open()['due_date']]);
        self::assertSame('waiting', $this->fertilizing()['status']);
        self::assertSame(2, db()->query('SELECT COUNT(*) FROM tasks')->fetchColumn());
    }

    /** @return array<string, array{bool}> */
    public static function waysToUndo(): array
    {
        return ['reopening the task' => [true], 'clearing the date' => [false]];
    }

    /** Correcting the planted date moves the season's tasks and does not add a season. */
    public function testCorrectsThePlantedDate(): void
    {
        $this->setRange(-10, 10);
        $this->addFertilizing();
        save_planting(0, 1, self::day(-3), $this->open()['id']);
        save_planting(plantings(1)[0]['id'], 1, self::day(-5));

        self::assertSame([self::day(-5)], array_column(plantings(1), 'planted_on'));
        self::assertSame(self::day(9), $this->fertilizing()['due_date']);
    }

    /** Renaming the plant or changing its dates changes the task, and clearing the dates removes it. */
    public function testFollowsThePlant(): void
    {
        $this->setRange(-10, 10);
        save_row('plants', 1, ['name' => 'Kale']);
        $this->setRange(-10, 15);
        self::assertSame(['Plant Kale', self::day(15)], [$this->open()['title'], $this->open()['due_date']]);

        save_row('plants', 1, ['seed_from' => null, 'seed_until' => null, 'seed_yearly' => 0]);
        update_seeding_task(1);
        self::assertNull(seeding_task(1));
    }

    /** After planting, changing the dates does not ask to plant again this season. */
    public function testDoesNotAskAgainInTheSameSeason(): void
    {
        $this->setRange(-10, 10);
        save_planting(0, 1, self::day(-3), $this->open()['id']);
        $this->setRange(-8, 12);

        self::assertSame('waiting', $this->open()['status']);
    }

    /** Any task can use a yearly range, with or without a plant. */
    public function testRepeatsAnyTaskEveryYear(): void
    {
        $_POST = ['schedule' => 'yearly', 'range_from' => self::day(-1), 'range_until' => self::day(20)];
        $id = save_task(0, ['title' => 'Prune', 'task_type' => 'general', 'plant_id' => null] + posted_schedule(null));
        complete_task($id);
        $next = find_row('tasks', $id + 1);

        self::assertSame(['Prune', 'waiting'], [$next['title'], $next['status']]);
        self::assertSame(same_day_in(self::day(-1), year_of(self::day(-1)) + 1), $next['opens_on']);

        // Saving it again must not ask for the season that was already done.
        $_POST['range_until'] = self::day(25);
        save_task($id + 1, ['title' => 'Prune'] + posted_schedule(null));
        self::assertSame('waiting', find_row('tasks', $id + 1)['status']);
    }

    /** The plant's own seeding task is changed on the plant, not in the task form. */
    public function testRefusesToEditThePlantsOwnTask(): void
    {
        $this->setRange(-10, 10);
        $this->expectException(FormError::class);
        save_task($this->open()['id'], ['title' => 'Something else', 'due_date' => null] + NO_SCHEDULE);
    }

    /** The date a number of days from today. */
    private static function day(int $days): string
    {
        return days_after(date('Y-m-d'), $days);
    }

    /** Save the plant's seeding range, in days from today, the way the plant form does. */
    private function setRange(int $from, int $until, bool $yearly = true): void
    {
        $_POST = ['duration_days' => '60', 'seed_from' => self::day($from), 'seed_until' => self::day($until)]
            + ($yearly ? ['seed_yearly' => '1'] : []);
        save_row('plants', 1, posted_growing_times());
        update_seeding_task(1);
        reschedule_plant(1);
    }

    /** Add a task that fertilizes from 14 days after planting, every 28 days. */
    private function addFertilizing(): void
    {
        $_POST = ['schedule' => 'offsets', 'start_offset' => '14', 'interval' => '28'];
        save_task(0, ['title' => 'Fertilize', 'task_type' => 'fertilize', 'plant_id' => 1] + posted_schedule(1));
    }

    /** Move everything that is saved back in time, as if days went by, then open a page. */
    private function daysPass(int $days): void
    {
        $columns = [
            'plants' => ['seed_from', 'seed_until'],
            'plantings' => ['planted_on'],
            'tasks' => ['range_from', 'range_until', 'opens_on', 'due_date', 'ends_on', 'created_on'],
        ];
        foreach ($columns as $table => $names)
        {
            foreach ($names as $name)
            {
                db()->prepare("UPDATE $table SET $name = date($name, ?)")->execute(["-$days days"]);
            }
        }
        refresh_tasks();
    }

    /**
     * The plant's open seeding task.
     *
     * @return array<string, mixed>
     */
    private function open(): array
    {
        self::assertSame(1, db()->query(
            "SELECT COUNT(*) FROM tasks WHERE from_plant = 1 AND status <> 'completed'"
        )->fetchColumn());
        return seeding_task(1) ?? [];
    }

    /**
     * The open fertilizing task.
     *
     * @return array<string, mixed>
     */
    private function fertilizing(): array
    {
        return db()->query("SELECT * FROM tasks WHERE task_type = 'fertilize' AND status <> 'completed'")->fetch();
    }
}
