<?php

declare(strict_types=1);
// Stops other websites from submitting this app's forms.
// Call csrf_token() before any output, because it may set a cookie.

/** The secret that this visitor's forms must send back. */
function csrf_token(): string
{
    static $token = null;
    if ($token === null)
    {
        $token = $_COOKIE['wgo_csrf'] ?? '';
        if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token))
        {
            $token = bin2hex(random_bytes(32));
            setcookie('wgo_csrf', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
        }
    }
    return $token;
}

/** Whether the submitted form sent back the right secret. */
function csrf_valid(): bool
{
    $cookie = $_COOKIE['wgo_csrf'] ?? '';
    $sent = $_POST['csrf'] ?? '';
    return is_string($cookie) && is_string($sent) && $cookie !== '' && hash_equals($cookie, $sent);
}
