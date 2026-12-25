<?php

declare(strict_types=1);

// Stands in for an ntfy server while the tests run: saves each request, and gives the answer the test chose.

$folder = (string) getenv('FAKE_NTFY_FOLDER');
$request = [
    'path' => $_SERVER['REQUEST_URI'],
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'body' => json_decode((string) file_get_contents('php://input'), true),
];
file_put_contents("$folder/requests", json_encode($request) . "\n", FILE_APPEND);
[$status, $body] = json_decode((string) file_get_contents("$folder/answer"), true);
http_response_code($status);
if ($status === 302)
{
    header('Location: /elsewhere');
}
echo $body;
