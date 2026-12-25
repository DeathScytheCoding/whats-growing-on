<?php

declare(strict_types=1);

// Saving, completing and reopening tasks, and working out when repeating ones are due.
//
// A task's status is 'pending' when it is on the to-do list, 'waiting' before its plant is planted or its date range
// opens, 'ended' once its last day has passed or it was skipped for good, and 'completed' when it was done.

require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/schedule.php';

// The categories a task can have, by task_type. 'setup' is what the form starts with, and all of it can be changed.
const CATEGORIES = [
    'general' => ['label' => 'General', 'setup' => ['schedule' => 'once']],
    'water' => ['label' => 'Watering', 'setup' => ['schedule' => 'interval', 'interval' => 7]],
    'fertilize' => ['label' => 'Fertilizing', 'setup' => [
        'schedule' => 'offsets', 'start_offset' => 2, 'start_offset_unit' => 'weeks', 'interval' => 4,
        'interval_unit' => 'weeks', 'end_offset' => 1, 'end_offset_unit' => 'weeks',
    ]],
    'seed' => ['label' => 'Seeding', 'setup' => ['schedule' => 'yearly']],
];
// Completing a task in one of these categories also updates this column on its plant.
const CARE_COLUMNS = ['water' => 'last_watered_at', 'fertilize' => 'last_fertilized_at'];
const SCHEDULES = [
    'once' => 'One time',
    'offsets' => 'Follows the plant',
    'interval' => 'Repeats from a date',
    'yearly' => 'Every year, in a date range',
];
const LENGTH_UNITS = ['days' => 1, 'weeks' => DAYS_IN_WEEK];
const COMPLETED_TASK_MESSAGE = 'This task is completed. Reopen it to make changes.';
// What a one-time task has in the columns that only the other schedules use.
const NO_SCHEDULE = [
    'schedule' => 'once', 'series_id' => null, 'created_on' => null, 'starts_on' => null, 'start_offset_days' => 0,
    'interval_days' => null, 'interval_from' => 'done', 'duration_days' => null, 'end_offset_days' => 0,
    'planting_id' => null, 'due_day' => null, 'ends_on' => null, 'range_from' => null, 'range_until' => null,
    'opens_on' => null,
];
// Whether the completed task t can be reopened: a repeating one only while nothing newer depends on it.
const CAN_REOPEN = "NOT EXISTS (
    SELECT 1 FROM tasks other
     WHERE other.series_id = t.series_id AND other.id <> t.id
       AND ((other.status = 'completed' AND (other.completed_at, other.id) > (t.completed_at, t.id))
         OR (other.status <> 'completed' AND other.planting_id IS NOT t.planting_id))
)";

/**
 * Run $work so that all of its changes are saved, or none of them.
 *
 * @param callable(): void $work
 */
function in_transaction(callable $work): void
{
    if (db()->inTransaction())
    {
        $work();
        return;
    }
    db()->beginTransaction();
    try
    {
        $work();
        db()->commit();
    }
    catch (Throwable $error)
    {
        db()->rollBack();
        throw $error;
    }
}

/**
 * A length of time from the task form, in days, or null when left blank.
 *
 * @throws FormError when it is not a whole number of days or weeks, from $min days to ten years
 */
function posted_length(string $key, int $min, string $label): ?int
{
    $unit = LENGTH_UNITS[posted("{$key}_unit") ?? 'days'] ?? throw new FormError('Please pick days or weeks.');
    $number = posted_number($key, $min, intdiv(MAX_DAYS, $unit), $label);
    return $number === null ? null : $number * $unit;
}

/**
 * When a task happens, from the task form, by column name.
 *
 * @return array<string, int|string|null>
 * @throws FormError when the schedule is not valid
 */
