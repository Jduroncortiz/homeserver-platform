let deviceRegistryRows = [];
let deviceRegistryRooms = [];
let deviceRegistryLoaded = false;

const deviceRegistryState = new Map();
let deviceRegistryRefreshTimer = null;

const deviceIconOptions = [
  ['dot', 'Dot'],
  ['power', 'Power'],
  ['snowflake', 'Airco'],
  ['home', 'Home'],
  ['apartment', 'Building'],
  ['greenhouse', 'Greenhouse'],
  ['server', 'Equipment'],
  ['devices', 'Devices'],
  ['printer', 'Printer'],
  ['bed', 'Bedroom'],
  ['car', 'Car'],
  ['table', 'Dining'],
  ['computer', 'Office'],
  ['garage', 'Garage'],
  ['light', 'Light'],
  ['thermometer', 'Climate'],
  ['fan', 'Fan'],
  ['plug', 'Plug'],
  ['wifi', 'Network'],
  ['leaf', 'Plant'],
];

const deviceIconOptionSet = new Set(deviceIconOptions.map(([value]) => value));

function deviceRegistrySortValue(device) {
  const value = Number(device.display_order ?? device.displayOrder ?? 100);
  return Number.isFinite(value) ? value : 100;
}

function sortDeviceRegistryRows(rows) {
  return [...rows].sort((a, b) => {
    const aRoom = a.room_id === null || a.room_id === undefined ? 999999 : Number(a.room_display_order ?? 9999);
    const bRoom = b.room_id === null || b.room_id === undefined ? 999999 : Number(b.room_display_order ?? 9999);
    return aRoom - bRoom
      || deviceRegistrySortValue(a) - deviceRegistrySortValue(b)
      || normalizeDeviceName(a.device_name || a.device_id).localeCompare(normalizeDeviceName(b.device_name || b.device_id))
      || String(a.device_id || '').localeCompare(String(b.device_id || ''));
  });
}

function escapeDeviceHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[character]));
}

function deviceTypeText(device) {
  return `${device.device_type || ''} ${device.type || ''}`.toLowerCase();
}

function deviceIsSwitch(device) {
  return deviceTypeText(device).includes('switch');
}

function deviceIsAirco(device) {
  return String(device.device_id || '').toLowerCase().includes('airco') || deviceTypeText(device).includes('airco');
}

