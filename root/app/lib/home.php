<?php

declare(strict_types=1);

// Data and formatting for the homepage (www/index.php).

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/pictures.php';
require_once __DIR__ . '/size.php';

const HOME_PER_PAGE = 8;       // plants or areas on one page, and where areas become the default
const HOME_SIDEBAR_TASKS = 7;
const HOME_MODAL_TASKS = 5;    // upcoming and completed tasks listed for each plant

/** Active plants, optionally limited to one area. $areaId 0 means plants with no area. */
function home_count_plants(?int $areaId = null): int
{
    [$where, $params] = home_plant_filter($areaId);
    $stmt = db()->prepare("SELECT COUNT(*) FROM plants p WHERE $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * One page of plants with everything their cards and modals show.
 *
 * @return array<int, array<string, mixed>> keyed by plant id
 */
function home_plants(int $page, ?int $areaId = null): array
{
    [$where, $params] = home_plant_filter($areaId);
    $stmt = db()->prepare(
        "SELECT p.*, l.name AS area_name,
                (SELECT height FROM plant_checkins c
                  WHERE c.plant_id = p.id AND c.height IS NOT NULL
                  ORDER BY c.measured_at DESC, c.id DESC LIMIT 1) AS height,
                (SELECT image_path FROM plant_checkins c
                  WHERE c.plant_id = p.id AND c.image_path <> ''
                  ORDER BY c.measured_at DESC, c.id DESC LIMIT 1) AS image_path
           FROM plants p
           LEFT JOIN locations l ON l.id = p.location_id
          WHERE $where
          ORDER BY p.name COLLATE NOCASE, p.id
          LIMIT :limit OFFSET :offset"
    );
    $stmt->execute($params + ['limit' => HOME_PER_PAGE, 'offset' => ($page - 1) * HOME_PER_PAGE]);

    $plants = [];
    foreach ($stmt as $plant)
    {
        $plants[$plant['id']] = $plant + ['upcoming' => [], 'completed' => []];
    }
    if (!$plants)
    {
        return [];
    }

    $marks = implode(',', array_fill(0, count($plants), '?'));
    $lists = [
        'upcoming' => ['pending', 'due_date IS NULL, due_date, priority DESC, id'],
        'completed' => ['completed', 'completed_at DESC, id DESC'],
    ];
    foreach ($lists as $key => [$status, $order])
    {
        $stmt = db()->prepare(
            "SELECT * FROM (
                SELECT t.*, ROW_NUMBER() OVER (PARTITION BY plant_id ORDER BY $order) AS position
                  FROM tasks t
                 WHERE status = ? AND plant_id IN ($marks)
             ) WHERE position <= " . HOME_MODAL_TASKS . ' ORDER BY plant_id, position'
        );
        $stmt->execute([$status, ...array_keys($plants)]);
        foreach ($stmt as $task)
        {
            $plants[$task['plant_id']][$key][] = $task;
        }
    }
    return $plants;
}

/** How many areas hold active plants. Plants with no area count as one more. */
function home_count_areas(): int
{
    return (int) db()->query(
        "SELECT COUNT(DISTINCT COALESCE(location_id, 0)) FROM plants WHERE status = 'active'"
    )->fetchColumn();
}

/**
 * One page of areas that hold active plants, with "No area" (id 0) last.
 *
 * @return list<array<string, mixed>>
 */
function home_areas(int $page): array
{
    $stmt = db()->prepare(
        "SELECT COALESCE(l.id, 0) AS id, l.name, COUNT(*) AS plant_count,
                (SELECT c.image_path FROM plant_checkins c JOIN plants cp ON cp.id = c.plant_id
                  WHERE cp.location_id IS l.id AND cp.status = 'active' AND c.image_path <> ''
                  ORDER BY c.measured_at DESC, c.id DESC LIMIT 1) AS image_path
           FROM plants p
           LEFT JOIN locations l ON l.id = p.location_id
          WHERE p.status = 'active'
          GROUP BY l.id
          ORDER BY l.id IS NULL, l.name COLLATE NOCASE, l.id
          LIMIT :limit OFFSET :offset"
    );
    $stmt->execute(['limit' => HOME_PER_PAGE, 'offset' => ($page - 1) * HOME_PER_PAGE]);
    $areas = $stmt->fetchAll();

    $names = db()->prepare(
        "SELECT name FROM plants WHERE status = 'active' AND COALESCE(location_id, 0) = CAST(? AS INTEGER)
          ORDER BY name COLLATE NOCASE, id LIMIT 4"
    );
    $next = db()->prepare(
        "SELECT t.* FROM tasks t JOIN plants p ON p.id = t.plant_id
          WHERE t.status = 'pending' AND p.status = 'active' AND COALESCE(p.location_id, 0) = CAST(? AS INTEGER)
          ORDER BY t.due_date IS NULL, t.due_date, t.priority DESC, t.id LIMIT 1"
    );
    foreach ($areas as &$area)
    {
        $area['name'] ??= 'No area';
        $names->execute([$area['id']]);
        $area['plant_names'] = $names->fetchAll(PDO::FETCH_COLUMN);
        $next->execute([$area['id']]);
        $area['next_task'] = $next->fetch() ?: null;
    }
    return $areas;
}

/** An area's name, or null when it does not exist. */
function home_area_name(int $areaId): ?string
{
    if ($areaId === 0)
    {
        return 'No area';
    }
    $stmt = db()->prepare('SELECT name FROM locations WHERE id = ?');
    $stmt->execute([$areaId]);
    $name = $stmt->fetchColumn();
    return $name === false ? null : $name;
}

/**
 * Open tasks that are overdue, due in the next 7 days, or in a date range that is open now.
 *
 * @return array{list<array<string, mixed>>, int} the tasks to list, and how many there are in all
 */
function home_week_tasks(): array
{
    $from = "FROM tasks t
             LEFT JOIN plants p ON p.id = t.plant_id
             LEFT JOIN locations l ON l.id = p.location_id
            WHERE t.status = 'pending' AND (t.due_date <= :until OR t.opens_on IS NOT NULL)
              AND (t.plant_id IS NULL OR p.status = 'active')";
    $until = ['until' => date('Y-m-d', strtotime('+6 days'))];

    $count = db()->prepare("SELECT COUNT(*) $from");
    $count->execute($until);

    $stmt = db()->prepare(
        "SELECT t.*, p.name AS plant_name, l.name AS area_name $from
          ORDER BY t.due_date, t.priority DESC, t.id LIMIT :limit"
    );
    $stmt->execute($until + ['limit' => HOME_SIDEBAR_TASKS]);
    return [$stmt->fetchAll(), (int) $count->fetchColumn()];
}

/**
 * The WHERE condition for active plants in an area, and its values.
 *
 * @return array{string, array<string, int>}
 */
function home_plant_filter(?int $areaId): array
{
    $where = "p.status = 'active'";
    if ($areaId === null)
    {
        return [$where, []];
    }
    return ["$where AND COALESCE(p.location_id, 0) = CAST(:area AS INTEGER)", ['area' => $areaId]];
}

/** "Today", "Yesterday", "Tomorrow" or a date such as "Mar 14, 2026". */
function home_day(DateTimeImmutable $day): string
{
    return match ($day->format('Y-m-d'))
    {
        date('Y-m-d') => 'Today',
        date('Y-m-d', strtotime('-1 day')) => 'Yesterday',
        date('Y-m-d', strtotime('+1 day')) => 'Tomorrow',
        default => $day->format('M j, Y'),
    };
}

/** When something happened. Stored times are UTC and are shown in the container's time zone. */
function home_past(?string $utc, string $never = 'Never'): string
{
    if ($utc === null || $utc === '')
    {
        return $never;
    }
    try
    {
        // A date without a time has no time zone to convert from.
        if (strlen($utc) === 10)
        {
            return home_day(new DateTimeImmutable($utc));
        }
        $time = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return home_day($time->setTimezone(new DateTimeZone(date_default_timezone_get())));
    }
    catch (Exception)
    {
        return $utc;
    }
}

/**
 * Whether a task's due date has passed.
 *
 * @param array<string, mixed> $task
 */
function home_overdue(array $task): bool
{
    return $task['due_date'] !== null && $task['due_date'] !== '' && $task['due_date'] < date('Y-m-d');
}

/**
 * When a task is due, in words, or "No date".
 *
 * @param array<string, mixed> $task
 */
function home_due(array $task): string
{
    return home_past($task['due_date'], 'No date');
}

/**
 * Link to a homepage view, leaving out the parts that are not set.
 *
 * @param array<string, int|string|null> $query
 */
function home_url(array $query): string
{
    $query = array_filter($query, fn ($value) => $value !== null);
    return 'index.php' . ($query ? '?' . http_build_query($query) : '');
}

// Pieces of HTML that the homepage uses more than once.

/** A card's picture, or a placeholder when there is none. */
function home_picture(?string $file, string $name): void
{
    if ($file !== null && $file !== '')
    {
        ?><img src="<?= h(picture_url($file)) ?>" class="card-img-top card_img" alt="<?= h($name) ?>"><?php
    }
    else
    {
        ?><div class="card-img-top no-picture">No picture yet</div><?php
    }
}

/**
 * Contents of a <dl>: the next task and when it is due.
 *
 * @param array<string, mixed>|null $task
 */
function home_next_task(?array $task): void
{
    ?><dt>Next task</dt><dd><?php
    if ($task === null)
    {
        echo 'None';
    }
    else
    {
        ?><?= h($task['title']) ?> <span class="<?= home_overdue($task) ? 'text-danger' : 'text-body-secondary' ?>">(<?= h(home_due($task)) ?>)</span><?php
    }
    ?></dd><?php
}

/**
 * A plant's height, next task and care dates, and its area if asked for.
 *
 * @param array<string, mixed> $plant
 */
function home_plant_facts(array $plant, bool $withArea = false): void
{
    ?><dl class="plant-facts">
      <dt>Height</dt><dd><?= h(show_size($plant['height'])) ?></dd>
      <?php home_next_task($plant['upcoming'][0] ?? null); ?>

      <dt>Watered</dt><dd><?= h(home_past($plant['last_watered_at'])) ?></dd>
      <dt>Fertilized</dt><dd><?= h(home_past($plant['last_fertilized_at'])) ?></dd>
<?php if ($withArea): ?>
      <dt>Area</dt><dd><?= h($plant['area_name'] ?? 'No area') ?></dd>
<?php endif; ?>
    </dl><?php
}

/**
 * A list of tasks with their dates, or $empty when there are none.
 *
 * @param list<array<string, mixed>> $tasks
 */
function home_task_list(array $tasks, string $empty): void
{
    if (!$tasks)
    {
        ?><p class="text-body-secondary mb-0"><?= h($empty) ?></p><?php
        return;
    }
    ?><ul class="list-group">
<?php foreach ($tasks as $task): $done = $task['status'] === 'completed'; ?>
      <li class="list-group-item d-flex justify-content-between">
        <span class="text-break"><?= h($task['title']) ?></span>
        <small class="ms-3 text-nowrap<?= !$done && home_overdue($task) ? ' text-danger' : '' ?>"><?= h($done ? home_past($task['completed_at'], 'Done') : home_due($task)) ?></small>
      </li>
<?php endforeach; ?>
    </ul><?php
}
