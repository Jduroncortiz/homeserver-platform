<?php
$pageTitle = 'System';
$activeSection = 'system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System</title>
  <link rel="stylesheet" href="/style.css?v=20260531fix15">
  <link rel="stylesheet" href="/system/style.css?v=20260531fix15">
  <script src="/js/app-shell.js?v=20260531fix15"></script>
</head>
<body class="app-shell">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>
  <main>
    <section class="page-intro">
      <h1>System</h1>
      <p>Infrastructure status and cross-system configuration belong here.</p>
    </section>

    <section class="system-quick-links section-standalone">
      <article class="home-card system-links-card">
        <div class="card-heading">
          <h2>Configuration areas</h2>
        </div>
        <div class="system-links">
          <a href="/devices/">
            <span><?= app_icon('devices') ?></span>
            <strong>Devices and IPs</strong>
            <small>Network names, host addresses, Wake-on-LAN records, and discovery defaults.</small>
          </a>
          <a href="/gh/options.php">
            <span><?= app_icon('greenhouse') ?></span>
            <strong>Greenhouse controller</strong>
            <small>Crop names, sensor behaviour, lighting schedule, and controller timing.</small>
          </a>
          <a href="/printer/">
            <span><?= app_icon('printer') ?></span>
            <strong>Printer configuration</strong>
            <small>Queue, default printer target, status checks, and recovered CUPS settings.</small>
          </a>
        </div>
      </article>

    </section>

    <section class="system-grid">
      <article class="home-card system-admin-card">
        <div class="card-heading">
          <h2>Admin profiles</h2>
        </div>
        <div id="adminSessionPanel" class="admin-session-panel">
          <form id="adminLoginForm" class="system-config-form compact-config-form">
            <div class="notification-grid">
              <label>
                <span>Username</span>
                <input id="adminLoginUsername" type="text" autocomplete="username">
              </label>
              <label>
                <span>Password</span>
                <input id="adminLoginPassword" type="password" autocomplete="current-password">
              </label>
            </div>
            <div class="system-form-actions">
              <button type="submit">Log in</button>
              <span id="adminLoginStatus" role="status"></span>
            </div>
          </form>
          <div id="adminLoggedInPanel" class="admin-logged-in-panel" hidden>
            <p id="adminCurrentProfile" class="system-card-copy"></p>
            <div class="system-form-actions">
              <button id="adminLogoutButton" type="button" class="secondary-button">Log out</button>
              <span id="adminSessionStatus" role="status"></span>
            </div>
          </div>
        </div>
        <div id="adminProfileManager" hidden>
          <div id="adminProfileList" class="config-list"></div>
          <form id="adminProfileForm" class="system-config-form compact-config-form">
            <input id="adminProfileId" type="hidden">
            <div class="notification-grid">
              <label>
                <span>Display name</span>
                <input id="adminProfileDisplayName" type="text" autocomplete="off">
              </label>
              <label>
                <span>Username</span>
                <input id="adminProfileUsername" type="text" autocomplete="off">
              </label>
              <label>
                <span>Password</span>
                <input id="adminProfilePassword" type="password" autocomplete="new-password" placeholder="Required for new profiles">
              </label>
              <label class="checkbox-row setup-complete-row">
                <input id="adminProfileEnabled" type="checkbox" checked>
                <span>Enabled</span>
              </label>
            </div>
            <div class="system-form-actions">
              <button type="submit">Save admin profile</button>
              <button id="adminProfileReset" type="button" class="secondary-button">New</button>
              <span id="adminProfileStatus" role="status"></span>
            </div>
          </form>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2>Infrastructure</h2>
        </div>
        <p class="system-card-copy">Wake-on-LAN devices are shown dynamically. Delete a WOL device and it disappears from this card.</p>
        <div id="systemInfrastructureList" class="service-list">
          <div><span>Loading</span><strong>Please wait…</strong></div>
        </div>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2>Infrastructure settings</h2>
        </div>
        <form id="systemConfigForm" class="system-config-form">
          <label>
            <span>Public server URL</span>
            <input id="serverPublicUrl" name="serverPublicUrl" type="url" autocomplete="off" placeholder="https://example.duckdns.org">
          </label>
          <label>
            <span>Surveillance URL</span>
            <input id="surveillanceUrl" name="surveillanceUrl" type="url" autocomplete="off" placeholder="http://homeassistant.local:8123">
          </label>
          <div class="notification-grid">
            <label>
              <span>Default WOL broadcast</span>
              <input id="wolDefaultBroadcast" name="wolDefaultBroadcast" type="text" autocomplete="off" placeholder="192.168.0.255">
            </label>
            <label>
              <span>Default WOL port</span>
              <input id="wolDefaultPort" name="wolDefaultPort" type="number" min="1" max="65535" autocomplete="off" placeholder="9">
            </label>
          </div>
          <div class="system-form-actions">
            <button type="submit">Save settings</button>
            <span id="systemConfigStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-wol-card">
        <div class="card-heading">
          <h2>Wake-on-LAN devices</h2>
        </div>
        <div id="wolDeviceList" class="config-list"></div>
        <form id="wolDeviceForm" class="system-config-form compact-config-form">
          <input id="wolDeviceKey" type="hidden">
          <div class="notification-grid">
            <label>
              <span>Name</span>
              <input id="wolDeviceName" type="text" autocomplete="off" placeholder="Workstation">
            </label>
            <label>
              <span>MAC address</span>
              <input id="wolDeviceMac" type="text" autocomplete="off" placeholder="aa:bb:cc:dd:ee:ff">
            </label>
            <label>
              <span>Host or IP</span>
              <input id="wolDeviceHost" type="text" autocomplete="off" placeholder="192.168.0.50">
            </label>
            <label>
              <span>Broadcast override</span>
              <input id="wolDeviceBroadcast" type="text" autocomplete="off" placeholder="Optional">
            </label>
            <label>
              <span>Port</span>
              <input id="wolDevicePort" type="number" min="1" max="65535" autocomplete="off" value="9">
            </label>
          </div>
          <label class="checkbox-row">
            <input id="wolDeviceEnabled" type="checkbox" checked>
            <span>Enabled</span>
          </label>
          <div class="system-form-actions">
            <button type="submit">Save WOL device</button>
            <button id="wolDeviceReset" type="button" class="secondary-button">New</button>
            <span id="wolDeviceStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-areas-card">
        <div class="card-heading">
          <h2>Areas</h2>
        </div>
        <p class="system-card-copy">Areas are the big physical zones of the site. Rooms belong to one existing area.</p>
        <div id="areaList" class="config-list"></div>
        <form id="areaForm" class="system-config-form compact-config-form">
          <input id="areaKey" type="hidden">
          <div class="notification-grid">
            <label>
              <span>Name</span>
              <input id="areaName" type="text" autocomplete="off" placeholder="Apartment">
            </label>
          </div>
          <div class="room-meta-grid">
            <label>
              <span>Type</span>
              <select id="areaType">
                <option value="generic">Generic</option>
                <option value="living_space">Living space</option>
                <option value="greenhouse">Greenhouse</option>
                <option value="utility">Utility</option>
              </select>
            </label>
            <label class="room-icon-picker area-icon-picker">
              <span>Icon</span>
              <input id="areaIcon" type="hidden" value="home">
              <button id="areaIconButton" class="room-icon-button" type="button" aria-expanded="false" aria-controls="areaIconMenu"></button>
              <div id="areaIconMenu" class="room-icon-menu" hidden></div>
            </label>
            <label>
              <span>Order</span>
              <input id="areaSortOrder" type="number" min="1" value="1">
            </label>
          </div>
          <label class="checkbox-row">
            <input id="areaEnabled" type="checkbox" checked>
            <span>Enabled</span>
          </label>
          <div class="system-form-actions">
            <button type="submit">Save area</button>
            <button id="areaReset" type="button" class="secondary-button">New</button>
            <span id="areaStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-rooms-card">
        <div class="card-heading">
          <h2>Rooms</h2>
        </div>
        <div id="roomList" class="config-list"></div>
        <form id="roomForm" class="system-config-form compact-config-form">
          <input id="roomKey" type="hidden">
          <div class="notification-grid">
            <label>
              <span>Name</span>
              <input id="roomName" type="text" autocomplete="off" placeholder="Garage">
            </label>
          </div>
          <div class="room-meta-grid">
            <label>
              <span>Area</span>
              <select id="roomArea"></select>
            </label>
            <label>
              <span>Type</span>
              <select id="roomType">
                <option value="generic">Generic</option>
                <option value="living_space">Living space</option>
                <option value="greenhouse">Greenhouse</option>
                <option value="utility">Utility</option>
              </select>
            </label>
            <label class="room-icon-picker">
              <span>Icon</span>
              <input id="roomIcon" type="hidden" value="home">
              <button id="roomIconButton" class="room-icon-button" type="button" aria-expanded="false" aria-controls="roomIconMenu"></button>
              <div id="roomIconMenu" class="room-icon-menu" hidden></div>
            </label>
            <label>
              <span>Order</span>
              <input id="roomSortOrder" type="number" min="1" value="1">
            </label>
          </div>
          <label class="checkbox-row">
            <input id="roomEnabled" type="checkbox" checked>
            <span>Enabled</span>
          </label>
          <div class="system-form-actions">
            <button type="submit">Save room</button>
            <button id="roomReset" type="button" class="secondary-button">New</button>
            <span id="roomStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-setup-card">
        <div class="card-heading">
          <h2>First-run setup</h2>
        </div>
        <form id="setupForm" class="system-config-form">
          <label>
            <span>Site name</span>
            <input id="setupSiteName" type="text" autocomplete="off" placeholder="HomeServer">
          </label>
          <div class="notification-grid">
            <label>
              <span>WiFi SSID</span>
              <input id="setupWifiSsid" type="text" autocomplete="off" placeholder="Network name">
            </label>
            <label>
              <span>WiFi password</span>
              <input id="setupWifiPassword" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved password">
            </label>
            <label>
              <span>WiFi security</span>
              <select id="setupWifiSecurity">
                <option value="wpa2">WPA2</option>
                <option value="wpa3">WPA3</option>
                <option value="open">Open</option>
              </select>
            </label>
            <label>
              <span>WiFi country</span>
              <input id="setupWifiCountry" type="text" maxlength="2" autocomplete="off" placeholder="BE">
            </label>
            <label class="checkbox-row setup-complete-row">
              <input id="setupCompleted" type="checkbox">
              <span>Setup completed</span>
            </label>
          </div>
          <div id="systemWifiNetworkList" class="setup-network-list"></div>
          <div class="system-form-actions">
            <button id="systemScanWifi" type="button" class="secondary-button">Detect WiFi networks</button>
            <button type="submit">Save setup</button>
            <a class="secondary-button" href="/setup/">Open guided setup</a>
            <span id="setupStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2>HomeStatus display</h2>
        </div>
        <p class="system-card-copy">Serve the night-mode configuration used by the dedicated HomeStatus display.</p>
        <form id="homestatusConfigForm" class="system-config-form">
          <label class="checkbox-row">
            <input id="homestatusNightEnabled" type="checkbox">
            <span>Enable night mode</span>
          </label>
          <div class="homestatus-time-grid">
            <label>
              <span>Start</span>
              <input id="homestatusNightStart" type="time" required>
            </label>
            <label>
              <span>End</span>
              <input id="homestatusNightEnd" type="time" required>
            </label>
          </div>
          <div class="homestatus-time-grid">
            <label>
              <span>Overlay opacity</span>
              <input id="homestatusNightOpacity" type="number" min="0" max="1" step="0.01" required>
            </label>
            <label>
              <span>Screen brightness</span>
              <input id="homestatusNightBrightness" type="number" min="0" max="1" step="0.01" required>
            </label>
          </div>
          <div class="homestatus-url-box">
            <span>Remote JSON URL</span>
            <a id="homestatusConfigUrl" href="/homestatus-config.json" target="_blank" rel="noreferrer">/homestatus-config.json</a>
          </div>
          <div class="system-form-actions">
            <button type="submit">Save HomeStatus</button>
            <span id="homestatusConfigStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card">
        <div class="card-heading">
          <h2>Alarm notifications</h2>
        </div>
        <form id="notificationConfigForm" class="system-config-form notification-config-form">
          <fieldset>
            <legend>Telegram</legend>
            <label class="checkbox-row">
              <input id="telegramEnabled" type="checkbox">
              <span>Enable Telegram alarms</span>
            </label>
            <label>
              <span>Bot token</span>
              <input id="telegramBotToken" type="password" autocomplete="off" placeholder="123456:ABC...">
            </label>
            <label>
              <span>Chat ID</span>
              <input id="telegramChatId" type="text" autocomplete="off" placeholder="123456789">
            </label>
          </fieldset>
          <fieldset>
            <legend>Email</legend>
            <label class="checkbox-row">
              <input id="emailEnabled" type="checkbox">
              <span>Enable email alarms</span>
            </label>
            <div class="notification-grid">
              <label>
                <span>SMTP host</span>
                <input id="emailHost" type="text" autocomplete="off" placeholder="smtp.example.com">
              </label>
              <label>
                <span>Port</span>
                <input id="emailPort" type="number" min="1" max="65535" autocomplete="off" placeholder="587">
              </label>
              <label>
                <span>Username</span>
                <input id="emailUsername" type="text" autocomplete="off">
              </label>
              <label>
                <span>Password</span>
                <input id="emailPassword" type="password" autocomplete="off">
              </label>
              <label>
                <span>From</span>
                <input id="emailFrom" type="email" autocomplete="off" placeholder="homeserver@example.com">
              </label>
              <label>
                <span>To</span>
                <input id="emailTo" type="email" autocomplete="off" placeholder="you@example.com">
              </label>
            </div>
            <label class="checkbox-row">
              <input id="emailSecure" type="checkbox">
              <span>Use implicit TLS (typically port 465)</span>
            </label>
          </fieldset>
          <div class="system-form-actions">
            <button type="submit">Save notifications</button>
            <span id="notificationConfigStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-runtime-card">
        <div class="card-heading">
          <h2>Runtime health</h2>
        </div>
        <div class="service-list">
          <div>
            <span>Backups</span>
            <strong id="systemBackupStatus">Checking…</strong>
          </div>
          <div>
            <span>Deployed version</span>
            <strong id="systemVersionStatus">Checking…</strong>
          </div>
        </div>
      </article>


      <article class="home-card system-backup-card">
        <div class="card-heading">
          <h2>Backups</h2>
        </div>
        <p class="system-backup-copy">
          Download a JSON backup of HomeServer settings and database state. Full backups include history and may contain notification credentials, so store them securely.
        </p>
        <form id="backupExportForm" class="system-config-form backup-export-form">
          <label>
            <span>Backup scope</span>
            <select id="backupScope">
              <option value="config">Configuration only</option>
              <option value="full">Full database state</option>
            </select>
          </label>
          <div class="system-form-actions">
            <button type="submit">Download backup</button>
            <span id="backupExportStatus" role="status"></span>
          </div>
        </form>
        <form id="backupImportForm" class="system-config-form backup-export-form">
          <label>
            <span>Import configuration backup</span>
            <input id="backupImportFile" type="file" accept="application/json">
          </label>
          <div class="system-form-actions">
            <button type="submit" class="secondary-button">Import config</button>
            <span id="backupImportStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card system-danger-card">
        <div class="card-heading">
          <h2>Data maintenance</h2>
        </div>
        <p class="system-danger-copy">
          These actions permanently remove stored history. To continue, type the exact confirmation phrase for the dataset you want to clear.
        </p>
        <div class="data-maintenance-list">
          <form class="data-clear-form" data-target="climate" data-confirmation="DELETE CLIMATE DATA">
            <strong>Climate history</strong>
            <span>Type <code>DELETE CLIMATE DATA</code></span>
            <input type="text" autocomplete="off" aria-label="Confirm climate deletion">
            <button type="submit">Clear climate data</button>
            <small role="status"></small>
          </form>
          <form class="data-clear-form" data-target="crop1" data-confirmation="DELETE CROP 1 DATA">
            <strong>Greenhouse crop 1 history</strong>
            <span>Type <code>DELETE CROP 1 DATA</code></span>
            <input type="text" autocomplete="off" aria-label="Confirm crop 1 deletion">
            <button type="submit">Clear crop 1 data</button>
            <small role="status"></small>
          </form>
          <form class="data-clear-form" data-target="crop2" data-confirmation="DELETE CROP 2 DATA">
            <strong>Greenhouse crop 2 history</strong>
            <span>Type <code>DELETE CROP 2 DATA</code></span>
            <input type="text" autocomplete="off" aria-label="Confirm crop 2 deletion">
            <button type="submit">Clear crop 2 data</button>
            <small role="status"></small>
          </form>
        </div>
      </article>
    </section>
  </main>
  <script>
    let currentAdminProfile = null;
    let latestAreas = [];

    async function loadSystemConfig() {
      try {
        const response = await fetch('/php/system/get-config.php');
        const data = await response.json();
        if (!data.success) throw new Error('Unable to load configuration');
        document.getElementById('serverPublicUrl').value = data.settings.server_public_url ?? '';
        document.getElementById('surveillanceUrl').value = data.settings.surveillance_url ?? '';
        document.getElementById('wolDefaultBroadcast').value = data.settings.wol_default_broadcast ?? '192.168.0.255';
        document.getElementById('wolDefaultPort').value = data.settings.wol_default_port ?? '9';
        document.getElementById('setupSiteName').value = data.settings.setup_site_name ?? 'HomeServer';
        document.getElementById('setupWifiSsid').value = data.settings.wifi_ssid ?? '';
        document.getElementById('setupWifiSecurity').value = data.settings.wifi_security ?? 'wpa2';
        document.getElementById('setupWifiCountry').value = data.settings.wifi_country ?? 'BE';
        document.getElementById('setupCompleted').checked = data.settings.setup_completed === '1';
        document.getElementById('homestatusNightEnabled').checked = data.settings.homestatus_night_enabled !== '0';
        document.getElementById('homestatusNightStart').value = data.settings.homestatus_night_start ?? '00:00';
        document.getElementById('homestatusNightEnd').value = data.settings.homestatus_night_end ?? '08:00';
        document.getElementById('homestatusNightOpacity').value = data.settings.homestatus_night_opacity ?? '0.78';
        document.getElementById('homestatusNightBrightness').value = data.settings.homestatus_night_brightness ?? '0.55';
      } catch (error) {
        document.getElementById('systemConfigStatus').textContent = 'Unable to load settings';
      }
    }

    document.getElementById('systemConfigForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('systemConfigStatus');
      status.textContent = 'Saving...';
      try {
        const response = await fetch('/php/system/update-config.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            serverPublicUrl: document.getElementById('serverPublicUrl').value,
            surveillanceUrl: document.getElementById('surveillanceUrl').value,
            wolDefaultBroadcast: document.getElementById('wolDefaultBroadcast').value,
            wolDefaultPort: document.getElementById('wolDefaultPort').value
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to save settings');
        }
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message || 'Unable to save settings';
      }
    });

    document.getElementById('homestatusConfigUrl').textContent = `${window.location.origin}/homestatus-config.json`;
    document.getElementById('homestatusConfigUrl').href = '/homestatus-config.json';

    document.getElementById('homestatusConfigForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('homestatusConfigStatus');
      status.textContent = 'Saving...';
      try {
        const response = await fetch('/php/system/update-homestatus-config.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            enabled: document.getElementById('homestatusNightEnabled').checked,
            start: document.getElementById('homestatusNightStart').value,
            end: document.getElementById('homestatusNightEnd').value,
            opacity: document.getElementById('homestatusNightOpacity').value,
            brightness: document.getElementById('homestatusNightBrightness').value
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to save HomeStatus settings');
        }
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message || 'Unable to save settings';
      }
    });

    loadSystemConfig();

    function normalizeKey(value) {
      return String(value || '').trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '_').replace(/^[_-]+|[_-]+$/g, '');
    }

    function escapeHtml(value) {
      return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[character]));
    }

    const roomIconOptions = [
      ['home', 'Home'],
      ['apartment', 'Building'],
      ['greenhouse', 'Greenhouse'],
      ['server', 'Equipment'],
      ['devices', 'Devices'],
      ['printer', 'Printer'],
      ['bed', 'Bedroom'],
      ['car', 'Garage'],
      ['table', 'Dining'],
      ['computer', 'Office'],
      ['garage', 'Garage'],
      ['light', 'Light'],
      ['thermometer', 'Climate'],
      ['fan', 'Fan'],
      ['plug', 'Plug'],
      ['wifi', 'Network'],
      ['leaf', 'Plant']
    ];

    function roomIconSvg(iconName) {
      const icon = String(iconName || 'home').toLowerCase();
      const icons = {
        home: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10.75 12 4l8 6.75V20a1 1 0 0 1-1 1h-4.5v-5h-5v5H5a1 1 0 0 1-1-1v-9.25Z"/><path d="M9.5 21v-5h5v5"/></svg>',
        apartment: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V5a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v16"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M9 16h2M13 16h2M3 21h18"/></svg>',
        greenhouse: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21h16"/><path d="M6 21V11l6-7 6 7v10"/><path d="M9 21v-6h6v6"/><path d="M12 9v6"/><path d="M9.5 12c1.4 0 2.5-1.1 2.5-2.5C10.6 9.5 9.5 10.6 9.5 12Zm5 0c-1.4 0-2.5-1.1-2.5-2.5 1.4 0 2.5 1.1 2.5 2.5Z"/></svg>',
        server: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/></svg>',
        devices: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="8" height="14" rx="2"/><rect x="13" y="3" width="8" height="18" rx="2"/><path d="M6 16h2M16 17h2"/></svg>',
        printer: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 9V4h10v5"/><path d="M6 18H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-1"/><path d="M7 15h10v5H7z"/><path d="M17 12h.01"/></svg>',
        bed: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 7v14"/><path d="M21 12v9"/><path d="M3 12h18"/><path d="M7 12V8h5a3 3 0 0 1 3 3v1"/><path d="M3 18h18"/></svg>',
        car: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12 7 6h10l2 6"/><path d="M3 12h18v6a1 1 0 0 1-1 1h-2a2 2 0 0 1-4 0h-4a2 2 0 0 1-4 0H4a1 1 0 0 1-1-1v-6Z"/><path d="M7 15h.01M17 15h.01"/></svg>',
        table: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10h16"/><path d="M6 10l-1 10"/><path d="M18 10l1 10"/><path d="M8 4h8a2 2 0 0 1 2 2v4H6V6a2 2 0 0 1 2-2Z"/></svg>',
        computer: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>',
        garage: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 21V9l9-5 9 5v12"/><path d="M7 21v-8h10v8"/><path d="M9 16h6"/></svg>',
        light: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M8 14a6 6 0 1 1 8 0c-.8.7-1.2 1.5-1.2 2.5H9.2c0-1-.4-1.8-1.2-2.5Z"/></svg>',
        thermometer: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 14.76V5a4 4 0 1 0-8 0v9.76a6 6 0 1 0 8 0Z"/><path d="M10 17V9"/></svg>',
        fan: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="2"/><path d="M12 10c1-4 6-4 7-1 1.2 3.4-3 5-6 3"/><path d="M10.3 13c-3.8 1.4-6.4-3-4.4-5.4C8.1 5 11.4 8.2 12 11"/><path d="M13.7 13c2.8 2.9.5 7.5-2.7 7.1-3.6-.4-3.2-5-1-7"/></svg>',
        plug: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 7V3"/><path d="M15 7V3"/><path d="M7 7h10v4a5 5 0 0 1-10 0V7Z"/><path d="M12 16v5"/></svg>',
        wifi: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 9.5a10 10 0 0 1 14 0"/><path d="M8.5 13a5 5 0 0 1 7 0"/><path d="M12 17h.01"/></svg>',
        leaf: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 4c-8.5 0-14 4.5-14 11 0 2.5 1.5 5 4 5 6.5 0 10-5.5 10-16Z"/><path d="M7 17c2.5-2.5 5.5-4.5 9-6"/></svg>'
      };
      return icons[icon] || icons.home;
    }

    function roomIconLabel(iconName) {
      return roomIconOptions.find(([value]) => value === iconName)?.[1] || 'Home';
    }

    function setRoomIcon(iconName) {
      const value = roomIconOptions.some(([option]) => option === iconName) ? iconName : 'home';
      const input = document.getElementById('roomIcon');
      const button = document.getElementById('roomIconButton');
      const menu = document.getElementById('roomIconMenu');
      if (input) input.value = value;
      if (button) {
        button.innerHTML = `${roomIconSvg(value)}<span class="sr-only">${escapeHtml(roomIconLabel(value))}</span>`;
        button.title = roomIconLabel(value);
      }
      menu?.querySelectorAll('button[data-room-icon-option]').forEach((option) => {
        option.classList.toggle('is-selected', option.dataset.roomIconOption === value);
      });
    }

    function setRoomIconMenuOpen(open) {
      const menu = document.getElementById('roomIconMenu');
      const button = document.getElementById('roomIconButton');
      if (!menu || !button) return;
      menu.hidden = !open;
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function renderRoomIconMenu() {
      const menu = document.getElementById('roomIconMenu');
      if (!menu) return;
      menu.innerHTML = roomIconOptions.map(([value, label]) => `
        <button type="button" data-room-icon-option="${escapeHtml(value)}" aria-label="${escapeHtml(label)}" title="${escapeHtml(label)}">
          ${roomIconSvg(value)}
        </button>
      `).join('');
      menu.querySelectorAll('button[data-room-icon-option]').forEach((button) => {
        button.addEventListener('click', () => {
          setRoomIcon(button.dataset.roomIconOption || 'home');
          setRoomIconMenuOpen(false);
        });
      });
      setRoomIcon(document.getElementById('roomIcon')?.value || 'home');
    }

    function setAreaIcon(iconName) {
      const value = roomIconOptions.some(([option]) => option === iconName) ? iconName : 'home';
      const input = document.getElementById('areaIcon');
      const button = document.getElementById('areaIconButton');
      const menu = document.getElementById('areaIconMenu');
      if (input) input.value = value;
      if (button) {
        button.innerHTML = `${roomIconSvg(value)}<span class="sr-only">${escapeHtml(roomIconLabel(value))}</span>`;
        button.title = roomIconLabel(value);
      }
      menu?.querySelectorAll('button[data-area-icon-option]').forEach((option) => {
        option.classList.toggle('is-selected', option.dataset.areaIconOption === value);
      });
    }

    function setAreaIconMenuOpen(open) {
      const menu = document.getElementById('areaIconMenu');
      const button = document.getElementById('areaIconButton');
      if (!menu || !button) return;
      menu.hidden = !open;
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function renderAreaIconMenu() {
      const menu = document.getElementById('areaIconMenu');
      if (!menu) return;
      menu.innerHTML = roomIconOptions.map(([value, label]) => `
        <button type="button" data-area-icon-option="${escapeHtml(value)}" aria-label="${escapeHtml(label)}" title="${escapeHtml(label)}">
          ${roomIconSvg(value)}
        </button>
      `).join('');
      menu.querySelectorAll('button[data-area-icon-option]').forEach((button) => {
        button.addEventListener('click', () => {
          setAreaIcon(button.dataset.areaIconOption || 'home');
          setAreaIconMenuOpen(false);
        });
      });
      setAreaIcon(document.getElementById('areaIcon')?.value || 'home');
    }

    function defaultRoomIconForType(type) {
      if (type === 'greenhouse') return 'greenhouse';
      if (type === 'living_space') return 'apartment';
      if (type === 'utility') return 'server';
      return 'home';
    }

    async function fetchJson(url, options = {}) {
      const response = await fetch(url, options);
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Request failed');
      }
      return data;
    }

    function securityFromScanLabel(security) {
      const label = String(security || '').toLowerCase();
      if (!label || label.includes('open') || label.includes('--')) return 'open';
      if (label.includes('wpa3')) return 'wpa3';
      return 'wpa2';
    }

    function renderSystemWifiNetworks(networks) {
      const list = document.getElementById('systemWifiNetworkList');
      if (!list) return;
      list.innerHTML = networks.map((network) => `
        <button type="button" data-ssid="${escapeHtml(network.ssid)}" data-security="${escapeHtml(securityFromScanLabel(network.security))}">
          <strong>${escapeHtml(network.ssid)}</strong>
          <small>${escapeHtml(network.security || 'Unknown security')}${network.signal !== null && network.signal !== undefined ? ` · ${escapeHtml(network.signal)}%` : ''}</small>
        </button>
      `).join('');
      list.classList.toggle('is-visible', networks.length > 0);
      list.querySelectorAll('button[data-ssid]').forEach((button) => {
        button.addEventListener('click', () => {
          document.getElementById('setupWifiSsid').value = button.dataset.ssid || '';
          document.getElementById('setupWifiSecurity').value = button.dataset.security || 'wpa2';
          document.getElementById('setupWifiPassword').focus();
        });
      });
    }

    async function scanSystemWifiNetworks() {
      const status = document.getElementById('setupStatus');
      status.textContent = 'Scanning WiFi networks...';
      try {
        const data = await fetchJson('/php/system/wifi-networks.php');
        renderSystemWifiNetworks(data.networks || []);
        status.textContent = (data.networks || []).length
          ? `Found ${(data.networks || []).length} network(s)`
          : (data.message || 'No networks found');
      } catch (error) {
        status.textContent = error.message;
      }
    }

    function setAdminMode(profile) {
      currentAdminProfile = profile || null;
      const locked = !currentAdminProfile;
      [
        'systemConfigForm',
        'wolDeviceForm',
        'roomForm',
        'setupForm',
        'homestatusConfigForm',
        'notificationConfigForm',
        'backupExportForm',
        'backupImportForm'
      ].forEach((id) => {
        const form = document.getElementById(id);
        if (!form) return;
        form.classList.toggle('admin-locked', locked);
        form.querySelectorAll('input, select, button').forEach((element) => {
          element.disabled = locked;
        });
      });
      document.querySelectorAll('.data-clear-form').forEach((form) => {
        form.classList.toggle('admin-locked', locked);
        form.querySelectorAll('input, button').forEach((element) => {
          element.disabled = locked;
        });
      });
      document.querySelectorAll('[data-wol-edit], [data-wol-delete], [data-room-edit], [data-room-delete]').forEach((button) => {
        button.disabled = locked;
      });
      document.getElementById('adminLoginForm').hidden = !locked;
      document.getElementById('adminLoggedInPanel').hidden = locked;
      document.getElementById('adminProfileManager').hidden = locked;
      document.getElementById('adminCurrentProfile').textContent = currentAdminProfile
        ? `Logged in as ${currentAdminProfile.displayName} (${currentAdminProfile.username})`
        : '';
    }

    function renderAdminProfiles(profiles) {
      const list = document.getElementById('adminProfileList');
      if (!profiles.length) {
        list.innerHTML = '<p class="empty-config-message">No admin profiles configured.</p>';
        return;
      }
      list.innerHTML = profiles.map((profile) => `
        <div class="config-list-row">
          <div>
            <strong>${escapeHtml(profile.displayName)}</strong>
            <span>${escapeHtml(profile.username)} · ${profile.enabled ? 'Enabled' : 'Disabled'}${profile.lastLoginAt ? ` · Last login ${escapeHtml(new Date(profile.lastLoginAt).toLocaleString())}` : ''}</span>
          </div>
          <div class="config-row-actions">
            <button type="button" data-admin-edit="${profile.id}">Edit</button>
          </div>
        </div>
      `).join('');

      list.querySelectorAll('[data-admin-edit]').forEach((button) => {
        button.addEventListener('click', () => {
          const profile = profiles.find((item) => String(item.id) === button.dataset.adminEdit);
          if (!profile) return;
          document.getElementById('adminProfileId').value = profile.id;
          document.getElementById('adminProfileDisplayName').value = profile.displayName;
          document.getElementById('adminProfileUsername').value = profile.username;
          document.getElementById('adminProfileUsername').disabled = true;
          document.getElementById('adminProfilePassword').value = '';
          document.getElementById('adminProfilePassword').placeholder = 'Leave blank to keep current password';
          document.getElementById('adminProfileEnabled').checked = profile.enabled;
        });
      });
    }

    async function loadAdminProfiles() {
      if (!currentAdminProfile) return;
      try {
        const data = await fetchJson('/php/system/admin-profiles.php');
        renderAdminProfiles(data.profiles || []);
      } catch (error) {
        document.getElementById('adminProfileStatus').textContent = error.message;
      }
    }

    async function loadAdminSession() {
      try {
        const data = await fetchJson('/php/system/admin-session.php');
        setAdminMode(data.profile || null);
        if (!data.profile && Number(data.adminCount || 0) === 0) {
          document.getElementById('adminLoginStatus').innerHTML = 'No admin profile exists yet. Use <a href="/setup/">guided setup</a>.';
        }
        if (data.profile) {
          await loadAdminProfiles();
        }
      } catch (_) {
        setAdminMode(null);
      }
    }

    document.getElementById('adminLoginForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('adminLoginStatus');
      status.textContent = 'Logging in...';
      try {
        const data = await fetchJson('/php/system/admin-session.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            username: normalizeKey(document.getElementById('adminLoginUsername').value),
            password: document.getElementById('adminLoginPassword').value
          })
        });
        document.getElementById('adminLoginPassword').value = '';
        status.textContent = '';
        setAdminMode(data.profile);
        await Promise.all([loadAdminProfiles(), loadAreas(), loadWolDevices(), loadRooms()]);
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('adminLogoutButton').addEventListener('click', async () => {
      const status = document.getElementById('adminSessionStatus');
      status.textContent = 'Logging out...';
      try {
        await fetchJson('/php/system/admin-session.php', {method: 'DELETE'});
        setAdminMode(null);
        status.textContent = '';
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('adminProfileForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('adminProfileStatus');
      status.textContent = 'Saving...';
      try {
        const data = await fetchJson('/php/system/admin-profiles.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            id: Number(document.getElementById('adminProfileId').value || 0),
            displayName: document.getElementById('adminProfileDisplayName').value,
            username: normalizeKey(document.getElementById('adminProfileUsername').value),
            password: document.getElementById('adminProfilePassword').value,
            enabled: document.getElementById('adminProfileEnabled').checked
          })
        });
        renderAdminProfiles(data.profiles || []);
        document.getElementById('adminProfileForm').reset();
        document.getElementById('adminProfileId').value = '';
        document.getElementById('adminProfileUsername').disabled = false;
        document.getElementById('adminProfilePassword').placeholder = 'Required for new profiles';
        document.getElementById('adminProfileEnabled').checked = true;
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('adminProfileReset').addEventListener('click', () => {
      document.getElementById('adminProfileForm').reset();
      document.getElementById('adminProfileId').value = '';
      document.getElementById('adminProfileUsername').disabled = false;
      document.getElementById('adminProfilePassword').placeholder = 'Required for new profiles';
      document.getElementById('adminProfileEnabled').checked = true;
      document.getElementById('adminProfileStatus').textContent = '';
    });

    function renderInfrastructureDevices(devices) {
      const list = document.getElementById('systemInfrastructureList');
      if (!list) return;
      const enabled = (devices || []).filter((device) => device.enabled);
      if (!enabled.length) {
        list.innerHTML = '<div><span>No WOL devices</span><strong>Add devices below</strong></div>';
        return;
      }
      list.innerHTML = enabled.map((device) => `
        <div data-infra-device="${escapeHtml(device.deviceKey)}">
          <span>${escapeHtml(device.displayName || device.deviceKey)}</span>
          <strong>Checking…</strong>
          <div class="service-actions">
            ${device.host ? `<a href="http://${escapeHtml(device.host)}" target="_blank" rel="noreferrer">Open</a>` : ''}
            <button type="button" data-infra-wake="${escapeHtml(device.deviceKey)}">Wake</button>
          </div>
        </div>
      `).join('');
      list.querySelectorAll('[data-infra-wake]').forEach((button) => {
        button.addEventListener('click', async () => {
          const row = button.closest('[data-infra-device]');
          const status = row?.querySelector('strong');
          if (status) status.textContent = 'Sending wake…';
          try {
            const response = await fetch(`/php/system/wake.php?target=${encodeURIComponent(button.dataset.infraWake)}`);
            if (!response.ok) throw new Error(await response.text() || 'Wake failed');
            if (status) status.textContent = 'Waking…';
          } catch (error) {
            if (status) status.textContent = error.message || 'Wake failed';
          }
        });
      });
      enabled.forEach(async (device) => {
        const row = list.querySelector(`[data-infra-device="${CSS.escape(device.deviceKey)}"]`);
        const status = row?.querySelector('strong');
        if (!status) return;
        try {
          const response = await fetch(`/php/system/ping.php?target=${encodeURIComponent(device.deviceKey)}`, {cache: 'no-store'});
          const text = await response.text();
          status.textContent = text.includes('online') ? 'Online' : 'Offline';
        } catch (_) {
          status.textContent = 'Unavailable';
        }
      });
    }

    function renderWolDevices(devices) {
      renderInfrastructureDevices(devices || []);
      const list = document.getElementById('wolDeviceList');
      if (!devices.length) {
        list.innerHTML = '<p class="empty-config-message">No Wake-on-LAN devices configured.</p>';
        return;
      }
      list.innerHTML = devices.map((device) => `
        <div class="config-list-row">
          <div>
            <strong>${escapeHtml(device.displayName)}</strong>
            <span>${escapeHtml(device.macAddress || 'No MAC')} · ${escapeHtml(device.host || 'No host')}</span>
          </div>
          <div class="config-row-actions">
            <button type="button" data-wol-wake="${escapeHtml(device.deviceKey)}">Wake</button>
            <button type="button" data-wol-edit="${escapeHtml(device.deviceKey)}"${currentAdminProfile ? '' : ' disabled'}>Edit</button>
            <button type="button" data-wol-delete="${escapeHtml(device.deviceKey)}" class="danger-button"${currentAdminProfile ? '' : ' disabled'}>Delete</button>
          </div>
        </div>
      `).join('');

      list.querySelectorAll('[data-wol-edit]').forEach((button) => {
        button.addEventListener('click', () => {
          const device = devices.find((item) => item.deviceKey === button.dataset.wolEdit);
          if (!device) return;
          document.getElementById('wolDeviceKey').value = device.deviceKey;
          document.getElementById('wolDeviceName').value = device.displayName;
          document.getElementById('wolDeviceMac').value = device.macAddress;
          document.getElementById('wolDeviceHost').value = device.host;
          document.getElementById('wolDeviceBroadcast').value = device.broadcast;
          document.getElementById('wolDevicePort').value = device.port;
          document.getElementById('wolDeviceEnabled').checked = device.enabled;
        });
      });

      list.querySelectorAll('[data-wol-delete]').forEach((button) => {
        button.addEventListener('click', async () => {
          const status = document.getElementById('wolDeviceStatus');
          status.textContent = 'Deleting...';
          try {
            const data = await fetchJson(`/php/system/wol-devices.php?key=${encodeURIComponent(button.dataset.wolDelete)}`, {method: 'DELETE'});
            renderWolDevices(data.devices);
            status.textContent = 'Deleted';
          } catch (error) {
            status.textContent = error.message;
          }
        });
      });

      list.querySelectorAll('[data-wol-wake]').forEach((button) => {
        button.addEventListener('click', async () => {
          const status = document.getElementById('wolDeviceStatus');
          status.textContent = 'Sending wake signal...';
          try {
            const response = await fetch(`/php/system/wake.php?target=${encodeURIComponent(button.dataset.wolWake)}`);
            if (!response.ok) throw new Error(await response.text() || 'Wake failed');
            status.textContent = 'Wake signal sent';
          } catch (error) {
            status.textContent = error.message;
          }
        });
      });
    }

    async function loadWolDevices() {
      try {
        const data = await fetchJson('/php/system/wol-devices.php');
        renderWolDevices(data.devices);
      } catch (error) {
        document.getElementById('wolDeviceStatus').textContent = error.message;
      }
    }

    document.getElementById('wolDeviceForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('wolDeviceStatus');
      status.textContent = 'Saving...';
      try {
        const data = await fetchJson('/php/system/wol-devices.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            deviceKey: normalizeKey(document.getElementById('wolDeviceKey').value),
            displayName: document.getElementById('wolDeviceName').value,
            macAddress: document.getElementById('wolDeviceMac').value,
            host: document.getElementById('wolDeviceHost').value,
            broadcast: document.getElementById('wolDeviceBroadcast').value,
            port: document.getElementById('wolDevicePort').value,
            enabled: document.getElementById('wolDeviceEnabled').checked,
            sortOrder: 100
          })
        });
        renderWolDevices(data.devices);
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('wolDeviceReset').addEventListener('click', () => {
      document.getElementById('wolDeviceForm').reset();
      document.getElementById('wolDeviceKey').value = '';
      document.getElementById('wolDevicePort').value = '9';
      document.getElementById('wolDeviceEnabled').checked = true;
      document.getElementById('wolDeviceStatus').textContent = '';
    });

    function areaOptionLabel(area) {
      return area.areaName || area.areaKey;
    }

    function defaultAreaIconForType(type) {
      if (type === 'greenhouse') return 'greenhouse';
      if (type === 'living_space') return 'apartment';
      if (type === 'utility') return 'server';
      return 'home';
    }

    function renderAreaOptions(selectedKey = '') {
      const selects = [document.getElementById('roomArea')].filter(Boolean);
      selects.forEach((select) => {
        const current = selectedKey || select.value;
        select.innerHTML = latestAreas
          .filter((area) => area.enabled)
          .map((area) => `<option value="${escapeHtml(area.areaKey)}">${escapeHtml(areaOptionLabel(area))}</option>`)
          .join('');
        if (current && Array.from(select.options).some((option) => option.value === current)) {
          select.value = current;
        }
      });
    }

    function renderAreas(areas) {
      latestAreas = areas || [];
      renderAreaOptions();
      const list = document.getElementById('areaList');
      if (!list) return;
      if (!latestAreas.length) {
        list.innerHTML = '<p class="empty-config-message">No areas configured. Add an area before adding rooms.</p>';
        return;
      }
      list.innerHTML = latestAreas.map((area) => `
        <div class="config-list-row config-list-row--with-icon">
          <span class="config-list-icon">${roomIconSvg(area.areaIcon || defaultAreaIconForType(area.areaType))}</span>
          <div>
            <strong>${escapeHtml(area.areaName)}</strong>
            <span>${escapeHtml(area.areaType)} · order ${escapeHtml(area.sortOrder)} · ${area.enabled ? 'Enabled' : 'Disabled'}</span>
          </div>
          <div class="config-row-actions">
            <button type="button" data-area-edit="${escapeHtml(area.areaKey)}"${currentAdminProfile ? '' : ' disabled'}>Edit</button>
            <button type="button" data-area-delete="${escapeHtml(area.areaKey)}" class="danger-button"${currentAdminProfile ? '' : ' disabled'}>Delete</button>
          </div>
        </div>
      `).join('');

      list.querySelectorAll('[data-area-edit]').forEach((button) => {
        button.addEventListener('click', () => {
          const area = latestAreas.find((item) => item.areaKey === button.dataset.areaEdit);
          if (!area) return;
          document.getElementById('areaKey').value = area.areaKey;
          document.getElementById('areaName').value = area.areaName;
          document.getElementById('areaType').value = area.areaType || 'generic';
          setAreaIcon(area.areaIcon || defaultAreaIconForType(area.areaType));
          document.getElementById('areaSortOrder').value = area.sortOrder || 1;
          document.getElementById('areaEnabled').checked = area.enabled !== false;
        });
      });

      list.querySelectorAll('[data-area-delete]').forEach((button) => {
        button.addEventListener('click', async () => {
          const status = document.getElementById('areaStatus');
          status.textContent = 'Deleting...';
          try {
            const data = await fetchJson(`/php/system/areas.php?key=${encodeURIComponent(button.dataset.areaDelete)}`, {method: 'DELETE'});
            renderAreas(data.areas || []);
            renderRooms(data.rooms || []);
                status.textContent = 'Deleted';
          } catch (error) {
            status.textContent = error.message;
          }
        });
      });
    }

    async function loadAreas() {
      try {
        const data = await fetchJson('/php/system/areas.php');
        renderAreas(data.areas || []);
      } catch (error) {
        const status = document.getElementById('areaStatus');
        if (status) status.textContent = error.message;
      }
    }

    document.getElementById('areaName')?.addEventListener('input', () => {
      // Area keys are generated from the final name when saving new areas.
      // When editing an existing area, the hidden key stays unchanged to preserve relationships.
    });

    document.getElementById('areaType')?.addEventListener('change', () => {
      setAreaIcon(defaultAreaIconForType(document.getElementById('areaType').value));
    });

    document.getElementById('areaIconButton')?.addEventListener('click', () => {
      const menu = document.getElementById('areaIconMenu');
      setAreaIconMenuOpen(Boolean(menu?.hidden));
    });

    document.getElementById('areaForm')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('areaStatus');
      status.textContent = 'Saving...';
      try {
        const data = await fetchJson('/php/system/areas.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            areaKey: normalizeKey(document.getElementById('areaKey').value || document.getElementById('areaName').value),
            areaName: document.getElementById('areaName').value,
            areaType: document.getElementById('areaType').value,
            areaIcon: document.getElementById('areaIcon').value,
            sortOrder: document.getElementById('areaSortOrder').value,
            enabled: document.getElementById('areaEnabled').checked
          })
        });
        renderAreas(data.areas || []);
        renderRooms(data.rooms || []);
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('areaReset')?.addEventListener('click', () => {
      document.getElementById('areaForm').reset();
      document.getElementById('areaKey').value = '';
      document.getElementById('areaType').value = 'generic';
      setAreaIcon('home');
      document.getElementById('areaSortOrder').value = '1';
      document.getElementById('areaEnabled').checked = true;
      document.getElementById('areaStatus').textContent = '';
    });

    function renderRooms(rooms) {
      const list = document.getElementById('roomList');
      renderAreaOptions();
      if (!rooms.length) {
        list.innerHTML = '<p class="empty-config-message">No rooms configured.</p>';
        return;
      }
      list.innerHTML = rooms.map((room) => `
        <div class="config-list-row">
          <div>
            <strong>${escapeHtml(room.roomName)}</strong>
            <span>${escapeHtml(room.areaName || 'No area')} · ${escapeHtml(room.roomType)} · order ${escapeHtml(room.sortOrder)} · ${room.enabled ? 'Enabled' : 'Disabled'}</span>
          </div>
          <div class="config-row-actions">
            <button type="button" data-room-edit="${escapeHtml(room.roomKey)}"${currentAdminProfile ? '' : ' disabled'}>Edit</button>
            <button type="button" data-room-delete="${escapeHtml(room.roomKey)}" class="danger-button"${currentAdminProfile ? '' : ' disabled'}>Delete</button>
          </div>
        </div>
      `).join('');

      list.querySelectorAll('[data-room-edit]').forEach((button) => {
        button.addEventListener('click', () => {
          const room = rooms.find((item) => item.roomKey === button.dataset.roomEdit);
          if (!room) return;
          document.getElementById('roomArea').value = room.areaKey || latestAreas[0]?.areaKey || '';
          document.getElementById('roomKey').value = room.roomKey;
          document.getElementById('roomName').value = room.roomName;
          document.getElementById('roomType').value = room.roomType;
          setRoomIcon(room.roomIcon || 'home');
          document.getElementById('roomSortOrder').value = room.sortOrder;
          document.getElementById('roomEnabled').checked = room.enabled;
        });
      });

      list.querySelectorAll('[data-room-delete]').forEach((button) => {
        button.addEventListener('click', async () => {
          const status = document.getElementById('roomStatus');
          status.textContent = 'Deleting...';
          try {
            const data = await fetchJson(`/php/system/rooms.php?key=${encodeURIComponent(button.dataset.roomDelete)}`, {method: 'DELETE'});
            renderAreas(data.areas || latestAreas);
            renderRooms(data.rooms || []);
                    status.textContent = 'Deleted';
          } catch (error) {
            status.textContent = error.message;
          }
        });
      });
    }

    async function loadRooms() {
      try {
        const data = await fetchJson('/php/system/rooms.php');
        renderAreas(data.areas || latestAreas);
        renderRooms(data.rooms || []);
      } catch (error) {
        document.getElementById('roomStatus').textContent = error.message;
      }
    }

    document.getElementById('roomName').addEventListener('input', () => {
      // Room keys are generated from the final name when saving new rooms.
      // When editing an existing room, the hidden key stays unchanged to preserve assignments.
    });

    document.getElementById('roomType').addEventListener('change', () => {
      setRoomIcon(defaultRoomIconForType(document.getElementById('roomType').value));
    });

    document.getElementById('roomIconButton').addEventListener('click', () => {
      const menu = document.getElementById('roomIconMenu');
      setRoomIconMenuOpen(menu.hidden);
    });

    document.addEventListener('click', (event) => {
      const roomPicker = document.querySelector('.room-icon-picker:not(.area-icon-picker)');
      const areaPicker = document.querySelector('.area-icon-picker');
      if (roomPicker && !roomPicker.contains(event.target)) {
        setRoomIconMenuOpen(false);
      }
      if (areaPicker && !areaPicker.contains(event.target)) {
        setAreaIconMenuOpen(false);
      }
    });

    document.getElementById('roomForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('roomStatus');
      status.textContent = 'Saving...';
      try {
        const data = await fetchJson('/php/system/rooms.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            areaKey: document.getElementById('roomArea').value,
            roomKey: normalizeKey(document.getElementById('roomKey').value || document.getElementById('roomName').value),
            roomName: document.getElementById('roomName').value,
            roomType: document.getElementById('roomType').value,
            roomIcon: document.getElementById('roomIcon').value,
            sortOrder: document.getElementById('roomSortOrder').value,
            enabled: document.getElementById('roomEnabled').checked
          })
        });
        renderAreas(data.areas || latestAreas);
        renderRooms(data.rooms || []);
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('roomReset').addEventListener('click', () => {
      document.getElementById('roomForm').reset();
      document.getElementById('roomKey').value = '';
      document.getElementById('roomArea').value = latestAreas[0]?.areaKey || '';
      document.getElementById('roomType').value = 'generic';
      setRoomIcon('home');
      document.getElementById('roomSortOrder').value = '1';
      document.getElementById('roomEnabled').checked = true;
      document.getElementById('roomStatus').textContent = '';
    });

    function renderRoomDeviceOptions() {}
    function renderRoomDevices() {}
    async function loadRoomDevices() {}

    document.getElementById('setupForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('setupStatus');
      status.textContent = 'Saving...';
      try {
        const wifiPassword = document.getElementById('setupWifiPassword').value;
        await fetchJson('/php/system/setup.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            siteName: document.getElementById('setupSiteName').value,
            wifiSsid: document.getElementById('setupWifiSsid').value,
            ...(wifiPassword ? {wifiPassword} : {}),
            wifiSecurity: document.getElementById('setupWifiSecurity').value,
            wifiCountry: document.getElementById('setupWifiCountry').value,
            wolDefaultBroadcast: document.getElementById('wolDefaultBroadcast').value,
            wolDefaultPort: document.getElementById('wolDefaultPort').value,
            setupCompleted: document.getElementById('setupCompleted').checked
          })
        });
        document.getElementById('setupWifiPassword').value = '';
        status.textContent = 'Saved';
        loadSystemConfig();
      } catch (error) {
        status.textContent = error.message;
      }
    });

    document.getElementById('systemScanWifi').addEventListener('click', scanSystemWifiNetworks);

    renderRoomIconMenu();
    renderAreaIconMenu();
    loadWolDevices();
    loadAreas();
    loadRooms();
    loadAdminSession();

    async function loadNotificationConfig() {
      try {
        const response = await fetch('/php/system/get-notification-config.php');
        const data = await response.json();
        if (!data.success) throw new Error('Unable to load notification settings');
        const settings = data.settings;
        document.getElementById('telegramEnabled').checked = settings.telegram_enabled === '1';
        document.getElementById('telegramBotToken').value = settings.telegram_bot_token ?? '';
        document.getElementById('telegramChatId').value = settings.telegram_chat_id ?? '';
        document.getElementById('emailEnabled').checked = settings.email_enabled === '1';
        document.getElementById('emailHost').value = settings.email_host ?? '';
        document.getElementById('emailPort').value = settings.email_port ?? '587';
        document.getElementById('emailSecure').checked = settings.email_secure === '1';
        document.getElementById('emailUsername').value = settings.email_username ?? '';
        document.getElementById('emailPassword').value = settings.email_password ?? '';
        document.getElementById('emailFrom').value = settings.email_from ?? '';
        document.getElementById('emailTo').value = settings.email_to ?? '';
      } catch (error) {
        document.getElementById('notificationConfigStatus').textContent = 'Unable to load settings';
      }
    }

    document.getElementById('notificationConfigForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('notificationConfigStatus');
      status.textContent = 'Saving...';
      try {
        const response = await fetch('/php/system/update-notification-config.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            telegramEnabled: document.getElementById('telegramEnabled').checked,
            telegramBotToken: document.getElementById('telegramBotToken').value,
            telegramChatId: document.getElementById('telegramChatId').value,
            emailEnabled: document.getElementById('emailEnabled').checked,
            emailHost: document.getElementById('emailHost').value,
            emailPort: document.getElementById('emailPort').value,
            emailSecure: document.getElementById('emailSecure').checked,
            emailUsername: document.getElementById('emailUsername').value,
            emailPassword: document.getElementById('emailPassword').value,
            emailFrom: document.getElementById('emailFrom').value,
            emailTo: document.getElementById('emailTo').value
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to save notification settings');
        }
        status.textContent = 'Saved';
      } catch (error) {
        status.textContent = error.message || 'Unable to save settings';
      }
    });

    loadNotificationConfig();


    document.getElementById('backupExportForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('backupExportStatus');
      const scope = document.getElementById('backupScope').value;
      status.textContent = 'Generating...';
      try {
        const response = await fetch(`/php/system/backup-export.php?scope=${encodeURIComponent(scope)}`, {
          cache: 'no-store'
        });
        if (!response.ok) {
          let message = 'Unable to generate backup';
          try {
            const error = await response.json();
            message = error.error || message;
          } catch (_) {}
          throw new Error(message);
        }

        const blob = await response.blob();
        const disposition = response.headers.get('Content-Disposition') || '';
        const match = disposition.match(/filename="?([^";]+)"?/i);
        const filename = match ? match[1] : `homeserver-${scope}-backup.json`;
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
        status.textContent = 'Downloaded';

        fetch('/php/system/health.php')
          .then((res) => res.json())
          .then((health) => {
            const label = health.backups?.latestBackup
              ? `Latest ${new Date(health.backups.latestBackup).toLocaleString()}`
              : 'Generated';
            document.getElementById('systemBackupStatus').textContent = label;
          })
          .catch(() => {});
      } catch (error) {
        status.textContent = error.message || 'Unable to generate backup';
      }
    });

    document.getElementById('backupImportForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('backupImportStatus');
      const file = document.getElementById('backupImportFile').files[0];
      if (!file) {
        status.textContent = 'Choose a backup JSON file';
        return;
      }

      status.textContent = 'Importing...';
      try {
        const backup = JSON.parse(await file.text());
        const response = await fetch('/php/system/backup-import.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify(backup)
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to import backup');
        }
        status.textContent = 'Imported';
        await Promise.all([loadSystemConfig(), loadAreas(), loadWolDevices(), loadRooms()]);
      } catch (error) {
        status.textContent = error.message || 'Unable to import backup';
      }
    });

    fetch('/php/printer/status.php')
      .then((res) => res.json())
      .then(({ status }) => {
        const label = !status.serverReachable
          ? 'CUPS unavailable'
          : !status.configured
            ? 'Not configured'
            : !status.queueReachable
              ? 'Queue unavailable'
              : 'Ready';
        document.getElementById('systemPrinterStatus').textContent = label;
      })
      .catch(() => {
        document.getElementById('systemPrinterStatus').textContent = 'Unavailable';
      });

    fetch('/php/system/health.php')
      .then((res) => res.json())
      .then((health) => {
        const backupLabel = health.backups?.status === 'fresh'
          ? 'Fresh'
          : health.backups?.status === 'stale'
            ? 'Stale'
            : 'Not configured';
        document.getElementById('systemBackupStatus').textContent = backupLabel;
        document.getElementById('systemVersionStatus').textContent = health.updates?.label || health.version || 'Unknown';
      })
      .catch(() => {
        document.getElementById('systemBackupStatus').textContent = 'Unavailable';
        document.getElementById('systemVersionStatus').textContent = 'Unavailable';
      });

    document.querySelectorAll('.data-clear-form').forEach((form) => {
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = form.querySelector('input');
        const status = form.querySelector('[role="status"]');
        const expected = form.dataset.confirmation;
        if (input.value.trim() !== expected) {
          status.textContent = 'Confirmation text does not match';
          return;
        }

        status.textContent = 'Clearing...';
        try {
          const response = await fetch('/php/system/clear-data.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
              target: form.dataset.target,
              confirmation: input.value.trim()
            })
          });
          const data = await response.json();
          if (!response.ok || !data.success) {
            throw new Error(data.error || 'Unable to clear data');
          }
          input.value = '';
          status.textContent = 'Cleared';
        } catch (error) {
          status.textContent = error.message || 'Unable to clear data';
        }
      });
    });
  </script>
</body>
</html>

