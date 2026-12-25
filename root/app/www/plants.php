<?php

declare(strict_types=1);

// The plants page: areas, plants, their tasks and logs, and the forms that change them.

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/../lib/deletion.php';
require_once __DIR__ . '/../lib/forms.php';
require_once __DIR__ . '/../lib/nav.php';
require_once __DIR__ . '/../lib/pictures.php';
require_once __DIR__ . '/../lib/plantings.php';
require_once __DIR__ . '/../lib/size.php';
require_once __DIR__ . '/../lib/tasks.php';

const LIGHT_LEVELS = ['Full sun', 'Part sun', 'Part shade', 'Full shade'];

/** A size from the form, in centimetres. $saved is the size already stored, if any. */
function posted_size(string $key, int|float|null $saved): ?float
{
    $typed = posted($key);
    if ($typed === null)
    {
        return null;
    }
    // Leaving a size alone keeps its exact value, even when the form shows it rounded.
    if ($saved !== null && is_numeric($typed) && (float) $typed === size_number($saved))
    {
        return $saved;
    }
    return parse_size($typed) ?? throw new FormError('Please enter each size as a number.');
}

/**
 * One of this plant's log entries.
 *
 * @return array<string, mixed>
 * @throws FormError when the plant has no such entry
 */
function find_entry(int $id, ?int $plantId): array
{
    $entry = find_row('plant_checkins', $id);
    if (!$entry || $entry['plant_id'] !== $plantId)
    {
        throw new FormError('This log entry no longer exists.');
    }
    return $entry;
}

/** Add a log entry to a plant, or change one when $id is set. */
function save_entry(int $id, ?int $plantId): void
{
    if ($plantId === null || !find_row('plants', $plantId))
    {
        throw new FormError('This plant no longer exists.');
    }
    $entry = $id ? find_entry($id, $plantId) : null;
    $values = [
        'plant_id' => $plantId,
        'measured_at' => posted_date('measured_at') ?? throw new FormError('Please enter a date.'),
        'height' => posted_size('height', $entry['height'] ?? null),
        'spread' => posted_size('spread', $entry['spread'] ?? null),
        'notes' => posted('notes', 5000),
    ];
    refuse_future_date($values['measured_at']);

    $picture = save_uploaded_picture('picture');
    $values['image_path'] = $picture ?? $entry['image_path'] ?? null;
    try
    {
        if (!array_filter([$values['height'], $values['spread'], $values['notes'], $values['image_path']], fn ($v) => $v !== null))
        {
            throw new FormError('Please add a size, a picture or a note.');
        }
        save_row('plant_checkins', $id, $values);
    }
    catch (Throwable $error)
    {
        delete_picture($picture);
        throw $error;
    }
    if ($picture !== null)
    {
        delete_picture($entry['image_path'] ?? null);
    }
}

/** Delete a log entry and its picture. */
function delete_entry(int $id, ?int $plantId): void
{
    $entry = find_entry($id, $plantId);
    db()->prepare('DELETE FROM plant_checkins WHERE id = ?')->execute([$id]);
    delete_picture($entry['image_path']);
}

/**
 * Link to a view of this page.
 *
 * @param array<string, int|string> $params
 */
function page_url(array $params = []): string
{
    return 'plants.php' . ($params ? '?' . http_build_query($params) : '');
}

/** Timestamps are stored in UTC; show them in the container's time zone. */
function show_timestamp(?string $utc): string
{
    return $utc ? date('M j, Y', strtotime($utc . ' UTC')) : 'Not yet';
}

/**
 * Attributes for a button that opens a form filled with $values.
 *
 * @param array<string, mixed> $values
 */
function opens_form(string $form, array $values = []): string
{
    $json = json_encode((object) $values, JSON_INVALID_UTF8_SUBSTITUTE);
    return 'type="button" data-form="' . h($form) . '" data-values="' . h($json) . '"';
}

refresh_tasks();
/**
 * The button that edits a task. A plant's own seeding task is changed on the plant.
 *
 * @param array<string, mixed> $task
 * @param array<int, array<string, mixed>> $plantRows every plant, by id
 */
function edit_task_button(array $task, array $plantRows): void
{
    $form = $task['from_plant']
        ? opens_form('plant', $plantRows[$task['plant_id']] ?? find_row('plants', $task['plant_id']) ?? [])
        : opens_form('task', task_form_values($task));
    ?><button <?= $form ?> class="btn btn-outline-secondary btn-sm"><?= $task['from_plant'] ? 'Edit plant' : 'Edit' ?></button><?php
}

/**
 * The button that deletes a plant, area or task after asking.
 *
 * @param string $thing 'plant', 'area' or 'task'
 * @param array<string, int> $view the view to come back to if it cannot be deleted
 */
