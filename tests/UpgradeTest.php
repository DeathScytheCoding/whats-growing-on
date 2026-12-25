<?php

declare(strict_types=1);

// Tests that a garden saved with version 0.2.0 survives the newer migrations.

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/** Fills the 0.2.0 database, then runs the migrations that came after it. */
#[RunTestsInSeparateProcesses]
final class UpgradeTest extends TestCase
{
    private const RELEASED = ['001_init', '003_preferences'];

    /** Build the old database with a plant and two tasks in it, then update it. */
    protected function setUp(): void
    {
        $files = glob(__DIR__ . '/../root/app/migrations/*.sql') ?: [];
        $isReleased = fn (string $file) => in_array(basename($file, '.sql'), self::RELEASED, true);
        foreach (array_filter($files, $isReleased) as $file)
        {
            db()->exec((string) file_get_contents($file));
        }
        db()->exec("INSERT INTO plants (id, name, acquired_date) VALUES (1, 'Tomato', '2026-05-01')");
        db()->exec(
            "INSERT INTO tasks (id, title, task_type, plant_id, due_date)
             VALUES (1, 'Water', 'water', 1, '2026-05-02')"
        );
        db()->exec(
            "INSERT INTO tasks (id, title, plant_id, status, completed_at)
             VALUES (2, 'Repot', 1, 'completed', '2026-05-01 12:00:00')"
        );
        foreach (array_filter($files, fn ($file) => !$isReleased($file)) as $file)
        {
            db()->exec((string) file_get_contents($file));
        }
    }

    /** An old plant keeps its values, has no growing times, and can be saved again. */
    public function testKeepsPlants(): void
    {
        $plant = find_row('plants', 1);

        self::assertSame(['Tomato', '2026-05-01'], [$plant['name'], $plant['acquired_date']]);
        self::assertSame(
            [null, null, null, 0],
            [$plant['duration_days'], $plant['seed_from'], $plant['seed_until'], $plant['seed_yearly']]
        );
        self::assertSame([], plantings(1));
        $_POST = [];
        self::assertSame(1, save_row('plants', 1, ['name' => 'Tomato'] + posted_growing_times()));
    }

    /** Old tasks stay one-time tasks, and can still be completed and reopened (AC-16). */
    public function testKeepsTasksAsOneTimeTasks(): void
    {
        $task = find_row('tasks', 1);
        self::assertSame(['once', 'pending', '2026-05-02'], [$task['schedule'], $task['status'], $task['due_date']]);

        refresh_tasks();
        complete_task(1);
        self::assertSame(2, db()->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetchColumn());
        self::assertNotNull(find_row('plants', 1)['last_watered_at']);

        reopen_task(1);
        reopen_task(2);
        self::assertSame(2, db()->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'")->fetchColumn());
        self::assertSame('2026-05-02', find_row('tasks', 1)['due_date']);
    }
}
