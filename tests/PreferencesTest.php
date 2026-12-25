<?php

declare(strict_types=1);

// Tests of lib/preferences.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks the saved preferences, and the locations that forms may send. */
#[RunTestsInSeparateProcesses]
final class PreferencesTest extends DatabaseTestCase
{
    /** Form fields arrive as text and come back as a trimmed name and two numbers. */
    public function testAcceptsALocationSentAsText(): void
    {
        self::assertSame(['My Garden', 42.36, -71.06], parse_location(' My Garden ', '42.36', '-71.06'));
    }

    /** The furthest real coordinates are allowed. */
    public function testAcceptsTheEdgesOfTheMap(): void
    {
        self::assertSame(['Edge', -90.0, 180.0], parse_location('Edge', '-90', '180'));
    }

    /** Anything that is not a named place on Earth is refused. */
    #[DataProvider('badLocations')]
    public function testRefusesABadLocation(mixed $name, mixed $latitude, mixed $longitude): void
    {
        self::assertNull(parse_location($name, $latitude, $longitude));
    }

    /** @return array<string, array{mixed, mixed, mixed}> */
    public static function badLocations(): array
    {
        return [
            'blank name' => ['  ', '1', '1'],
            'name that is not text' => [['a'], '1', '1'],
            'name that is too long' => [str_repeat('a', 201), '1', '1'],
            'latitude past the pole' => ['A', '90.1', '1'],
            'longitude past the date line' => ['A', '1', '-180.1'],
            'latitude that is not a number' => ['A', 'north', '1'],
            'missing longitude' => ['A', '1', null],
        ];
    }

    /** Saving again replaces the first location and units. */
    public function testSavingAgainReplacesThePreferences(): void
    {
        save_preferences('First', 1.5, 2.5, 'metric');
        save_preferences('Second', 3.5, 4.5, 'imperial');

        self::assertSame(
            ['location_name' => 'Second', 'latitude' => 3.5, 'longitude' => 4.5, 'units' => 'imperial'],
            preferences()
        );
    }
}
