<?php

declare(strict_types=1);

// The 7-day forecast for the saved location.

require_once __DIR__ . '/../lib/preferences.php';
require_once __DIR__ . '/../lib/weather.php';

require_setup();
$prefs = preferences();
$weather = get_weather($prefs);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>What's Growing On?</title>
    <link rel="icon" type="image/png" href="favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="favicon.svg" />
    <link rel="shortcut icon" href="favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Plants" />
    <link rel="manifest" href="site.webmanifest" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="stylesheet" href="css/bootstrap-overrides.css" />
    <link rel="stylesheet" href="css/weather.css" />
  </head>
  <body>
    <?php require_once __DIR__ . '/../lib/nav.php';
render_nav('weather.php'); ?>
    <div class="forecast-container">
      <h1>7-Day Weather Forecast</h1>
      <p><?= h($prefs['location_name']) ?> (<a href="settings.php">change</a>)</p>
<?php if ($weather === null): ?>
      <div class="alert alert-warning">Weather is unavailable right now. It will come back by itself once Open-Meteo can be reached.</div>
<?php else: ?>
<?php if ($weather['stale']): ?>
      <div class="alert alert-warning">Could not update the weather. This forecast is from <?= h(weather_age($weather['fetched_at'])) ?>.</div>
<?php endif; ?>
      <p class="fs-4">Now: <?= h(weather_number($weather['current']['temperature_2m'], $weather['degree'])) ?>, <?= h(weather_text($weather['current']['weather_code'] ?? null)) ?></p>
      <div class="forecast-grid">
<?php foreach ($weather['days'] as $day): ?>
        <div class="day-card">
          <h2><?= h($day['name']) ?></h2>
          <p><?= h(weather_text($day['code'])) ?></p>
          <p>High: <?= h(weather_number($day['high'], $weather['degree'])) ?></p>
          <p>Low: <?= h(weather_number($day['low'], $weather['degree'])) ?></p>
          <p>Rain or snow: <?= h(weather_number($day['rain_chance'], '%')) ?></p>
          <p>Amount: <?= h(weather_number($day['rain_amount'], ' ' . $weather['amount'], $weather['amount'] === 'in' ? 2 : 1)) ?></p>
        </div>
<?php endforeach; ?>
      </div>
      <p class="mt-3"><?= weather_credit() ?></p>
<?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
  </body>
</html>
