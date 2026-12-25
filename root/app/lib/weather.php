<?php

declare(strict_types=1);
// Weather and place search from Open-Meteo (https://open-meteo.com), which needs no API key.
// Its licence asks for a visible link wherever the data is shown: see weather_credit().
require_once __DIR__ . '/db.php';

const WEATHER_FRESH_SECONDS = 1800;      // reuse a forecast for 30 minutes
const WEATHER_RETRY_SECONDS = 120;       // after a failure, wait before asking again
const WEATHER_MAX_AGE_SECONDS = 21600;   // never show a forecast older than 6 hours

/**
 * GET a JSON object. Returns null on any failure, and logs why.
 *
 * @return array<string, mixed>|null
 */
function http_get_json(string $url): ?array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $data = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($data))
    {
        error_log('Open-Meteo request failed: HTTP ' . $status . ' ' . curl_error($curl));
        return null;
    }
    return $data;
}

/**
 * Places matching a town name or postal code, each with label, latitude and longitude.
 * Returns null when the search service cannot be reached.
 *
 * @return list<array{label: string, latitude: float|int, longitude: float|int}>|null
 */
function search_places(string $query): ?array
{
    $data = http_get_json('https://geocoding-api.open-meteo.com/v1/search?' . http_build_query(['name' => $query, 'count' => 10]));
    if ($data === null)
    {
        return null;
    }
    $places = [];
    foreach ($data['results'] ?? [] as $place)
    {
        if (!isset($place['name'], $place['latitude'], $place['longitude']))
        {
            continue;
        }
        $parts = array_filter([$place['name'], $place['admin1'] ?? '', $place['country'] ?? '']);
        $places[] = [
            'label' => implode(', ', array_unique($parts)),
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
        ];
    }
    return $places;
}

/**
 * Weather for the saved location, or null when there is none to show.
 * Keys: current, days (today first), degree, amount, fetched_at, stale.
 *
 * @param array<string, mixed> $prefs
 * @return array<string, mixed>|null
 */
function get_weather(array $prefs): ?array
{
    $key = $prefs['latitude'] . ',' . $prefs['longitude'] . ',' . $prefs['units'];
    $now = time();
    $select = db()->prepare('SELECT payload, fetched_at, attempted_at FROM weather_cache WHERE cache_key = ?');
    $select->execute([$key]);
    $row = $select->fetch() ?: ['payload' => null, 'fetched_at' => 0, 'attempted_at' => 0];

    $fresh = $now - $row['fetched_at'] < WEATHER_FRESH_SECONDS;
    if (!$fresh && $now - $row['attempted_at'] >= WEATHER_RETRY_SECONDS)
    {
        $payload = fetch_forecast($prefs);
        if ($payload !== null)
        {
            $row['payload'] = json_encode($payload);
            $row['fetched_at'] = $now;
            $fresh = true;
        }
        db()->prepare(
            'INSERT INTO weather_cache (cache_key, payload, fetched_at, attempted_at) VALUES (?, ?, ?, ?)
             ON CONFLICT (cache_key) DO UPDATE SET payload = excluded.payload,
               fetched_at = excluded.fetched_at, attempted_at = excluded.attempted_at'
        )->execute([$key, $row['payload'], $row['fetched_at'], $now]);
    }

    if ($row['payload'] === null || $now - $row['fetched_at'] > WEATHER_MAX_AGE_SECONDS)
    {
        return null;
    }
    $data = json_decode($row['payload'], true);

    // Dates are in the garden's own time zone, so work out "today" there.
    $today = gmdate('Y-m-d', $now + $data['utc_offset_seconds']);
    $days = [];
    foreach ($data['daily']['time'] as $i => $date)
    {
        if ($date < $today)
        {
            continue;
        }
        $days[] = [
            'date' => $date,
            'name' => $date === $today ? 'Today' : gmdate('l', strtotime($date . ' UTC')),
            'code' => $data['daily']['weather_code'][$i] ?? null,
            'high' => $data['daily']['temperature_2m_max'][$i] ?? null,
            'low' => $data['daily']['temperature_2m_min'][$i] ?? null,
            'rain_chance' => $data['daily']['precipitation_probability_max'][$i] ?? null,
            'rain_amount' => $data['daily']['precipitation_sum'][$i] ?? null,
        ];
    }
    if ($days === [])
    {
        return null;
    }
    $imperial = $prefs['units'] === 'imperial';
    return [
        'current' => $data['current'],
        'days' => $days,
        'degree' => $imperial ? '°F' : '°C',
        'amount' => $imperial ? 'in' : 'mm',
        'fetched_at' => $row['fetched_at'],
        'stale' => !$fresh,
    ];
}

/**
 * Ask Open-Meteo for a 7-day forecast. Returns null when it has none to give.
 *
 * @param array<string, mixed> $prefs
 * @return array<string, mixed>|null
 */
function fetch_forecast(array $prefs): ?array
{
    $imperial = $prefs['units'] === 'imperial';
    $data = http_get_json('https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $prefs['latitude'],
        'longitude' => $prefs['longitude'],
        'current' => 'temperature_2m,weather_code',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,precipitation_sum',
        'temperature_unit' => $imperial ? 'fahrenheit' : 'celsius',
        'precipitation_unit' => $imperial ? 'inch' : 'mm',
        'timezone' => 'auto',
        'forecast_days' => 7,
    ]));
    if (!isset($data['current']['temperature_2m'], $data['daily']['time'], $data['utc_offset_seconds'])
        || !is_array($data['daily']['time']))
    {
        return null;
    }
    return $data;
}

/** Plain words for a WMO weather code. */
function weather_text(?int $code): string
{
    return match ($code)
    {
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45, 48 => 'Fog',
        51, 53, 55 => 'Drizzle',
        56, 57 => 'Freezing drizzle',
        61 => 'Light rain',
        63 => 'Rain',
        65 => 'Heavy rain',
        66, 67 => 'Freezing rain',
        71 => 'Light snow',
        73 => 'Snow',
        75 => 'Heavy snow',
        77 => 'Snow grains',
        80, 81, 82 => 'Rain showers',
        85, 86 => 'Snow showers',
        95, 97 => 'Thunderstorm',
        96, 99 => 'Thunderstorm with hail',
        default => 'Unknown conditions',
    };
}

/** A rounded number with its unit, or a dash when the service had no value. */
function weather_number(int|float|null $value, string $unit, int $decimals = 0): string
{
    if ($value === null)
    {
        return '–';
    }
    $text = number_format($value, $decimals);
    return ($text === '-0' ? '0' : $text) . $unit;
}

/** How long ago a saved forecast was fetched, for the "could not update" notice. */
function weather_age(int $fetchedAt): string
{
    $minutes = max(1, intdiv(time() - $fetchedAt, 60));
    if ($minutes < 60)
    {
        return $minutes === 1 ? '1 minute ago' : "$minutes minutes ago";
    }
    $hours = intdiv($minutes, 60);
    return $hours === 1 ? '1 hour ago' : "$hours hours ago";
}

/** The link to Open-Meteo that its licence asks for. */
function weather_credit(): string
{
    return '<a class="small text-secondary" href="https://open-meteo.com/">Weather data by Open-Meteo.com</a>';
}
