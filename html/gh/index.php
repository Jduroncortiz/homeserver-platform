<?php
$pageTitle = 'Greenhouse';
$activeSection = 'greenhouse';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Greenhouse</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/gh/style.css?v=20260530fix11">
  <script src="/gh/libs/chart.umd.min.js"></script>
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell greenhouse-page">
  <?php include __DIR__ . '/header.php'; ?>

  <main>
    <section class="page-intro">
      <h1 data-room-label="greenhouse">Greenhouse</h1>
      <p>Sensor readings, lighting control, and controller configuration.</p>
    </section>

    <section class="quick-access-grid section-standalone">
      <a href="/gh/lights.php">
        <span>Lights</span>
        <strong>Manual control and schedules</strong>
      </a>
      <a href="/gh/sensors.php">
        <span>Sensors</span>
        <strong>Historical graphs and ranges</strong>
      </a>
      <a href="/gh/alarms.php">
        <span>Alarms</span>
        <strong>Limits for both crops</strong>
      </a>
      <a href="/gh/options.php">
        <span>Options</span>
        <strong>Sampling and crop names</strong>
      </a>
    </section>

    <section class="home-grid greenhouse-overview">
      <article class="home-card">
        <div class="card-heading">
          <h2>Current readings</h2>
        </div>
        <div class="metric-grid">
          <div>
            <span id="cropName1">Set 1</span>
            <strong id="temp1">-</strong>
            <small id="hum1">-</small>
            <small id="analog1">- soil</small>
          </div>
          <div>
            <span id="cropName2">Set 2</span>
            <strong id="temp2">-</strong>
            <small id="hum2">-</small>
            <small id="analog2">- soil</small>
          </div>
          <div>
            <span>Lighting</span>
            <strong id="ghLightState">-</strong>
            <small id="ghLightDetail">-</small>
            <small id="sampleRate">-</small>
          </div>
        </div>
      </article>
    </section>
  </main>

  <script src="/gh/js/config.js?v=20260518"></script>
  <script src="/gh/js/controller-health.js?v=20260518"></script>
  <script src="/gh/js/websocket.js?v=20260518"></script>
  <script src="/gh/js/data-fetch.js?v=20260520a"></script>
  <script src="/gh/js/crop-names.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', async () => {
      await loadGreenhouseConfig();
      connectWebSocket();
      fetchDashboardStatus();
      loadCropNames();
      setInterval(fetchDashboardStatus, CONFIG.dashboardFetchInterval);
    });
  </script>
</body>
</html>

