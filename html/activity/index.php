<?php
require_once __DIR__ . '/../partials/icons.php';
$pageTitle = 'Activity';
$activeSection = 'activity';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activity</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/activity/style.css?v=20260530fix11">
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell activity-page">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>
  <main>
    <section class="page-intro activity-intro">
      <div>
        <h1>Activity log</h1>
        <p>A single timeline for alarms, scheduled actions, notifications, printer jobs, and infrastructure events.</p>
      </div>
      <button id="activityRefresh" type="button">Refresh</button>
    </section>

    <section class="activity-summary-grid" aria-label="Activity summary">
      <article class="activity-summary-card">
        <span>Last event</span>
        <strong id="activityLastEvent">Loading…</strong>
      </article>
      <article class="activity-summary-card">
        <span>Open alarms</span>
        <strong id="activityOpenAlarms">Loading…</strong>
      </article>
      <article class="activity-summary-card">
        <span>Events shown</span>
        <strong id="activityEventCount">Loading…</strong>
      </article>
    </section>

    <section class="activity-card home-card">
      <div class="activity-toolbar">
        <div class="activity-filter-group" aria-label="Filter events">
          <button class="activity-filter is-active" data-filter="all" type="button">All</button>
          <button class="activity-filter" data-filter="ALARM" type="button">Alarms</button>
          <button class="activity-filter" data-filter="GREENHOUSE" type="button">Greenhouse</button>
          <button class="activity-filter" data-filter="PRINTER" type="button">Printer</button>
          <button class="activity-filter" data-filter="TADO" type="button">Tado</button>
          <button class="activity-filter" data-filter="WOL" type="button">Infrastructure</button>
          <button class="activity-filter" data-filter="NOTIFICATION" type="button">Notifications</button>
        </div>
        <label class="activity-limit-label">
          <span>Show</span>
          <select id="activityLimit">
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="200">200</option>
          </select>
        </label>
      </div>

      <div id="activityStatus" class="activity-status" role="status">Loading activity…</div>
      <ol id="activityTimeline" class="activity-timeline" aria-label="Recent activity"></ol>
    </section>
  </main>
  <script src="/activity/activity.js?v=20260525a"></script>
</body>
</html>
