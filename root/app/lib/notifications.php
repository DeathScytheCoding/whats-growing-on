<?php

declare(strict_types=1);

// The notification settings: where the daily list goes, and when.

require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/ntfy.php';
require_once __DIR__ . '/schedule.php';

const DEFAULT_NTFY_SERVER = 'https://ntfy.sh';
const DEFAULT_SEND_AT = '08:00';
const TOPIC_RANDOM_BYTES = 12; // long enough that nobody can guess the topic

/**
 * The saved notification settings, or null when they were never set up.
 *
 * @return array<string, mixed>|null a row of the notifications table
 */
function notification_settings(): ?array
{
    return find_row('notifications', 1);
}

/**
 * What the settings form starts with before it was ever saved.
 *
 * @param string $appUrl the address that the app is open at now
 * @return array<string, int|string|null>
 */
function new_notification_settings(string $appUrl): array
{
    return [
        'server' => DEFAULT_NTFY_SERVER,
        'topic' => 'garden-' . bin2hex(random_bytes(TOPIC_RANDOM_BYTES)),
        'token' => null,
        'app_url' => $appUrl,
        'daily' => 1,
        'send_at' => DEFAULT_SEND_AT,
    ];
}

/**
 * An http or https address from the submitted form without a slash at its end, or null when left blank.
 *
 * @throws FormError when it is not such an address
 */
function posted_address(string $key, string $label): ?string
{
    $typed = posted($key);
    if ($typed === null)
    {
        return null;
    }
    $parts = filter_var($typed, FILTER_VALIDATE_URL) === false ? [] : parse_url($typed);
    if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || array_intersect_key($parts, ['user' => 1, 'pass' => 1, 'query' => 1, 'fragment' => 1]))
    {
        throw new FormError("$label must start with http:// or https://, such as " . DEFAULT_NTFY_SERVER . '.');
    }
    return rtrim($typed, '/');
}

/**
 * The notification settings from the submitted form, by column name.
 *
 * @param array<string, mixed>|null $saved the settings that were saved before
 * @return array<string, int|string|null>
 * @throws FormError when a value is not valid
 */
function posted_notification_settings(?array $saved): array
{
    $server = posted_address('server', 'The server address')
        ?? throw new FormError('Please enter the address of an ntfy server.');
    if (parse_url($server, PHP_URL_PATH))
    {
        throw new FormError('Please enter the server address on its own. The topic goes in the next field.');
    }
    $topic = posted('topic') ?? '';
    if (!preg_match('/^[-_A-Za-z0-9]{1,64}$/D', $topic))
    {
        throw new FormError('The topic can have up to 64 letters, numbers, dashes and underscores, and no spaces.');
    }
    $sendAt = posted('send_at') ?? '';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $sendAt))
    {
        throw new FormError('Please enter the time to send the list.');
    }
    return [
        'server' => $server,
        'topic' => $topic,
        'token' => posted_token($saved, $server),
        'app_url' => posted_address('app_url', 'The address of this app'),
        'daily' => posted('daily') === null ? 0 : 1,
        'send_at' => $sendAt,
    ];
}

/**
 * The access token to save. A blank field keeps the saved one, but only for the server that it was entered for.
 *
 * @param array<string, mixed>|null $saved the settings that were saved before
 * @throws FormError when it has characters that no token has
 */
function posted_token(?array $saved, string $server): ?string
{
    $typed = posted('token');
    if ($typed !== null && !preg_match('/^[\x21-\x7E]+$/D', $typed))
    {
        throw new FormError('The access token can\'t contain spaces or special characters.');
    }
    if ($typed !== null || posted('remove_token') !== null)
    {
        return $typed;
    }
    return ($saved['server'] ?? null) === $server ? $saved['token'] : null;
}

/**
 * Save the notification settings. A new time that has already passed today counts from tomorrow.
 *
 * @param array<string, int|string|null> $values the result of posted_notification_settings()
 */
function save_notification_settings(array $values): void
{
    $saved = notification_settings();
    $isSameTime = $saved !== null && $saved['daily'] === $values['daily'] && $saved['send_at'] === $values['send_at'];
    $values['starts_on'] = $isSameTime
        ? $saved['starts_on']
        : days_after(date('Y-m-d'), $values['send_at'] <= date('H:i') ? 1 : 0);
    // The new settings may have fixed what went wrong, so the next try does not have to wait.
    $values['failed_at'] = null;
    save_row('notifications', $saved === null ? 0 : 1, $values);
}

/**
 * Send a message to try the saved settings.
 *
 * @param array<string, mixed> $settings a row of the notifications table
 * @throws NtfyError when it could not be sent
 */
function send_test_message(array $settings): void
{
    send_ntfy($settings, 'What\'s Growing On?', 'This is a test. Your daily garden list will arrive like this.');
}

/** The address that this app is open at now, to suggest in the settings. */
function current_app_url(): string
{
    $isSecure = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $folder = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    return ($isSecure ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $folder;
}
