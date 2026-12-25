<?php
require_once __DIR__ . '/../lib/home.php';

$plantTotal = home_count_plants();

$area = filter_input(INPUT_GET, 'area', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$area = is_int($area) ? $area : null;
$areaName = $area === null ? null : home_area_name($area);
if ($areaName === null) {
    $area = null;
}

// Plants by default, areas once there are too many plants for one page.
$view = $_GET['view'] ?? null;
if ($area !== null) {
    $view = 'plants';
} elseif ($view !== 'plants' && $view !== 'areas') {
    $view = $plantTotal > HOME_PER_PAGE ? 'areas' : 'plants';
}

$total = $view === 'areas' ? home_count_areas() : home_count_plants($area);
$pages = max(1, (int) ceil($total / HOME_PER_PAGE));
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = min($pages, max(1, (int) $page));

$areas = $view === 'areas' ? home_areas($page) : [];
$plants = $view === 'plants' ? home_plants($page, $area) : [];
[$weekTasks, $weekTotal] = home_week_tasks();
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
    <link rel="stylesheet" href="css/home.css" />
  </head>
  <body>
    <?php require_once __DIR__ . '/../lib/nav.php'; render_nav('index.php'); ?>
    <div class="container-fluid p-0">
      <div class="row gx-0">
        <div class="col-2 mx-w-100">
          <div class="d-flex flex-column align-items-center text-center border-bottom">
            <h3 class="d-flex align-items-center flex-shrink-0 p-3 link-dark text-decoration-none">Weather Today</h3>
            <p class="d-flex m-0">Indianapolis, IN</p>
            <p class="d-flex pt-1 m-0">70°</p>
            <p class="d-flex">55% Chance of Rain</p>
          </div>
          <div class="d-flex flex-column align-items-stretch flex-shrink-0 bg-white mx-w-100" style="width: 100%; margin-bottom: 24px;">
            <h2 class="fs-5 fw-semibold p-3 mb-0 border-bottom">To-Do This Week</h2>
<?php if (!$weekTasks): ?>
            <p class="p-3 mb-0 text-body-secondary">Nothing due this week.</p>
<?php else: ?>
            <div class="list-group list-group-flush border-bottom">
<?php foreach ($weekTasks as $task): ?>
              <button type="button" class="list-group-item list-group-item-action py-3 lh-tight" data-bs-toggle="modal" data-bs-target="#task-<?= h($task['id']) ?>">
                <span class="d-flex w-100 align-items-center justify-content-between">
                  <strong class="mb-1 text-break"><?= h($task['title']) ?></strong>
                  <small class="ms-2 text-nowrap<?= home_overdue($task) ? ' text-danger' : '' ?>"><?= h(home_due($task)) ?></small>
                </span>
                <span class="d-block small"><?= h($task['plant_name'] ?? 'General task') ?></span>
              </button>
<?php endforeach; ?>
            </div>
<?php if ($weekTotal > count($weekTasks)): ?>
            <a class="p-3 small" href="plants.php"><?= $weekTotal - count($weekTasks) ?> more due this week</a>
<?php endif; ?>
<?php endif; ?>
          </div>
        </div>
        <div class="col-auto d-flex">
          <div class="vr" style="height: 100%;"></div>
        </div>
        <div class="col ms-auto p-0">
          <div class="d-flex flex-wrap align-items-center gap-3 px-4 pt-4">
            <h1 class="mb-0 me-auto text-break"><?= h($areaName ?? ($view === 'areas' ? 'Areas' : 'Plants')) ?></h1>
<?php if ($plantTotal > 0): ?>
            <div class="btn-group" role="group" aria-label="Show plants or areas">
<?php foreach (['plants' => 'Plants', 'areas' => 'Areas'] as $key => $label): $on = $view === $key && $area === null; ?>
              <a class="btn btn-outline-success<?= $on ? ' active' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(home_url(['view' => $key])) ?>"><?= $label ?></a>
<?php endforeach; ?>
            </div>
<?php endif; ?>
            <a class="btn btn-success" href="plants.php?plantId=new">Add plant</a>
          </div>
          <div class="px-4 py-4">
<?php if ($total === 0): ?>
            <div class="text-center text-body-secondary py-5">
              <p class="fs-5 mb-1"><?= $area === null ? 'No plants yet' : 'No plants in this area' ?></p>
              <p class="mb-0">Add a plant and it will show up here.</p>
            </div>
<?php endif; ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4">
<?php foreach ($areas as $item): $more = $item['plant_count'] - count($item['plant_names']); ?>
              <div class="col">
                <div class="card h-100">
                  <?php home_picture($item['image_path'], $item['name']); ?>
                  <div class="card-body d-flex flex-column">
                    <h2 class="card-title h5 text-break"><?= h($item['name']) ?></h2>
                    <p class="card-text mb-2"><?= h($item['plant_count']) ?> <?= $item['plant_count'] === 1 ? 'plant' : 'plants' ?></p>
                    <p class="card-text small text-body-secondary text-break"><?= h(implode(', ', $item['plant_names'])) ?><?= $more > 0 ? " and $more more" : '' ?></p>
                    <dl class="plant-facts"><?php home_next_task($item['next_task']); ?></dl>
                    <a class="btn btn-outline-success mt-auto" href="<?= h(home_url(['area' => $item['id']])) ?>">View<span class="visually-hidden"> <?= h($item['name']) ?></span></a>
                  </div>
                </div>
              </div>
<?php endforeach; ?>
<?php foreach ($plants as $plant): ?>
              <div class="col">
                <div class="card h-100">
                  <?php home_picture($plant['image_path'], $plant['name']); ?>
                  <div class="card-body d-flex flex-column">
                    <h2 class="card-title h5 text-break"><?= h($plant['name']) ?></h2>
                    <?php home_plant_facts($plant); ?>
                    <button type="button" class="btn btn-outline-success mt-auto" data-bs-toggle="modal" data-bs-target="#plant-<?= h($plant['id']) ?>">View<span class="visually-hidden"> <?= h($plant['name']) ?></span></button>
                  </div>
                </div>
              </div>
<?php endforeach; ?>
            </div>
<?php if ($pages > 1): $query = ['view' => $area === null ? $view : null, 'area' => $area]; ?>
            <nav class="mt-4" aria-label="Pages">
              <ul class="pagination justify-content-center flex-wrap mb-0">
<?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link"<?= $i === $page ? ' aria-current="page"' : '' ?> href="<?= h(home_url($query + ['page' => $i])) ?>"><?= $i ?></a></li>
<?php endfor; ?>
              </ul>
            </nav>
<?php endif; ?>
          </div>
        </div>
      </div>
    </div>
<?php foreach ($plants as $plant): ?>
    <div class="modal fade" id="plant-<?= h($plant['id']) ?>" tabindex="-1" aria-labelledby="plant-<?= h($plant['id']) ?>-title" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5 text-break" id="plant-<?= h($plant['id']) ?>-title"><?= h($plant['name']) ?></h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-4">
              <div class="col-md-5"><?php home_picture($plant['image_path'], $plant['name']); ?></div>
              <div class="col-md-7">
                <?php home_plant_facts($plant, true); ?>
              </div>
            </div>
            <h3 class="fs-6 mt-4">Upcoming tasks</h3>
            <?php home_task_list($plant['upcoming'], 'No upcoming tasks.'); ?>
            <h3 class="fs-6 mt-4">Last completed tasks</h3>
            <?php home_task_list($plant['completed'], 'No completed tasks yet.'); ?>
          </div>
          <div class="modal-footer">
            <a class="btn btn-success" href="plants.php?plantId=<?= h($plant['id']) ?>">Open plant page</a>
          </div>
        </div>
      </div>
    </div>
<?php endforeach; ?>
<?php foreach ($weekTasks as $task): ?>
    <div class="modal fade" id="task-<?= h($task['id']) ?>" tabindex="-1" aria-labelledby="task-<?= h($task['id']) ?>-title" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5 text-break" id="task-<?= h($task['id']) ?>-title"><?= h($task['title']) ?></h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <dl class="plant-facts">
              <dt>Due</dt><dd<?= home_overdue($task) ? ' class="text-danger"' : '' ?>><?= h(home_due($task)) ?></dd>
<?php if ($task['plant_name'] !== null): ?>
              <dt>Plant</dt><dd><?= h($task['plant_name']) ?></dd>
<?php endif; ?>
<?php if ($task['area_name'] !== null): ?>
              <dt>Area</dt><dd><?= h($task['area_name']) ?></dd>
<?php endif; ?>
            </dl>
<?php if (($task['description'] ?? '') !== ''): ?>
            <p class="mb-0 text-break"><?= nl2br(h($task['description'])) ?></p>
<?php endif; ?>
          </div>
          <div class="modal-footer">
            <a class="btn btn-success" href="plants.php?taskId=<?= h($task['id']) ?>">Open task</a>
          </div>
        </div>
      </div>
    </div>
<?php endforeach; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
  </body>
</html>
