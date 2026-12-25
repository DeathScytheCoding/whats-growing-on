<?php

declare(strict_types=1);

// Deleting plants, areas and tasks for good, and saying first what goes with them.

require_once __DIR__ . '/pictures.php';
require_once __DIR__ . '/tasks.php';

/**
 * The question to ask before deleting a plant.
 *
 * @param array<string, mixed> $plant a row of the plants table
 */
function plant_deletion_question(array $plant): string
{
    $query = db()->prepare(
        "SELECT (SELECT COUNT(*) FROM tasks WHERE plant_id = :id) AS task,
                (SELECT COUNT(*) FROM plant_checkins WHERE plant_id = :id) AS 'log entry',
                (SELECT COUNT(*) FROM plant_checkins WHERE plant_id = :id AND image_path <> '') AS picture,
                (SELECT COUNT(*) FROM plantings WHERE plant_id = :id) AS 'planted date'"
    );
    $query->execute(['id' => $plant['id']]);
    $counts = array_filter($query->fetch());
    $contents = array_map(show_count(...), $counts, array_keys($counts));
    return "Delete \"{$plant['name']}\"?"
        . ($contents ? ' This also deletes its ' . join_words($contents) . '.' : '') . ' This can\'t be undone.';
}

/**
 * The question to ask before deleting an area.
 *
 * @param array<string, mixed> $area a row of the locations table
 */
function area_deletion_question(array $area): string
{
    $query = db()->prepare('SELECT COUNT(*) FROM plants WHERE location_id = ?');
    $query->execute([$area['id']]);
    $count = $query->fetchColumn();
    return "Delete the area \"{$area['name']}\"?"
        . ($count ? ' You keep its ' . show_count($count, 'plant') . ', with no area.' : '')
        . ' This can\'t be undone.';
}

/**
 * The question to ask before deleting a task.
 *
 * @param array<string, mixed> $task a row of the tasks table
 */
function task_deletion_question(array $task): string
{
    return "Delete \"{$task['title']}\"? " . ($task['schedule'] === 'once'
        ? 'This can\'t be undone.'
        : 'It stops repeating. The record of the times it was done stays.');
}

/** A number of things in words, such as "2 log entries". */
function show_count(int $count, string $thing): string
{
    return "$count " . ($count === 1 ? $thing : (string) preg_replace('/y$/', 'ie', $thing) . 's');
}

/**
 * Words as a list in a sentence, such as "a, b and c".
 *
 * @param non-empty-array<string> $words
 */
function join_words(array $words): string
{
    $last = array_pop($words);
    return $words ? implode(', ', $words) . " and $last" : $last;
}

/**
 * Delete a plant with its tasks, log, planted dates and pictures.
 *
 * @throws FormError when it no longer exists
 */
function delete_plant(int $id): void
{
    $query = db()->prepare("SELECT image_path FROM plant_checkins WHERE plant_id = ? AND image_path <> ''");
    $query->execute([$id]);
    $pictures = $query->fetchAll(PDO::FETCH_COLUMN);
    // The database deletes everything else that belongs to the plant. The files go last, so a failure loses none.
    delete_row('plants', $id);
    array_map(delete_picture(...), $pictures);
}

/**
 * Delete an area. Its plants stay, with no area.
 *
 * @throws FormError when it no longer exists
 */
function delete_area(int $id): void
{
    delete_row('locations', $id);
}

/**
 * Whether a task can be deleted. A plant's own seeding task goes with its seeding dates, and what a repeating task
 * did before is its record.
 *
 * @param array<string, mixed> $task a row of the tasks table
 */
function can_delete_task(array $task): bool
{
    return !$task['from_plant'] && ($task['status'] !== 'completed' || $task['schedule'] === 'once');
}

/**
 * Delete a task. A repeating one stops, and the times it was done stay. So does the date its plant was cared for.
 *
 * @throws FormError when it no longer exists or cannot be deleted
 */
function delete_task(int $id): void
{
    $task = find_row('tasks', $id);
    if ($task && $task['from_plant'])
    {
        throw new FormError('To delete this task, clear the seeding dates of its plant.');
    }
    if ($task && !can_delete_task($task))
    {
        throw new FormError('The times a repeating task was done can\'t be deleted.');
    }
    in_transaction(function () use ($id, $task)
    {
        delete_row('tasks', $id);
        if ($task['status'] === 'completed' && $task['plant_id'] !== null && isset(CARE_COLUMNS[$task['task_type']]))
        {
            save_row('care_history', 0, [
                'plant_id' => $task['plant_id'], 'task_type' => $task['task_type'], 'done_at' => $task['completed_at'],
            ]);
        }
    });
}

/**
 * Delete one row.
 *
 * @throws FormError when it no longer exists
 */
function delete_row(string $table, int $id): void
{
    // $table is always a literal in the app's own code, never user input.
    $query = db()->prepare("DELETE FROM $table WHERE id = ?");
    $query->execute([$id]);
    if ($query->rowCount() !== 1)
    {
        throw new FormError('This was already deleted.');
    }
}
