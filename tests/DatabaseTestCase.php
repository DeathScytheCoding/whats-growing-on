<?php

declare(strict_types=1);

// The base for tests that need the app's database tables.

use PHPUnit\Framework\TestCase;

/** Runs every migration on the empty test database before each test. Run such tests in separate processes. */
abstract class DatabaseTestCase extends TestCase
{
    private const MIGRATIONS = __DIR__ . '/../root/app/migrations/*.sql';

    /** Build the tables the way the container does: each file once, in order of its number. */
    protected function setUp(): void
    {
        foreach (glob(self::MIGRATIONS) ?: [] as $file)
        {
            db()->exec((string) file_get_contents($file));
        }
    }
}
