<?php

declare(strict_types=1);

// Tests of lib/plantings.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks growing times and planted dates. */
#[RunTestsInSeparateProcesses]
final class PlantingsTest extends DatabaseTestCase
{
    /** Every test has one plant. */
    protected function setUp(): void
    {
        parent::setUp();
        db()->exec("INSERT INTO plants (id, name) VALUES (1, 'Spinach')");
    }

    /** A 90-day duration and a yearly range are saved and shown again (AC-8). */
    public function testSavesADurationAndASeedingRange(): void
    {
        $_POST = [
            'duration_days' => '90', 'seed_from' => '2026-03-15', 'seed_until' => '2026-04-10', 'seed_yearly' => '1',
        ];
        save_row('plants', 1, posted_growing_times());
        $plant = find_row('plants', 1);

        self::assertSame('90 days', show_duration($plant['duration_days']));
        self::assertSame('Mar 15 to Apr 10, every year', show_seed_range($plant));
    }

    /** A single seed date is a range of one day. */
    public function testAcceptsASingleSeedDate(): void
    {
        $_POST = ['seed_from' => '2026-03-15'];
        $times = posted_growing_times();

        self::assertSame('2026-03-15', $times['seed_until']);
        self::assertSame('Mar 15, 2026', show_seed_range($times));
    }

    /** Everything can be left blank. */
    public function testAcceptsBlankGrowingTimes(): void
    {
        $_POST = ['duration_days' => '', 'seed_from' => '', 'seed_until' => ''];

        self::assertSame(
            ['duration_days' => null, 'seed_from' => null, 'seed_until' => null, 'seed_yearly' => 0],
            posted_growing_times()
        );
    }

    /**
     * Growing times that make no sense are refused.
     *
     * @param array<string, string> $posted
     */
    #[DataProvider('badGrowingTimes')]
    public function testRefusesBadGrowingTimes(array $posted): void
    {
        $_POST = $posted;
        $this->expectException(FormError::class);
        posted_growing_times();
    }

    /** @return array<string, array{array<string, string>}> */
    public static function badGrowingTimes(): array
    {
        return [
            'no days' => [['duration_days' => '0']],
            'part of a day' => [['duration_days' => '1.5']],
            'over ten years' => [['duration_days' => '3651']],
            'backwards range' => [['seed_from' => '2026-04-10', 'seed_until' => '2026-03-15']],
            'no first day' => [['seed_until' => '2026-03-15']],
            'every year without dates' => [['seed_yearly' => '1']],
            'every year for a whole year' => [
                ['seed_from' => '2026-03-15', 'seed_until' => '2027-03-15', 'seed_yearly' => '1'],
            ],
        ];
    }

    /** A planted date is stored, corrected without adding another, and removed when cleared. */
    public function testStoresCorrectsAndRemovesAPlantedDate(): void
    {
        save_planting(0, 1, '2026-03-22');
        $id = plantings(1)[0]['id'];

        save_planting($id, 1, '2026-03-20');
        self::assertSame(['2026-03-20'], array_column(plantings(1), 'planted_on'));

        save_planting($id, 1, null);
        self::assertSame([], plantings(1));
    }

    /** Planting again keeps the earlier dates, newest first. */
    public function testKeepsEveryPlantedDate(): void
    {
        save_planting(0, 1, '2025-03-20');
        save_planting(0, 1, '2026-03-22');

        self::assertSame(['2026-03-22', '2025-03-20'], array_column(plantings(1), 'planted_on'));
    }

    /** A plant cannot have been planted in the future. */
    public function testRefusesAFuturePlantedDate(): void
    {
        $this->expectException(FormError::class);
        save_planting(0, 1, date('Y-m-d', strtotime('+2 days')));
    }

    /** One plant's form cannot change another plant's date. */
    public function testRefusesAnotherPlantsDate(): void
    {
        db()->exec("INSERT INTO plants (id, name) VALUES (2, 'Kale')");
        save_planting(0, 2, '2026-03-22');

        $this->expectException(FormError::class);
        save_planting(plantings(2)[0]['id'], 1, '2026-03-01');
    }
}
