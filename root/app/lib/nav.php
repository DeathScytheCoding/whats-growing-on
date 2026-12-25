<?php

declare(strict_types=1);

// The navigation bar. Pass the current page's file name, e.g. render_nav('plants.php').

/** Print the navigation bar with the current page marked. */
function render_nav(string $current): void
{
    $link = function (string $file, string $label) use ($current): void
    {
        $active = $file === $current;
        ?>
            <li class="nav-item">
              <a class="nav-link<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?> href="<?= $file ?>"><?= $label ?></a>
            </li>
<?php
    };
    ?>
    <nav class="navbar navbar-expand-lg bg-body-tertiary" data-bs-theme="dark">
      <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
          <img src="imgs/logo-with-copyright.png" alt="Logo" width="28" height="28" class="d-inline-block align-text-top">
          What's Growing On?
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
<?php
    $link('index.php', 'Home');
    $link('weather.php', 'Weather');
    $link('calendar.php', 'Calendar');
    $link('plants.php', 'Plants');
    ?>
          </ul>
          <ul class="navbar-nav mr-0 mb-2 mb-lg-0">
<?php $link('settings.php', 'Settings'); ?>
          </ul>
        </div>
      </div>
    </nav>
<?php
}
