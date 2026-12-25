<?php

declare(strict_types=1);

// Sends today's list when it is time. The daily-list service runs this every minute, and its output is logged.

require_once __DIR__ . '/../lib/daily_list.php';

$result = send_daily_list();
if ($result !== null)
{
    echo "[daily-list] $result\n";
}
