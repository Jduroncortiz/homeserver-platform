<?php
$pageTitle = 'Area';
$activeSection = 'area';
$areaKey = isset($_GET['area']) ? preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $_GET['area'])) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title id="documentTitle">Area</title>
  <link rel="stylesheet" href="/style.css?v=20260531fix21">
  <link rel="stylesheet" href="/ap/style.css?v=20260531fix21">
  <script src="/js/app-shell.js?v=20260531fix21"></script>
</head>
<body class="app-shell" data-current-area="<?= htmlspecialchars($areaKey) ?>">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>
  <main>
    <section class="page-intro">
      <h1 id="areaPageTitle">Area</h1>
      <p id="areaPageSubtitle">Rooms, devices, and controls for this area.</p>
    </section>
    <section class="quick-access-grid section-standalone" id="areaQuickAccess">
      <a href="/ap/climate.php" data-area-tool="apartment">
        <span>Climate</span>
        <strong>Heating, cooling, schedules</strong>
      </a>
      <a href="/ap/heating.php" data-area-tool="apartment">
        <span>Heating</span>
        <strong>ESP32 controller and PID tuning</strong>
      </a>
      <a href="/ap/surveillance.php" data-area-tool="apartment">
        <span>Surveillance</span>
        <strong>Cameras and NVR links</strong>
      </a>
      <a href="/gh/" data-area-tool="greenhouse">
        <span>Greenhouse detail</span>
        <strong>Sensors, lights, schedules</strong>
      </a>
      <a href="/devices/" data-admin-surface>
        <span>Devices</span>
        <strong>Assign rooms and manage devices</strong>
      </a>
    </section>

    <section class="apartment-scada section-standalone" aria-labelledby="apartmentScadaTitle">
      <div class="section-heading scada-heading">
        <div>
          <h2 id="apartmentScadaTitle">Area rooms</h2>
          <p id="apartmentScadaSubtitle" hidden></p>
        </div>
        <a class="scada-manage-link" href="/devices/" data-admin-surface>Manage room assignment</a>
      </div>
      <div id="apartmentScada" class="scada-panel" aria-live="polite"></div>
    </section>
  </main>
  <script src="/js/airco/config.js?v=20260531fix21"></script>
  <script src="/js/airco/websocket.js?v=20260531fix21"></script>
  <script src="/js/scada-live.js?v=20260531fix21"></script>
  <script src="/js/ap/apartment-scada.js?v=20260531fix21"></script>
</body>
</html>
