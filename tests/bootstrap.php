<?php

declare(strict_types=1);

// Points the app at an empty database in memory before any of its code loads.

const DB_PATH = ':memory:';

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../root/app/lib/preferences.php';
require_once __DIR__ . '/../root/app/lib/home.php';
require_once __DIR__ . '/../root/app/lib/notifications.php';
require_once __DIR__ . '/../root/app/lib/plantings.php';
require_once __DIR__ . '/../root/app/lib/size.php';
require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/FakeNtfy.php';
