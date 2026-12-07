<?php
$pageTitle = 'Setup';
$activeSection = 'system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Setup</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/system/style.css?v=20260530fix11">
  <style>
    body.setup-modal-page {
      min-height: 100vh;
    }

    .setup-page-backdrop {
      position: fixed;
      inset: 0;
      z-index: 3000;
      display: grid;
      place-items: center;
      padding: 24px;
      background: rgba(14, 27, 46, 0.54);
      backdrop-filter: blur(5px);
    }

    .setup-modal-card {
      width: min(940px, calc(100vw - 32px));
      max-height: calc(100vh - 48px);
      overflow: auto;
      border-radius: 12px;
      background: #fff;
      border: 1px solid #d9e2ee;
      box-shadow: 0 24px 80px rgba(6, 23, 48, 0.28);
    }

    .setup-modal-header {
      display: flex;
      justify-content: space-between;
      gap: 18px;
      padding: 22px 24px 18px;
      border-bottom: 1px solid #e5ecf5;
    }

    .setup-modal-header h1 {
      margin: 0 0 6px;
      color: #10243f;
      font-size: 1.45rem;
    }

    .setup-modal-header p {
      margin: 0;
      color: #607086;
    }

    .setup-status-pill {
      align-self: flex-start;
      white-space: nowrap;
      border-radius: 999px;
      padding: 7px 11px;
      color: #315a19;
      background: #eff8e7;
      border: 1px solid #cae7b5;
      font-weight: 700;
      font-size: 0.82rem;
    }

    .setup-progress {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 8px;
      padding: 16px 24px 0;
    }

    .setup-progress button {
      min-height: 42px;
      border: 1px solid #d6dde8;
      background: #f6f8fb;
      color: #42526a;
      border-radius: 8px;
      padding: 8px 10px;
      font-weight: 700;
      cursor: pointer;
    }

    .setup-progress button.is-active {
      background: #102a43;
      border-color: #102a43;
      color: #fff;
    }

    .setup-step {
      display: none;
      padding: 22px 24px 12px;
    }

    .setup-step.is-active {
      display: block;
    }

    .setup-step h2 {
      margin: 0 0 6px;
      color: #10243f;
    }

    .setup-modal-card label {
      display: grid;
      gap: 0.35rem;
      color: #607086;
      font-size: 0.9rem;
    }

    .setup-modal-card input,
    .setup-modal-card select {
      width: 100%;
      box-sizing: border-box;
      padding: 0.8rem 0.9rem;
      border: 1px solid #cfd7e3;
      border-radius: 10px;
      background: #f7f9fc;
      color: #10243f;
      font: inherit;
    }

    .setup-modal-card input:focus,
    .setup-modal-card select:focus {
      border-color: #4a90e2;
      background: #fff;
      outline: none;
      box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.16);
    }

    .setup-step-copy {
      margin: 0 0 18px;
      color: #607086;
    }

    .setup-area-row,
    .setup-room-row {
      display: grid;
      gap: 10px;
      align-items: end;
      margin-bottom: 10px;
    }

    .setup-area-row {
      grid-template-columns: 1fr 150px 150px auto;
    }

    .setup-room-row {
      grid-template-columns: 180px 1fr 150px 150px auto;
    }

    .setup-wifi-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
    }

    .setup-network-list {
      display: none;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 8px;
      margin-bottom: 14px;
    }

    .setup-network-list.is-visible {
      display: grid;
    }

    .setup-network-list button {
      margin: 0;
      border: 1px solid #d7e2ef;
      background: #f8fbff;
      color: #10243f;
      text-align: left;
      border-radius: 8px;
      padding: 10px;
    }

    .setup-network-list strong,
    .setup-network-list small {
      display: block;
    }

    .setup-network-list small {
      margin-top: 3px;
      color: #607086;
      font-size: 0.82rem;
    }

    .setup-footer {
      position: sticky;
      bottom: 0;
      display: flex;
      flex-wrap: wrap;
      justify-content: flex-end;
      align-items: center;
      gap: 10px;
      padding: 16px 24px 20px;
      background: #fff;
      border-top: 1px solid #e5ecf5;
    }

    .setup-footer [role="status"] {
      margin-right: auto;
      color: #607086;
      font-weight: 600;
    }

    .setup-footer button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 178px;
      min-height: 44px;
      margin: 0;
      padding: 0 18px;
      box-sizing: border-box;
      line-height: 1;
      white-space: nowrap;
    }

    @media (max-width: 760px) {
      .setup-page-backdrop {
        padding: 12px;
        align-items: start;
      }

      .setup-modal-card {
        width: 100%;
        max-height: calc(100vh - 24px);
      }

      .setup-modal-header,
      .setup-footer {
        padding-left: 16px;
        padding-right: 16px;
      }

      .setup-modal-header {
        display: grid;
      }

      .setup-progress,
      .setup-area-row,
      .setup-room-row {
        grid-template-columns: 1fr;
      }

      .setup-step {
        padding-left: 16px;
        padding-right: 16px;
      }
    }
  </style>
