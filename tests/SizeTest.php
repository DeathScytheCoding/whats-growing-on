<?php

declare(strict_types=1);

// Tests of lib/size.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks that sizes are stored in centimetres and shown in the user's unit. */
#[RunTestsInSeparateProcesses]
final class SizeTest extends DatabaseTestCase
{
    /** Inches are stored as centimetres and come back as the same inches. */
    public function testConvertsInches(): void
    {
        save_preferences('Garden', 1.0, 1.0, 'imperial');

        self::assertEqualsWithDelta(26.67, parse_size('10.5'), 0.0001);
        self::assertSame('10.5 in', show_size(26.67));
    }

    /** Centimetres are stored as typed. */
    public function testKeepsCentimetres(): void
    {
        save_preferences('Garden', 1.0, 1.0, 'metric');

        self::assertSame(26.7, parse_size('26.7'));
        self::assertSame('26.7 cm', show_size(26.7));
    }

    /** A plant that was never measured says so. */
    public function testSaysWhenASizeIsMissing(): void
    {
        self::assertSame('Not measured', show_size(null));
    }

    /** Text, negative sizes and impossible sizes are refused. */
    #[DataProvider('badSizes')]
    public function testRefusesABadSize(string $typed): void
    {
        self::assertNull(parse_size($typed));
    }

    /** @return array<string, array{string}> */
    public static function badSizes(): array
    {
        return ['text' => ['tall'], 'blank' => [''], 'negative' => ['-1'], 'over 200 metres' => ['20001']];
    }
}
