<?php
$pageTitle = 'Alarms';
$activeSection = 'greenhouse';
require_once __DIR__ . '/php/db.php';

$alarmCropNames = ['Crop 1', 'Crop 2'];
$cropNameResult = $conn->query('SELECT name1, name2 FROM current_status LIMIT 1');
if ($cropNameResult && ($cropNameRow = $cropNameResult->fetch_assoc())) {
  $alarmCropNames[0] = trim((string) ($cropNameRow['name1'] ?? '')) ?: $alarmCropNames[0];
  $alarmCropNames[1] = trim((string) ($cropNameRow['name2'] ?? '')) ?: $alarmCropNames[1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Greenhouse - Alarms</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/gh/style.css?v=20260530fix11">
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell greenhouse-page">
  <?php include __DIR__ . '/header.php'; ?>
  <main>
    <section class="page-intro">
      <h1><span data-room-label="greenhouse">Greenhouse</span> alarms</h1>
      <p>Configure crop limits and sensor connection monitoring for the greenhouse.</p>
    </section>

    <section class="home-card sensor-health-alarm-card">
      <div class="card-heading">
        <div>
          <h2>Sensor connection alarm</h2>
          <p>Detects when any greenhouse sensor has not produced a value for the configured time.</p>
        </div>
      </div>
      <div class="sensor-health-alarm-controls">
        <label class="alarm-toggle-control">
          <input type="checkbox" id="sensorHealthAlarmEnabled">
          <span>Enable missing-sensor alarm</span>
        </label>
        <label class="sensor-health-timeout-control">
          <span>Trigger after</span>
          <input type="number" id="sensorHealthTimeoutMinutes" min="1" max="1440" step="1" value="5">
          <span>minutes without values</span>
        </label>
        <button type="button" class="button-primary" id="saveSensorHealthAlarm">Save sensor alarm</button>
      </div>
      <small id="sensorHealthAlarmStatus" class="form-status-text"></small>
    </section>

    <section class="alarm-config-grid">
      <article class="home-card alarm-config-card" data-crop="1">
        <div class="card-heading"><h2 id="alarmCrop1Title"><?= htmlspecialchars($alarmCropNames[0]) ?></h2></div>
        <div class="alarm-table" id="alarmCrop1Table"></div>
      </article>
      <article class="home-card alarm-config-card" data-crop="2">
        <div class="card-heading"><h2 id="alarmCrop2Title"><?= htmlspecialchars($alarmCropNames[1]) ?></h2></div>
        <div class="alarm-table" id="alarmCrop2Table"></div>
      </article>
    </section>
  </main>

  <script src="/gh/js/controller-health.js?v=20260518"></script>
  <script src="/gh/js/crop-names.js?v=20260520a"></script>
  <script src="/gh/js/alarms.js?v=20260518"></script>
</body>
</html>
