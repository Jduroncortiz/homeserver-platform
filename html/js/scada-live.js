(() => {
  const DEFAULT_AIRCO_STATE = {state: 'OFF', setpoint: 20, mode: 'manual', fan: 'low', sleep: false};

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[character]));
  }

  function titleCaseKey(value) {
    return String(value || '')
      .replace(/[_-]+/g, ' ')
      .replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function powerIconSvg() {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v9"/><path d="M6.7 6.7a7.5 7.5 0 1 0 10.6 0"/></svg>';
  }

  const DEVICE_ICON_LABELS = {
    dot: 'Dot',
    power: 'Power',
    snowflake: 'Airco',
    home: 'Home',
    apartment: 'Building',
    greenhouse: 'Greenhouse',
    server: 'Equipment',
    devices: 'Devices',
    printer: 'Printer',
    bed: 'Bedroom',
    car: 'Car',
    table: 'Dining',
    computer: 'Office',
    garage: 'Garage',
    light: 'Light',
    thermometer: 'Climate',
    fan: 'Fan',
    plug: 'Plug',
    wifi: 'Network',
    leaf: 'Plant',
  };

  const DEVICE_ICON_SVGS = {
    power: powerIconSvg(),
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
    leaf: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 4c-8.5 0-14 4.5-14 11 0 2.5 1.5 5 4 5 6.5 0 10-5.5 10-16Z"/><path d="M7 17c2.5-2.5 5.5-4.5 9-6"/></svg>',
  };

  const DEVICE_ICON_SET = new Set(Object.keys(DEVICE_ICON_LABELS));

  function iconSvg(name) {
    return DEVICE_ICON_SVGS[name] || DEVICE_ICON_SVGS.home;
  }

  function iconGlyph(name) {
    return name === 'dot'
      ? '<span class="scada-device-icon-dot" aria-hidden="true"></span>'
      : iconSvg(name);
  }

  function deviceIconName(device) {
    const raw = String(device.device_icon || device.deviceIcon || '').trim().toLowerCase();
    if (DEVICE_ICON_SET.has(raw)) return raw;
    if (isAirco(device)) return 'snowflake';
    if (isSwitch(device)) return 'power';
    return 'dot';
  }

  function normaliseState(value) {
    const text = String(value || '').trim().toUpperCase();
    return text === 'ON' || text === '1' || text === 'TRUE' ? 'ON' : 'OFF';
  }

  function deviceId(device) {
    return device.device_id || device.deviceId || '';
  }

  function deviceLabel(device) {
    return device.device_name || device.deviceName || deviceId(device) || 'Device';
  }

  function deviceKind(device) {
    return device.type || device.device_type || device.deviceType || 'Device';
  }

  function isSwitch(device) {
    const type = `${device.type || ''} ${device.device_type || ''} ${device.deviceType || ''}`.toLowerCase();
    return type.includes('switch');
  }

  function isAirco(device) {
    const id = deviceId(device).toLowerCase();
    const type = `${device.type || ''} ${device.device_type || ''} ${device.deviceType || ''}`.toLowerCase();
    return id.includes('airco') || type.includes('airco');
  }

  function switchMode(device) {
    return String(device.mode || 'manual').toLowerCase() === 'auto' ? 'auto' : 'manual';
  }

  function formatLastSeen(device) {
    if (!device.online) return 'Offline';
    const age = Number(device.last_seen_age_seconds);
    if (!Number.isFinite(age)) return 'Online';
    if (age < 5) return 'just now';
    if (age < 60) return `${age}s ago`;
    return `${Math.round(age / 60)}m ago`;
  }

  function deviceSortValue(device) {
    const value = Number(device.display_order ?? device.displayOrder ?? 100);
    return Number.isFinite(value) ? value : 100;
  }

  function sortDevices(devices) {
    return [...devices].sort((a, b) =>
      deviceSortValue(a) - deviceSortValue(b)
      || deviceLabel(a).localeCompare(deviceLabel(b))
      || deviceId(a).localeCompare(deviceId(b))
    );
  }

  async function fetchJson(url, options = {}) {
    const response = await fetch(url, {cache: 'no-store', ...options});
    const data = await response.json();
    if (!response.ok || data.success === false) {
      throw new Error(data.error || `HTTP ${response.status}`);
    }
    return data;
  }

  function switchScheduleTimeDefault() {
    const date = new Date(Date.now() + 60 * 1000);
    date.setSeconds(0, 0);
    const pad = (value) => String(value).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
  }

  class ScadaController {
    constructor(options = {}) {
      this.mode = options.mode === 'overview' ? 'overview' : 'area';
      this.container = typeof options.container === 'string' ? document.querySelector(options.container) : options.container;
      this.requestedAreaKey = options.areaKey || '';
      this.rooms = [];
      this.allRooms = [];
      this.devices = [];
      this.byId = new Map();
      this.areas = [];
      this.airco = {...DEFAULT_AIRCO_STATE};
      this.startedWebSocket = false;
      this.rendered = false;
      this.boundRemoteHandler = (event) => this.applyRemotePayload(event.detail || {});
      this.boundAircoHandler = (event) => this.applyAircoConnection(Boolean(event.detail?.connected));
    }

    async init() {
      if (!this.container) return;
      this.container.innerHTML = '<div class="scada-loading">Loading SCADA…</div>';
      try {
        await this.loadAll();
        this.render();
        this.startWebSocket();
      } catch (error) {
        this.container.innerHTML = `<div class="scada-error">${escapeHtml(error.message || 'Unable to load SCADA')}</div>`;
      }
    }

    async loadAll() {
      const config = window.getRuntimeConfig
        ? await window.getRuntimeConfig()
        : await fetchJson('/php/system/runtime-config.php');
      this.areas = (config.areas || []).filter((area) => area.enabled !== false);
      const selectedArea = this.mode === 'area'
        ? this.resolveArea(this.requestedAreaKey)
        : null;
      const areaParam = this.mode === 'area' ? (selectedArea?.areaKey || this.requestedAreaKey || '') : '';
      const [roomsData, allRoomsData, devicesData] = await Promise.all([
        fetchJson(`/php/ap/get_rooms.php?area=${encodeURIComponent(areaParam)}`),
        areaParam ? fetchJson('/php/ap/get_rooms.php') : Promise.resolve(null),
        fetchJson('/php/ap/get_devices.php'),
        this.loadAircoState(),
      ]);
      this.rooms = roomsData.rooms || [];
      this.allRooms = (allRoomsData?.rooms || roomsData.rooms || []);
      this.devices = sortDevices(Array.isArray(devicesData) ? devicesData : []);
      this.byId = new Map(this.devices.map((device) => [deviceId(device), device]));
      if (this.mode === 'area') this.updateAreaHeader(selectedArea, areaParam);
    }

    resolveArea(areaKey) {
      const requested = areaKey || this.areas[0]?.areaKey || '';
      return this.areas.find((area) => area.areaKey === requested) || this.areas[0] || null;
    }

    async loadAircoState() {
      try {
        const data = await fetchJson('/php/airco/get_airco_status.php');
        this.airco = {
          state: Number(data.working) === 1 ? 'ON' : 'OFF',
          setpoint: Number.isFinite(Number(data.setpoint)) ? Number(data.setpoint) : 20,
          mode: data.mode || 'manual',
          fan: data.fan_status || 'low',
          sleep: Number(data.sleep_status || 0) === 1,
        };
      } catch (_) {
        this.airco = {...DEFAULT_AIRCO_STATE};
      }
    }

    updateAreaHeader(selectedArea, fallbackKey) {
      const areaName = selectedArea?.areaName
        || this.rooms.find((room) => room.area_name)?.area_name
        || titleCaseKey(fallbackKey)
        || 'Area';
      document.getElementById('areaPageTitle')?.replaceChildren(document.createTextNode(areaName));
      document.getElementById('apartmentScadaTitle')?.replaceChildren(document.createTextNode(`${areaName} rooms`));
      const topbarTitle = document.querySelector('.app-topbar-title');
      if (topbarTitle) topbarTitle.textContent = areaName;
      const subtitle = document.getElementById('areaPageSubtitle');
      if (subtitle) subtitle.textContent = '';
      document.title = areaName;
      document.querySelectorAll('[data-area-tool]').forEach((link) => {
        const areaKey = selectedArea?.areaKey || fallbackKey || '';
        link.hidden = areaKey ? link.dataset.areaTool !== areaKey : true;
      });
    }

    roomDevices(room) {
      return sortDevices(this.devices.filter((device) => String(device.room_id || '') === String(room.id)));
    }

    unassignedDevices() {
      const validRoomIds = new Set((this.allRooms.length ? this.allRooms : this.rooms).map((room) => String(room.id)));
      return sortDevices(this.devices.filter((device) => {
        if (device.room_id === null || device.room_id === undefined || device.room_id === '') return true;
        return !validRoomIds.has(String(device.room_id));
      }));
    }

    roomStatus(devices) {
      if (!devices.length) return {label: 'Empty', className: 'is-offline'};
      if (devices.some((device) => !device.online)) return {label: 'Warning', className: 'is-warning'};
      if (devices.some((device) => normaliseState(device.state) === 'ON')) return {label: 'Live', className: 'is-online'};
      return {label: 'Idle', className: 'is-offline'};
    }

    roomStats(devices) {
      const online = devices.filter((device) => device.online).length;
      const on = devices.filter((device) => normaliseState(device.state) === 'ON').length;
      return `<span>${devices.length} devices</span><span>${online} online</span><span>${on} on</span>`;
    }

    roomClass(room) {
      return `scada-room--${String(room.room_key || room.roomKey || '').replace(/[^a-z0-9_-]/gi, '-').toLowerCase()}`;
    }

    render() {
      if (this.mode === 'overview') this.renderOverview();
      else this.renderArea();
      this.rendered = true;
    }

    renderArea() {
      const total = this.devices.length;
      const assigned = this.devices.filter((device) => device.room_id !== null && device.room_id !== undefined && device.room_id !== '').length;
      const online = this.devices.filter((device) => device.online).length;
      const onCount = this.devices.filter((device) => normaliseState(device.state) === 'ON').length;
      const holdingDevices = this.unassignedDevices();
      this.container.innerHTML = `
        <div class="scada-toolbar">
          <div><span class="scada-kicker">Area SCADA</span><strong>${this.rooms.length} rooms monitored</strong></div>
          <div class="scada-metrics"><span><b>${assigned}</b> assigned</span><span><b>${online}</b> online</span><span><b>${onCount}</b> on</span>${holdingDevices.length ? `<span><b>${holdingDevices.length}</b> holding</span>` : ''}</div>
        </div>
        <div class="scada-floorplan">
          ${this.rooms.map((room) => this.renderRoom(room, this.roomDevices(room))).join('')}
          ${this.renderHoldingArea(holdingDevices)}
        </div>
      `;
      this.bindControls(this.container);
    }

    renderOverview() {
      const activeAreas = this.areas.length
        ? this.areas
        : [...new Map(this.rooms.filter((room) => room.area_key).map((room) => [room.area_key, {areaKey: room.area_key, areaName: room.area_name || room.area_key}])).values()];
      const slides = activeAreas.map((area, index) => {
        const areaRooms = this.rooms.filter((room) => String(room.area_key || '') === String(area.areaKey || ''));
        return `
          <section class="home-area-slide" id="homeAreaSlide-${escapeHtml(area.areaKey || index)}" aria-label="${escapeHtml(area.areaName || area.areaKey)} SCADA">
            <div class="home-scada-area-label">${escapeHtml(area.areaName || area.areaKey)}</div>
            <div class="scada-floorplan">
              ${areaRooms.length ? areaRooms.map((room) => this.renderRoom(room, this.roomDevices(room))).join('') : '<p class="scada-empty scada-empty--area">No rooms configured in this area.</p>'}
            </div>
          </section>
        `;
      });
      const holding = this.unassignedDevices();
      if (holding.length) slides.push(this.renderOverviewHolding(holding));
      this.container.innerHTML = `
        <div class="home-area-track">${slides.join('') || '<div class="scada-empty">No areas configured yet.</div>'}</div>
        ${slides.length > 1 ? `<nav class="home-area-pager" aria-label="Area SCADA pages">${activeAreas.map((area, index) => `<a href="#homeAreaSlide-${escapeHtml(area.areaKey || index)}">${escapeHtml(area.areaName || area.areaKey)}</a>`).join('')}${holding.length ? '<a href="#homeAreaSlide-holding">Holding area</a>' : ''}</nav>` : ''}
      `;
      this.bindControls(this.container);
    }

    renderRoom(room, devices) {
      const status = this.roomStatus(devices);
      return `
        <article class="scada-room ${this.roomClass(room)} ${devices.some((device) => !device.online) ? 'has-warning' : ''}" data-scada-room-id="${escapeHtml(room.id)}">
          <header class="scada-room-header">
            <div><span class="scada-room-label">Room</span><h3>${escapeHtml(room.room_name || room.roomName)}</h3></div>
            <span class="scada-room-status ${status.className}">${escapeHtml(status.label)}</span>
          </header>
          <div class="scada-room-stats">${this.roomStats(devices)}</div>
          <div class="scada-device-list">${devices.length ? devices.map((device) => this.renderDeviceCard(device)).join('') : '<p class="scada-empty">No assigned devices.</p>'}</div>
        </article>
      `;
    }

    renderHoldingArea(devices) {
      if (!devices.length) return '';
      return `
        <article class="scada-room scada-room--unassigned has-warning">
          <header class="scada-room-header"><div><span class="scada-room-label">Holding area</span><h3>Unassigned</h3></div><span class="scada-room-status is-warning">Review</span></header>
          <p class="scada-room-note">Devices without a defined room stay here until they are assigned in Devices.</p>
          <div class="scada-room-stats">${this.roomStats(devices)}</div>
          <div class="scada-device-list">${devices.map((device) => this.renderDeviceCard(device)).join('')}</div>
        </article>
      `;
    }

    renderOverviewHolding(devices) {
      return `<section class="home-area-slide" id="homeAreaSlide-holding" aria-label="Holding area"><div class="home-scada-area-label">Holding area</div><div class="scada-floorplan">${this.renderHoldingArea(devices)}</div></section>`;
    }

    renderDeviceCard(device) {
      const id = deviceId(device);
      const normal = normaliseState(device.state);
      const online = Boolean(device.online);
      const switchDevice = isSwitch(device);
      const aircoDevice = isAirco(device);
      const mode = switchMode(device);
      const modeText = switchDevice ? ` · ${mode === 'auto' ? 'Auto' : 'Manual'}` : '';
      const warning = online ? '' : '<span class="scada-warning-symbol" title="Device offline" aria-label="Device offline">⚠</span>';
      const iconName = deviceIconName(device);
      const iconMarkup = switchDevice
        ? `<button type="button" class="scada-device-icon scada-device-icon-button ${mode === 'auto' ? 'is-auto' : ''}" data-switch-mode-trigger data-device-id="${escapeHtml(id)}" title="Switch mode and schedule" aria-label="Switch mode and schedule for ${escapeHtml(deviceLabel(device))}">${iconGlyph(iconName)}</button>`
        : `<span class="scada-device-icon" title="${escapeHtml(DEVICE_ICON_LABELS[iconName] || titleCaseKey(iconName))}" aria-hidden="true">${iconGlyph(iconName)}</span>`;
      return `
        <div class="scada-device ${aircoDevice ? 'is-airco-device' : ''} ${normal === 'ON' ? 'is-on' : 'is-off'} ${online ? 'is-online' : 'is-offline'}" data-device-id="${escapeHtml(id)}">
          <div class="scada-device-main">
            ${iconMarkup}
            <div><strong>${escapeHtml(deviceLabel(device))}</strong><small>${escapeHtml(deviceKind(device))} · ${escapeHtml(formatLastSeen(device))}${escapeHtml(modeText)} ${warning}</small></div>
          </div>
          <div class="scada-device-control ${aircoDevice ? 'scada-device-control--airco' : ''}">
            ${aircoDevice ? this.renderAircoControls(device, online) : this.renderSwitchOrGenericControls(device, switchDevice, normal, online)}
          </div>
        </div>
      `;
    }

    renderSwitchOrGenericControls(device, switchDevice, normal, online) {
      const id = deviceId(device);
      return `
        <span class="scada-device-state">${normal}</span>
        ${switchDevice ? `<label class="switch scada-switch" aria-label="Toggle ${escapeHtml(deviceLabel(device))}"><input type="checkbox" data-scada-toggle data-device-id="${escapeHtml(id)}" ${normal === 'ON' ? 'checked' : ''}${online ? '' : ' disabled'}><span class="slider round"></span></label>` : ''}
      `;
    }

    renderAircoControls(device, online) {
      const current = this.airco || DEFAULT_AIRCO_STATE;
      const on = normaliseState(current.state || device.state) === 'ON';
      const setpoint = Number.isFinite(Number(current.setpoint)) ? Number(current.setpoint) : 20;
      const disabled = online ? '' : ' disabled';
      return `
        <div class="scada-airco-power-row">
          <span class="scada-device-state">${on ? 'ON' : 'OFF'}</span>
          <label class="switch scada-switch" aria-label="Toggle Airco controller"><input type="checkbox" data-airco-power ${on ? 'checked' : ''}${disabled}><span class="slider round"></span></label>
        </div>
        <div class="scada-airco-setpoint" aria-label="Airco setpoint control">
          <button type="button" data-airco-step="-1"${disabled} aria-label="Decrease setpoint">−</button>
          <input type="number" data-airco-setpoint min="16" max="30" step="1" value="${escapeHtml(setpoint)}"${disabled} aria-label="Airco setpoint">
          <button type="button" data-airco-step="1"${disabled} aria-label="Increase setpoint">+</button>
        </div>
      `;
    }

    bindControls(root) {
      root.querySelectorAll('[data-scada-toggle]').forEach((input) => input.addEventListener('change', () => this.toggleDevice(input.dataset.deviceId, input.checked)));
      root.querySelectorAll('[data-airco-power]').forEach((input) => input.addEventListener('change', () => this.sendAircoPatch({state: input.checked ? 'ON' : 'OFF'})));
      root.querySelectorAll('[data-airco-setpoint]').forEach((input) => input.addEventListener('change', () => this.sendAircoPatch({setpoint: Number(input.value)})));
      root.querySelectorAll('[data-airco-step]').forEach((button) => button.addEventListener('click', () => {
        const input = button.closest('.scada-airco-setpoint')?.querySelector('[data-airco-setpoint]');
        if (!input || input.disabled) return;
        const delta = Number(button.dataset.aircoStep || 0);
        input.value = Math.max(Number(input.min || 16), Math.min(Number(input.max || 30), Number(input.value || 20) + delta));
        this.sendAircoPatch({setpoint: Number(input.value)});
      }));
      root.querySelectorAll('[data-switch-mode-trigger]').forEach((button) => button.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        this.openSwitchModeMenu(button.dataset.deviceId, button);
      }));
    }

    toggleDevice(deviceIdValue, checked) {
      const device = this.byId.get(deviceIdValue);
      if (!device || !device.online) return;
      const previous = normaliseState(device.state);
      const next = checked ? 'ON' : 'OFF';
      device.state = next;
      this.replaceDeviceCard(deviceIdValue);
      const command = {target: deviceIdValue, action: 'SET', payload: {state: next}};
      if (!window.sendCommand || window.sendCommand(command) === false) {
        device.state = previous;
        this.replaceDeviceCard(deviceIdValue);
      }
    }

    sendAircoPatch(partial) {
      const device = [...this.byId.values()].find(isAirco);
      if (device && !device.online) return;
      this.airco = Object.assign({...DEFAULT_AIRCO_STATE}, this.airco || {}, partial);
      if (device && partial.state) device.state = normaliseState(partial.state);
      if (device) this.replaceDeviceCard(deviceId(device));
      if (!window.sendCommand || window.sendCommand({target: 'AIRCO', action: 'SET', payload: partial}) === false) {
        console.warn('WebSocket sendCommand() unavailable for AIRCO command.');
      }
    }

    replaceDeviceCard(deviceIdValue) {
      const device = this.byId.get(deviceIdValue);
      if (!device || !this.container) return false;
      const cards = this.container.querySelectorAll(`.scada-device[data-device-id="${CSS.escape(deviceIdValue)}"]`);
      if (!cards.length) return false;
      cards.forEach((card) => {
        const template = document.createElement('template');
        template.innerHTML = this.renderDeviceCard(device).trim();
        const replacement = template.content.firstElementChild;
        card.replaceWith(replacement);
        this.bindControls(replacement);
      });
      this.refreshRoomSummaries();
      return true;
    }

    refreshRoomSummaries() {
      if (!this.container) return;
      this.container.querySelectorAll('.scada-room[data-scada-room-id]').forEach((roomCard) => {
        const room = this.rooms.find((candidate) => String(candidate.id) === String(roomCard.dataset.scadaRoomId));
        if (!room) return;
        const devices = this.roomDevices(room);
        const status = this.roomStatus(devices);
        roomCard.classList.toggle('has-warning', devices.some((device) => !device.online));
        const statusEl = roomCard.querySelector('.scada-room-status');
        if (statusEl) {
          statusEl.className = `scada-room-status ${status.className}`;
          statusEl.textContent = status.label;
        }
        const statsEl = roomCard.querySelector('.scada-room-stats');
        if (statsEl) statsEl.innerHTML = this.roomStats(devices);
      });
    }

    applyRemotePayload(payload) {
      const id = payload.deviceId || payload.device_id;
      if (!id) return;
      let device = this.byId.get(id);
      if (!device) {
        this.init();
        return;
      }
      if (payload.state) device.state = normaliseState(payload.state);
      if (payload.relayOn !== null && payload.relayOn !== undefined) device.state = payload.relayOn ? 'ON' : 'OFF';
      if (payload.mode) device.mode = switchMode(payload);
      if (payload.deviceName || payload.device_name) device.device_name = payload.deviceName || payload.device_name;
      if (payload.deviceType || payload.device_type) device.device_type = payload.deviceType || payload.device_type;
      device.online = payload.online === false ? false : true;
      if (payload.online !== false) device.last_seen_age_seconds = 0;
      if (isAirco(device)) {
        this.airco = Object.assign({}, this.airco || DEFAULT_AIRCO_STATE, {
          state: device.state,
          setpoint: payload.setpoint ?? this.airco?.setpoint,
        });
      }
      if (!this.replaceDeviceCard(id)) this.render();
    }

    applyAircoConnection(connected) {
      const device = [...this.byId.values()].find(isAirco);
      if (!device) return;
      device.online = connected;
      if (!this.replaceDeviceCard(deviceId(device))) this.render();
    }

    startWebSocket() {
      if (this.startedWebSocket) return;
      this.startedWebSocket = true;
      window.addEventListener('remote-device-state', this.boundRemoteHandler);
      window.addEventListener('airco-controller-status', this.boundAircoHandler);
      if (window.connectWebSocket) window.connectWebSocket();
    }

    ensureSwitchModeMenu() {
      let menu = document.getElementById('switchModeMenu');
      if (menu) return menu;
      menu = document.createElement('div');
      menu.id = 'switchModeMenu';
      menu.className = 'switch-mode-menu';
      menu.hidden = true;
      document.body.appendChild(menu);
      document.addEventListener('click', (event) => {
        if (!menu.hidden && !menu.contains(event.target) && !event.target.closest('[data-switch-mode-trigger]')) {
          menu.hidden = true;
        }
      });
      return menu;
    }

    async openSwitchModeMenu(deviceIdValue, anchor) {
      const device = this.byId.get(deviceIdValue);
      if (!device || !isSwitch(device)) return;
      const menu = this.ensureSwitchModeMenu();
      const mode = switchMode(device);
      const defaultScheduleTime = switchScheduleTimeDefault();
      menu.innerHTML = `
        <div class="switch-mode-menu-header"><strong>${escapeHtml(deviceLabel(device))}</strong><button type="button" data-close-switch-menu aria-label="Close">×</button></div>
        <div class="switch-mode-menu-body">
          <div class="switch-mode-menu-section"><span>Mode</span><div class="switch-mode-choice"><button type="button" data-switch-mode="manual" class="${mode === 'manual' ? 'is-selected' : ''}">Manual</button><button type="button" data-switch-mode="auto" class="${mode === 'auto' ? 'is-selected' : ''}">Auto</button></div></div>
          <form class="switch-schedule-form" data-switch-schedule-form><label><span>Action</span><select name="action"><option value="ON">ON</option><option value="OFF">OFF</option></select></label><label><span>When</span><input name="starting_time" type="datetime-local" min="${defaultScheduleTime}" value="${defaultScheduleTime}"></label><button type="submit">Add schedule</button></form>
          <div class="switch-schedule-list" data-switch-schedule-list>Loading schedule…</div>
        </div>
      `;
      const rect = anchor.getBoundingClientRect();
      menu.style.left = `${Math.min(window.innerWidth - 372, Math.max(12, rect.left))}px`;
      menu.style.top = `${Math.min(window.innerHeight - 520, Math.max(12, rect.bottom + 8))}px`;
      menu.hidden = false;
      menu.querySelector('[data-close-switch-menu]')?.addEventListener('click', () => { menu.hidden = true; });
      menu.querySelectorAll('[data-switch-mode]').forEach((button) => button.addEventListener('click', () => this.setSwitchMode(deviceIdValue, button.dataset.switchMode, menu)));
      menu.querySelector('[data-switch-schedule-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        this.addSwitchSchedule(deviceIdValue, new FormData(event.currentTarget), menu);
      });
      await this.loadSwitchSchedules(deviceIdValue, menu);
    }

    async setSwitchMode(deviceIdValue, mode, menu = null) {
      const device = this.byId.get(deviceIdValue);
      if (!device) return;
      device.mode = mode === 'auto' ? 'auto' : 'manual';
      this.replaceDeviceCard(deviceIdValue);
      if (menu) menu.querySelectorAll('[data-switch-mode]').forEach((button) => button.classList.toggle('is-selected', button.dataset.switchMode === device.mode));
      const body = new FormData();
      body.append('device_id', deviceIdValue);
      body.append('mode', device.mode);
      await fetch('/php/ap/update_device_mode.php', {method: 'POST', body});
      if (window.sendCommand) window.sendCommand({target: 'WEB', action: 'SET_REMOTE_MODE', payload: {deviceId: deviceIdValue, mode: device.mode}});
    }

    async loadSwitchSchedules(deviceIdValue, menu) {
      const list = menu.querySelector('[data-switch-schedule-list]');
      if (!list) return;
      try {
        const data = await fetchJson(`/php/ap/get_switch_schedule.php?device_id=${encodeURIComponent(deviceIdValue)}`);
        const schedules = data.schedules || [];
        list.innerHTML = schedules.length ? schedules.map((item) => `
          <div class="switch-schedule-row"><span><b>${escapeHtml(item.action)}</b> ${escapeHtml(item.starting_time)}</span><button type="button" data-delete-switch-schedule="${escapeHtml(item.id)}">Delete</button></div>
        `).join('') : '<p>No upcoming switch schedules.</p>';
        list.querySelectorAll('[data-delete-switch-schedule]').forEach((button) => button.addEventListener('click', () => this.deleteSwitchSchedule(deviceIdValue, button.dataset.deleteSwitchSchedule, menu)));
      } catch (error) {
        list.innerHTML = `<p class="is-error">${escapeHtml(error.message || 'Unable to load schedule')}</p>`;
      }
    }

    async addSwitchSchedule(deviceIdValue, formData, menu) {
      formData.append('device_id', deviceIdValue);
      const response = await fetch('/php/ap/add_switch_schedule.php', {method: 'POST', body: formData});
      const data = await response.json();
      if (!response.ok || data.success === false) {
        alert(data.error || 'Unable to add schedule');
        return;
      }
      const device = this.byId.get(deviceIdValue);
      if (device) {
        device.mode = 'auto';
        this.replaceDeviceCard(deviceIdValue);
      }
      await this.loadSwitchSchedules(deviceIdValue, menu);
    }

    async deleteSwitchSchedule(deviceIdValue, scheduleId, menu) {
      const body = new FormData();
      body.append('device_id', deviceIdValue);
      body.append('id', scheduleId);
      const response = await fetch('/php/ap/delete_switch_schedule.php', {method: 'POST', body});
      const data = await response.json();
      if (!response.ok || data.success === false) {
        alert(data.error || 'Unable to delete schedule');
        return;
      }
      await this.loadSwitchSchedules(deviceIdValue, menu);
    }
  }

  window.HomeServerScada = {
    initArea(options = {}) {
      const controller = new ScadaController({mode: 'area', container: options.container || '#apartmentScada', areaKey: options.areaKey || ''});
      controller.init();
      return controller;
    },
    initOverview(options = {}) {
      const controller = new ScadaController({mode: 'overview', container: options.container || '#homeAreaScadaCarousel'});
      controller.init();
      return controller;
    },
  };
})();
