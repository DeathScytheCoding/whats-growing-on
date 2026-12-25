<?php

declare(strict_types=1);

// The settings page: changes the saved location, units and notifications.

require_once __DIR__ . '/../lib/notifications_form.php';
require_once __DIR__ . '/../lib/preferences_form.php';
require_once __DIR__ . '/../lib/nav.php';

require_setup();
csrf_token();
$prefs = preferences();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$isNotifications = $isPost && ($_POST['action'] ?? '') === 'save_notifications';
$notificationError = $isNotifications ? handle_notifications_post() : '';
$error = $isPost && !$isNotifications ? handle_preferences_post($prefs, 'settings.php?saved=1') : '';
$notifications = notification_settings() ?? new_notification_settings(current_app_url());
if ($notificationError !== '')
{
    $notifications = retyped_notification_settings($notifications);
}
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
  </head>
  <body>
<?php render_nav('settings.php'); ?>
    <main class="container py-4" style="max-width: 640px;">
      <h1 class="mb-4">Settings</h1>
<?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
<?php elseif (isset($_GET['saved'])): ?>
      <div class="alert alert-success">Settings saved.</div>
<?php endif; ?>
      <h2 class="fs-4">Units</h2>
      <form method="post" action="settings.php" class="mb-5">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<?php render_units($prefs['units']); ?>
        <button class="btn btn-success mt-2">Save units</button>
      </form>
      <h2 class="fs-4">Garden location</h2>
      <p>Now set to <strong><?= h($prefs['location_name']) ?></strong>. Search to change it.</p>
<?php render_location_forms('settings.php', false); ?>
      <h2 class="fs-4" id="notifications">Notifications</h2>
      <p>Get one message a day with what needs doing, through <a href="https://ntfy.sh">ntfy</a>, a free app for phones and computers.</p>
<?php if ($notificationError !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= h($notificationError) ?></div>
<?php elseif (isset($_GET['tested'])): ?>
      <div class="alert alert-success">Settings saved, and the server accepted the test message.</div>
<?php elseif (isset($_GET['notified'])): ?>
      <div class="alert alert-success">Notifications saved.</div>
<?php endif; ?>
<?php render_notifications_form($notifications); ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
  </body>
</html>