function delete_button(string $thing, int $id, string $question, array $view, bool $isSmall = false): void
{
    ?><form method="post" action="<?= h(page_url($view)) ?>" data-confirm="<?= h($question) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_<?= h($thing) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-outline-danger<?= $isSmall ? ' btn-sm' : '' ?>">Delete<?= $isSmall ? '' : ' ' . h($thing) ?></button>
              </form><?php
}

$csrf = csrf_token();

// The view being looked at: everything, one area (0 means "no area"), or one plant.
$plantParam = $_GET['plantId'] ?? null;
$plantId = is_string($plantParam) && ctype_digit($plantParam) ? (int) $plantParam : null;
$areaParam = $_GET['areaId'] ?? null;
$areaId = is_string($areaParam) && ctype_digit($areaParam) ? (int) $areaParam : null;
$view = $plantId !== null ? ['plantId' => $plantId] : ($areaId !== null ? ['areaId' => $areaId] : []);

$openForm = null; // Which form to show as the page loads: [form, values, error]
$notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try
    {
        if (!csrf_valid())
        {
            throw new FormError('This page was out of date. Please try again.');
        }
        switch ($action)
        {
            case 'save_area':
                save_row('locations', $id, [
                    'name' => posted('name') ?? throw new FormError('Please give the area a name.'),
                    'light_level' => posted('light_level'),
                    'notes' => posted('notes', 5000),
                ]);
                break;
            case 'save_plant':
                $savedId = save_row('plants', $id, [
                    'name' => posted('name') ?? throw new FormError('Please give the plant a name.'),
                    'scientific_name' => posted('scientific_name'),
                    'cultivar' => posted('cultivar'),
                    'acquired_date' => posted_date('acquired_date'),
                    'location_id' => posted_reference('location_id', 'locations'),
                    'notes' => posted('notes', 5000),
                ] + posted_growing_times());
                update_seeding_task($savedId);
                reschedule_plant($savedId);
                break;
            case 'save_planting':
                save_planting($id, (int) posted('plant_id'), posted_date('planted_on'), (int) posted('task_id'));
                break;
            case 'save_task':
                $type = posted('task_type') ?? 'general';
                $taskPlant = posted_reference('plant_id', 'plants');
                save_task($id, [
                    'title' => posted('title') ?? throw new FormError('Please give the task a title.'),
                    'description' => posted('description', 5000),
                    'task_type' => isset(CATEGORIES[$type]) ? $type : throw new FormError('Please pick a category.'),
                    'plant_id' => $taskPlant,
                ] + posted_schedule($taskPlant));
                break;
            case 'save_entry':
                save_entry($id, $plantId);
                break;
            case 'delete_entry':
                delete_entry((int) ($_POST['entry_id'] ?? 0), $plantId);
                break;
            case 'delete_plant':
                delete_plant($id);
                $view = [];
                break;
            case 'delete_area':
                delete_area($id);
                $view = [];
                break;
            case 'delete_task':
                delete_task($id);
                break;
            case 'complete_task':
                complete_task((int) ($_POST['task_id'] ?? 0));
                break;
            case 'skip_task':
                skip_task((int) ($_POST['task_id'] ?? 0));
                break;
            case 'reopen_task':
                reopen_task((int) ($_POST['task_id'] ?? 0));
                break;
            default:
                throw new FormError('That action isn\'t available.');
        }
        header('Location: ' . page_url($view), true, 303);
        exit;
    }
    catch (FormError | PictureError $error)
    {
        http_response_code(422);
        $isSave = is_string($action) && preg_match('/^save_(area|plant|planting|task|entry)$/', $action, $match);
        $form = $isSave ? $match[1] : null;
        if ($form)
        {
            $message = $error->getMessage();
            // Browsers don't let a page put a chosen file back into a form.
            if ($error instanceof FormError && ($_FILES['picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)
            {
                $message .= ' You will also need to choose the picture again.';
            }
            $openForm = [$form, array_filter($_POST, 'is_string'), $message];
        }
        else
        {
            $notice = $error->getMessage();
        }
    }
}

$areas = db()->query(
    "SELECT l.*, (SELECT COUNT(*) FROM plants p WHERE p.location_id = l.id AND p.status = 'active') AS plant_count
     FROM locations l ORDER BY l.name COLLATE NOCASE"
)->fetchAll();
$allPlants = db()->query(
    "SELECT p.*, l.name AS area_name,
            (SELECT t.title FROM tasks t WHERE t.plant_id = p.id AND t.status = 'pending'
             ORDER BY t.due_date IS NULL, t.due_date, t.id LIMIT 1) AS next_task
     FROM plants p LEFT JOIN locations l ON l.id = p.location_id
     WHERE p.status = 'active' ORDER BY p.name COLLATE NOCASE"
)->fetchAll();
$unassigned = count(array_filter($allPlants, fn ($p) => $p['location_id'] === null));

$plant = null;
$area = null;
$heading = 'All plants';
if ($plantId !== null)
{
    $plant = find_row('plants', $plantId);
    $heading = $plant['name'] ?? 'Plant not found';
}
elseif ($areaId === 0)
{
    $heading = 'No area';
}
elseif ($areaId !== null)
{
    $area = find_row('locations', $areaId);
    $heading = $area['name'] ?? 'Area not found';
}
if (($plantId !== null && !$plant) || ($areaId && !$area))
{
    http_response_code(404);
}
$plants = $areaId === null
    ? $allPlants
    : array_filter($allPlants, fn ($p) => (int) $p['location_id'] === $areaId);

// Tasks for the same view as the plants.
$where = '1 = 1';
$args = [];
if ($plantId !== null)
{
    $where = 't.plant_id = ?';
    $args = [$plantId];
}
elseif ($areaId === 0)
{
    $where = 't.plant_id IS NOT NULL AND p.location_id IS NULL';
}
elseif ($areaId !== null)
{
    $where = 'p.location_id = ?';
    $args = [$areaId];
}
$from = 'SELECT t.*, p.name AS plant_name, ' . CAN_REOPEN . " AS can_reopen
           FROM tasks t LEFT JOIN plants p ON p.id = t.plant_id WHERE $where";
$query = db()->prepare("$from AND t.status = 'pending' ORDER BY t.due_date IS NULL, t.due_date, t.id");
$query->execute($args);
$openTasks = $query->fetchAll();
$query = db()->prepare("$from AND t.status = 'completed' ORDER BY t.completed_at DESC, t.id DESC LIMIT 20");
$query->execute($args);
$doneTasks = $query->fetchAll();
$query = db()->prepare("$from AND t.status IN ('waiting', 'ended') ORDER BY t.status DESC, t.title COLLATE NOCASE, t.id");
$query->execute($args);
$inactiveTasks = $query->fetchAll();

// The plant's log, newest first.
$entries = [];
if ($plant)
{
    $query = db()->prepare('SELECT * FROM plant_checkins WHERE plant_id = ? ORDER BY measured_at DESC, id DESC');
    $query->execute([$plantId]);
    $entries = $query->fetchAll();
}

// Links from other pages can open a form directly.
if (!$openForm && $plantParam === 'new')
{
    $openForm = ['plant', [], null];
}
elseif (!$openForm && is_string($_GET['taskId'] ?? null) && ctype_digit($_GET['taskId']))
{
    $task = find_row('tasks', (int) $_GET['taskId']);
    if ($task && $task['status'] === 'completed')
    {
        $notice = COMPLETED_TASK_MESSAGE;
    }
    elseif ($task && records_planting($task))
    {
        $openForm = ['planting', planting_form_values($task['plant_id'], $task['id']), null];
    }
    elseif ($task)
    {
        $openForm = ['task', task_form_values($task), null];
    }
}

$today = date('Y-m-d');
$plantRows = array_column($allPlants, null, 'id');
$plantings = $plant ? plantings($plant['id']) : [];
$newPlant = $area ? ['location_id' => $area['id']] : [];
$newTask = $plant ? ['plant_id' => $plant['id']] : [];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plants - What's Growing On?</title>
    <link rel="icon" type="image/png" href="favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="favicon.svg" />
    <link rel="shortcut icon" href="favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Plants" />
    <link rel="manifest" href="site.webmanifest" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="stylesheet" href="css/bootstrap-overrides.css" />
    <link rel="stylesheet" href="css/plants.css" />
  </head>
  <body>
<?php render_nav('plants.php'); ?>
    <div class="container-fluid">
      <div class="row">
        <aside class="col-md-3 col-xl-2 py-3 areas">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="h5 mb-0">Areas</h2>
            <button <?= opens_form('area') ?> class="btn btn-success btn-sm">Add area</button>
          </div>
          <div class="list-group list-group-flush">
            <a href="plants.php" class="list-group-item list-group-item-action d-flex justify-content-between<?= $view ? '' : ' current' ?>"<?= $view ? '' : ' aria-current="page"' ?>>
              <span>All plants</span><span><?= count($allPlants) ?></span>
            </a>
<?php foreach ($areas as $row): $current = $areaId === (int) $row['id']; ?>
            <a href="<?= h(page_url(['areaId' => $row['id']])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between<?= $current ? ' current' : '' ?>"<?= $current ? ' aria-current="page"' : '' ?>>
              <span class="text-break"><?= h($row['name']) ?></span><span><?= h($row['plant_count']) ?></span>
            </a>
<?php endforeach; ?>
<?php if ($unassigned && $areas): ?>
            <a href="plants.php?areaId=0" class="list-group-item list-group-item-action d-flex justify-content-between<?= $areaId === 0 ? ' current' : '' ?>"<?= $areaId === 0 ? ' aria-current="page"' : '' ?>>
              <span>No area</span><span><?= $unassigned ?></span>
            </a>
<?php endif; ?>
          </div>
        </aside>

        <main class="col-md-9 col-xl-10 p-3 p-md-4">
<?php if ($notice): ?>
          <div class="alert alert-warning" role="alert"><?= h($notice) ?></div>
<?php endif; ?>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h1 class="h2 mb-0 me-auto text-break"><?= h($heading) ?></h1>
<?php if ($plant): ?>
<?php if (!$plantings): ?>
            <button <?= opens_form('planting', planting_form_values($plant['id'])) ?> class="btn btn-success">Mark as planted</button>
<?php endif; ?>
            <button <?= opens_form('plant', $plant) ?> class="btn btn-outline-secondary">Edit plant</button>
            <?php delete_button('plant', $plant['id'], plant_deletion_question($plant), $view); ?>

<?php elseif ($area): ?>
            <button <?= opens_form('area', $area) ?> class="btn btn-outline-secondary">Edit area</button>
            <?php delete_button('area', $area['id'], area_deletion_question($area), $view); ?>

<?php endif; ?>
<?php if ($plantId === null): ?>
            <button <?= opens_form('plant', $newPlant) ?> class="btn btn-success">Add plant</button>
<?php endif; ?>
          </div>

<?php if ($plant): ?>
<?php $plantArea = $plant['location_id'] ? find_row('locations', (int) $plant['location_id']) : null; ?>
          <dl class="row plant-facts">
            <dt class="col-sm-3">Area</dt>
            <dd class="col-sm-9"><?php if ($plantArea): ?><a href="<?= h(page_url(['areaId' => $plantArea['id']])) ?>"><?= h($plantArea['name']) ?></a><?php else: ?>No area<?php endif; ?></dd>
<?php foreach (['Scientific name' => $plant['scientific_name'], 'Cultivar' => $plant['cultivar'], 'Acquired' => show_date($plant['acquired_date'])] as $label => $value): if ($value): ?>
            <dt class="col-sm-3"><?= h($label) ?></dt>
            <dd class="col-sm-9"><?= h($value) ?></dd>
<?php endif; endforeach; ?>
<?php foreach (['Time to harvest' => show_duration($plant['duration_days']), 'When to seed' => show_seed_range($plant)] as $label => $value): if ($value !== ''): ?>
            <dt class="col-sm-3"><?= h($label) ?></dt>
            <dd class="col-sm-9"><?= h($value) ?></dd>
<?php endif; endforeach; ?>
<?php if ($plantings): ?>
            <dt class="col-sm-3">Planted</dt>
            <dd class="col-sm-9">
<?php foreach ($plantings as $planting): ?>
              <div>
                <?= h(show_date($planting['planted_on'])) ?>

                <button <?= opens_form('planting', $planting) ?> class="btn btn-link btn-sm p-0 align-baseline">Change<span class="visually-hidden"> planted date <?= h(show_date($planting['planted_on'])) ?></span></button>
              </div>
<?php endforeach; ?>
              <button <?= opens_form('planting', planting_form_values($plant['id'])) ?> class="btn btn-link btn-sm p-0">Planted again</button>
            </dd>
<?php endif; ?>
<?php foreach (['Height' => 'height', 'Width' => 'spread'] as $label => $column): $sizes = array_filter(array_column($entries, $column), fn ($size) => $size !== null);
    if ($sizes): ?>
            <dt class="col-sm-3"><?= $label ?></dt>
            <dd class="col-sm-9"><?= h(show_size(reset($sizes))) ?></dd>
<?php endif; endforeach; ?>
            <dt class="col-sm-3">Last watered</dt>
            <dd class="col-sm-9"><?= h(show_timestamp($plant['last_watered_at'])) ?></dd>
            <dt class="col-sm-3">Last fertilized</dt>
            <dd class="col-sm-9"><?= h(show_timestamp($plant['last_fertilized_at'])) ?></dd>
<?php if ($plant['notes']): ?>
            <dt class="col-sm-3">Notes</dt>
            <dd class="col-sm-9 text-break"><?= nl2br(h($plant['notes'])) ?></dd>
<?php endif; ?>
          </dl>
<?php elseif ($plantId === null): ?>
<?php if ($area && ($area['light_level'] || $area['notes'])): ?>
          <p class="text-break"><?= h($area['light_level']) ?><?= $area['light_level'] && $area['notes'] ? '<br>' : '' ?><?= nl2br(h($area['notes'])) ?></p>
<?php endif; ?>
<?php if (!$plants): ?>
          <p class="text-secondary">No plants here yet.</p>
<?php else: ?>
          <div class="list-group plant-list">
<?php foreach ($plants as $row): ?>
            <a href="<?= h(page_url(['plantId' => $row['id']])) ?>" class="list-group-item list-group-item-action py-3">
              <div class="d-flex justify-content-between gap-3">
                <strong class="text-break"><?= h($row['name']) ?></strong>
                <small class="text-break text-end"><?= h($row['area_name'] ?? 'No area') ?></small>
              </div>
<?php if ($row['next_task'] !== null): ?>
              <div class="small text-break">Next: <?= h($row['next_task']) ?></div>
<?php endif; ?>
            </a>
<?php endforeach; ?>
          </div>
<?php endif; ?>
<?php endif; ?>

          <div class="d-flex align-items-center justify-content-between mt-4 mb-3">
            <h2 class="h4 mb-0">Tasks</h2>
            <button <?= opens_form('task', $newTask) ?> class="btn btn-success">Add task</button>
          </div>
<?php if (!$openTasks): ?>
          <p class="text-secondary">Nothing to do.</p>
<?php else: ?>
          <ul class="list-group">
<?php foreach ($openTasks as $task): $overdue = $task['due_date'] && $task['due_date'] < $today; ?>
            <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
              <div class="me-auto text-break">
                <strong><?= h($task['title']) ?></strong>
                <div class="small">
<?php if ($task['due_date']): ?>
                  <span class="<?= $overdue ? 'text-danger fw-semibold' : '' ?>"><?= $overdue ? 'Overdue: ' : 'Due ' ?><?= $task['due_date'] === $today ? 'today' : h(show_date($task['due_date'])) ?></span>
<?php else: ?>
                  <span>No due date</span>
<?php endif; ?>
<?php if ($task['plant_name'] !== null && $plantId === null): ?>
                  &middot; <a href="<?= h(page_url(['plantId' => $task['plant_id']])) ?>"><?= h($task['plant_name']) ?></a>
<?php endif; ?>
                </div>
<?php if ($task['schedule'] !== 'once'): ?>
                <div class="small text-secondary"><?= h(show_schedule($task)) ?></div>
<?php endif; ?>
<?php if ($task['description']): ?>
                <div class="small text-secondary"><?= nl2br(h($task['description'])) ?></div>
<?php endif; ?>
              </div>
              <?php edit_task_button($task, $plantRows); ?>

<?php if (can_delete_task($task)): ?>
              <?php delete_button('task', $task['id'], task_deletion_question($task), $view, true); ?>

<?php endif; ?>
<?php if ($task['range_from'] !== null): ?>
              <form method="post" action="<?= h(page_url($view)) ?>" data-confirm="Skip &quot;<?= h($task['title']) ?>&quot;<?= $task['schedule'] === 'yearly' ? ' this year' : '' ?>?">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="skip_task">
                <input type="hidden" name="task_id" value="<?= h($task['id']) ?>">
                <button class="btn btn-outline-secondary btn-sm"><?= $task['schedule'] === 'yearly' ? 'Skip this year' : 'Skip' ?></button>
              </form>
<?php endif; ?>
<?php if (records_planting($task)): ?>
              <button <?= opens_form('planting', planting_form_values($task['plant_id'], $task['id'])) ?> class="btn btn-primary btn-sm">Mark as planted</button>
<?php else: ?>
              <form method="post" action="<?= h(page_url($view)) ?>">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="complete_task">
                <input type="hidden" name="task_id" value="<?= h($task['id']) ?>">
                <button class="btn btn-primary btn-sm">Complete</button>
              </form>
<?php endif; ?>
            </li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
<?php if ($inactiveTasks): ?>
          <details class="mt-3"<?= $plant ? ' open' : '' ?>>
            <summary>Waiting and finished (<?= count($inactiveTasks) ?>)</summary>
            <ul class="list-group mt-2">
<?php foreach ($inactiveTasks as $task): ?>
              <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                <div class="me-auto text-break">
                  <span><?= h($task['title']) ?></span>
                  <div class="small">
                    <?= h(show_inactive($task)) ?>

<?php if ($task['plant_name'] !== null && $plantId === null): ?>
                    &middot; <a href="<?= h(page_url(['plantId' => $task['plant_id']])) ?>"><?= h($task['plant_name']) ?></a>
<?php endif; ?>
                  </div>
                  <div class="small text-secondary"><?= h(show_schedule($task)) ?></div>
                </div>
                <?php edit_task_button($task, $plantRows); ?>

<?php if (can_delete_task($task)): ?>
                <?php delete_button('task', $task['id'], task_deletion_question($task), $view, true); ?>

<?php endif; ?>
              </li>
<?php endforeach; ?>
            </ul>
          </details>
<?php endif; ?>
<?php if ($doneTasks): ?>
          <details class="mt-3">
            <summary>Recently completed (<?= count($doneTasks) ?>)</summary>
            <ul class="list-group mt-2">
<?php foreach ($doneTasks as $task): ?>
              <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                <div class="me-auto text-break">
                  <span><?= h($task['title']) ?></span>
                  <div class="small text-secondary">Completed <?= h(show_timestamp($task['completed_at'])) ?><?= $task['plant_name'] !== null ? ' for ' . h($task['plant_name']) : '' ?></div>
                </div>
<?php if ($task['can_reopen']): ?>
                <form method="post" action="<?= h(page_url($view)) ?>">
                  <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                  <input type="hidden" name="action" value="reopen_task">
                  <input type="hidden" name="task_id" value="<?= h($task['id']) ?>">
                  <button class="btn btn-outline-secondary btn-sm">Reopen</button>
                </form>
<?php endif; ?>
<?php if (can_delete_task($task)): ?>
                <?php delete_button('task', $task['id'], task_deletion_question($task), $view, true); ?>

<?php endif; ?>
              </li>
<?php endforeach; ?>
            </ul>
          </details>
<?php endif; ?>
<?php if ($plant): ?>

          <div class="d-flex align-items-center justify-content-between mt-4 mb-3">
            <h2 class="h4 mb-0">Log</h2>
            <button <?= opens_form('entry', ['measured_at' => $today]) ?> class="btn btn-success">Add entry</button>
          </div>
<?php if (!$entries): ?>
          <p class="text-secondary">No entries yet. Add one to record this plant's size, a picture or a note.</p>
<?php else: ?>
          <ul class="list-group">
<?php foreach ($entries as $entry): $date = show_date($entry['measured_at']); ?>
            <li class="list-group-item d-flex flex-wrap flex-sm-nowrap align-items-start gap-3">
<?php if ($entry['image_path']): $url = picture_url($entry['image_path']); ?>
              <a href="<?= h($url) ?>" target="_blank"><img class="log-picture" src="<?= h($url) ?>" loading="lazy" alt="<?= h("{$plant['name']} on $date") ?>"></a>
<?php endif; ?>
              <div class="me-auto text-break">
                <strong><?= h($date) ?></strong>
<?php $sizes = array_filter(['Height' => $entry['height'], 'Width' => $entry['spread']], fn ($size) => $size !== null);
    if ($sizes): ?>
                <div><?= h(implode(', ', array_map(fn ($label, $size) => "$label " . show_size($size), array_keys($sizes), $sizes))) ?></div>
<?php endif; ?>
<?php if ($entry['notes'] !== null): ?>
                <div class="text-secondary"><?= nl2br(h($entry['notes'])) ?></div>
<?php endif; ?>
              </div>
              <div class="d-flex gap-2">
                <button <?= opens_form('entry', ['height' => size_number($entry['height']), 'spread' => size_number($entry['spread'])] + $entry) ?> class="btn btn-outline-secondary btn-sm">Edit<span class="visually-hidden"> entry from <?= h($date) ?></span></button>
                <form method="post" action="<?= h(page_url($view)) ?>" data-confirm="Delete the entry from <?= h($date) ?>? This can't be undone.">
                  <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                  <input type="hidden" name="action" value="delete_entry">
                  <input type="hidden" name="entry_id" value="<?= h($entry['id']) ?>">
                  <button class="btn btn-outline-danger btn-sm">Delete<span class="visually-hidden"> entry from <?= h($date) ?></span></button>
                </form>
              </div>
            </li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
<?php endif; ?>
        </main>
      </div>
    </div>

<?php
    /**
 * The opening markup shared by the forms. Close it with form_end().
 *
 * @param array<string, int> $view the view to come back to after saving
 * @param string $title the heading, when "Add" or "Edit" and the form's name do not fit
 */
    function form_start(string $form, string $csrf, array $view, string $title = ''): void
    {
        ?>
    <div class="modal fade" id="<?= $form ?>-modal" tabindex="-1" aria-labelledby="<?= $form ?>-title" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post" enctype="multipart/form-data" action="<?= h(page_url($view)) ?>">
          <div class="modal-header">
            <h2 class="modal-title h5" id="<?= $form ?>-title" data-title="<?= h($title) ?>"></h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-danger" role="alert" hidden></div>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="save_<?= $form ?>">
            <input type="hidden" name="id">
<?php
    }

/** A number with a choice of days or weeks, for the task form. $min 0 also means that it may be left blank. */
function length_field(string $name, string $label, int $min): void
{
    ?><label class="form-label" for="task-<?= $name ?>"><?= h($label) ?></label>
              <div class="input-group">
                <input class="form-control" id="task-<?= $name ?>" name="<?= $name ?>" type="number" min="<?= $min ?>" max="<?= MAX_DAYS ?>" inputmode="numeric"<?= $min > 0 ? ' required' : ' value="0"' ?>>
                <select class="form-select" name="<?= $name ?>_unit" aria-label="<?= h($label) ?>, in days or weeks">
<?php foreach (array_keys(LENGTH_UNITS) as $unit): ?>
                  <option><?= $unit ?></option>
<?php endforeach; ?>
                </select>
              </div><?php
}

/** The closing markup shared by the forms. */
function form_end(): void
{
    ?>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-success">Save</button>
          </div>
        </form>
      </div>
    </div>
<?php
}
?>
<?php form_start('area', $csrf, $view); ?>
            <div class="mb-3">
              <label class="form-label" for="area-name">Name</label>
              <input class="form-control" id="area-name" name="name" maxlength="200" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="area-light">Light</label>
              <select class="form-select" id="area-light" name="light_level">
                <option value="">Not set</option>
<?php foreach (LIGHT_LEVELS as $level): ?>
                <option><?= h($level) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label" for="area-notes">Notes</label>
              <textarea class="form-control" id="area-notes" name="notes" rows="3" maxlength="5000"></textarea>
            </div>
<?php form_end(); ?>

<?php form_start('plant', $csrf, $view); ?>
            <div class="mb-3">
              <label class="form-label" for="plant-name">Name</label>
              <input class="form-control" id="plant-name" name="name" maxlength="200" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="plant-area">Area</label>
              <select class="form-select" id="plant-area" name="location_id">
                <option value="">No area</option>
<?php foreach ($areas as $row): ?>
                <option value="<?= h($row['id']) ?>"><?= h($row['name']) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="plant-scientific">Scientific name</label>
              <input class="form-control" id="plant-scientific" name="scientific_name" maxlength="200">
            </div>
            <div class="mb-3">
              <label class="form-label" for="plant-cultivar">Cultivar</label>
              <input class="form-control" id="plant-cultivar" name="cultivar" maxlength="200">
            </div>
            <div class="mb-3">
              <label class="form-label" for="plant-acquired">Date acquired</label>
              <input class="form-control" id="plant-acquired" name="acquired_date" type="date">
            </div>
            <div class="mb-3">
              <label class="form-label" for="plant-duration">Days from seed to harvest</label>
              <input class="form-control" id="plant-duration" name="duration_days" type="number" min="1" max="<?= MAX_DAYS ?>" inputmode="numeric" aria-describedby="plant-duration-help">
              <div class="form-text" id="plant-duration-help">Such as 90. Leave it blank for plants without a harvest.</div>
            </div>
            <fieldset class="mb-3">
              <legend class="fs-6">When to seed</legend>
              <div class="row">
                <div class="col">
                  <label class="form-label" for="plant-seed-from">First day</label>
                  <input class="form-control" id="plant-seed-from" name="seed_from" type="date">
                </div>
                <div class="col">
                  <label class="form-label" for="plant-seed-until">Last day</label>
                  <input class="form-control" id="plant-seed-until" name="seed_until" type="date" aria-describedby="plant-seed-help">
                </div>
              </div>
              <div class="form-text" id="plant-seed-help">Leave the last day blank for a single date. A task to plant it appears on the first day.</div>
              <div class="form-check mt-2">
                <input class="form-check-input" id="plant-seed-yearly" name="seed_yearly" type="checkbox" value="1">
                <label class="form-check-label" for="plant-seed-yearly">Every year</label>
              </div>
            </fieldset>
            <div>
              <label class="form-label" for="plant-notes">Notes</label>
              <textarea class="form-control" id="plant-notes" name="notes" rows="3" maxlength="5000"></textarea>
            </div>
<?php form_end(); ?>

<?php form_start('planting', $csrf, $view, 'When was it planted?'); ?>
            <input type="hidden" name="plant_id">
            <input type="hidden" name="task_id">
            <div>
              <label class="form-label" for="planting-date">Date planted</label>
              <input class="form-control" id="planting-date" name="planted_on" type="date" aria-describedby="planting-help">
              <div class="form-text" id="planting-help">To remove a date that was saved by mistake, clear it and save.</div>
            </div>
<?php form_end(); ?>

<?php form_start('task', $csrf, $view); ?>
            <div class="mb-3">
              <label class="form-label" for="task-title-field">Title</label>
              <input class="form-control" id="task-title-field" name="title" maxlength="200" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="task-plant">Plant</label>
              <select class="form-select" id="task-plant" name="plant_id">
                <option value="">No plant</option>
<?php foreach ($allPlants as $row): ?>
                <option value="<?= h($row['id']) ?>"><?= h($row['name']) ?><?= $row['area_name'] !== null ? ' (' . h($row['area_name']) . ')' : '' ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="task-type">Category</label>
              <select class="form-select" id="task-type" name="task_type" aria-describedby="task-type-help">
<?php foreach (CATEGORIES as $value => $category): ?>
                <option value="<?= h($value) ?>" data-setup="<?= h(json_encode(category_setup($value))) ?>"><?= h($category['label']) ?></option>
<?php endforeach; ?>
              </select>
              <div class="form-text" id="task-type-help">Completing a watering, fertilizing or seeding task updates that date on its plant.</div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="task-schedule">When</label>
              <select class="form-select" id="task-schedule" name="schedule">
<?php foreach (SCHEDULES as $value => $label): ?>
                <option value="<?= h($value) ?>"><?= h($label) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3" data-shown-for="once">
              <label class="form-label" for="task-due">Due date</label>
              <input class="form-control" id="task-due" name="due_date" type="date">
            </div>
            <div class="row mb-3" data-shown-for="yearly">
              <div class="col">
                <label class="form-label" for="task-range-from">First day</label>
                <input class="form-control" id="task-range-from" name="range_from" type="date" required>
              </div>
              <div class="col">
                <label class="form-label" for="task-range-until">Last day</label>
                <input class="form-control" id="task-range-until" name="range_until" type="date">
              </div>
            </div>
            <div class="mb-3" data-shown-for="offsets">
              <label class="form-label" for="task-start-at">Starts at</label>
              <select class="form-select" id="task-start-at" name="start_at">
                <option value="seed">The day it is planted</option>
                <option value="date">A date</option>
              </select>
            </div>
            <div class="mb-3" data-shown-for="interval offsets-date">
              <label class="form-label" for="task-starts-on">Start date</label>
              <input class="form-control" id="task-starts-on" name="starts_on" type="date" required>
            </div>
            <div class="mb-3" data-shown-for="offsets">
              <?php length_field('start_offset', 'First task after', 0); ?>

            </div>
            <div class="mb-3" data-shown-for="offsets interval">
              <?php length_field('interval', 'Repeat every', 1); ?>

            </div>
            <div class="mb-3" data-shown-for="offsets interval">
              <label class="form-label" for="task-interval-from">Count from</label>
              <select class="form-select" id="task-interval-from" name="interval_from">
                <option value="done">When it was last done</option>
                <option value="schedule">A fixed schedule</option>
              </select>
              <div class="form-text">Doing it late moves the next one back, unless the schedule is fixed.</div>
            </div>
            <div class="mb-3" data-shown-for="offsets">
              <label class="form-label" for="task-duration-type">Lasts for</label>
              <select class="form-select" id="task-duration-type" name="duration_type" aria-describedby="task-duration-help">
                <option value="plant">The plant's time to harvest</option>
                <option value="days">A set time</option>
              </select>
              <div class="form-text" id="task-duration-help">A plant with no time to harvest keeps the task going.</div>
            </div>
            <div class="mb-3" data-shown-for="offsets-days">
              <?php length_field('duration', 'Set time', 1); ?>

            </div>
            <div class="mb-3" data-shown-for="offsets">
              <?php length_field('end_offset', 'Stop before the end by', 0); ?>

            </div>
            <div>
              <label class="form-label" for="task-description">Description</label>
              <textarea class="form-control" id="task-description" name="description" rows="3" maxlength="5000"></textarea>
            </div>
<?php form_end(); ?>

<?php if ($plant): ?>
<?php form_start('entry', $csrf, $view); ?>
            <div class="mb-3">
              <label class="form-label" for="entry-date">Date</label>
              <input class="form-control" id="entry-date" name="measured_at" type="date" required>
            </div>
            <div class="row mb-3">
<?php foreach (['height' => 'Height', 'spread' => 'Width'] as $name => $label): ?>
              <div class="col">
                <label class="form-label" for="entry-<?= $name ?>"><?= $label ?> (<?= size_unit() ?>)</label>
                <input class="form-control" id="entry-<?= $name ?>" name="<?= $name ?>" type="number" min="0" step="any" inputmode="decimal">
              </div>
<?php endforeach; ?>
            </div>
            <div class="mb-3">
              <label class="form-label" for="entry-picture">Picture</label>
              <input class="form-control" id="entry-picture" name="picture" type="file" accept="image/jpeg,image/png,image/webp" data-max-bytes="<?= picture_max_bytes() ?>" data-too-large="<?= h(picture_too_large()) ?>" aria-describedby="entry-picture-help">
              <div class="form-text" id="entry-picture-help">JPEG, PNG or WebP. When editing, a new picture replaces the old one.</div>
            </div>
            <div>
              <label class="form-label" for="entry-notes">Notes</label>
              <textarea class="form-control" id="entry-notes" name="notes" rows="3" maxlength="5000"></textarea>
            </div>
<?php form_end(); ?>
<?php endif; ?>

<?php if ($openForm): [$form, $values, $error] = $openForm; ?>
    <button <?= opens_form($form, $values) ?> data-error="<?= h($error) ?>" id="open-on-load" hidden></button>
<?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
    <script src="js/plants.js"></script>
  </body>
</html>
