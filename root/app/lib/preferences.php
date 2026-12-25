<?php

declare(strict_types=1);
// The saved location and units, and the check that first-time setup is done.
require_once __DIR__ . '/db.php';

/**
 * The saved preferences, or null when first-time setup has not been done.
 *
 * @return array<string, mixed>|null location_name, latitude, longitude and units
 */
function preferences(): ?array
{
    return db()->query('SELECT location_name, latitude, longitude, units FROM preferences WHERE id = 1')->fetch() ?: null;
}

/** Save the location and units, and forget the forecast for the old ones. */
function save_preferences(string $name, float $latitude, float $longitude, string $units): void
{
    $db = db();
    $db->beginTransaction();
    $db->prepare(
        "INSERT INTO preferences (id, location_name, latitude, longitude, units) VALUES (1, ?, ?, ?, ?)
         ON CONFLICT (id) DO UPDATE SET location_name = excluded.location_name, latitude = excluded.latitude,
           longitude = excluded.longitude, units = excluded.units, updated_at = datetime('now')"
    )->execute([$name, $latitude, $longitude, $units]);
    $db->exec('DELETE FROM weather_cache');
    $db->commit();
}

/** Send the visitor to first-time setup until it is done. Call before any output. */
function require_setup(): void
{
    if (preferences() === null)
    {
        header('Location: setup.php');
        exit;
    }
}

/**
 * Check a location sent by a form.
 *
 * @return array{string, float, float}|null name, latitude and longitude, or null if it is not valid
 */
function parse_location(mixed $name, mixed $latitude, mixed $longitude): ?array
{
    if (!is_string($name) || !is_numeric($latitude) || !is_numeric($longitude))
    {
        return null;
    }
    $name = trim($name);
    $latitude = (float) $latitude;
    $longitude = (float) $longitude;
    if ($name === '' || strlen($name) > 200 || abs($latitude) > 90 || abs($longitude) > 180)
    {
        return null;
    }
    return [$name, $latitude, $longitude];
}
