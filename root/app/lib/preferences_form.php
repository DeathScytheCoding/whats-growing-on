<?php

declare(strict_types=1);

// The forms shared by setup.php and settings.php.
require_once __DIR__ . '/preferences.php';
require_once __DIR__ . '/weather.php';
require_once __DIR__ . '/csrf.php';

/**
 * Save a submitted form. On success, redirects to $next; otherwise returns the problem to show.
 * Anything the form leaves out keeps its saved value.
 *
 * @param array<string, mixed>|null $prefs
 */
function handle_preferences_post(?array $prefs, string $next): string
{
    if (!csrf_valid())
    {
        return 'That form had expired. Please try again.';
    }
    $units = $_POST['units'] ?? $prefs['units'] ?? null;
    if ($units !== 'imperial' && $units !== 'metric')
    {
        return 'Please choose which units to use.';
    }

    if (isset($_POST['place']))
    {
        $place = is_string($_POST['place']) ? json_decode($_POST['place'], true) : null;
        $location = parse_location($place['label'] ?? null, $place['latitude'] ?? null, $place['longitude'] ?? null);
    }
    elseif (isset($_POST['latitude']))
    {
        $location = parse_location($_POST['name'] ?? null, $_POST['latitude'], $_POST['longitude'] ?? null);
    }
    elseif ($prefs !== null)
    {
        $location = [$prefs['location_name'], $prefs['latitude'], $prefs['longitude']];
    }
    else
    {
        $location = null;
    }
    if ($location === null)
    {
        return 'Please choose a place, or enter a name with a latitude from -90 to 90 and a longitude from -180 to 180.';
    }

    save_preferences($location[0], $location[1], $location[2], $units);
    header('Location: ' . $next, true, 303);
    exit;
}

/** The choice between imperial and metric units. */
function render_units(?string $selected): void
{
    foreach (['imperial' => 'Imperial (°F, inches)', 'metric' => 'Metric (°C, millimetres)'] as $value => $label)
    { ?>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="units" value="<?= $value ?>" required<?= $selected === $value ? ' checked' : '' ?>>
            <span class="form-check-label"><?= $label ?></span>
          </label>
<?php }
    }

/** Place search, its results, and coordinates by hand. $askUnits adds the units question for setup. */
function render_location_forms(string $page, bool $askUnits): void
{
    $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $places = $query === '' ? [] : search_places($query);
    $units = function () use ($askUnits): void
    {
        if ($askUnits)
        { ?>
        <fieldset class="mb-3">
          <legend class="fs-6 fw-semibold">Units</legend>
<?php render_units(null); ?>
        </fieldset>
<?php }
        };
    ?>
      <form method="get" action="<?= $page ?>" class="mb-4">
        <label class="form-label fw-semibold" for="q">Town or postal code</label>
        <div class="input-group">
          <input class="form-control" id="q" name="q" value="<?= h($query) ?>" minlength="2" maxlength="100" required>
          <button class="btn btn-success">Search</button>
        </div>
        <div class="form-text">Your search is sent to Open-Meteo, the free service that provides the weather.</div>
      </form>
<?php if ($places === null): ?>
      <div class="alert alert-warning">Place search is unavailable right now. Try again shortly, or enter your coordinates below.</div>
<?php elseif ($query !== '' && $places === []): ?>
      <div class="alert alert-warning">No places found for “<?= h($query) ?>”. Try the town name on its own.</div>
<?php elseif ($places !== []): ?>
      <form method="post" action="<?= $page ?>" class="mb-4">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <fieldset class="mb-3">
          <legend class="fs-6 fw-semibold">Which one is it?</legend>
<?php foreach ($places as $place): ?>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="place" value="<?= h(json_encode($place)) ?>" required>
            <span class="form-check-label"><?= h($place['label']) ?>
              <small class="text-secondary"><?= h(round($place['latitude'], 2) . ', ' . round($place['longitude'], 2)) ?></small></span>
          </label>
<?php endforeach; ?>
        </fieldset>
<?php $units(); ?>
        <button class="btn btn-success">Save location</button>
      </form>
<?php endif; ?>
      <details class="mb-4"<?= $places === null ? ' open' : '' ?>>
        <summary>Enter coordinates instead</summary>
        <form method="post" action="<?= $page ?>" class="mt-3">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <div class="mb-3">
            <label class="form-label" for="name">Name to show</label>
            <input class="form-control" id="name" name="name" maxlength="100" required>
          </div>
          <div class="row mb-3">
            <div class="col">
              <label class="form-label" for="latitude">Latitude</label>
              <input class="form-control" id="latitude" name="latitude" type="number" min="-90" max="90" step="any" required>
            </div>
            <div class="col">
              <label class="form-label" for="longitude">Longitude</label>
              <input class="form-control" id="longitude" name="longitude" type="number" min="-180" max="180" step="any" required>
            </div>
          </div>
<?php $units(); ?>
          <button class="btn btn-success">Save location</button>
        </form>
      </details>
<?php
}
