const climateSummary = document.getElementById('overviewClimateState');
const printerSummary = document.getElementById('overviewPrinterState');
const infraSummary = document.getElementById('overviewInfraState');
const homeHealthTitle = document.getElementById('homeHealthTitle');
const homeHealthSubtitle = document.getElementById('homeHealthSubtitle');
const climateRow = document.getElementById('overviewClimateRow');
const infraRow = document.getElementById('overviewInfraRow');
const backupRow = document.getElementById('overviewBackupRow');
const updateRow = document.getElementById('overviewUpdateRow');
const nasChip = document.getElementById('overviewNasChip');
const ubuntuChip = document.getElementById('overviewUbuntuChip');
const hostChipContainer = document.querySelector('.home-health-hosts');
let dynamicWolDevices = [];
const dashboardModeStorageKey = 'homeserver.dashboardDisplayMode';

function normalizeAdminUsername(value) {
  return String(value || '').trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
}

function areaHref(area) {
  return `/ap/?area=${encodeURIComponent(area.areaKey || '')}`;
}


function roomIconSvg(room) {
  const icon = String(room.roomIcon || '').toLowerCase();
  const type = String(room.roomType || '').toLowerCase();
  const defaultIcon = room.roomKey === 'greenhouse' || type === 'greenhouse'
    ? 'greenhouse'
    : room.roomKey === 'apartment' || type === 'living_space'
      ? 'apartment'
      : type === 'utility'
        ? 'server'
        : 'home';
  const selectedIcon = icon || defaultIcon;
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
  return icons[selectedIcon] || icons.home;
}


function setText(id, value) {
  const element = document.getElementById(id);
  if (element) {
    element.textContent = value;
  }
}

function hasValue(value) {
  return value !== null && value !== undefined && value !== '';
}

function formatTemperature(value) {
  return hasValue(value) && value !== '-' ? `${value} ${String.fromCharCode(176)}C` : '-';
}

function formatHumidity(value, suffix = ' %') {
  return hasValue(value) && value !== '-' ? `${value}${suffix}` : '-';
}

function setStatusRowState(row, state) {
  if (!row) return;
  row.classList.remove('is-ok', 'is-warning', 'is-muted', 'is-loading');
  row.classList.add(state);
}

function setHostChipState(chip, text, state) {
  if (!chip) return;
  chip.classList.remove('is-ok', 'is-warning', 'is-muted', 'is-loading', 'is-waking');
  chip.classList.add(state);
  const label = chip.querySelector('strong');
  if (label) {
    label.textContent = text;
  }
}

function hostChipId(deviceKey) {
  return `overviewWolChip-${String(deviceKey).replace(/[^a-z0-9_-]/gi, '-')}`;
}

async function loadConfiguredInfrastructureHosts() {
  try {
    const data = window.getRuntimeConfig
      ? await window.getRuntimeConfig()
      : await fetch('/php/system/runtime-config.php').then((response) => response.json());
    dynamicWolDevices = (data.wolDevices || []).filter((device) => device.enabled && device.host);

    if (hostChipContainer) {
      hostChipContainer.innerHTML = dynamicWolDevices.length
        ? dynamicWolDevices.map((device) => `
            <div id="${hostChipId(device.deviceKey)}" class="is-loading" data-dynamic-wol-chip="${escapeHtml(device.deviceKey)}">
              <span>#</span><small>${escapeHtml(device.displayName || device.deviceKey)}</small><strong>Checking…</strong>
            </div>
          `).join('')
        : '<div class="is-muted"><span>#</span><small>Infrastructure</small><strong>No WOL devices</strong></div>';
    }

    renderHomeInfrastructureList();
    checkDynamicWolHosts();
  } catch (_) {
    if (hostChipContainer) hostChipContainer.innerHTML = '<div class="is-warning"><span>#</span><small>Infrastructure</small><strong>Unavailable</strong></div>';
  }
}