</head>
<body class="app-shell setup-modal-page">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>

  <main aria-hidden="true">
    <section class="home-overview">
      <div class="home-health-mark"></div>
      <div class="home-health-main">
        <div class="home-health-copy">
          <h1>HomeServer is ready for setup</h1>
          <p>Finish the first-run wizard before changing devices and services.</p>
        </div>
      </div>
      <div class="home-health-status">
        <div class="is-muted"><span>Configuration</span><strong>Waiting</strong></div>
        <div class="is-muted"><span>Rooms</span><strong>Waiting</strong></div>
      </div>
    </section>
  </main>

  <div class="setup-page-backdrop" role="presentation">
    <form id="setupWizard" class="setup-modal-card" role="dialog" aria-modal="true" aria-labelledby="setupTitle">
      <header class="setup-modal-header">
        <div>
          <h1 id="setupTitle">First-run setup</h1>
          <p>Create the first admin profile, choose the network, and define the areas and rooms for this HomeServer.</p>
        </div>
        <span class="setup-status-pill">Required before configuration changes</span>
      </header>

      <div class="setup-progress" aria-label="Setup steps">
        <button type="button" data-step-jump="0" class="is-active">Site</button>
        <button type="button" data-step-jump="1">Admin</button>
        <button type="button" data-step-jump="2">WiFi</button>
        <button type="button" data-step-jump="3">Areas & rooms</button>
        <button type="button" data-step-jump="4">Network</button>
      </div>

      <section class="setup-step is-active" data-step="0">
        <h2>Site</h2>
        <p class="setup-step-copy">This name appears in the sidebar and exported configuration.</p>
        <label>
          <span>Site name</span>
          <input id="siteName" type="text" autocomplete="off" required placeholder="HomeServer">
        </label>
      </section>

      <section class="setup-step" data-step="1">
        <h2>Admin profile</h2>
        <p class="setup-step-copy">At least one admin is required before rooms, devices, backups, and settings can be changed.</p>
        <div id="adminAlreadyConfigured" class="empty-config-message" style="display:none;">An admin profile already exists. Log in from Home or System to manage profiles.</div>
        <div id="adminSetupFields" class="notification-grid">
          <label>
            <span>Display name</span>
            <input id="adminDisplayName" type="text" autocomplete="name" placeholder="Admin">
          </label>
          <label>
            <span>Username</span>
            <input id="adminUsername" type="text" autocomplete="username" placeholder="admin">
          </label>
          <label>
            <span>Password</span>
            <input id="adminPassword" type="password" autocomplete="new-password" placeholder="At least 10 characters">
          </label>
          <label>
            <span>Confirm password</span>
            <input id="adminPasswordConfirm" type="password" autocomplete="new-password">
          </label>
        </div>
      </section>

      <section class="setup-step" data-step="2">
        <h2>WiFi</h2>
        <p class="setup-step-copy">Use scan when the host can see WiFi networks. In Docker on Windows this may not be available.</p>
        <div class="setup-wifi-toolbar">
          <button id="scanWifi" type="button" class="secondary-button">Detect WiFi networks</button>
          <span id="wifiScanStatus" role="status"></span>
        </div>
        <div id="wifiNetworkList" class="setup-network-list"></div>
        <div class="notification-grid">
          <label>
            <span>WiFi SSID</span>
            <input id="wifiSsid" type="text" autocomplete="off" placeholder="Network name">
          </label>
          <label>
            <span>WiFi password</span>
            <input id="wifiPassword" type="password" autocomplete="new-password" placeholder="Required unless open">
          </label>
          <label>
            <span>WiFi security</span>
            <select id="wifiSecurity">
              <option value="wpa2">WPA2</option>
              <option value="wpa3">WPA3</option>
              <option value="open">Open</option>
            </select>
          </label>
          <label>
            <span>WiFi country</span>
            <input id="wifiCountry" type="text" maxlength="2" autocomplete="off" placeholder="BE">
          </label>
        </div>
      </section>

      <section class="setup-step" data-step="3">
        <h2>Areas and rooms</h2>
        <p class="setup-step-copy">Areas are the big zones, such as Apartment or Greenhouse. Rooms live inside one area. You can start empty and add them later from System.</p>
        <h3>Areas</h3>
        <div id="setupAreaRows"></div>
        <button id="addArea" type="button" class="secondary-button">Add area</button>
        <h3>Rooms</h3>
        <div id="setupRoomRows"></div>
        <button id="addRoom" type="button" class="secondary-button">Add room</button>
      </section>

      <section class="setup-step" data-step="4">
        <h2>Network defaults</h2>
        <p class="setup-step-copy">These defaults are used when adding Wake-on-LAN devices later.</p>
        <div class="notification-grid">
          <label>
            <span>Default WOL broadcast</span>
            <input id="wolDefaultBroadcast" type="text" autocomplete="off" placeholder="192.168.0.255">
          </label>
          <label>
            <span>Default WOL port</span>
            <input id="wolDefaultPort" type="number" min="1" max="65535" autocomplete="off" value="9">
          </label>
        </div>
      </section>

      <footer class="setup-footer">
        <span id="setupWizardStatus" role="status"></span>
        <button id="prevStep" type="button" class="secondary-button">Back</button>
        <button id="nextStep" type="button">Next</button>
        <button id="finishSetup" type="submit">Finish setup</button>
      </footer>
    </form>
  </div>

  <script src="/js/app-shell.js?v=20260530fix11"></script>
  <script>
    const state = {step: 0, areas: [], rooms: [], adminCount: 0};
    const steps = Array.from(document.querySelectorAll('.setup-step'));
    const jumpButtons = Array.from(document.querySelectorAll('[data-step-jump]'));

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

    function setStep(step) {
      state.step = Math.max(0, Math.min(steps.length - 1, step));
      steps.forEach((element, index) => element.classList.toggle('is-active', index === state.step));
      jumpButtons.forEach((button, index) => button.classList.toggle('is-active', index === state.step));
      document.getElementById('prevStep').disabled = state.step === 0;
      document.getElementById('nextStep').style.display = state.step === steps.length - 1 ? 'none' : '';
      document.getElementById('finishSetup').style.display = state.step === steps.length - 1 ? '' : 'none';
    }


    function renderAreas() {
      const container = document.getElementById('setupAreaRows');
      if (!state.areas.length) {
        container.innerHTML = '<p class="empty-config-message">No areas configured.</p>';
        return;
      }

      container.innerHTML = state.areas.map((area, index) => `
        <div class="setup-area-row" data-area-index="${index}">
          <label>
            <span>Name</span>
            <input data-area-name type="text" value="${escapeHtml(area.areaName)}" autocomplete="off">
          </label>
          <label>
            <span>Type</span>
            <select data-area-type>
              <option value="generic"${area.areaType === 'generic' ? ' selected' : ''}>Generic</option>
              <option value="living_space"${area.areaType === 'living_space' ? ' selected' : ''}>Living space</option>
              <option value="greenhouse"${area.areaType === 'greenhouse' ? ' selected' : ''}>Greenhouse</option>
              <option value="utility"${area.areaType === 'utility' ? ' selected' : ''}>Utility</option>
            </select>
          </label>
          <label>
            <span>Icon</span>
            <select data-area-icon>
              <option value="home"${(area.areaIcon || 'home') === 'home' ? ' selected' : ''}>Home</option>
              <option value="apartment"${area.areaIcon === 'apartment' ? ' selected' : ''}>Apartment</option>
              <option value="greenhouse"${area.areaIcon === 'greenhouse' ? ' selected' : ''}>Greenhouse</option>
              <option value="server"${area.areaIcon === 'server' ? ' selected' : ''}>Equipment</option>
              <option value="devices"${area.areaIcon === 'devices' ? ' selected' : ''}>Devices</option>
            </select>
          </label>
          <button type="button" class="danger-button" data-remove-area="${index}">Remove</button>
        </div>
      `).join('');

      container.querySelectorAll('[data-area-index]').forEach((row) => {
        const index = Number(row.dataset.areaIndex);
        const name = row.querySelector('[data-area-name]');
        const type = row.querySelector('[data-area-type]');
        const icon = row.querySelector('[data-area-icon]');
        name.addEventListener('input', () => {
          const previousKey = state.areas[index].areaKey;
          state.areas[index].areaName = name.value;
          state.areas[index].areaKey = normalizeKey(name.value);
          state.rooms.forEach((room) => {
            if (room.areaKey === previousKey) room.areaKey = state.areas[index].areaKey;
          });
          renderRooms();
        });
        type.addEventListener('change', () => {
          state.areas[index].areaType = type.value;
          if (type.value === 'greenhouse') icon.value = 'greenhouse';
          else if (type.value === 'living_space') icon.value = 'apartment';
          else if (type.value === 'utility') icon.value = 'server';
          else icon.value = 'home';
          state.areas[index].areaIcon = icon.value;
        });
        icon.addEventListener('change', () => {
          state.areas[index].areaIcon = icon.value;
        });
      });

      container.querySelectorAll('[data-remove-area]').forEach((button) => {
        button.addEventListener('click', () => {
          const removed = state.areas.splice(Number(button.dataset.removeArea), 1)[0];
          state.rooms.forEach((room) => {
            if (room.areaKey === removed?.areaKey) room.areaKey = state.areas[0]?.areaKey || '';
          });
          renderAreas();
          renderRooms();
        });
      });
    }

    function renderRooms() {
      const container = document.getElementById('setupRoomRows');
      if (!state.rooms.length) {
        container.innerHTML = '<p class="empty-config-message">No rooms configured.</p>';
        return;
      }

      container.innerHTML = state.rooms.map((room, index) => `
        <div class="setup-room-row" data-room-index="${index}">
          <label>
            <span>Area</span>
            <select data-room-area>
              ${state.areas.map((area) => `<option value="${escapeHtml(area.areaKey)}"${room.areaKey === area.areaKey ? ' selected' : ''}>${escapeHtml(area.areaName || area.areaKey)}</option>`).join('')}
            </select>
          </label>
          <label>
            <span>Name</span>
            <input data-room-name type="text" value="${escapeHtml(room.roomName)}" autocomplete="off">
          </label>
          <label>
            <span>Type</span>
            <select data-room-type>
              <option value="generic"${room.roomType === 'generic' ? ' selected' : ''}>Generic</option>
              <option value="living_space"${room.roomType === 'living_space' ? ' selected' : ''}>Living space</option>
              <option value="greenhouse"${room.roomType === 'greenhouse' ? ' selected' : ''}>Greenhouse</option>
              <option value="utility"${room.roomType === 'utility' ? ' selected' : ''}>Utility</option>
            </select>
          </label>
          <label>
            <span>Icon</span>
            <select data-room-icon>
              <option value="home"${(room.roomIcon || 'home') === 'home' ? ' selected' : ''}>Home</option>
              <option value="apartment"${room.roomIcon === 'apartment' ? ' selected' : ''}>Building</option>
              <option value="greenhouse"${room.roomIcon === 'greenhouse' ? ' selected' : ''}>Greenhouse</option>
              <option value="server"${room.roomIcon === 'server' ? ' selected' : ''}>Equipment</option>
              <option value="devices"${room.roomIcon === 'devices' ? ' selected' : ''}>Devices</option>
              <option value="printer"${room.roomIcon === 'printer' ? ' selected' : ''}>Printer</option>
              <option value="bed"${room.roomIcon === 'bed' ? ' selected' : ''}>Bedroom</option>
              <option value="car"${room.roomIcon === 'car' ? ' selected' : ''}>Garage</option>
              <option value="table"${room.roomIcon === 'table' ? ' selected' : ''}>Dining</option>
              <option value="computer"${room.roomIcon === 'computer' ? ' selected' : ''}>Office</option>
            </select>
          </label>
          <button type="button" class="danger-button" data-remove-room="${index}">Remove</button>
        </div>
      `).join('');

      container.querySelectorAll('[data-room-index]').forEach((row) => {
        const index = Number(row.dataset.roomIndex);
        const area = row.querySelector('[data-room-area]');
        const name = row.querySelector('[data-room-name]');
        const type = row.querySelector('[data-room-type]');
        const icon = row.querySelector('[data-room-icon]');
        if (area) area.addEventListener('change', () => { state.rooms[index].areaKey = area.value; });
        name.addEventListener('input', () => {
          state.rooms[index].roomName = name.value;
          state.rooms[index].roomKey = normalizeKey(name.value);
        });
        type.addEventListener('change', () => {
          state.rooms[index].roomType = type.value;
          if (type.value === 'greenhouse') icon.value = 'greenhouse';
          else if (type.value === 'living_space') icon.value = 'apartment';
          else if (type.value === 'utility') icon.value = 'server';
          else icon.value = 'home';
          state.rooms[index].roomIcon = icon.value;
        });
        icon.addEventListener('change', () => {
          state.rooms[index].roomIcon = icon.value;
        });
      });

      container.querySelectorAll('[data-remove-room]').forEach((button) => {
        button.addEventListener('click', () => {
          state.rooms.splice(Number(button.dataset.removeRoom), 1);
          renderRooms();
        });
      });
    }

    function securityFromScanLabel(security) {
      const label = String(security || '').toLowerCase();
      if (!label || label.includes('open') || label.includes('--')) return 'open';
      if (label.includes('wpa3')) return 'wpa3';
      return 'wpa2';
    }

    function renderWifiNetworks(networks) {
      const list = document.getElementById('wifiNetworkList');
      list.innerHTML = networks.map((network) => `
        <button type="button" data-ssid="${escapeHtml(network.ssid)}" data-security="${escapeHtml(securityFromScanLabel(network.security))}">
          <strong>${escapeHtml(network.ssid)}</strong>
          <small>${escapeHtml(network.security || 'Unknown security')}${network.signal !== null && network.signal !== undefined ? ` · ${escapeHtml(network.signal)}%` : ''}</small>
        </button>
      `).join('');
      list.classList.toggle('is-visible', networks.length > 0);
      list.querySelectorAll('button[data-ssid]').forEach((button) => {
        button.addEventListener('click', () => {
          document.getElementById('wifiSsid').value = button.dataset.ssid || '';
          document.getElementById('wifiSecurity').value = button.dataset.security || 'wpa2';
          document.getElementById('wifiPassword').focus();
        });
      });
    }

    async function scanWifiNetworks() {
      const status = document.getElementById('wifiScanStatus');
      status.textContent = 'Scanning...';
      try {
        const response = await fetch('/php/system/wifi-networks.php', {cache: 'no-store'});
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to scan WiFi networks');
        }
        renderWifiNetworks(data.networks || []);
        status.textContent = (data.networks || []).length
          ? `Found ${(data.networks || []).length} network(s)`
          : (data.message || 'No networks found');
      } catch (error) {
        status.textContent = error.message || 'Unable to scan WiFi networks';
      }
    }

    async function loadSetup() {
      const response = await fetch('/php/system/setup.php', {cache: 'no-store'});
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Unable to load setup');
      }

      document.getElementById('siteName').value = data.settings.setup_site_name || 'HomeServer';
      document.getElementById('wifiSsid').value = data.settings.wifi_ssid || '';
      document.getElementById('wifiSecurity').value = data.settings.wifi_security || 'wpa2';
      document.getElementById('wifiCountry').value = data.settings.wifi_country || 'BE';
      document.getElementById('wolDefaultBroadcast').value = data.settings.wol_default_broadcast || '192.168.0.255';
      document.getElementById('wolDefaultPort').value = data.settings.wol_default_port || '9';
      state.adminCount = Number(data.adminCount || 0);
      document.getElementById('adminSetupFields').style.display = state.adminCount > 0 ? 'none' : 'grid';
      document.getElementById('adminAlreadyConfigured').style.display = state.adminCount > 0 ? 'block' : 'none';
      state.areas = (data.areas || []).map((area) => ({
        areaName: area.areaName,
        areaKey: area.areaKey || normalizeKey(area.areaName),
        areaType: area.areaType || 'generic',
        areaIcon: area.areaIcon || 'home',
        enabled: area.enabled !== false
      }));
      state.rooms = (data.rooms || []).map((room) => ({
        areaKey: room.areaKey || state.areas[0]?.areaKey || '',
        roomName: room.roomName,
        roomKey: room.roomKey || normalizeKey(room.roomName),
        roomType: room.roomType || 'generic',
        roomIcon: room.roomIcon || 'home',
        enabled: room.enabled !== false
      }));
      renderAreas();
      renderRooms();
    }

    document.getElementById('prevStep').addEventListener('click', () => setStep(state.step - 1));
    document.getElementById('nextStep').addEventListener('click', () => setStep(state.step + 1));
    jumpButtons.forEach((button) => button.addEventListener('click', () => setStep(Number(button.dataset.stepJump))));
    document.getElementById('addArea').addEventListener('click', () => {
      state.areas.push({areaName: '', areaKey: '', areaType: 'generic', areaIcon: 'home', enabled: true});
      renderAreas();
      renderRooms();
    });
    document.getElementById('addRoom').addEventListener('click', () => {
      state.rooms.push({areaKey: state.areas[0]?.areaKey || '', roomName: '', roomKey: '', roomType: 'generic', roomIcon: 'home', enabled: true});
      renderRooms();
    });
    document.getElementById('scanWifi').addEventListener('click', scanWifiNetworks);

    document.getElementById('setupWizard').addEventListener('submit', async (event) => {
      event.preventDefault();
      const status = document.getElementById('setupWizardStatus');
      status.textContent = 'Saving...';
      try {
        const adminPassword = document.getElementById('adminPassword').value;
        const adminPasswordConfirm = document.getElementById('adminPasswordConfirm').value;
        const wifiSecurity = document.getElementById('wifiSecurity').value;
        const wifiPassword = document.getElementById('wifiPassword').value;
        if (state.adminCount === 0 && adminPassword !== adminPasswordConfirm) {
          throw new Error('Admin passwords do not match');
        }
        if (wifiSecurity !== 'open' && !wifiPassword.trim()) {
          throw new Error('Enter the WiFi password or choose Open security');
        }
        const response = await fetch('/php/system/setup.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            siteName: document.getElementById('siteName').value,
            wifiSsid: document.getElementById('wifiSsid').value,
            wifiPassword,
            wifiSecurity,
            wifiCountry: document.getElementById('wifiCountry').value,
            wolDefaultBroadcast: document.getElementById('wolDefaultBroadcast').value,
            wolDefaultPort: document.getElementById('wolDefaultPort').value,
            setupCompleted: true,
            areas: state.areas
              .filter((area) => area.areaName.trim())
              .map((area) => ({
                areaName: area.areaName.trim(),
                areaKey: normalizeKey(area.areaKey || area.areaName),
                areaType: area.areaType,
                areaIcon: area.areaIcon || 'home',
                enabled: true
              })),
            adminProfile: state.adminCount === 0 ? {
              displayName: document.getElementById('adminDisplayName').value,
              username: normalizeKey(document.getElementById('adminUsername').value),
              password: adminPassword
            } : null,
            rooms: state.rooms
              .filter((room) => room.roomName.trim())
              .map((room) => ({
                areaKey: normalizeKey(room.areaKey),
                roomName: room.roomName.trim(),
                roomKey: normalizeKey(room.roomKey || room.roomName),
                roomType: room.roomType,
                roomIcon: room.roomIcon || 'home',
                enabled: true
              }))
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to save setup');
        }
        status.textContent = 'Setup saved';
        window.location.href = '/';
      } catch (error) {
        status.textContent = error.message || 'Unable to save setup';
      }
    });

    loadSetup().catch((error) => {
      document.getElementById('setupWizardStatus').textContent = error.message;
    });
    setStep(0);
  </script>
</body>
</html>
