<?php

declare(strict_types=1);

// First-time setup: asks for the location and units once.

require_once __DIR__ . '/../lib/preferences_form.php';

if (preferences() !== null)
{
    header('Location: settings.php');
    exit;
}
csrf_token();
$error = $_SERVER['REQUEST_METHOD'] === 'POST' ? handle_preferences_post(null, 'index.php') : '';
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
    <main class="container py-5" style="max-width: 640px;">
      <h1>Welcome to What's Growing On?</h1>
      <p>Tell us where your garden is, so the app can show its weather. You can change this later in Settings.</p>
<?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>
<?php render_location_forms('setup.php', true); ?>
    </main>
  </body>
</html>
