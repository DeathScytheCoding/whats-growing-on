<?php

declare(strict_types=1);

// The daily list of tasks, sent once a day through ntfy. bin/send-daily-list.php runs this every minute.

require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/tasks.php';

const LIST_RETRY_SECONDS = 300;  // after a failure, wait before trying again
const LIST_MAX_BYTES = 3500;     // ntfy turns messages over 4,096 bytes into attachments

/**
 * Whether the list for the day of $now still has to be sent.
 *
 * @param array<string, mixed> $settings a row of the notifications table
 * @param int $now the time in Unix seconds
 */
function is_list_due(array $settings, int $now): bool
{
    $today = date('Y-m-d', $now);
    return $settings['daily'] === 1
        && $settings['starts_on'] <= $today
        && $settings['send_at'] <= date('H:i', $now)
        && $settings['finished_on'] !== $today
        && ($settings['failed_at'] === null || $settings['failed_at'] <= $now - LIST_RETRY_SECONDS);
}

/**
 * The tasks for the list: overdue, due today, or in a date range that opened since the last list.
 *
 * @param string|null $lastList the day of the last list, or null when there was none
 * @return list<array<string, mixed>> rows of the tasks table with plant_name, most urgent first
 */
function daily_tasks(?string $lastList): array
{
    refresh_tasks();
    $today = date('Y-m-d');
    $query = db()->prepare(
        "SELECT t.*, p.name AS plant_name
           FROM tasks t LEFT JOIN plants p ON p.id = t.plant_id
          WHERE t.status = 'pending' AND (t.plant_id IS NULL OR p.status = 'active')
            AND ((t.due_date <> '' AND t.due_date <= ?) OR t.opens_on > ?)
          ORDER BY t.due_date, t.priority DESC, t.id"
    );
    $query->execute([$today, $lastList ?? days_after($today, -1)]);
    return $query->fetchAll();
}

/**
 * One line of the list, such as "Fertilize (Tomato), overdue since Dec 20".
 *
 * @param array<string, mixed> $task a row from daily_tasks()
 */
function daily_line(array $task): string
{
    $title = (string) preg_replace('/\s+/u', ' ', $task['title']);
    // The app's own seeding tasks already have the plant's name in their title.
    $plant = $task['plant_name'] === null || $task['from_plant'] ? '' : " ({$task['plant_name']})";
    $day = date('M j', (int) strtotime($task['due_date']));
    $today = date('Y-m-d');
    $when = match (true)
    {
        $task['due_date'] < $today => ", overdue since $day",
        $task['due_date'] > $today => ", any day until $day",
        $task['range_from'] !== null => ', last day',
        default => '',
    };
    return "- $title$plant$when";
}

/**
 * The title and text of the message. A list that is too long ends with how many tasks were left out.
 *
 * @param non-empty-list<array<string, mixed>> $tasks rows from daily_tasks()
 * @return array{string, string}
 */
function daily_message(array $tasks): array
{
    $total = count($tasks);
    $lines = [];
    $bytes = 0;
    foreach ($tasks as $task)
    {
        $line = daily_line($task);
        $bytes += strlen($line) + 1;
        if ($bytes > LIST_MAX_BYTES)
        {
            $lines[] = 'And ' . ($total - count($lines)) . ' more in the app';
            break;
        }
        $lines[] = $line;
    }
    return [$total === 1 ? '1 garden task today' : "$total garden tasks today", implode("\n", $lines)];
}

/**
 * Send today's list, if it is time and that has not been done yet.
 *
 * @return string|null what happened, for the container's log, or null when there was nothing to do
 */
function send_daily_list(): ?string
{
    $now = time();
    $settings = notification_settings();
    if ($settings === null || !is_list_due($settings, $now))
    {
        return null;
    }
    $tasks = daily_tasks($settings['finished_on']);
    if ($tasks)
    {
        try
        {
            send_ntfy($settings, ...daily_message($tasks));
        }
        catch (NtfyError $error)
        {
            save_row('notifications', 1, ['failed_at' => $now]);
            return 'The daily list was not sent and will be tried again. ' . $error->getMessage();
        }
    }
    save_row('notifications', 1, ['finished_on' => date('Y-m-d', $now), 'failed_at' => null]);
    return $tasks ? 'Sent the daily list, tasks: ' . count($tasks) . '.' : 'Nothing to do today, so no list was sent.';
}