function deviceIconSvg(iconName) {
  const icon = String(iconName || 'dot').toLowerCase();
  const icons = {
    power: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v9"/><path d="M6.7 6.7a7.5 7.5 0 1 0 10.6 0"/></svg>',
    snowflake: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v18"/><path d="M5 7.5l14 9"/><path d="M19 7.5l-14 9"/><path d="m8.5 5.5 3.5 2 3.5-2"/><path d="m8.5 18.5 3.5-2 3.5 2"/><path d="m4.6 11 3.6-.2 1.6-3.2"/><path d="m19.4 13-3.6.2-1.6 3.2"/><path d="m19.4 11-3.6-.2-1.6-3.2"/><path d="m4.6 13 3.6.2 1.6 3.2"/></svg>',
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

  if (icon === 'dot') {
    return '<span class="device-icon-dot" aria-hidden="true"></span>';
  }

  return icons[icon] || '<span class="device-icon-dot" aria-hidden="true"></span>';
}

function normalizeDeviceIcon(device) {
  const raw = String(device.device_icon || device.deviceIcon || '').trim().toLowerCase();
  if (deviceIconOptionSet.has(raw)) return raw;
  if (deviceIsAirco(device)) return 'snowflake';
  if (deviceIsSwitch(device)) return 'power';
  return 'dot';
}

function deviceIconLabel(iconName) {
  return deviceIconOptions.find(([value]) => value === iconName)?.[1] || 'Dot';
}

function deviceIconSelectHtml(device) {
  const selected = normalizeDeviceIcon(device);
  const options = deviceIconOptions
    .map(([value, label]) => `<option value="${escapeDeviceHtml(value)}"${selected === value ? ' selected' : ''}>${escapeDeviceHtml(label)}</option>`)
    .join('');
  return `<select class="device-icon-select" aria-label="Icon for ${escapeDeviceHtml(device.device_name || device.device_id)}">${options}</select>`;
}

function updateDeviceIconDom(card, iconName) {
  const safeIcon = deviceIconOptionSet.has(String(iconName || '').toLowerCase()) ? String(iconName).toLowerCase() : 'dot';
  card.querySelectorAll('[data-live-device-icon]').forEach((el) => {
    el.innerHTML = deviceIconSvg(safeIcon);
    el.setAttribute('aria-label', deviceIconLabel(safeIcon));
    el.setAttribute('title', deviceIconLabel(safeIcon));
  });
  const select = card.querySelector('.device-icon-select');
  if (select && select.value !== safeIcon) {
    select.value = safeIcon;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  loadRegisteredDevices();
  startDevicesWebSocketUpdates();
});

function loadRegisteredDevices() {
  return Promise.all([
    fetch('/php/ap/get_devices.php', { cache: 'no-store' }).then(res => res.json()),
    fetch('/php/ap/get_rooms.php', { cache: 'no-store' }).then(res => res.json())
  ])
    .then(([devices, roomsResponse]) => {
      deviceRegistryRows = sortDeviceRegistryRows(Array.isArray(devices) ? devices : []);
      deviceRegistryRooms = Array.isArray(roomsResponse?.rooms) ? roomsResponse.rooms : [];
      deviceRegistryState.clear();
      deviceRegistryRows.forEach(device => deviceRegistryState.set(device.device_id, device));
      renderDeviceList(deviceRegistryRows, deviceRegistryRooms);
      deviceRegistryLoaded = true;
    })
    .catch(err => {
      console.error('Error loading devices:', err);
      renderDeviceTableError('Unable to load registered devices.');
    });
}

function renderDeviceTableError(message) {
  const container = document.querySelector('.dashboard');
  if (!container) return;

  const wrapper = ensureDevicePanel();
  wrapper.innerHTML = `
    <div class="device-list-heading">
      <div>
        <h3>Device List</h3>
        <p class="page-note">${escapeDeviceHtml(message)}</p>
      </div>
    </div>
  `;
}

function ensureDevicePanel() {
  const container = document.querySelector('.dashboard');
  let wrapper = container.querySelector('.device-list-panel');
  if (!wrapper) {
    wrapper = document.createElement('div');
    wrapper.className = 'options status-car device-list-panel';
    container.appendChild(wrapper);
  }
  return wrapper;
}

function renderDeviceList(devices, rooms) {
  const wrapper = ensureDevicePanel();

  const online = devices.filter(device => Boolean(device.online)).length;
  const on = devices.filter(device => normalizeDeviceState(device.state) === 'ON').length;

  wrapper.innerHTML = `
    <div class="device-list-heading">
      <div>
        <h3>Device List</h3>
        <p class="page-note">Registered devices update live when WebSocket events arrive.</p>
      </div>
      <div class="device-list-summary">
        <span><b>${devices.length}</b> total</span>
        <span><b>${online}</b> online</span>
        <span><b>${on}</b> on</span>
      </div>
    </div>
    ${devices.length ? `<div class="device-card-grid">${devices.map(device => renderDeviceCard(device, rooms)).join('')}</div>` : '<p class="empty-state">No remote devices are registered yet.</p>'}
  `;

  bindDeviceCardActions(wrapper);
}

function renderDeviceCard(device, rooms) {
  const name = normalizeDeviceName(device.device_name);
  const state = normalizeDeviceState(device.state);
  const online = Boolean(device.online);
  const connectionClass = online ? 'is-online' : 'is-offline';
  const iconName = normalizeDeviceIcon(device);

  return `
    <article class="device-card ${state === 'ON' ? 'is-on' : 'is-off'} ${online ? 'is-online' : 'is-offline'}" data-device-row="${escapeDeviceHtml(device.device_id)}">
      <header class="device-card-header">
        <div class="device-card-header-main">
          <span class="device-card-icon" data-live-device-icon aria-hidden="true">${deviceIconSvg(iconName)}</span>
          <div>
            <span class="device-card-kicker">${escapeDeviceHtml(device.device_type || device.type || 'Device')}</span>
            <input class="rename-input device-card-name" type="text" value="${escapeDeviceHtml(name)}" aria-label="Device name">
            <small class="device-card-id">${escapeDeviceHtml(device.device_id)}</small>
          </div>
        </div>
        <span class="device-connection-pill ${connectionClass}" data-live-connection>${online ? 'Online' : 'Offline'}</span>
      </header>

      <div class="device-card-body">
        <label class="device-field device-field-icon">
          <span>Icon</span>
          <div class="device-icon-picker">
            <span class="device-icon-preview" data-live-device-icon aria-hidden="true">${deviceIconSvg(iconName)}</span>
            ${deviceIconSelectHtml(device)}
          </div>
          <small class="device-icon-status"></small>
        </label>
        <label class="device-field device-field-room">
          <span>Room</span>
          ${roomSelectHtml(device, rooms)}
          <small class="device-room-status"></small>
        </label>
        <label class="device-field">
          <span>IP address</span>
          <input class="device-ip-input" type="text" inputmode="decimal" autocomplete="off" value="${escapeDeviceHtml(device.ip_address || '')}" placeholder="192.168.0.50">
        </label>
        <label class="device-field device-field-order">
          <span>Room order</span>
          <input class="device-order-input" type="number" inputmode="numeric" min="1" max="9999" step="1" value="${escapeDeviceHtml(device.display_order ?? 100)}">
          <small class="device-order-status"></small>
        </label>
        <div class="device-field">
          <span>State</span>
          <strong data-live-state>${escapeDeviceHtml(state || '-')}</strong>
        </div>
        <div class="device-field">
          <span>Mode</span>
          <strong data-live-mode>${escapeDeviceHtml(formatDeviceMode(device))}</strong>
        </div>
        <div class="device-field">
          <span>Last seen</span>
          <strong data-live-last-seen>${escapeDeviceHtml(formatLastSeen(device))}</strong>
        </div>
        <div class="device-field device-field-wide">
          <span>Firmware</span>
          <strong>${escapeDeviceHtml(formatFirmware(device))}</strong>
        </div>
      </div>

      <div class="actions-wrapper device-card-actions">
        <button type="button" class="btn-rename">Rename</button>
        <button type="button" class="btn-save-ip">Save IP</button>
        <button type="button" class="btn-delete">Delete</button>
      </div>
    </article>
  `;
}

function roomSelectHtml(device, rooms) {
  const selected = device.room_id === null || device.room_id === undefined ? '' : String(device.room_id);
  const options = [
    `<option value=""${selected === '' ? ' selected' : ''}>Unassigned</option>`,
    ...rooms.map(room => {
      const label = room.area_name ? `${room.area_name} / ${room.room_name}` : room.room_name;
      return `<option value="${escapeDeviceHtml(room.id)}"${selected === String(room.id) ? ' selected' : ''}>${escapeDeviceHtml(label)}</option>`;
    })
  ];
  return `<select class="device-room-select" data-previous-value="${escapeDeviceHtml(selected)}" aria-label="Room for ${escapeDeviceHtml(device.device_name || device.device_id)}">${options.join('')}</select>`;
}

function bindDeviceCardActions(root) {
  root.querySelectorAll('[data-device-row]').forEach(row => {
    const deviceId = row.dataset.deviceRow;
    const nameInput = row.querySelector('.device-card-name');
    const ipInput = row.querySelector('.device-ip-input');
    const roomSelect = row.querySelector('.device-room-select');
    const roomStatus = row.querySelector('.device-room-status');
    const orderInput = row.querySelector('.device-order-input');
    const orderStatus = row.querySelector('.device-order-status');
    const iconSelect = row.querySelector('.device-icon-select');
    const iconStatus = row.querySelector('.device-icon-status');

    row.querySelector('.btn-rename')?.addEventListener('click', (event) => saveDeviceName(deviceId, nameInput, event.currentTarget));
    row.querySelector('.btn-save-ip')?.addEventListener('click', (event) => saveDeviceIp(deviceId, ipInput, event.currentTarget));
    row.querySelector('.btn-delete')?.addEventListener('click', (event) => deleteDevice(deviceId, nameInput.value, row, event.currentTarget));
    roomSelect?.addEventListener('change', () => saveDeviceRoom(deviceId, roomSelect, roomStatus));
    orderInput?.addEventListener('change', () => saveDeviceOrder(deviceId, orderInput, orderStatus));
    iconSelect?.addEventListener('change', () => saveDeviceIcon(deviceId, iconSelect, iconStatus, row));
  });
}

function normalizeDeviceName(value) {
  return (value === null || value === undefined || value === 'null' || String(value).trim() === '')
    ? 'Unnamed'
    : String(value);
}

function normalizeDeviceState(value) {
  const state = String(value || '').trim().toUpperCase();
  return state === 'ON' || state === '1' || state === 'TRUE' ? 'ON' : 'OFF';
}

function formatLastSeen(device) {
  if (!device.online) return 'Offline';
  const age = Number(device.last_seen_age_seconds);
  if (!Number.isFinite(age)) return device.last_seen || 'Online';
  if (age < 5) return 'just now';
  if (age < 60) return `${age}s ago`;
  return `${Math.round(age / 60)}m ago`;
}

function formatDeviceMode(device) {
  const mode = String(device.mode || '').toLowerCase();
  return mode === 'auto' ? 'Auto' : mode === 'manual' ? 'Manual' : '-';
}

function formatFirmware(device) {
  const parts = [
    device.device_type || device.type || '',
    device.firmware_version || ''
  ].filter(Boolean);
  return parts.length ? parts.join(' · ') : '-';
}

function updateDeviceCardFromPayload(payload) {
  const deviceId = payload.deviceId || payload.device_id;
  if (!deviceId) return;

  const existing = deviceRegistryState.get(deviceId);
  if (!existing) {
    if (deviceRegistryLoaded) loadRegisteredDevices();
    return;
  }

  if (payload.state) existing.state = normalizeDeviceState(payload.state);
  if (payload.relayOn !== null && payload.relayOn !== undefined) existing.state = payload.relayOn ? 'ON' : 'OFF';
  if (payload.deviceName || payload.device_name) existing.device_name = payload.deviceName || payload.device_name;
  if (payload.deviceType || payload.device_type) existing.device_type = payload.deviceType || payload.device_type;
  if (payload.mode) existing.mode = String(payload.mode).toLowerCase() === 'auto' ? 'auto' : 'manual';
  existing.online = payload.online === false ? false : true;
  if (payload.online !== false) existing.last_seen_age_seconds = 0;
  deviceRegistryRows = sortDeviceRegistryRows(deviceRegistryRows);
  updateDeviceCardDom(deviceId, existing);
  updateDeviceListSummary();
}

function updateDeviceCardDom(deviceId, device) {
  const card = document.querySelector(`[data-device-row="${CSS.escape(deviceId)}"]`);
  if (!card) {
    renderDeviceList(deviceRegistryRows, deviceRegistryRooms);
    return;
  }
  const state = normalizeDeviceState(device.state);
  card.classList.toggle('is-on', state === 'ON');
  card.classList.toggle('is-off', state !== 'ON');
  card.classList.toggle('is-online', Boolean(device.online));
  card.classList.toggle('is-offline', !device.online);
  updateDeviceIconDom(card, normalizeDeviceIcon(device));
  const stateEl = card.querySelector('[data-live-state]');
  if (stateEl) stateEl.textContent = state || '-';
  const modeEl = card.querySelector('[data-live-mode]');
  if (modeEl) modeEl.textContent = formatDeviceMode(device);
  const lastSeen = card.querySelector('[data-live-last-seen]');
  if (lastSeen) lastSeen.textContent = formatLastSeen(device);
  const pill = card.querySelector('[data-live-connection]');
  if (pill) {
    pill.className = `device-connection-pill ${device.online ? 'is-online' : 'is-offline'}`;
    pill.textContent = device.online ? 'Online' : 'Offline';
  }
}

function updateDeviceListSummary() {
  const wrapper = document.querySelector('.device-list-panel');
  if (!wrapper) return;
  const summary = wrapper.querySelector('.device-list-summary');
  if (!summary) return;
  const online = deviceRegistryRows.filter(device => Boolean(device.online)).length;
  const on = deviceRegistryRows.filter(device => normalizeDeviceState(device.state) === 'ON').length;
  summary.innerHTML = `<span><b>${deviceRegistryRows.length}</b> total</span><span><b>${online}</b> online</span><span><b>${on}</b> on</span>`;
}

function startDevicesWebSocketUpdates() {
  window.addEventListener('remote-device-state', (event) => updateDeviceCardFromPayload(event.detail || {}));
  window.addEventListener('airco-controller-status', (event) => {
    const device = [...deviceRegistryState.values()].find(item => String(item.device_id || '').includes('airco') || String(item.device_type || item.type || '').toLowerCase().includes('airco'));
    if (!device) return;
    device.online = Boolean(event.detail?.connected);
    updateDeviceCardDom(device.device_id, device);
    updateDeviceListSummary();
  });
  if (window.connectWebSocket) window.connectWebSocket();
}

function postForm(url, entries) {
  const formData = new FormData();
  Object.entries(entries).forEach(([key, value]) => formData.append(key, value ?? ''));

  return fetch(url, {
    method: 'POST',
    body: formData
  }).then(res => res.json().then(data => ({ ok: res.ok, data })));
}

function saveDeviceName(deviceId, input, button) {
  const newName = input.value.trim();
  if (!newName) return alert('Name cannot be empty.');
  if (!confirm(`Rename device to "${newName}"?`)) return;

  button.disabled = true;
  postForm('/php/ap/update_device_name.php', { device_id: deviceId, device_name: newName })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        const device = deviceRegistryState.get(deviceId);
        if (device) device.device_name = newName;
      } else {
        alert(data.error || 'Rename failed');
      }
    })
    .catch(() => alert('Rename request failed'))
    .finally(() => {
      button.disabled = false;
    });
}

