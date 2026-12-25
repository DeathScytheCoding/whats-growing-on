<?php

declare(strict_types=1);

// The date arithmetic behind repeating tasks. Nothing here reads or writes the database.

const MAX_DAYS = 3650; // the longest time in days that a form accepts: ten years
const DAYS_IN_WEEK = 7;

/** The date a number of days after another one. */
function days_after(string $date, int $days): string
{
    return (new DateTimeImmutable($date))->modify(sprintf('%+d days', $days))->format('Y-m-d');
}

/** How many days $to is after $from, negative when it is before. */
function days_between(string $from, string $to): int
{
    return (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
}

/**
 * The day a repeating task is due next, counted from the day its schedule starts.
 *
 * @param array<string, mixed> $task a row of the tasks table
 * @param string $start the date the schedule counts from
 * @param array{day: int, done_on: string}|null $last the last time it was done: the day it was due, and the date it was done
 */
function next_due_day(array $task, string $start, ?array $last): int
{
    $offset = $task['start_offset_days'];
    $interval = $task['interval_days'];
    if ($last === null)
    {
        // Days that passed before the task was set up were never asked for, so they are not overdue.
        $missed = $task['created_on'] === null ? 0 : days_between(days_after($start, $offset), $task['created_on']);
        return $offset + max(0, (int) ceil($missed / $interval)) * $interval;
    }
    $doneDay = days_between($start, $last['done_on']);
    if ($task['interval_from'] === 'done')
    {
        return max($offset, $doneDay + $interval);
    }
    // Done late, the dates missed meanwhile are skipped. Done early, the date it was done for is not asked for again.
    $passed = max($last['day'], $doneDay);
    return $offset + max(0, (int) floor(($passed - $offset) / $interval) + 1) * $interval;
}

/**
 * The last day a repeating task may be due, or null when it goes on forever.
 *
 * @param array<string, mixed> $task a row of the tasks table
 */
function last_day(array $task, ?int $plantDuration): ?int
{
    $duration = $task['schedule'] === 'offsets' ? $task['duration_days'] ?? $plantDuration : null;
    return $duration === null ? null : $duration - $task['end_offset_days'];
}

/** A length of time in words, in weeks when it is a whole number of them. */
function show_length(int $days): string
{
    $inWeeks = $days > 0 && $days % DAYS_IN_WEEK === 0;
    $number = $inWeeks ? intdiv($days, DAYS_IN_WEEK) : $days;
    return $number . ($inWeeks ? ' week' : ' day') . ($number === 1 ? '' : 's');
}

/**
 * How a task repeats, in words, or an empty string for a one-time task.
 *
 * @param array<string, mixed> $task a row of the tasks table
 */
function show_schedule(array $task): string
{
    if ($task['schedule'] === 'once')
    {
        return '';
    }
    $text = $task['interval_days'] === 1 ? 'Every day' : 'Every ' . show_length($task['interval_days']);
    $text .= $task['interval_from'] === 'done' ? ' after it was last done' : ' on fixed dates';
    if ($task['schedule'] === 'offsets' && $task['end_offset_days'] > 0)
    {
        $text .= ', until ' . show_length($task['end_offset_days']) . ' before the end';
    }
    return $text;
}