function posted_schedule(?int $plantId): array
{
    $schedule = posted('schedule') ?? 'once';
    if (!isset(SCHEDULES[$schedule]))
    {
        throw new FormError('Please pick when the task happens.');
    }
    if ($schedule === 'once')
    {
        return ['due_date' => posted_date('due_date')] + NO_SCHEDULE;
    }
    if ($schedule === 'yearly')
    {
        [$from, $until] = posted_range('range_from', 'range_until', true);
        return ['schedule' => $schedule, 'range_from' => $from, 'range_until' => $until] + NO_SCHEDULE;
    }
    $values = [
        'schedule' => $schedule,
        'interval_days' => posted_length('interval', 1, 'The time between tasks')
            ?? throw new FormError('Please enter how often the task repeats.'),
        'interval_from' => posted('interval_from') === 'schedule' ? 'schedule' : 'done',
    ];
    if ($schedule === 'interval' || posted('start_at') === 'date')
    {
        $values['starts_on'] = posted_date('starts_on')
            ?? throw new FormError('Please enter the date the task starts.');
    }
    return ($schedule === 'offsets' ? posted_offsets($plantId) : []) + $values + NO_SCHEDULE;
}

/**
 * The offsets and duration of a task that follows its plant, by column name.
 *
 * @return array<string, int|null>
 * @throws FormError when there is no plant to follow, or the task would end before it starts
 */
function posted_offsets(?int $plantId): array
{
    $plant = $plantId === null ? null : find_row('plants', $plantId);
    if (!$plant)
    {
        throw new FormError('Please pick the plant that this task follows.');
    }
    $values = [
        'start_offset_days' => posted_length('start_offset', 0, 'The time before the first task') ?? 0,
        'duration_days' => posted('duration_type') === 'days'
            ? posted_length('duration', 1, 'The duration') ?? throw new FormError('Please enter the duration.')
            : null,
        'end_offset_days' => posted_length('end_offset', 0, 'The time to stop before the end') ?? 0,
    ];
    $lastDay = last_day($values + ['schedule' => 'offsets'], $plant['duration_days']);
    if ($lastDay !== null && $values['start_offset_days'] > $lastDay)
    {
        throw new FormError('This task would end before it starts. Please change its start, duration or end.');
    }
    return $values;
}

/**
 * The task form's fields for a new task in a category.
 *
 * @return array<string, int|string>
 */
function category_setup(string $category): array
{
    $setup = CATEGORIES[$category]['setup'];
    return $setup + ($setup['schedule'] === 'interval' ? ['starts_on' => date('Y-m-d')] : []);
}

/**
 * The task form's fields for a saved task.
 *
 * @param array<string, mixed> $task a row of the tasks table
 * @return array<string, mixed>
 */
function task_form_values(array $task): array
{
    $fields = $task + [
        'start_at' => $task['starts_on'] === null ? 'seed' : 'date',
        'duration_type' => $task['duration_days'] === null ? 'plant' : 'days',
    ];
    foreach (['start_offset', 'interval', 'duration', 'end_offset'] as $key)
    {
        $days = $task["{$key}_days"];
        $unit = $days && $days % DAYS_IN_WEEK === 0 ? 'weeks' : 'days';
        $fields[$key] = $days === null ? null : intdiv($days, LENGTH_UNITS[$unit]);
        $fields["{$key}_unit"] = $unit;
    }
    return $fields;
}

/**
 * Add a task, or change the one with this id. Returns its id.
 *
 * @param array<string, int|string|null> $values the columns to save, including those from posted_schedule()
 * @throws FormError when the task is completed, no longer exists or belongs to its plant's seeding dates
 */
function save_task(int $id, array $values): int
{
    in_transaction(function () use (&$id, $values)
    {
        $old = $id === 0 ? null : find_row('tasks', $id);
        // Editing a completed task could leave the wrong plant marked as watered or fertilized.
        if (($old['status'] ?? null) === 'completed')
        {
            throw new FormError(COMPLETED_TASK_MESSAGE);
        }
        if ($old['from_plant'] ?? 0)
        {
            throw new FormError('Please change this task by editing the seeding dates of its plant.');
        }
        if ($values['range_from'] !== null && $values['range_from'] === ($old['range_from'] ?? null)
            && $values['range_until'] === $old['range_until'])
        {
            $values['opens_on'] = $old['opens_on'];
        }
        if ($values['schedule'] !== 'once')
        {
            $values['created_on'] = $old['created_on'] ?? date('Y-m-d');
            $values['series_id'] = $old['series_id'] ?? null;
        }
        $id = save_row('tasks', $id, $values + ['status' => 'pending']);
        if ($values['schedule'] !== 'once' && $values['series_id'] === null)
        {
            save_row('tasks', $id, ['series_id' => $id]);
        }
        reschedule($id);
    });
    return $id;
}