function saveDeviceIp(deviceId, input, button) {
  button.disabled = true;
  postForm('/php/ap/update_device_ip.php', { device_id: deviceId, ip_address: input.value.trim() })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        const device = deviceRegistryState.get(deviceId);
        if (device) device.ip_address = input.value.trim();
      } else {
        alert(data.error || 'IP update failed');
      }
    })
    .catch(() => alert('IP update request failed'))
    .finally(() => {
      button.disabled = false;
    });
}

function saveDeviceIcon(deviceId, select, statusEl, row) {
  const value = String(select.value || '').toLowerCase();
  if (!deviceIconOptionSet.has(value)) {
    statusEl.textContent = 'Invalid icon';
    statusEl.classList.add('is-error');
    return;
  }

  select.disabled = true;
  statusEl.textContent = 'Saving…';
  statusEl.classList.remove('is-error');
  updateDeviceIconDom(row, value);

  postForm('/php/ap/update_device_icon.php', { device_id: deviceId, device_icon: value })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        const device = deviceRegistryState.get(deviceId);
        if (device) device.device_icon = value;
        statusEl.textContent = 'Saved';
      } else {
        const device = deviceRegistryState.get(deviceId);
        updateDeviceIconDom(row, normalizeDeviceIcon(device || {}));
        statusEl.textContent = data.error || 'Failed';
        statusEl.classList.add('is-error');
      }
    })
    .catch(() => {
      const device = deviceRegistryState.get(deviceId);
      updateDeviceIconDom(row, normalizeDeviceIcon(device || {}));
      statusEl.textContent = 'Request failed';
      statusEl.classList.add('is-error');
    })
    .finally(() => {
      select.disabled = false;
    });
}

