<?php

declare(strict_types=1);

// Reading submitted forms and saving them to the database.

require_once __DIR__ . '/db.php';

/** A problem with what was typed, shown to the user inside the form. */
class FormError extends Exception
{
}

/** A trimmed text field from the submitted form, or null when left blank. */
function posted(string $key, int $maxLength = 200): ?string
{
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if (iconv_strlen($value, 'UTF-8') === false)
    {
        throw new FormError('That text contains characters that can\'t be saved.');
    }
    if (iconv_strlen($value, 'UTF-8') > $maxLength)
    {
        throw new FormError("Please keep each field under $maxLength characters.");
    }
    return $value === '' ? null : $value;
}

/** A date field from the submitted form as YYYY-MM-DD, or null when left blank. */
function posted_date(string $key): ?string
{
    $value = posted($key);
    if ($value === null)
    {
        return null;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value)
    {
        throw new FormError('Please enter a real date.');
    }
    return $value;
}

/**
 * One row of a table, or null when it does not exist.
 *
 * @return array<string, mixed>|null
 */
function find_row(string $table, int $id): ?array
{
    // $table is always a literal in the app's own code, never user input.
    $query = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

/** An optional link to another row, such as a plant's area. */
function posted_reference(string $key, string $table): ?int
{
    $id = (int) posted($key);
    if ($id === 0)
    {
        return null;
    }
    if (!find_row($table, $id))
    {
        throw new FormError('That choice no longer exists. Please pick another.');
    }
    return $id;
}

/**
 * Insert a row, or update it when $id is set. Returns the row's id.
 *
 * @param array<string, float|int|string|null> $values column names and their new values
 */
function save_row(string $table, int $id, array $values): int
{
    $columns = array_keys($values);
    if ($id === 0)
    {
        $sql = "INSERT INTO $table (" . implode(', ', $columns) . ') VALUES ('
            . implode(', ', array_fill(0, count($columns), '?')) . ')';
        db()->prepare($sql)->execute(array_values($values));
        return (int) db()->lastInsertId();
    }
    if (!find_row($table, $id))
    {
        throw new FormError('This no longer exists, so it can\'t be changed.');
    }
    $sql = "UPDATE $table SET " . implode(' = ?, ', $columns) . ' = ? WHERE id = ?';
    db()->prepare($sql)->execute([...array_values($values), $id]);
    return $id;
}

/**
 * A whole number from the submitted form, or null when left blank.
 *
 * @throws FormError when it is not a whole number from $min to $max
 */
function posted_number(string $key, int $min, int $max, string $label): ?int
{
    $typed = posted($key);
    if ($typed === null)
    {
        return null;
    }
    $number = filter_var($typed, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($number === false)
    {
        throw new FormError("$label must be a whole number from $min to $max.");
    }
    return $number;
}

/**
 * The first and last day of a date range from the submitted form. A blank last day means a single day.
 *
 * @return array{string|null, string|null}
 * @throws FormError when only the last day is given, the range is backwards, or a yearly range is a year or longer
 */
function posted_range(string $fromKey, string $untilKey, bool $yearly): array
{
    $from = posted_date($fromKey);
    $until = posted_date($untilKey) ?? $from;
    if ($from === null)
    {
        if ($until !== null || $yearly)
        {
            throw new FormError('Please enter the first day of the date range.');
        }
        return [null, null];
    }
    if ($until < $from)
    {
        throw new FormError('The date range must end on or after the day it starts.');
    }
    if ($yearly && $until >= (new DateTimeImmutable($from))->modify('+1 year')->format('Y-m-d'))
    {
        throw new FormError('A range that comes back every year must be shorter than a year.');
    }
    return [$from, $until];
}

/**
 * Refuse a date that has not come yet.
 *
 * @throws FormError when it is in the future
 */
function refuse_future_date(string $date): void
{
    // One day of slack, because the browser can be in a later time zone than the container.
    if ($date > date('Y-m-d', strtotime('+1 day')))
    {
        throw new FormError('Please enter a date that isn\'t in the future.');
    }
}