/** Work out which season of its date range a task is in, and whether that is open yet. */
function reschedule_range(int $id): void
{
    $task = find_row('tasks', $id);
    [$from, $until, $today] = [$task['range_from'], $task['range_until'], date('Y-m-d')];
    if ($task['schedule'] === 'range')
    {
        [$opensOn, $closesOn] = [$from, $until];
    }
    else
    {
        $year = $task['opens_on'] !== null
            ? year_of($task['opens_on'])
            : max(first_season($from, $until, $today), last_season_done($task['series_id']) + 1);
        $year = latest_season($from, $year, $today);
        [$opensOn, $closesOn] = [same_day_in($from, $year), season_closes($from, $until, $year)];
    }
    save_row('tasks', $id, [
        'status' => $opensOn <= $today ? 'pending' : 'waiting',
        'opens_on' => $opensOn,
        'due_date' => $closesOn,
    ]);
}

/** The year of the last season in which a yearly task was done, or 0 when it never was. */
function last_season_done(?int $seriesId): int
{
    $query = db()->prepare("SELECT MAX(opens_on) FROM tasks WHERE series_id = ? AND status = 'completed'");
    $query->execute([$seriesId]);
    return year_of($query->fetchColumn() ?: '0000');
}

/** Work out when a repeating task is due next, and whether it is waiting, pending or ended. */
function reschedule(int $id): void
{
    $task = find_row('tasks', $id);
    if (!$task || $task['schedule'] === 'once' || $task['status'] === 'completed')
    {
        return;
    }
    if ($task['range_from'] !== null)
    {
        // A range that was skipped for good stays skipped until its dates change.
        if ($task['status'] !== 'ended')
        {
            reschedule_range($id);
        }
        return;
    }
    $plant = $task['plant_id'] === null ? null : find_row('plants', $task['plant_id']);
    $planting = $task['starts_on'] === null && $plant ? newest_planting($plant['id']) : null;
    $start = $task['starts_on'] ?? $planting['planted_on'] ?? null;
    $planned = ['status' => 'waiting', 'due_date' => null, 'due_day' => null, 'ends_on' => null, 'planting_id' => null];
    if ($start !== null)
    {
        $plantingId = $planting['id'] ?? null;
        $day = next_due_day($task, $start, last_done($task, $start, $plantingId));
        $lastDay = last_day($task, $plant['duration_days'] ?? null);
        $endsOn = $lastDay === null ? null : days_after($start, $lastDay);
        $hasEnded = $endsOn !== null && ($day > $lastDay || $endsOn < date('Y-m-d'));
        $planned = [
            'status' => $hasEnded ? 'ended' : 'pending',
            'due_date' => days_after($start, $day),
            'due_day' => $day,
            'ends_on' => $endsOn,
            'planting_id' => $plantingId,
        ];
    }
    save_row('tasks', $id, $planned);
}

/**
 * The last time a repeating task was done since this planting, for next_due_day().
 *
 * @param array<string, mixed> $task a row of the tasks table
 * @return array{day: int, done_on: string}|null
 */