function saveDeviceRoom(deviceId, select, statusEl) {
  const previousValue = select.dataset.previousValue ?? select.value;
  select.disabled = true;
  statusEl.textContent = 'Saving…';
  statusEl.classList.remove('is-error');

  postForm('/php/ap/update_device_room.php', { device_id: deviceId, room_id: select.value })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        select.dataset.previousValue = select.value;
        const device = deviceRegistryState.get(deviceId);
        if (device) {
          const selectedRoom = deviceRegistryRooms.find(room => String(room.id) === String(select.value));
          device.room_id = select.value ? Number(select.value) : null;
          device.room_display_order = selectedRoom ? Number(selectedRoom.display_order ?? selectedRoom.room_display_order ?? 9999) : null;
        }
        deviceRegistryRows = sortDeviceRegistryRows(deviceRegistryRows);
        statusEl.textContent = 'Saved';
        renderDeviceList(deviceRegistryRows, deviceRegistryRooms);
        return;
      } else {
        select.value = previousValue;
        statusEl.textContent = data.error || 'Failed';
        statusEl.classList.add('is-error');
      }
    })
    .catch(() => {
      select.value = previousValue;
      statusEl.textContent = 'Request failed';
      statusEl.classList.add('is-error');
    })
    .finally(() => {
      select.disabled = false;
    });
}

