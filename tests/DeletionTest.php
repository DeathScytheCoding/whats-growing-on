<?php

declare(strict_types=1);

// Tests of lib/deletion.php.

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks what goes and what stays when plants, areas and tasks are deleted. */
#[RunTestsInSeparateProcesses]
final class DeletionTest extends DatabaseTestCase
{
    private const WATER = ['title' => 'Water', 'task_type' => 'water', 'plant_id' => 1, 'due_date' => null];

    /** Every test has a tomato in a greenhouse, and a basil beside it. */
    protected function setUp(): void
    {
        parent::setUp();
        mkdir(PICTURE_DIR);
        db()->exec("INSERT INTO locations (id, name) VALUES (1, 'Greenhouse')");
        db()->exec("INSERT INTO plants (id, name, location_id) VALUES (1, 'Tomato', 1), (2, 'Basil', 1)");
    }

    /** Remove the pictures that the test made. */
    protected function tearDown(): void
    {
        array_map(unlink(...), glob(PICTURE_DIR . '/*') ?: []);
        rmdir(PICTURE_DIR);
    }

    /** Add a log entry with a picture to a plant, and return the picture's path. */
    private static function addPicture(int $plantId, string $letter): string
    {
        $name = str_repeat($letter, 32) . '.jpg';
        file_put_contents(PICTURE_DIR . "/$name", 'picture');
        save_row('plant_checkins', 0, ['plant_id' => $plantId, 'image_path' => $name]);
        return PICTURE_DIR . "/$name";
    }

    /**
     * Add a task that repeats every week from today.
     *
     * @param array<string, int|string|null> $values
     */
    private static function addWeekly(array $values = []): int
    {
        $schedule = ['schedule' => 'interval', 'starts_on' => date('Y-m-d'), 'interval_days' => 7] + NO_SCHEDULE;
        return save_task(0, $values + self::WATER + $schedule);
    }

    /** How many rows a table has. */
    private static function rows(string $table): int
    {
        return (int) db()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    /** A plant takes its tasks, log, planted dates and pictures with it, and leaves other plants alone (AC-19). */
    public function testDeletesAPlantWithEverythingInIt(): void
    {
        $gone = self::addPicture(1, 'a');
        $kept = self::addPicture(2, 'b');
        complete_task(self::addWeekly());
        self::addWeekly(['plant_id' => 2]);
        save_planting(0, 1, date('Y-m-d'));

        delete_plant(1);

        self::assertNull(find_row('plants', 1));
        self::assertSame([1, 1, 0], [self::rows('tasks'), self::rows('plant_checkins'), self::rows('plantings')]);
        self::assertFileDoesNotExist($gone);
        self::assertFileExists($kept);
        self::assertNotNull(find_row('locations', 1));
    }

    /** The question names everything that goes with a plant, and nothing that is not there. */
    public function testSaysWhatGoesWithAPlant(): void
    {
        $question = plant_deletion_question(find_row('plants', 1) ?? []);
        self::assertSame('Delete "Tomato"? This can\'t be undone.', $question);

        self::addPicture(1, 'a');
        save_row('plant_checkins', 0, ['plant_id' => 1, 'height' => 10]);
        self::addWeekly();

        self::assertSame(
            'Delete "Tomato"? This also deletes its 1 task, 2 log entries and 1 picture. This can\'t be undone.',
            plant_deletion_question(find_row('plants', 1) ?? [])
        );
    }

    /** An area's plants stay, with no area. */
    public function testDeletingAnAreaKeepsItsPlants(): void
    {
        self::assertSame(
            'Delete the area "Greenhouse"? You keep its 2 plants, with no area. This can\'t be undone.',
            area_deletion_question(find_row('locations', 1) ?? [])
        );
        delete_area(1);

        self::assertNull(find_row('locations', 1));
        self::assertSame([null, null], db()->query('SELECT location_id FROM plants')->fetchAll(PDO::FETCH_COLUMN));
    }

    /** A repeating task stops, and the times it was done stay. */
    public function testDeletingARepeatingTaskKeepsItsRecord(): void
    {
        $done = self::addWeekly();
        complete_task($done);
        $next = (int) db()->query("SELECT id FROM tasks WHERE status = 'pending'")->fetchColumn();

        delete_task($next);
        refresh_tasks();

        self::assertSame([$done], db()->query('SELECT id FROM tasks')->fetchAll(PDO::FETCH_COLUMN));
        self::assertNotNull(find_row('plants', 1)['last_watered_at'] ?? null);

        reopen_task($done);
        self::assertSame('pending', find_row('tasks', $done)['status'] ?? null);
    }

    /** One time that a repeating task was done is part of its record. */
    public function testRefusesToDeleteTheRecordOfARepeatingTask(): void
    {
        $done = self::addWeekly();
        complete_task($done);

        $this->expectException(FormError::class);
        delete_task($done);
    }

    /** A completed one-time task can go, and the plant was still watered. */
    public function testDeletingACompletedTaskKeepsTheCareDate(): void
    {
        $id = save_task(0, self::WATER + NO_SCHEDULE);
        complete_task($id);
        delete_task($id);

        self::assertNull(find_row('tasks', $id));
        self::assertNotNull(find_row('plants', 1)['last_watered_at'] ?? null);
    }

    /** Reopening a later task goes back to the date that a deleted one had set. */
    public function testReopeningGoesBackToADeletedTasksCareDate(): void
    {
        $deleted = save_task(0, self::WATER + NO_SCHEDULE);
        complete_task($deleted);
        db()->exec("UPDATE tasks SET completed_at = '2026-01-02 08:00:00'");
        delete_task($deleted);
        $later = save_task(0, self::WATER + NO_SCHEDULE);
        complete_task($later);
        reopen_task($later);

        self::assertSame('2026-01-02 08:00:00', find_row('plants', 1)['last_watered_at'] ?? null);
    }

    /** A plant's own seeding task would come back, so its seeding dates have to go instead. */
    public function testRefusesToDeleteAPlantsSeedingTask(): void
    {
        save_row('plants', 1, ['seed_from' => date('Y-m-d'), 'seed_until' => date('Y-m-d'), 'seed_yearly' => 1]);
        update_seeding_task(1);

        $this->expectException(FormError::class);
        $this->expectExceptionMessage('seeding dates');
        delete_task(seeding_task(1)['id'] ?? 0);
    }

    /** Deleting something twice says so. */
    public function testRefusesWhatIsAlreadyGone(): void
    {
        foreach ([delete_plant(...), delete_area(...), delete_task(...)] as $delete)
        {
            try
            {
                $delete(99);
                self::fail('Nothing was reported.');
            }
            catch (FormError $error)
            {
                self::assertSame('This was already deleted.', $error->getMessage());
            }
        }
    }
}