function renderHomeInfrastructureList() {
  const list = document.getElementById('homeInfrastructureList');
  if (!list) return;
  const devices = dynamicWolDevices || [];
  list.innerHTML = devices.length
    ? devices.map((device) => `
        <div data-home-infra-device="${escapeHtml(device.deviceKey)}">
          <span>${escapeHtml(device.displayName || device.deviceKey)}</span>
          <strong>Checking…</strong>
          <div class="service-actions">
            ${device.host ? `<a href="http://${escapeHtml(device.host)}" target="_blank" rel="noreferrer">Open</a>` : ''}
            <button type="button" data-home-infra-wake="${escapeHtml(device.deviceKey)}">Wake</button>
          </div>
        </div>
      `).join('')
    : '<div><span>No WOL devices</span><strong>Configure in System</strong></div>';
  list.querySelectorAll('[data-home-infra-wake]').forEach((button) => {
    button.addEventListener('click', async () => {
      const row = button.closest('[data-home-infra-device]');
      const status = row?.querySelector('strong');
      if (status) status.textContent = 'Sending wake…';
      try {
        const response = await fetch(`/php/system/wake.php?target=${encodeURIComponent(button.dataset.homeInfraWake)}`);
        if (!response.ok) throw new Error(await response.text() || 'Wake failed');
        if (status) status.textContent = 'Waking…';
      } catch (error) {
        if (status) status.textContent = error.message || 'Wake failed';
      }
    });
  });
}


async function loadHomeAdminPanel() {
  const form = document.getElementById('homeAdminLoginForm');
  const loggedIn = document.getElementById('homeAdminLoggedIn');
  const name = document.getElementById('homeAdminName');
  const message = document.getElementById('homeAdminMessage');
  const setupLink = document.getElementById('homeAdminSetupLink');
  if (!form || !loggedIn || !message) return;

  try {
    const data = window.getAdminSession
      ? await window.getAdminSession({maxAgeMs: 0})
      : await fetch('/php/system/admin-session.php', {cache: 'no-store'}).then((response) => response.json());
    const profile = data.profile || null;
    form.hidden = Boolean(profile) || Number(data.adminCount || 0) === 0;
    loggedIn.hidden = !profile;
    if (setupLink) setupLink.hidden = Number(data.adminCount || 0) !== 0;
    if (profile) {
      if (name) name.textContent = `Logged in as ${profile.displayName || profile.username}`;
      message.textContent = 'Configuration changes are unlocked for this browser session.';
    } else if (Number(data.adminCount || 0) === 0) {
      message.textContent = 'Create the first admin profile to unlock configuration changes.';
    } else {
      message.textContent = 'Log in to change rooms, devices, backups, and system settings.';
    }
  } catch (_) {
    message.textContent = 'Admin login is unavailable.';
  }
}

