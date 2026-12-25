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
    <link rel="stylesheet" href="css/weather.css" />
  </head>
  <body>
    <?php require_once __DIR__ . '/../lib/nav.php'; render_nav('weather.php'); ?>
    <div class="forecast-container">
      <h1>7-Day Weather Forecast</h1>
      <div class="forecast-grid">
        <div class="day-card">
          <h2>Monday</h2>
          <p>High: 25°C</p>
          <p>Low: 16°C</p>
          <p>Rain: 10%</p>
        </div>
        <div class="day-card">
          <h2>Tuesday</h2>
          <p>High: 27°C</p>
          <p>Low: 17°C</p>
          <p>Rain: 20%</p>
        </div>
        <div class="day-card">
          <h2>Wednesday</h2>
          <p>High: 26°C</p>
          <p>Low: 18°C</p>
          <p>Rain: 15%</p>
        </div>
        <div class="day-card">
          <h2>Thursday</h2>
          <p>High: 24°C</p>
          <p>Low: 15°C</p>
          <p>Rain: 30%</p>
        </div>
        <div class="day-card">
          <h2>Friday</h2>
          <p>High: 23°C</p>
          <p>Low: 14°C</p>
          <p>Rain: 5%</p>
        </div>
        <div class="day-card">
          <h2>Saturday</h2>
          <p>High: 28°C</p>
          <p>Low: 19°C</p>
          <p>Rain: 25%</p>
        </div>
        <div class="day-card">
          <h2>Sunday</h2>
          <p>High: 29°C</p>
          <p>Low: 20°C</p>
          <p>Rain: 40%</p>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
  </body>
</html>
