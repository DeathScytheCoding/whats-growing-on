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

/** The day a yearly date falls on in another year. February 29 becomes the 28th when that year has none. */
function same_day_in(string $date, int $year): string
{
    $day = new DateTimeImmutable($date);
    $lastOfMonth = (int) $day->setDate($year, (int) $day->format('n'), 1)->format('t');
    return $day->setDate($year, (int) $day->format('n'), min((int) $day->format('j'), $lastOfMonth))->format('Y-m-d');
}

/** The year of a date. */
function year_of(string $date): int
{
    return (int) substr($date, 0, 4);
}

/** The day a yearly range closes, when it opens in $year. It closes in the next year if it crosses the new year. */
function season_closes(string $from, string $until, int $year): string
{
    return same_day_in($until, $year + year_of($until) - year_of($from));
}

/** The year of the first season that has not closed by $today. */
function first_season(string $from, string $until, string $today): int
{
    $year = year_of($today) - 1;
    while (season_closes($from, $until, $year) < $today)
    {
        $year++;
    }
    return $year;
}

/** The year of the newest season that is open by $today, or $year when none after it is. */
function latest_season(string $from, int $year, string $today): int
{
    while (same_day_in($from, $year + 1) <= $today)
    {
        $year++;
    }
    return $year;
}

/** A date range in words, without years when it comes back every year. */
function show_range(string $from, string $until, bool $yearly): string
{
    $format = $yearly ? 'M j' : 'M j, Y';
    [$first, $last] = [date($format, strtotime($from)), date($format, strtotime($until))];
    return $first === $last ? $first : "$first to $last";
}

/** A stored date in words, or an empty string when there is none. */
function show_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '';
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
    if ($task['range_from'] !== null)
    {
        $yearly = $task['schedule'] === 'yearly';
        return ($yearly ? 'Every year, ' : '') . show_range($task['range_from'], $task['range_until'], $yearly);
    }
    $text = $task['interval_days'] === 1 ? 'Every day' : 'Every ' . show_length($task['interval_days']);
    $text .= $task['interval_from'] === 'done' ? ' after it was last done' : ' on fixed dates';
    if ($task['schedule'] === 'offsets' && $task['end_offset_days'] > 0)
    {
        $text .= ', until ' . show_length($task['end_offset_days']) . ' before the end';
    }
    return $text;
}
