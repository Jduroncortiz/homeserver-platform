<?php
$pageTitle = 'Heating';
$activeSection = 'apartment';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Apartment - Heating</title>
  <link rel="stylesheet" href="../style.css?v=20260530fix11">
  <link rel="stylesheet" href="../css/ap/heating.css?v=20260520a">
  <script src="../js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell">
  <?php include 'header.php'; ?>
  <main>
    <section class="page-intro">
      <h1>Heating</h1>
      <p>Supervision and tuning for the future ESP32 heater controller. The ESP32 owns the local PID loop; HomeServer stores the target configuration and shows live status.</p>
    </section>

    <section class="heating-grid">
      <article class="home-card">
        <div class="card-heading">
          <h2>Controller status</h2>
        </div>
        <div class="heater-status-grid">
          <div>
            <span>Controller</span>
            <strong id="heaterControllerState">Loading…</strong>
          </div>
          <div>
            <span>Measured</span>
            <strong id="heaterMeasuredTemp">-</strong>
          </div>
          <div>
            <span>Output</span>
            <strong id="heaterOutputState">-</strong>
          </div>
          <div>
            <span>Last seen</span>
            <strong id="heaterLastSeen">-</strong>
          </div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2>Controller configuration</h2>
        </div>
        <form id="heaterConfigForm" class="heater-config-form">
          <label>
            <span>Enabled</span>
            <select id="heaterEnabled">
              <option value="true">Enabled</option>
              <option value="false">Disabled</option>
            </select>
          </label>
          <label>
            <span>Mode</span>
            <select id="heaterMode">
              <option value="AUTO">Auto</option>
              <option value="MANUAL">Manual</option>
            </select>
          </label>
          <label>
            <span>Setpoint</span>
            <input id="heaterSetpoint" type="number" min="5" max="35" step="0.1">
          </label>
          <label>
            <span>Kp</span>
            <input id="heaterKp" type="number" min="0" step="0.0001">
          </label>
          <label>
            <span>Ki</span>
            <input id="heaterKi" type="number" min="0" step="0.0001">
          </label>
          <label>
            <span>Kd</span>
            <input id="heaterKd" type="number" min="0" step="0.0001">
          </label>
          <label>
            <span>Sample interval (s)</span>
            <input id="heaterSampleInterval" type="number" min="1" max="3600" step="1">
          </label>
          <div class="heater-form-actions">
            <button type="submit">Save and send</button>
            <span id="heaterConfigStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card heater-protocol-card">
        <div class="card-heading">
          <h2>Expected ESP32 protocol</h2>
        </div>
        <p>The future heater controller should publish status messages to the HomeServer websocket using:</p>
        <pre><code>{"target":"HEATER","action":"STATUS","payload":{"enabled":true,"mode":"AUTO","setpoint":20.0,"measuredTemperature":19.6,"outputState":"ON","kp":1.0,"ki":0.0,"kd":0.0,"sampleIntervalSeconds":5}}</code></pre>
        <p>HomeServer sends configuration updates back as <code>HEATER / SET</code> commands with the same tuning fields.</p>
      </article>
    </section>
  </main>

  <script src="../js/ap/heater-control.js?v=20260518"></script>
</body>
</html>

