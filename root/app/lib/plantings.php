<?php

declare(strict_types=1);

// When plants are seeded, how long they grow, and the dates they were planted.

require_once __DIR__ . '/tasks.php';

const EARLY_DAYS = 60; // planting this long before a seeding range opens still counts for that range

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
 * @param int $taskId the seeding task that a new date completes, or 0 to find it by the date
 * @throws FormError when the date, the plant or the task is not valid
 */
function save_planting(int $id, int $plantId, ?string $plantedOn, int $taskId = 0): void
{
    if (!find_row('plants', $plantId))
    {
        throw new FormError('This plant no longer exists.');
    }
    $planting = $id === 0 ? null : find_row('plantings', $id);
    if ($id !== 0 && ($planting['plant_id'] ?? null) !== $plantId)
    {
        throw new FormError('This planted date no longer exists.');
    }
    if ($plantedOn !== null)
    {
        refuse_future_date($plantedOn);
    }
    elseif (!$planting)
    {
        throw new FormError('Please enter the date it was planted.');
    }
    in_transaction(function () use ($planting, $plantId, $plantedOn, $taskId)
    {
        if (!$planting)
        {
            mark_planted($plantId, $plantedOn, $taskId);
        }
        elseif ($plantedOn === null)
        {
            remove_planting($planting);
        }
        else
        {
            save_row('plantings', $planting['id'], ['planted_on' => $plantedOn]);
        }
        reschedule_plant($plantId);
    });
}

/**
 * Record a new planted date, completing the seeding task it belongs to if there is one.
 *
 * @throws FormError when $taskId is not an open seeding task of this plant
 */
function mark_planted(int $plantId, string $plantedOn, int $taskId): void
{
    if ($taskId !== 0)
    {
        $task = find_row('tasks', $taskId);
        if (!$task || $task['plant_id'] !== $plantId || !records_planting($task) || $task['status'] === 'completed')
        {
            throw new FormError('This task was already completed or changed.');
        }
    }
    else
    {
        $task = seeding_task($plantId);
        // An earlier date is an earlier season's, which leaves this season's task open.
        if ($task && $plantedOn < days_after($task['opens_on'], -EARLY_DAYS))
        {
            $task = null;
        }
    }
    if ($task)
    {
        complete_task($task['id'], $plantedOn);
        return;
    }
    save_row('plantings', 0, ['plant_id' => $plantId, 'planted_on' => $plantedOn]);
}

/**
 * Remove a planted date that was saved by mistake, and reopen the task that recorded it where that is still possible.
 *
 * @param array<string, mixed> $planting
 */
function remove_planting(array $planting): void
{
    if ($planting['task_id'] !== null && can_reopen($planting['task_id']))
    {
        reopen_task($planting['task_id']);
    }
    db()->prepare('DELETE FROM plantings WHERE id = ?')->execute([$planting['id']]);
}

/**
 * The open task that the app made from the plant's seeding dates, or null when there is none.
 *
 * @return array<string, mixed>|null
 */
function seeding_task(int $plantId): ?array
{
    $query = db()->prepare("SELECT * FROM tasks WHERE plant_id = ? AND from_plant = 1 AND status <> 'completed'");
    $query->execute([$plantId]);
    return $query->fetch() ?: null;
}

/** The series of the seeding tasks that a plant already completed, or null when there are none. */
function seeding_series(int $plantId): ?int
{
    $query = db()->prepare('SELECT MAX(series_id) FROM tasks WHERE plant_id = ? AND from_plant = 1');
    $query->execute([$plantId]);
    return $query->fetchColumn() ?: null;
}

/** Add, change or remove the plant's seeding task to match its seeding dates, after the plant was saved. */
function update_seeding_task(int $plantId): void
{
    $plant = find_row('plants', $plantId);
    $task = seeding_task($plantId);
    if ($plant['seed_from'] === null || is_seeded($plant))
    {
        db()->prepare('DELETE FROM tasks WHERE id = ?')->execute([$task['id'] ?? 0]);
        return;
    }
    $dates = [
        'schedule' => $plant['seed_yearly'] ? 'yearly' : 'range',
        'range_from' => $plant['seed_from'],
        'range_until' => $plant['seed_until'],
    ];
    $values = ['title' => 'Plant ' . $plant['name']];
    if (!$task || array_intersect_key($task, $dates) != $dates)
    {
        $values += $dates + [
            'status' => 'pending',
            'opens_on' => $plant['seed_yearly'] ? next_seeding($plant) : $plant['seed_from'],
        ];
    }
    if (!$task)
    {
        $values += ['task_type' => 'seed', 'plant_id' => $plantId, 'from_plant' => 1];
    }
    $id = save_row('tasks', $task['id'] ?? 0, $values);
    // Every season shares one series, so that reopening an earlier one never leaves two open tasks.
    save_row('tasks', $id, ['series_id' => $task['series_id'] ?? seeding_series($plantId) ?? $id]);
    reschedule($id);
}

/**
 * Whether a plant with seeding dates for one season only was already planted for them.
 *
 * @param array<string, mixed> $plant
 */
function is_seeded(array $plant): bool
{
    if ($plant['seed_yearly'])
    {
        return false;
    }
    $newest = newest_planting($plant['id']);
    return $newest !== null && $newest['planted_on'] >= days_after($plant['seed_from'], -EARLY_DAYS);
}

/**
 * The day a plant's yearly range opens next, leaving out the season it was last planted in.
 *
 * @param array<string, mixed> $plant
 */
function next_seeding(array $plant): string
{
    $year = first_season($plant['seed_from'], $plant['seed_until'], date('Y-m-d'));
    $plantedOn = newest_planting($plant['id'])['planted_on'] ?? '';
    while ($plantedOn >= days_after(same_day_in($plant['seed_from'], $year), -EARLY_DAYS))
    {
        $year++;
    }
    return same_day_in($plant['seed_from'], $year);
}

/**
 * What the form for a new planted date starts with.
 *
 * @param int $taskId the seeding task that it completes, if any
 * @return array<string, int|string>
 */
function planting_form_values(int $plantId, int $taskId = 0): array
{
    return ['plant_id' => $plantId, 'planted_on' => date('Y-m-d'), 'task_id' => $taskId];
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
    $yearly = (bool) $plant['seed_yearly'];
    return show_range($plant['seed_from'], $plant['seed_until'], $yearly) . ($yearly ? ', every year' : '');
}
