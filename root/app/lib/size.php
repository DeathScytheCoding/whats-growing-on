<?php

declare(strict_types=1);
// Plant sizes. The database always holds centimetres, so changing the units
// preference changes how sizes are shown and typed, not what they mean.

require_once __DIR__ . '/preferences.php';

const CM_PER_INCH = 2.54;
const SIZE_MAX_CM = 20000;

/** "in" or "cm", from the units preference. */
function size_unit(): string
{
    static $unit = null;
    return $unit ??= (preferences()['units'] ?? 'metric') === 'imperial' ? 'in' : 'cm';
}

/** A stored size as a number in the user's unit, or null. */
function size_number(int|float|string|null $cm): ?float
{
    if ($cm === null)
    {
        return null;
    }
    return round(size_unit() === 'in' ? $cm / CM_PER_INCH : (float) $cm, 1);
}

/** A stored size with its unit, such as "10.5 in". */
function show_size(int|float|string|null $cm, string $none = 'Not measured'): string
{
    return $cm === null ? $none : size_number($cm) . ' ' . size_unit();
}

/** Turn a typed size into centimetres. Returns null if it is not a size a plant could have. */
function parse_size(string $typed): ?float
{
    if (!is_numeric($typed))
    {
        return null;
    }
    $cm = (float) $typed * (size_unit() === 'in' ? CM_PER_INCH : 1);
    return $cm >= 0 && $cm <= SIZE_MAX_CM ? $cm : null;
}
