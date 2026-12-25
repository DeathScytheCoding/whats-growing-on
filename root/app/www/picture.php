<?php

declare(strict_types=1);
// Sends one saved plant picture to the browser.
require_once __DIR__ . '/../lib/pictures.php';

$name = $_GET['file'] ?? null;
$path = picture_file(is_string($name) ? $name : null);
if ($path === null)
{
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
// A saved picture never changes: a new one gets a new name.
header('Cache-Control: private, max-age=31536000, immutable');
readfile($path);