function setDashboardMode(mode, {persist = true} = {}) {
  const selected = mode === 'scada' ? 'scada' : 'standard';
  document.body.dataset.dashboardMode = selected;
  document.querySelectorAll('[data-dashboard-view]').forEach((button) => {
    const active = button.dataset.dashboardView === selected;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
  if (persist) {
    localStorage.setItem(dashboardModeStorageKey, selected);
  }
}

async function loadDashboardMode() {
  let configuredMode = 'standard';
  try {
    const data = window.getRuntimeConfig
      ? await window.getRuntimeConfig()
      : await fetch('/php/system/runtime-config.php').then((response) => response.json());
    configuredMode = data.settings?.dashboard_display_mode === 'scada' ? 'scada' : 'standard';
  } catch (_) {}
  setDashboardMode(localStorage.getItem(dashboardModeStorageKey) || configuredMode, {persist: false});
}

function setupDashboardModeControls() {
  document.querySelectorAll('[data-dashboard-view]').forEach((button) => {
    button.addEventListener('click', () => setDashboardMode(button.dataset.dashboardView || 'standard'));
  });
}

async function renderHomeAreaCards() {
  const grid = document.querySelector('.quick-access-grid');
  const carousel = document.getElementById('homeAreaScadaCarousel');
  if (!grid && !carousel) return;

  try {
    const data = window.getRuntimeConfig
      ? await window.getRuntimeConfig()
      : await fetch('/php/system/runtime-config.php').then((response) => response.json());
    const areas = (data.areas || []).filter((area) => area.enabled !== false);

    grid?.querySelectorAll('[data-runtime-area-card]').forEach((element) => element.remove());
    const insertBefore = grid?.querySelector('[href="/printer/"]') || null;
    areas.forEach((area) => {
      if (!grid) return;
      const link = document.createElement('a');
      link.href = areaHref(area);
      link.dataset.runtimeAreaCard = area.areaKey;
      link.innerHTML = `
        <span class="room-card-mark"></span>
        <span></span>
        <strong>Rooms, devices, and controls</strong>
      `;
      link.querySelector('.room-card-mark').innerHTML = roomIconSvg({
        roomIcon: area.areaIcon,
        roomType: area.areaType,
        roomKey: area.areaKey,
      });
      link.querySelector('span:nth-of-type(2)').textContent = area.areaName || area.areaKey;
      grid.insertBefore(link, insertBefore);
    });

    if (carousel && window.HomeServerScada) {
      window.homeScadaController = window.HomeServerScada.initOverview({container: carousel});
    } else if (carousel) {
      carousel.innerHTML = '<div class="scada-error">SCADA module unavailable.</div>';
    }
  } catch (error) {
    if (carousel) carousel.innerHTML = '<div class="scada-error">Unable to load area SCADA views.</div>';
  }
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

async function checkDynamicWolHosts() {
  await Promise.all(dynamicWolDevices.map(async (device) => {
    const chip = document.getElementById(hostChipId(device.deviceKey));
    const infraRow = document.querySelector(`[data-home-infra-device="${CSS.escape(device.deviceKey)}"] strong`);
    try {
      const response = await fetch(`/php/system/ping.php?target=${encodeURIComponent(device.deviceKey)}`, {cache: 'no-store'});
      const status = await response.text();
      const online = status.includes('online');
      setHostChipState(chip, online ? 'Online' : 'Offline', online ? 'is-ok' : 'is-muted');
      if (infraRow) infraRow.textContent = online ? 'Online' : 'Offline';
    } catch (_) {
      setHostChipState(chip, 'Error', 'is-warning');
      if (infraRow) infraRow.textContent = 'Error';
    }
  }));
  const onlineCount = dynamicWolDevices.filter((device) => {
    const chip = document.getElementById(hostChipId(device.deviceKey));
    return chip?.querySelector('strong')?.textContent === 'Online';
  }).length;
  infraSummary.textContent = dynamicWolDevices.length ? `${onlineCount}/${dynamicWolDevices.length} online` : 'No WOL devices';
  setStatusRowState(infraRow, dynamicWolDevices.length === 0 || onlineCount === dynamicWolDevices.length ? 'is-ok' : 'is-warning');
  updateHomeHealthSummary();
}


async function loadHomeClimate() {
  try {
    const [dashboardRes, roomRes] = await Promise.all([
      window.getDashboardData
        ? window.getDashboardData()
        : fetch('/php/system/dashboard-data.php').then((response) => response.json()),
      fetch('/php/airco/get_room_temphum.php')
    ]);
    const dashboard = dashboardRes;
    const room = await roomRes.json();

    const livingTemp = dashboard.tempInt;
    const livingHum = dashboard.humInt;
    const roomTemp = room.tempRoom;
    const roomHum = room.humRoom;

    setText('tempInt', formatTemperature(livingTemp));
    setText('humInt', formatHumidity(livingHum, ' % humidity'));
    setText('tempInt2', formatTemperature(roomTemp));
    setText('humInt2', formatHumidity(roomHum, ' % humidity'));
    setText('overviewApartmentTemp', formatTemperature(livingTemp));
    setText('overviewApartmentHumidity', formatHumidity(livingHum));
    setText('scadaApartmentTemp', formatTemperature(livingTemp));
    setText('scadaApartmentHumidity', formatHumidity(livingHum, ' % humidity'));
    setText('tempExt', formatTemperature(dashboard.tempExt));
    setText('weatherIcon', dashboard.weather && window.getWeatherIcon ? window.getWeatherIcon(dashboard.weather) : '-');
    setText('solarIntensity', hasValue(dashboard.solarIntensity ?? dashboard.intExt) ? `${dashboard.solarIntensity ?? dashboard.intExt} % solar` : '- solar');

    climateSummary.textContent = dashboard.source === 'tado'
      ? (dashboard.staleWeatherFallback ? 'Stale Tado' : 'All OK')
      : 'Tado unavailable';
    setStatusRowState(climateRow, dashboard.source === 'tado' ? 'is-ok' : 'is-warning');
  } catch (err) {
    climateSummary.textContent = 'Unavailable';
    setStatusRowState(climateRow, 'is-warning');
  }

  updateHomeHealthSummary();
}

async function loadHomeCropNames() {
  try {
    const res = await fetch('/gh/php/get-crop-names.php');
    const data = await res.json();
    setText('homeCropName1', data.name1 || 'Set 1');
    setText('homeCropName2', data.name2 || 'Set 2');
  } catch (err) {
    setText('homeCropName1', 'Set 1');
    setText('homeCropName2', 'Set 2');
  }
}

async function loadGreenhouseSummary() {
  try {
    const res = await fetch('/gh/php/get-dashboard-status.php');
    const data = await res.json();
    setText('ghTemp1', formatTemperature(data.temp1));
    setText('ghHum1', formatHumidity(data.hum1, ' % humidity'));
    setText('ghSoil1', `${data.analog1 ?? '-'} ${data.soilUnit1 || 'soil'}`);
    setText('ghTemp2', formatTemperature(data.temp2));
    setText('ghHum2', formatHumidity(data.hum2, ' % humidity'));
    setText('ghSoil2', `${data.analog2 ?? '-'} ${data.soilUnit2 || 'soil'}`);
    setText('ghLights', `${data.led1State ?? '-'} / ${data.led2State ?? '-'}`);
    setText('ghSampleRate', `${data.sampleRate ?? '-'} s sample`);
    setText('overviewGreenhouseState', data.healthLabel || 'Unavailable');
    setText('scadaGreenhouseState', data.healthLabel || 'Unavailable');
    setText('scadaGreenhouseDetail', `T1 ${formatTemperature(data.temp1)} / T2 ${formatTemperature(data.temp2)}`);
  } catch (err) {
    setText('ghLights', 'Unavailable');
    setText('overviewGreenhouseState', 'Unavailable');
    setText('scadaGreenhouseState', 'Unavailable');
    setText('scadaGreenhouseDetail', 'Sensors unavailable');
  }

  updateHomeHealthSummary();
}

async function loadPrinterSummary() {
  try {
    const res = await fetch('/php/printer/status.php');
    const data = await res.json();
    const status = data.status;
    const detailLabel = !status.serverReachable
      ? 'CUPS unavailable'
      : !status.configured
        ? 'Not configured'
        : !status.queueReachable
          ? 'Queue unavailable'
          : 'Ready';
    const overviewLabel = !status.serverReachable
      ? 'Unavailable'
      : !status.configured
        ? 'Setup needed'
        : !status.queueReachable
          ? 'Unavailable'
          : 'Ready';
    printerSummary.textContent = overviewLabel;
    setText('printerInlineStatus', detailLabel);
    setText('scadaPrinterState', detailLabel);
  } catch (err) {
    printerSummary.textContent = 'Unavailable';
    setText('printerInlineStatus', 'Unavailable');
    setText('scadaPrinterState', 'Unavailable');
  }

  updateHomeHealthSummary();
}

async function loadUpcomingActions() {
  const list = document.getElementById('upcomingActions');
  try {
    const res = await fetch('/php/system/upcoming-actions.php');
    const data = await res.json();
    const actions = Array.isArray(data) ? data : (data.actions || []);
    list.innerHTML = '';
    if (!actions.length) {
      list.innerHTML = '<li>No remaining scheduled actions today.</li>';
      return;
    }

    actions.forEach((row) => {
      const item = document.createElement('li');
      const label = document.createElement('strong');
      label.textContent = row.section ? `${row.section}: ${row.title}` : row.title;
      const meta = document.createElement('span');
      meta.textContent = row.detail ? `${row.time} · ${row.detail}` : row.time;
      item.append(label, meta);
      list.appendChild(item);
    });
  } catch (err) {
    list.innerHTML = '<li>Unable to load scheduled actions.</li>';
  }
}

async function loadRuntimeHealth() {
  try {
    const data = window.getSystemHealth
      ? await window.getSystemHealth()
      : await fetch('/php/system/health.php').then((response) => response.json());
    const backupStatus = data.backups?.status || 'not-configured';
    const updateLabel = data.updates?.label || data.version || 'Unknown';

    if (backupStatus === 'fresh') {
      setText('overviewBackupState', 'Fresh');
      setText('scadaBackupState', 'Fresh');
      setStatusRowState(backupRow, 'is-ok');
    } else if (backupStatus === 'stale') {
      setText('overviewBackupState', 'Stale');
      setText('scadaBackupState', 'Stale');
      setStatusRowState(backupRow, 'is-warning');
    } else {
      setText('overviewBackupState', 'Not configured');
      setText('scadaBackupState', 'Not configured');
      setStatusRowState(backupRow, 'is-muted');
    }

    setText('overviewUpdateState', updateLabel);
    setText('scadaUpdateState', updateLabel);
    setStatusRowState(updateRow, 'is-muted');
  } catch (error) {
    setText('overviewBackupState', 'Unavailable');
    setText('scadaBackupState', 'Unavailable');
    setStatusRowState(backupRow, 'is-warning');
    setText('overviewUpdateState', 'Unavailable');
    setText('scadaUpdateState', 'Unavailable');
    setStatusRowState(updateRow, 'is-warning');
  }
}

function updateInfrastructureSummary() {
  // Infrastructure is now driven by configured Wake-on-LAN devices, not hardcoded NAS/server rows.
  checkDynamicWolHosts();
}


function updateHomeHealthSummary() {
  const printer = printerSummary?.textContent || '';
  const climate = climateSummary?.textContent || '';
  const greenhouse = document.getElementById('overviewGreenhouseState')?.textContent || '';

  const healthy =
    printer === 'Ready' &&
    climate !== 'Unavailable' &&
    greenhouse === 'Good';

  if (healthy) {
    homeHealthTitle.textContent = 'Home is running well';
    homeHealthSubtitle.textContent = 'All tracked systems are operational.';
    setText('scadaOverallState', 'Home is running well');
    return;
  }

  const needsAttention =
    printer.includes('Unavailable') ||
    climate === 'Unavailable' ||
    ['Controller offline', 'Unavailable'].includes(greenhouse);

  if (needsAttention) {
    homeHealthTitle.textContent = 'Home needs attention';
    homeHealthSubtitle.textContent = 'One or more tracked systems need review.';
    setText('scadaOverallState', 'Home needs attention');
    return;
  }

  homeHealthTitle.textContent = 'Checking home status';
  homeHealthSubtitle.textContent = 'Collecting the latest system information.';
  setText('scadaOverallState', 'Collecting telemetry');
}

document.addEventListener('DOMContentLoaded', () => {
  setupDashboardModeControls();
  loadDashboardMode();
  const adminForm = document.getElementById('homeAdminLoginForm');
  adminForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const status = document.getElementById('homeAdminStatus');
    status.textContent = 'Logging in...';
    try {
      const response = await fetch('/php/system/admin-session.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          username: normalizeAdminUsername(document.getElementById('homeAdminUsername').value),
          password: document.getElementById('homeAdminPassword').value
        })
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Unable to log in');
      }
      document.getElementById('homeAdminPassword').value = '';
      status.textContent = 'Logged in';
      if (window.refreshAppAuth) await window.refreshAppAuth();
      await loadHomeAdminPanel();
    } catch (error) {
      status.textContent = error.message || 'Unable to log in';
    }
  });

  document.getElementById('homeAdminLogout')?.addEventListener('click', async () => {
    const status = document.getElementById('homeAdminStatus');
    status.textContent = 'Logging out...';
    try {
      await fetch('/php/system/admin-session.php', {method: 'DELETE'});
      status.textContent = 'Logged out';
      if (window.refreshAppAuth) await window.refreshAppAuth();
      await loadHomeAdminPanel();
    } catch (_) {
      status.textContent = 'Unable to log out';
    }
  });

  loadHomeAdminPanel();
  renderHomeAreaCards();
  loadConfiguredInfrastructureHosts();
  loadHomeCropNames();
  loadHomeClimate();
  loadGreenhouseSummary();
  loadPrinterSummary();
  loadUpcomingActions();
  loadRuntimeHealth();
  updateInfrastructureSummary();
  setInterval(loadHomeClimate, 30000);
  setInterval(loadGreenhouseSummary, 30000);
  setInterval(loadPrinterSummary, 30000);
  setInterval(loadUpcomingActions, 30000);
  setInterval(loadRuntimeHealth, 300000);
  setInterval(loadHomeCropNames, 300000);
  setInterval(checkDynamicWolHosts, 30000);
  setInterval(updateInfrastructureSummary, 3000);
});
