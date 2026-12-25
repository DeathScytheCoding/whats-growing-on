<?php

declare(strict_types=1);

// The homepage's "Weather Today" panel. Include it after require_setup().
require_once __DIR__ . '/preferences.php';
require_once __DIR__ . '/weather.php';

$weather_prefs = preferences();
$weather = get_weather($weather_prefs);
?>
          <div class="d-flex flex-column align-items-center text-center border-bottom px-2 pb-3">
            <h3 class="d-flex align-items-center flex-shrink-0 p-3 link-dark text-decoration-none">Weather Today</h3>
            <p class="m-0"><?= h($weather_prefs['location_name']) ?></p>
<?php if ($weather === null): ?>
            <p class="my-2">Weather is unavailable right now. It will come back by itself once Open-Meteo can be reached.</p>
<?php else: ?>
            <p class="fs-3 m-0"><?= h(weather_number($weather['current']['temperature_2m'], $weather['degree'])) ?></p>
            <p class="m-0"><?= h(weather_text($weather['current']['weather_code'] ?? null)) ?></p>
            <p class="m-0">High <?= h(weather_number($weather['days'][0]['high'], '°')) ?>, low <?= h(weather_number($weather['days'][0]['low'], '°')) ?></p>
            <p class="m-0"><?= h(weather_number($weather['days'][0]['rain_chance'], '%')) ?> chance of rain or snow</p>
<?php if ($weather['stale']): ?>
            <p class="small text-secondary m-0">Could not update. Last updated <?= h(weather_age($weather['fetched_at'])) ?>.</p>
<?php endif; ?>
            <a class="mt-2" href="weather.php">7-day forecast</a>
            <?= weather_credit() . "\n" ?>
<?php endif; ?>
          </div>