function last_done(array $task, string $start, ?int $plantingId): ?array
{
    $query = db()->prepare(
        "SELECT * FROM tasks WHERE series_id = ? AND status = 'completed' AND planting_id IS CAST(? AS INTEGER)
          ORDER BY completed_at DESC, id DESC LIMIT 1"
    );
    $query->execute([$task['series_id'], $plantingId]);
    $last = $query->fetch();
    if (!$last)
    {
        return null;
    }
    // A corrected planted date moves the whole schedule, so the day is what counts. A start date can be replaced by
    // an unrelated one, so there the date is what counts.
    $day = $plantingId === null ? days_between($start, $last['due_date'] ?? $start) : $last['due_day'];
    return ['day' => $day, 'done_on' => date('Y-m-d', strtotime($last['completed_at'] . ' UTC'))];
}

/**
 * The planted date that a plant's tasks count from, or null before it is planted.
 *
 * @return array<string, mixed>|null
 */
function newest_planting(int $plantId): ?array
{
    $query = db()->prepare('SELECT * FROM plantings WHERE plant_id = ? ORDER BY planted_on DESC, id DESC LIMIT 1');
    $query->execute([$plantId]);
    return $query->fetch() ?: null;
}

/** Work out a plant's repeating tasks again, after its planted date or duration changed. */
function reschedule_plant(int $plantId): void
{
    $query = db()->prepare("SELECT id FROM tasks WHERE plant_id = ? AND schedule <> 'once' AND status <> 'completed'");
    $query->execute([$plantId]);
    array_map(reschedule(...), $query->fetchAll(PDO::FETCH_COLUMN));
}

