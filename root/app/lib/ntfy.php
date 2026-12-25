<?php

declare(strict_types=1);

// Sends messages to an ntfy server (https://docs.ntfy.sh/publish/). Nothing is sent anywhere but the chosen server.

const NTFY_CONNECT_SECONDS = 5;
const NTFY_TIMEOUT_SECONDS = 15;
const NTFY_REASON_LENGTH = 200; // the most of a server's own explanation to show
const HTTP_OK = 200;
// What an ntfy server's refusal means for the settings.
const NTFY_REFUSALS = [
    401 => 'The server did not accept the access token.',
    403 => 'The server does not allow sending to this topic. It may need an access token, or a different one.',
    404 => 'There is no ntfy server at this address.',
    429 => 'The server says that too many messages were sent. Please wait before trying again.',
];

/** A message that could not be sent, worded for the user. */
class NtfyError extends Exception
{
}

/**
 * Send one message.
 *
 * @param array<string, mixed> $settings server, topic, token and app_url
 * @throws NtfyError when the server cannot be reached or does not accept it
 */
function send_ntfy(array $settings, string $title, string $message): void
{
    $body = ['topic' => $settings['topic'], 'title' => $title, 'message' => $message, 'tags' => ['seedling']];
    if ($settings['app_url'] !== null)
    {
        $body['click'] = $settings['app_url'];
    }
    $headers = ['Content-Type: application/json'];
    if ($settings['token'] !== null)
    {
        $headers[] = 'Authorization: Bearer ' . $settings['token'];
    }
    // Redirects are not followed, so that the message and token never reach another server.
    $curl = curl_init($settings['server']);
    curl_setopt_array($curl, [
        CURLOPT_POSTFIELDS => json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => NTFY_CONNECT_SECONDS,
        CURLOPT_TIMEOUT => NTFY_TIMEOUT_SECONDS,
    ]);
    $answer = curl_exec($curl);
    if (!is_string($answer))
    {
        throw new NtfyError('The server could not be reached: ' . curl_error($curl) . '.');
    }
    check_ntfy_answer(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $answer);
}

/**
 * Make sure that an answer came from ntfy and says that it accepted the message.
 *
 * @throws NtfyError when it does not
 */
function check_ntfy_answer(int $status, string $answer): void
{
    $data = json_decode($answer, true);
    $data = is_array($data) ? $data : [];
    if ($status === HTTP_OK && isset($data['id']))
    {
        return;
    }
    if ($status === HTTP_OK)
    {
        throw new NtfyError('Something answered at this address, but it is not an ntfy server.');
    }
    $reason = NTFY_REFUSALS[$status] ?? "The server answered with an error (HTTP $status).";
    if (is_string($data['error'] ?? null))
    {
        $reason .= ' It said: ' . mb_strimwidth($data['error'], 0, NTFY_REASON_LENGTH, '...', 'UTF-8');
    }
    throw new NtfyError($reason);
}
