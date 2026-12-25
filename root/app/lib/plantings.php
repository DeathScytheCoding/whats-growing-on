<?php

declare(strict_types=1);

// When plants are seeded, how long they grow, and the dates they were planted.

require_once __DIR__ . '/tasks.php';

/**
 * The growing times from the plant form, by column name.
 *
 * @return array<string, int|string|null>
 * @throws FormError when a value is not valid
 */
function posted_growing_times(): array
{
    $yearly = posted('seed_yearly') !== null;
    [$from, $until] = posted_range('seed_from', 'seed_until', $yearly);
    return [
        'duration_days' => posted_number('duration_days', 1, MAX_DAYS, 'Days from seed to harvest'),
        'seed_from' => $from,
        'seed_until' => $until,
        'seed_yearly' => $yearly ? 1 : 0,
    ];
}

/**
 * Every date a plant was planted, newest first.
 *
 * @return list<array<string, mixed>>
 */
function plantings(int $plantId): array
{
    $query = db()->prepare('SELECT * FROM plantings WHERE plant_id = ? ORDER BY planted_on DESC, id DESC');
    $query->execute([$plantId]);
    return $query->fetchAll();
}

/**
 * Add a planted date, change one when $id is set, or remove it when $plantedOn is null. The plant's tasks move with it.
 *
 * @throws FormError when the date or the plant is not valid
 */
function save_planting(int $id, int $plantId, ?string $plantedOn): void
{
    if (!find_row('plants', $plantId))
    {
        throw new FormError('This plant no longer exists.');
    }
    if ($id !== 0 && (find_row('plantings', $id)['plant_id'] ?? null) !== $plantId)
    {
        throw new FormError('This planted date no longer exists.');
    }
    if ($plantedOn === null)
    {
        if ($id === 0)
        {
            throw new FormError('Please enter the date it was planted.');
        }
    }
    else
    {
        refuse_future_date($plantedOn);
    }
    in_transaction(function () use ($id, $plantId, $plantedOn)
    {
        if ($plantedOn === null)
        {
            db()->prepare('DELETE FROM plantings WHERE id = ?')->execute([$id]);
        }
        else
        {
            save_row('plantings', $id, ['plant_id' => $plantId, 'planted_on' => $plantedOn]);
        }
        reschedule_plant($plantId);
    });
}

/**
 * What the form for a new planted date starts with.
 *
 * @return array<string, int|string>
 */
function planting_form_values(int $plantId): array
{
    return ['plant_id' => $plantId, 'planted_on' => date('Y-m-d')];
}

/** A stored date in words, or an empty string when there is none. */
function show_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '';
}

/** A length of time in words, or an empty string when there is none. */
function show_duration(?int $days): string
{
    return match ($days)
    {
        null => '',
        1 => '1 day',
        default => "$days days",
    };
}

/**
 * When to seed a plant, in words, or an empty string when that is not set.
 *
 * @param array<string, mixed> $plant
 */
function show_seed_range(array $plant): string
{
    if ($plant['seed_from'] === null)
    {
        return '';
    }
    $format = $plant['seed_yearly'] ? 'M j' : 'M j, Y';
    $from = date($format, strtotime($plant['seed_from']));
    $until = date($format, strtotime($plant['seed_until']));
    return ($from === $until ? $from : "$from to $until") . ($plant['seed_yearly'] ? ', every year' : '');
}