/** Bring every task up to date with today. Pages call this first, because nothing else runs in the background. */
function refresh_tasks(): void
{
    $today = date('Y-m-d');
    db()->prepare("UPDATE tasks SET status = 'ended' WHERE status = 'pending' AND ends_on < ?")->execute([$today]);
    // Ranges that opened, and yearly ones that were never done and may have opened again.
    $query = db()->prepare(
        "SELECT id FROM tasks
          WHERE (status = 'waiting' AND opens_on <= :today)
             OR (status = 'pending' AND schedule = 'yearly' AND opens_on <= date(:today, '-365 days'))"
    );
    $query->execute(['today' => $today]);
    array_map(reschedule(...), $query->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Mark a task as completed, update its plant's care date, and add the next one if it repeats.
 *
 * @param string|null $plantedOn for a plant's seeding task, the date it was planted; today when null. With a date, the
 *                               task can also be completed before its range opens
 */
function complete_task(int $id, ?string $plantedOn = null): void
{
    in_transaction(function () use ($id, $plantedOn)
    {
        $now = gmdate('Y-m-d H:i:s');
        // Checked and changed in one statement, so a double click completes it only once.
        $update = db()->prepare(
            "UPDATE tasks SET status = 'completed', completed_at = ?
              WHERE id = ? AND (status = 'pending' OR (status <> 'completed' AND ? IS NOT NULL))"
        );
        $update->execute([$now, $id, $plantedOn]);
        if ($update->rowCount() !== 1)
        {
            return;
        }
        $task = find_row('tasks', $id);
        $column = CARE_COLUMNS[$task['task_type']] ?? null;
        if ($column && $task['plant_id'])
        {
            db()->prepare("UPDATE plants SET $column = ? WHERE id = ?")->execute([$now, $task['plant_id']]);
        }
        if (!in_array($task['schedule'], ['once', 'range'], true))
        {
            unset($task['id']);
            $nextId = save_row('tasks', 0, ['status' => 'pending', 'completed_at' => null] + $task);
            $task['schedule'] === 'yearly' ? move_to_next_season($nextId) : reschedule($nextId);
        }
        if (records_planting($task))
        {
            save_row('plantings', 0, [
                'plant_id' => $task['plant_id'], 'planted_on' => $plantedOn ?? date('Y-m-d'), 'task_id' => $id,
            ]);
            reschedule_plant($task['plant_id']);
        }
    });
}

/**
 * Whether completing this task means that a plant was planted.
 *
 * @param array<string, mixed> $task a row of the tasks table
 */
function records_planting(array $task): bool
{
    return $task['task_type'] === 'seed' && $task['plant_id'] !== null;
}

/** Move a yearly task on to the season after its current one. */
function move_to_next_season(int $id): void
{
    $task = find_row('tasks', $id);
    save_row('tasks', $id, ['opens_on' => same_day_in($task['range_from'], year_of($task['opens_on']) + 1)]);
    reschedule($id);
}

/** Skip this season of a task with a date range. A range that does not come back ends for good. */
function skip_task(int $id): void
{
    $task = find_row('tasks', $id);
    if (!$task || $task['status'] !== 'pending' || $task['range_from'] === null)
    {
        throw new FormError('This task can no longer be skipped.');
    }
    if ($task['schedule'] === 'yearly')
    {
        in_transaction(fn () => move_to_next_season($id));
        return;
    }
    save_row('tasks', $id, ['status' => 'ended']);
}

/**
 * Undo complete_task(), putting back the plant's earlier care date or planted date and, for a repeating task, its
 * earlier due date.
 *
 * @throws FormError when a repeating task was done again since, or its plant was planted again
 */
function reopen_task(int $id): void
{
    in_transaction(function () use ($id)
    {
        $task = find_row('tasks', $id);
        if (!$task || $task['status'] !== 'completed')
        {
            return;
        }
        if (!can_reopen($id))
        {
            throw new FormError('Only the last time a repeating task was done can be reopened.');
        }
        db()->prepare('DELETE FROM plantings WHERE task_id = ?')->execute([$id]);
        $query = db()->prepare("SELECT * FROM tasks WHERE series_id = ? AND status <> 'completed'");
        $query->execute([$task['series_id']]);
        $next = $query->fetch();
        if ($next)
        {
            // The open row takes the place of the completed one, so changes made to it since are kept.
            db()->prepare('DELETE FROM tasks WHERE id = ?')->execute([$id]);
            if ($next['schedule'] === 'yearly' && $task['opens_on'] !== null)
            {
                save_row('tasks', $next['id'], ['opens_on' => $task['opens_on']]);
            }
            reschedule($next['id']);
        }
        else
        {
            save_row('tasks', $id, ['status' => 'pending', 'completed_at' => null]);
            reschedule($id);
        }
        restore_care_date($task);
        if (records_planting($task))
        {
            reschedule_plant($task['plant_id']);
        }
    });
}

/** Whether a completed task can be reopened. */
function can_reopen(int $id): bool
{
    $query = db()->prepare('SELECT ' . CAN_REOPEN . ' FROM tasks t WHERE t.id = ?');
    $query->execute([$id]);
    return (bool) $query->fetchColumn();
}

/**
 * Put back the plant's previous care date, if this completed task had set it.
 *
 * @param array<string, mixed> $task the task as it was when completed
 */
function restore_care_date(array $task): void
{
    $column = CARE_COLUMNS[$task['task_type']] ?? null;
    if (!$column || !$task['plant_id'])
    {
        return;
    }
    db()->prepare(
        "UPDATE plants SET $column = (
            SELECT MAX(done_at) FROM (
                SELECT completed_at AS done_at FROM tasks
                 WHERE plant_id = :plant AND task_type = :type AND status = 'completed'
                UNION ALL
                SELECT done_at FROM care_history WHERE plant_id = :plant AND task_type = :type
            )
         ) WHERE id = :plant AND $column = :undone"
    )->execute(['plant' => $task['plant_id'], 'type' => $task['task_type'], 'undone' => $task['completed_at']]);
}

/**
 * Why a repeating task is not on the to-do list, in words.
 *
 * @param array<string, mixed> $task a row of the tasks table that is waiting or ended
 */
function show_inactive(array $task): string
{
    if ($task['range_from'] !== null)
    {
        return $task['status'] === 'waiting' ? 'Opens ' . show_date($task['opens_on']) : 'Skipped';
    }
    if ($task['status'] === 'waiting')
    {
        $offset = $task['start_offset_days'];
        return $offset === 0 ? 'Starts when planted' : 'Starts ' . show_length($offset) . ' after planting';
    }
    return $task['starts_on'] === null ? 'Finished until it is planted again' : 'Finished';
}
