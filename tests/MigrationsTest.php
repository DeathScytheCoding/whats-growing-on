<?php

declare(strict_types=1);

// Tests of the database migrations.

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks the database that the migrations build from nothing. */
#[RunTestsInSeparateProcesses]
final class MigrationsTest extends DatabaseTestCase
{
    /** Every table the pages read or write exists. */
    public function testCreatesEveryTable(): void
    {
        $tables = db()->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
            ->fetchAll(PDO::FETCH_COLUMN);

        self::assertEqualsCanonicalizing(
            [
                'locations', 'plants', 'plantings', 'tasks', 'task_occurrences', 'plant_checkins', 'preferences',
                'weather_cache', 'notifications', 'care_history',
            ],
            $tables
        );
    }

    /** A new database has no preferences, which is what sends the visitor to first-time setup. */
    public function testStartsWithoutPreferences(): void
    {
        self::assertNull(preferences());
    }

    /** Deleting a plant also deletes its tasks and log entries. */
    public function testDeletingAPlantDeletesItsTasksAndLog(): void
    {
        db()->exec("INSERT INTO plants (id, name) VALUES (1, 'Tomato')");
        db()->exec("INSERT INTO tasks (title, plant_id) VALUES ('Water', 1)");
        db()->exec('INSERT INTO plant_checkins (plant_id, height) VALUES (1, 10)');

        db()->exec('DELETE FROM plants WHERE id = 1');

        self::assertSame(0, db()->query('SELECT COUNT(*) FROM tasks')->fetchColumn());
        self::assertSame(0, db()->query('SELECT COUNT(*) FROM plant_checkins')->fetchColumn());
    }
}
