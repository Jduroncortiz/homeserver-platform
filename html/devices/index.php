<?php
$pageTitle = 'Devices';
$activeSection = 'devices';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Devices</title>
  <link rel="stylesheet" href="/style.css?v=20260531fix26">
  <link rel="stylesheet" href="/devices/style.css?v=20260531fix26">
  <script src="/js/app-shell.js?v=20260531fix26"></script>
</head>
<body class="app-shell">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>
  <main>
    <section class="page-intro devices-page-intro">
      <div>
        <h1>Devices</h1>
        <p>Manage detected remote devices, room assignments, names, addresses, and connection health.</p>
      </div>
      <a class="button-link devices-firmware-link" href="/firmware/">Firmware workspace</a>
    </section>
    <section class="device-overview-grid">
      <article class="home-card network-discovery-card">
        <div class="card-heading">
          <h2>Network discovery</h2>
        </div>
        <p class="page-note">Scan the local private /24 network and list reachable devices with their IPs, names, and status.</p>
        <div class="discovery-controls">
          <label>
            <span>Network</span>
            <input id="deviceDiscoveryCidr" type="text" inputmode="numeric" autocomplete="off" placeholder="192.168.0.0/24">
          </label>
          <button id="deviceDiscoveryRun" type="button">Detect devices</button>
        </div>
        <div id="deviceDiscoveryStatus" class="discovery-status" role="status"></div>
        <div id="deviceDiscoveryResults" class="discovery-results"></div>
      </article>
      <article class="home-card">
        <div class="card-heading">
          <h2>Active alarms</h2>
        </div>
        <div id="activeAlarmList" class="alarm-list">
          <p>Loading alarms…</p>
        </div>
      </article>
      <article class="home-card">
        <div class="card-heading">
          <h2>Recent alarm history</h2>
        </div>
        <div id="alarmHistoryList" class="alarm-history-list">
          <p>Loading history…</p>
        </div>
      </article>
      <article class="home-card tado-device-card">
        <div class="card-heading">
          <h2>Tado climate</h2>
          <span id="tadoStatusPill" class="device-connection-pill is-offline">Checking</span>
        </div>
        <p id="tadoStatusMessage" class="page-note">Checking Tado credentials and live climate data...</p>
        <div class="tado-diagnostics-panel">
          <div class="tado-diagnostics-heading">
            <strong>Verification</strong>
            <button id="tadoRefreshNow" type="button">Check Tado now</button>
          </div>
          <div id="tadoDiagnostics" class="tado-diagnostics-grid" aria-live="polite">
            <div><span>Source</span><strong>Checking...</strong></div>
          </div>
          <details id="tadoRawResponse" class="tado-raw-response">
            <summary>Raw Tado API response</summary>
            <pre id="tadoRawResponseBody">No live check yet.</pre>
          </details>
          <small id="tadoDiagnosticsHint">This shows whether Tado API calls succeed, which home/zone is selected, and what response the API returned.</small>
        </div>
        <div id="tadoLoginPanel" class="tado-login-panel" hidden>
          <p>Renew the Tado credentials from this page. Open the login link, approve access, then leave this page open until it confirms the new token.</p>
          <a id="tadoLoginLink" class="button-link" href="#" target="_blank" rel="noopener">Open Tado login</a>
          <button id="tadoStartLogin" type="button">Renew credentials</button>
          <small id="tadoLoginHint"></small>
        </div>
      </article>
    </section>
    <section class="dashboard">
      <div class="status-car">
        <h3>Registered devices</h3>
        <p class="page-note">Devices register automatically when they first contact the server. Use this page to assign rooms and keep their names and IPs accurate.</p>
      </div>
    </section>
    <section class="devices-mobile-firmware-section">
      <a class="button-link devices-firmware-link-mobile" href="/firmware/">Firmware workspace</a>
    </section>
  </main>
  <script src="/js/airco/config.js?v=20260531fix26"></script>
  <script src="/js/airco/websocket.js?v=20260531fix26"></script>
  <script src="/js/ap/populate_devices_table.js?v=20260531fix26"></script>
  <script src="/devices/discovery.js?v=20260531fix26"></script>
  <script src="/devices/alarms.js?v=20260531fix26"></script>
  <script src="/devices/tado.js?v=20260531fix26"></script>
</body>
</html>

