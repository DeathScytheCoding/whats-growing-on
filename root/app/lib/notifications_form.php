<?php

declare(strict_types=1);

// The notification settings form on settings.php.

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/notifications.php';

/**
 * Save the submitted notification settings, and send a test when asked. On success, goes back to the settings page.
 *
 * @return string the problem to show
 */
function handle_notifications_post(): string
{
    try
    {
        if (!csrf_valid())
        {
            throw new FormError('That form had expired. Please try again.');
        }
        save_notification_settings(posted_notification_settings(notification_settings()));
        $isTest = isset($_POST['test']);
        if ($isTest)
        {
            send_test_message(notification_settings());
        }
    }
    catch (FormError $error)
    {
        return $error->getMessage();
    }
    catch (NtfyError $error)
    {
        return 'Your settings are saved, but the test did not arrive. ' . $error->getMessage();
    }
    header('Location: settings.php?' . ($isTest ? 'tested' : 'notified') . '=1#notifications', true, 303);
    exit;
}

/**
 * The form's values after a problem: what was typed, apart from the token, which is never sent back to a page.
 *
 * @param array<string, mixed> $settings the values the form would have otherwise
 * @return array<string, mixed>
 */
function retyped_notification_settings(array $settings): array
{
    foreach (['server', 'topic', 'app_url', 'send_at'] as $key)
    {
        $settings[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : $settings[$key];
    }
    $settings['daily'] = isset($_POST['daily']) ? 1 : 0;
    return $settings;
}

/**
 * The form itself.
 *
 * @param array<string, mixed> $settings server, topic, token, app_url, daily and send_at
 */
function render_notifications_form(array $settings): void
{
    ?>
      <form method="post" action="settings.php#notifications" class="mb-5">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="save_notifications">
        <div class="form-check mb-3">
          <input class="form-check-input" id="daily" name="daily" type="checkbox" value="1"<?= $settings['daily'] ? ' checked' : '' ?>>
          <label class="form-check-label" for="daily">Send me a list every day that has something to do</label>
        </div>
        <div class="mb-3">
          <label class="form-label" for="send-at">Time</label>
          <input class="form-control" id="send-at" name="send_at" type="time" value="<?= h($settings['send_at']) ?>" required aria-describedby="send-at-help">
          <div class="form-text" id="send-at-help">
            In the app's time zone, <?= h(date_default_timezone_get()) ?>, where it is now <?= h(date('g:i A')) ?>.
            If that is wrong, set <code>TZ</code> on the container.
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="server">Server address</label>
          <input class="form-control" id="server" name="server" type="url" value="<?= h($settings['server']) ?>" maxlength="200" required aria-describedby="server-help">
          <div class="form-text" id="server-help">Your own ntfy server, or <?= h(DEFAULT_NTFY_SERVER) ?>.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="topic">Topic</label>
          <input class="form-control" id="topic" name="topic" value="<?= h($settings['topic']) ?>" maxlength="64" pattern="[\-_A-Za-z0-9]+" autocapitalize="off" autocomplete="off" spellcheck="false" required aria-describedby="topic-help">
          <div class="form-text" id="topic-help">
            Subscribe to the same topic in the ntfy app. On ntfy.sh, anyone who knows the topic can read it, so keep it long and random.
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="token">Access token</label>
          <input class="form-control" id="token" name="token" type="password" maxlength="200" autocomplete="new-password"<?= $settings['token'] !== null ? ' placeholder="Saved"' : '' ?> aria-describedby="token-help">
          <div class="form-text" id="token-help">Only for servers that ask for one. Leave it blank to keep the saved token.</div>
<?php if ($settings['token'] !== null): ?>
          <div class="form-check mt-2">
            <input class="form-check-input" id="remove-token" name="remove_token" type="checkbox" value="1">
            <label class="form-check-label" for="remove-token">Remove the saved token</label>
          </div>
<?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="app-url">Address of this app</label>
          <input class="form-control" id="app-url" name="app_url" type="url" value="<?= h($settings['app_url']) ?>" maxlength="200" aria-describedby="app-url-help">
          <div class="form-text" id="app-url-help">Opens when you tap the message. Leave it blank for no link.</div>
        </div>
        <button class="btn btn-success">Save notifications</button>
        <button class="btn btn-outline-secondary" name="test" value="1">Save and send a test</button>
      </form>
<?php
}