function saveDeviceOrder(deviceId, input, statusEl) {
  const value = Math.max(1, Math.min(9999, Number(input.value || 100)));
  input.value = value;
  input.disabled = true;
  if (statusEl) {
    statusEl.textContent = 'Saving…';
    statusEl.classList.remove('is-error');
  }

  postForm('/php/ap/update_device_order.php', { device_id: deviceId, display_order: value })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        const device = deviceRegistryState.get(deviceId);
        if (device) device.display_order = Number(data.display_order || value);
        deviceRegistryRows = sortDeviceRegistryRows(deviceRegistryRows);
        renderDeviceList(deviceRegistryRows, deviceRegistryRooms);
      } else {
        if (statusEl) {
          statusEl.textContent = data.error || 'Failed';
          statusEl.classList.add('is-error');
        }
      }
    })
    .catch(() => {
      if (statusEl) {
        statusEl.textContent = 'Request failed';
        statusEl.classList.add('is-error');
      }
    })
    .finally(() => {
      input.disabled = false;
    });
}

function deleteDevice(deviceId, deviceName, row, button) {
  if (!confirm(`Delete device "${deviceName}"?`)) return;

  button.disabled = true;
  postForm('/php/ap/delete_device.php', { device_id: deviceId })
    .then(({ ok, data }) => {
      if (ok && data.success) {
        deviceRegistryState.delete(deviceId);
        deviceRegistryRows = deviceRegistryRows.filter(device => device.device_id !== deviceId);
        row.remove();
        renderDeviceList(deviceRegistryRows, deviceRegistryRooms);
      } else {
        alert(data.error || 'Delete failed');
      }
    })
    .catch(() => alert('Delete request failed'))
    .finally(() => {
      button.disabled = false;
    });
}
