<?php
$pageTitle = 'Overview';
$activeSection = 'home';
require_once __DIR__ . '/partials/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HomeServer</title>
  <link rel="icon" href="/favicon_new.ico" type="image/x-icon">
  <link rel="apple-touch-icon" href="/icon-192.png">
  <link rel="manifest" href="/site.webmanifest?v=2">
  <link rel="stylesheet" href="/style.css?v=20260531fix26">
  <script src="/js/app-shell.js?v=20260531fix26"></script>
</head>
<body class="app-shell home-page">
  <?php include __DIR__ . '/partials/app-header.php'; ?>

  <main>
    <section class="home-overview">
      <div class="home-health-mark">
        <?= app_icon('home') ?>
      </div>

      <div class="home-health-main">
        <div class="home-health-copy">
          <h1 id="homeHealthTitle">Checking home status</h1>
          <p id="homeHealthSubtitle">Collecting the latest system information.</p>
        </div>

        <div class="home-health-metrics">
          <div>
            <span><?= app_icon('thermometer') ?></span>
            <strong id="overviewApartmentTemp">-</strong>
            <small>Temperature</small>
          </div>
          <div>
            <span><?= app_icon('humidity')  ?></span>
            <strong id="overviewApartmentHumidity">-</strong>
            <small>Humidity</small>
          </div>
          <div>
            <span><?= app_icon('leaf') ?></span>
            <strong id="overviewGreenhouseState">-</strong>
            <small data-room-label="greenhouse">Greenhouse</small>
          </div>
          <div>
            <span><?= app_icon('printer') ?></span>
            <strong id="overviewPrinterState">Loading…</strong>
            <small>Printer</small>
          </div>
        </div>

        <div class="home-health-hosts" id="overviewWolChips" aria-label="Tracked hosts">
          <div class="is-loading"><span><?= app_icon('server') ?></span><small>Infrastructure</small><strong>Checking…</strong></div>
        </div>
      </div>

      <div class="home-health-status">
        <div id="overviewInfraRow" class="is-loading">
          <span>Infrastructure</span>
          <strong id="overviewInfraState">Checking…</strong>
        </div>
        <div id="overviewClimateRow" class="is-loading">
          <span>Services</span>
          <strong id="overviewClimateState">Loading…</strong>
        </div>
        <div id="overviewBackupRow" class="is-loading">
          <span>Backups</span>
          <strong id="overviewBackupState">Checking…</strong>
        </div>
        <div id="overviewUpdateRow" class="is-loading">
          <span>Updates</span>
          <strong id="overviewUpdateState">Checking…</strong>
        </div>
      </div>
    </section>

    <section class="home-section">
      <div class="section-heading">
        <h2>Quick access</h2>
      </div>
      <div class="quick-access-grid" id="homeQuickAccessGrid">
        <a href="/printer/">
          <span class="quick-access-icon"><?= app_icon('printer') ?></span>
          <span>Printer</span>
          <strong>Jobs, status, configuration</strong>
        </a>
        <a href="/devices/" data-admin-surface>
          <span class="quick-access-icon"><?= app_icon('devices') ?></span>
          <span>Devices</span>
          <strong>Names, IPs, device types</strong>
        </a>
        <a href="/activity/">
          <span class="quick-access-icon"><?= app_icon('activity') ?></span>
          <span>Activity</span>
          <strong>Timeline and event history</strong>
        </a>
        <a href="/system/" data-admin-surface>
          <span class="quick-access-icon"><?= app_icon('system') ?></span>
          <span>System</span>
          <strong>Servers and service settings</strong>
        </a>
      </div>
    </section>

    <section class="home-grid">
      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('thermometer') ?> Climate</h2>
          <a href="/ap/climate.php">Open</a>
        </div>
        <div class="metric-grid">
          <div>
            <span>Living</span>
            <strong id="tempInt">-</strong>
            <small id="humInt">-</small>
          </div>
          <div>
            <span>Room</span>
            <strong id="tempInt2">-</strong>
            <small id="humInt2">-</small>
          </div>
          <div>
            <span>Outside</span>
            <strong id="tempExt">-</strong>
            <small id="weatherIcon">-</small>
            <small id="solarIntensity">- solar</small>
          </div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('leaf') ?> <span data-room-label="greenhouse">Greenhouse</span></h2>
          <a href="/gh/">Open</a>
        </div>
        <div class="metric-grid">
          <div>
            <span id="homeCropName1">Set 1</span>
            <strong id="ghTemp1">-</strong>
            <small id="ghHum1">-</small>
            <small id="ghSoil1">- soil</small>
          </div>
          <div>
            <span id="homeCropName2">Set 2</span>
            <strong id="ghTemp2">-</strong>
            <small id="ghHum2">-</small>
            <small id="ghSoil2">- soil</small>
          </div>
          <div>
            <span>Lighting</span>
            <strong id="ghLights">-</strong>
            <small id="ghSampleRate">-</small>
          </div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('server') ?> Infrastructure</h2>
          <a href="/system/">Open</a>
        </div>
        <div id="homeInfrastructureList" class="service-list">
          <div><span>Loading</span><strong>Please wait…</strong></div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('calendar') ?> Upcoming actions</h2>
          <a href="/ap/climate.php">Manage</a>
        </div>
        <ul id="upcomingActions" class="timeline-list">
          <li>Loading upcoming actions…</li>
        </ul>
      </article>
    </section>

    <section class="home-scada-view" aria-label="SCADA overview">
      <div class="scada-board">
        <header class="scada-header scada-header--compact" aria-label="Home status">
          <div class="scada-header-status">
            <span class="scada-state-dot"></span>
            <strong id="scadaOverallState">Collecting telemetry</strong>
          </div>
        </header>
        <div id="homeAreaScadaCarousel" class="home-area-scada-carousel" aria-live="polite">
          <div class="scada-loading">Loading area SCADA views…</div>
        </div>
      </div>
    </section>

    <section class="home-display-bar home-display-bar-bottom">
      <div>
        <strong>Overview display</strong>
        <span>Switch between the regular dashboard and a SCADA-style control board.</span>
      </div>
      <div class="home-view-toggle" role="group" aria-label="Overview display mode">
        <button type="button" data-dashboard-view="standard">Dashboard</button>
        <button type="button" data-dashboard-view="scada">SCADA</button>
      </div>
    </section>

  </main>

  <script src="/js/airco/config.js?v=20260531fix26"></script>
  <script src="/js/airco/websocket.js?v=20260531fix26"></script>
  <script src="/js/scada-live.js?v=20260531fix26"></script>
  <script src="/js/home-dashboard.js?v=20260531fix26"></script>
</body>
</html>

