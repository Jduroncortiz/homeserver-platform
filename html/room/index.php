<?php
$pageTitle = 'Room';
$activeSection = 'room';
require_once __DIR__ . '/../partials/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Room</title>
  <link rel="icon" href="/favicon_new.ico" type="image/x-icon">
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>

  <main>
    <section class="page-intro">
      <h1 id="roomTitle">Room</h1>
      <p id="roomSubtitle">Room summary and assigned devices.</p>
    </section>

    <section class="home-grid">
      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('home') ?> Overview</h2>
        </div>
        <div class="metric-grid">
          <div>
            <span>Room type</span>
            <strong id="roomType">-</strong>
          </div>
          <div>
            <span>Assigned devices</span>
            <strong id="roomDeviceCount">-</strong>
          </div>
          <div>
            <span>Status</span>
            <strong id="roomStatus">-</strong>
          </div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2><?= app_icon('devices') ?> Devices</h2>
        </div>
        <div id="roomDeviceList" class="service-list">
          <div><span>Loading</span><strong>Please wait</strong></div>
        </div>
      </article>
    </section>
  </main>

  <script>
    const params = new URLSearchParams(window.location.search);
    const roomKey = params.get('room') || '';

    function titleCase(value) {
      return String(value || '').replace(/[_-]+/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
    }

    async function loadRoom() {
      const list = document.getElementById('roomDeviceList');
      try {
        const data = window.getRuntimeConfig
          ? await window.getRuntimeConfig()
          : await fetch('/php/system/runtime-config.php').then((response) => response.json());
        const room = (data.rooms || []).find((candidate) => candidate.roomKey === roomKey);
        if (!room) {
          document.getElementById('roomTitle').textContent = 'Room not found';
          document.getElementById('roomSubtitle').textContent = 'This room is not configured or is disabled.';
          document.getElementById('roomType').textContent = '-';
          document.getElementById('roomDeviceCount').textContent = '0';
          document.getElementById('roomStatus').textContent = 'Missing';
          list.innerHTML = '<div><span>No devices</span><strong>Nothing assigned</strong></div>';
          return;
        }

        const devices = (data.roomDevices || []).filter((device) => device.roomKey === room.roomKey && device.enabled !== false);
        document.title = room.roomName;
        document.getElementById('roomTitle').textContent = room.roomName;
        document.getElementById('roomSubtitle').textContent = `${titleCase(room.roomType)} room`;
        document.getElementById('roomType').textContent = titleCase(room.roomType);
        document.getElementById('roomDeviceCount').textContent = String(devices.length);
        document.getElementById('roomStatus').textContent = room.enabled === false ? 'Disabled' : 'Active';
        list.innerHTML = devices.length
          ? devices.map((device) => `
              <div>
                <span>${device.role || 'Device'}</span>
                <strong>${device.deviceId || '-'}</strong>
              </div>
            `).join('')
          : '<div><span>No devices</span><strong>Nothing assigned yet</strong></div>';
      } catch (_) {
        document.getElementById('roomStatus').textContent = 'Unavailable';
        list.innerHTML = '<div><span>Error</span><strong>Unable to load room</strong></div>';
      }
    }

    document.addEventListener('DOMContentLoaded', loadRoom);
  </script>
</body>
</html>
