document.addEventListener('DOMContentLoaded', () => {
  injectAppShellHardeningCss();

  const sidebar = document.getElementById('sidebarMenu');
  const toggle = document.getElementById('menuToggle');
  const clock = document.getElementById('appClock');
  const weather = document.getElementById('appWeather');
  const weatherIcon = document.getElementById('appWeatherIcon');
  const outsideTemp = document.getElementById('appOutsideTemp');
  const mobileMenuQuery = window.matchMedia('(max-width: 700px)');
  let dashboardDataPromise = null;
  let dashboardDataFetchedAt = 0;
  let systemHealthPromise = null;
  let systemHealthFetchedAt = 0;
  let systemConfigPromise = null;
  let systemConfigFetchedAt = 0;
  let runtimeConfigPromise = null;
  let runtimeConfigFetchedAt = 0;
  let adminSessionPromise = null;
  let adminSessionFetchedAt = 0;

  const weatherIcons = {
    SUN: '☀️',
    CLOUDY: '☁️',
    CLOUDY_MOSTLY: '🌥️',
    CLOUDY_PARTLY: '⛅',
    DRIZZLE: '🌦️',
    FOGGY: '🌫️',
    NIGHT_CLEAR: '🌙',
    NIGHT_CLOUDY: '☁️🌙',
    RAIN: '🌧️',
    SCATTERED_RAIN: '🌦️',
    SCATTERED_RAIN_SNOW: '🌨️🌧️',
    SCATTERED_SNOW: '🌨️',
    SNOW: '❄️',
    THUNDERSTORM: '🌩️'
  };


  function injectAppShellHardeningCss() {
    if (document.getElementById('app-shell-hardening-style')) return;
    const style = document.createElement('style');
    style.id = 'app-shell-hardening-style';
    style.textContent = `
      .app-auth-menu .app-auth-dialog input,
      .app-auth-menu .app-auth-dialog input[type="text"],
      .app-auth-menu .app-auth-dialog input[type="password"] {
        width: 100% !important;
        box-sizing: border-box !important;
        padding: 0.72rem 0.8rem !important;
        border: 1px solid #cfd9e6 !important;
        border-radius: 10px !important;
        background: #ffffff !important;
        color: #10243f !important;
        box-shadow: none !important;
        outline: none !important;
      }
      .app-auth-menu .app-auth-dialog input:focus {
        border-color: #1f8df5 !important;
        box-shadow: 0 0 0 3px rgba(31, 141, 245, 0.14) !important;
      }
      .app-auth-menu .app-auth-dialog button[type="submit"] {
        width: 100% !important;
        background: #1f8df5 !important;
        color: #ffffff !important;
        border: 0 !important;
      }
    `;
    document.head.appendChild(style);
  }

  window.getWeatherIcon = (code) => weatherIcons[code] || '❔';

  window.getDashboardData = ({ maxAgeMs = 15000 } = {}) => {
    const now = Date.now();
    if (dashboardDataPromise && now - dashboardDataFetchedAt < maxAgeMs) {
      return dashboardDataPromise;
    }

    dashboardDataFetchedAt = now;
    dashboardDataPromise = fetch('/php/system/dashboard-data.php')
      .then((response) => {
        if (!response.ok) {
          throw new Error(`Dashboard data returned HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        dashboardDataPromise = null;
        throw error;
      });

    return dashboardDataPromise;
  };

  window.getSystemHealth = ({ maxAgeMs = 30000 } = {}) => {
    const now = Date.now();
    if (systemHealthPromise && now - systemHealthFetchedAt < maxAgeMs) {
      return systemHealthPromise;
    }

    systemHealthFetchedAt = now;
    systemHealthPromise = fetch('/php/system/health.php')
      .then((response) => {
        if (!response.ok) {
          throw new Error(`System health returned HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        systemHealthPromise = null;
        throw error;
      });

    return systemHealthPromise;
  };

  window.getSystemConfig = ({ maxAgeMs = 30000 } = {}) => {
    const now = Date.now();
    if (systemConfigPromise && now - systemConfigFetchedAt < maxAgeMs) {
      return systemConfigPromise;
    }

    systemConfigFetchedAt = now;
    systemConfigPromise = fetch('/php/system/get-config.php')
      .then((response) => {
        if (!response.ok) {
          throw new Error(`System config returned HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        systemConfigPromise = null;
        throw error;
      });

    return systemConfigPromise;
  };

  window.getRuntimeConfig = ({ maxAgeMs = 30000 } = {}) => {
    const now = Date.now();
    if (runtimeConfigPromise && now - runtimeConfigFetchedAt < maxAgeMs) {
      return runtimeConfigPromise;
    }

    runtimeConfigFetchedAt = now;
    runtimeConfigPromise = fetch('/php/system/runtime-config.php')
      .then((response) => {
        if (!response.ok) {
          throw new Error(`Runtime config returned HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        runtimeConfigPromise = null;
        throw error;
      });

    return runtimeConfigPromise;
  };

  window.getAdminSession = ({ maxAgeMs = 10000 } = {}) => {
    const now = Date.now();
    if (adminSessionPromise && now - adminSessionFetchedAt < maxAgeMs) {
      return adminSessionPromise;
    }

    adminSessionFetchedAt = now;
    adminSessionPromise = fetch('/php/system/admin-session.php', {cache: 'no-store'})
      .then((response) => {
        if (!response.ok) {
          throw new Error(`Admin session returned HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        adminSessionPromise = null;
        throw error;
      });

    return adminSessionPromise;
  };

  window.refreshAppAuth = async () => {
    adminSessionPromise = null;
    adminSessionFetchedAt = 0;
    return loadAdminChrome();
  };

  function normalizeAdminUsername(value) {
    return String(value || '').trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
  }

  function setAuthMenuOpen(open) {
    const panel = document.getElementById('appAuthPanel');
    const trigger = document.getElementById('appAuthTrigger');
    const menu = document.getElementById('appAuthMenu');
    if (!panel || !trigger || !menu) return;
    panel.classList.toggle('is-open', open);
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    menu.hidden = !open;
  }

  toggle?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
  });

  document.getElementById('appAuthTrigger')?.addEventListener('click', () => {
    const panel = document.getElementById('appAuthPanel');
    setAuthMenuOpen(!panel?.classList.contains('is-open'));
  });

  document.getElementById('appAuthClose')?.addEventListener('click', () => {
    setAuthMenuOpen(false);
  });

  document.getElementById('appAuthMenu')?.addEventListener('click', (event) => {
    if (event.target === event.currentTarget) {
      setAuthMenuOpen(false);
    }
  });

  document.getElementById('appAuthLoginForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const status = document.getElementById('appAuthStatus');
    if (status) status.textContent = 'Logging in...';
    try {
      const response = await fetch('/php/system/admin-session.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          username: normalizeAdminUsername(document.getElementById('appAuthUsername')?.value),
          password: document.getElementById('appAuthPassword')?.value || ''
        })
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Unable to log in');
      }
      const password = document.getElementById('appAuthPassword');
      if (password) password.value = '';
      if (status) status.textContent = 'Logged in';
      await window.refreshAppAuth();
      setAuthMenuOpen(false);
    } catch (error) {
      if (status) status.textContent = error.message || 'Unable to log in';
    }
  });

  document.getElementById('appAuthLogout')?.addEventListener('click', async () => {
    const status = document.getElementById('appAuthStatus');
    if (status) status.textContent = 'Logging out...';
    try {
      await fetch('/php/system/admin-session.php', {method: 'DELETE'});
      if (status) status.textContent = 'Logged out';
      await window.refreshAppAuth();
      setAuthMenuOpen(false);
    } catch (_) {
      if (status) status.textContent = 'Unable to log out';
    }
  });

  document.addEventListener('click', (event) => {
    const authPanel = document.getElementById('appAuthPanel');
    const authMenu = document.getElementById('appAuthMenu');
    if (authPanel?.classList.contains('is-open') && !authPanel.contains(event.target) && !authMenu?.contains(event.target)) {
      setAuthMenuOpen(false);
    }

    if (!mobileMenuQuery.matches || !sidebar?.classList.contains('open')) {
      return;
    }

    const clickedInsideSidebar = sidebar.contains(event.target);
    const clickedToggle = toggle?.contains(event.target);
    if (!clickedInsideSidebar && !clickedToggle) {
      sidebar.classList.remove('open');
    }
  });

  sidebar?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      if (mobileMenuQuery.matches) {
        sidebar.classList.remove('open');
      }
    });
  });

  window.addEventListener('resize', () => {
    if (!mobileMenuQuery.matches) {
      sidebar?.classList.remove('open');
    }
  });

  function updateClock() {
    if (!clock) return;
    clock.textContent = new Intl.DateTimeFormat(undefined, {
      dateStyle: 'medium',
      timeStyle: 'short'
    }).format(new Date());
  }

  function formatBytes(bytes) {
    if (!Number.isFinite(bytes)) return 'Unknown';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let value = bytes;
    let unitIndex = 0;
    while (value >= 1024 && unitIndex < units.length - 1) {
      value /= 1024;
      unitIndex += 1;
    }
    const decimals = unitIndex <= 1 ? 0 : 1;
    return `${value.toFixed(decimals)} ${units[unitIndex]}`;
  }

  function formatUptime(totalSeconds) {
    if (!Number.isFinite(totalSeconds)) return 'Unknown';
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    return `${days}d ${hours}h ${minutes}m`;
  }

  async function loadSystemHealth() {
    try {
      const data = await window.getSystemHealth();
      const uptime = document.getElementById('appSystemUptime');
      const lastUpdate = document.getElementById('appSystemLastUpdate');
      const version = document.getElementById('appSystemVersion');
      const disk = document.getElementById('appSystemDisk');
      if (uptime) uptime.textContent = formatUptime(data.uptimeSeconds);
      if (lastUpdate) {
        lastUpdate.textContent = data.lastUpdate
          ? new Intl.DateTimeFormat('es-ES', {
              day: '2-digit',
              month: '2-digit',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit'
            }).format(new Date(data.lastUpdate))
          : 'Unknown';
      }
      if (version) version.textContent = data.version || 'v1.0.0';
      if (disk) {
        const free = data.storage?.freeBytes;
        const total = data.storage?.totalBytes;
        const used = data.storage?.usedPercent;
        if (Number.isFinite(free) && Number.isFinite(total)) {
          disk.textContent = `${formatBytes(free)} / ${formatBytes(total)} free${Number.isFinite(used) ? ` (${used}% used)` : ''}`;
        } else if (Number.isFinite(free)) {
          disk.textContent = `${formatBytes(free)} free${Number.isFinite(used) ? ` (${used}% used)` : ''}`;
        } else {
          disk.textContent = 'Unknown';
        }
      }
    } catch (error) {
      const uptime = document.getElementById('appSystemUptime');
      const lastUpdate = document.getElementById('appSystemLastUpdate');
      const disk = document.getElementById('appSystemDisk');
      if (uptime) uptime.textContent = 'Unknown';
      if (lastUpdate) lastUpdate.textContent = 'Unknown';
      if (disk) disk.textContent = 'Unknown';
    }
  }

  async function loadTopbarWeather() {
    if (!weather || !weatherIcon || !outsideTemp) return;

    try {
      const data = await window.getDashboardData();
      if (data.tempExt === undefined || data.tempExt === null) {
        weather.classList.remove('is-visible');
        return;
      }

      weatherIcon.textContent = window.getWeatherIcon(data.weather);
      outsideTemp.textContent = `${data.tempExt} ${String.fromCharCode(176)}C`;
      weather.classList.add('is-visible');
    } catch (error) {
      weather.classList.remove('is-visible');
    }
  }

  function areaHref(area) {
    return `/ap/?area=${encodeURIComponent(area.areaKey || area.roomKey || '')}`;
  }

  function roomHref(room) {
    return `/room/?room=${encodeURIComponent(room.roomKey)}`;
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
      light: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M8 14a6 6 0 1 1 8 0c-.8.7-1.2 1.5-1.2 2.5H9.2c0-1-.4-1.8-1.2-2.5Z"/></svg>',
      thermometer: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 14.76V5a4 4 0 1 0-8 0v9.76a6 6 0 1 0 8 0Z"/><path d="M10 17V9"/></svg>',
      fan: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="2"/><path d="M12 10c1-4 6-4 7-1 1.2 3.4-3 5-6 3"/><path d="M10.3 13c-3.8 1.4-6.4-3-4.4-5.4C8.1 5 11.4 8.2 12 11"/><path d="M13.7 13c2.8 2.9.5 7.5-2.7 7.1-3.6-.4-3.2-5-1-7"/></svg>',
      plug: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 7V3"/><path d="M15 7V3"/><path d="M7 7h10v4a5 5 0 0 1-10 0V7Z"/><path d="M12 16v5"/></svg>',
      wifi: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 9.5a10 10 0 0 1 14 0"/><path d="M8.5 13a5 5 0 0 1 7 0"/><path d="M12 17h.01"/></svg>',
      leaf: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 4c-8.5 0-14 4.5-14 11 0 2.5 1.5 5 4 5 6.5 0 10-5.5 10-16Z"/><path d="M7 17c2.5-2.5 5.5-4.5 9-6"/></svg>'
    };
    return icons[selectedIcon] || icons.home;
  }

  function renderRuntimeAreaNav(areas) {
    const nav = document.getElementById('appNav');
    if (!nav) return;
    nav.querySelectorAll('[data-runtime-area-link]').forEach((element) => element.remove());

    const printerLink = nav.querySelector('[data-static-section="printer"]');
    const currentPath = window.location.pathname.replace(/\/+$/, '/') || '/';
    const currentArea = new URLSearchParams(window.location.search).get('area') || '';

    (areas || [])
      .filter((area) => area.enabled !== false)
      .forEach((area) => {
        const link = document.createElement('a');
        const key = area.areaKey || '';
        link.href = areaHref(area);
        link.dataset.runtimeAreaLink = key;
        link.innerHTML = `
          <span class="app-nav-room-mark"></span>
          <span></span>
        `;
        link.querySelector('.app-nav-room-mark').innerHTML = roomIconSvg({
          roomIcon: area.areaIcon,
          roomType: area.areaType,
          roomKey: key,
        });
        link.querySelector('span:last-child').textContent = area.areaName || key;
        const isActiveArea = currentPath.startsWith('/ap/') && (currentArea === key || (!currentArea && area === (areas || []).filter((item) => item.enabled !== false)[0]));
        link.classList.toggle('active', isActiveArea);
        nav.insertBefore(link, printerLink || null);
      });
  }


  async function loadRuntimeLabels() {
    try {
      const data = await window.getRuntimeConfig();
      const areas = data.areas || [];
      const rooms = data.rooms || [];
      const labelsByKey = new Map();
      areas.forEach((area) => labelsByKey.set(area.areaKey, area.areaName));
      rooms.forEach((room) => labelsByKey.set(room.roomKey, room.roomName));
      document.querySelectorAll('[data-room-label]').forEach((element) => {
        const label = labelsByKey.get(element.dataset.roomLabel);
        if (!label) return;
        const target = element.matches('a') ? element.querySelector('span:last-child') : element;
        if (target) target.textContent = label;
      });
      if (data.settings?.setup_site_name) {
        document.querySelectorAll('[data-site-label]').forEach((element) => {
          element.textContent = data.settings.setup_site_name;
        });
      }
      renderRuntimeAreaNav(areas);
      if (data.settings?.setup_completed !== '1' && !window.location.pathname.startsWith('/setup')) {
        window.location.href = '/setup/';
      }
    } catch (_) {}
  }

  async function loadAdminChrome() {
    try {
      const data = await window.getAdminSession({maxAgeMs: 0});
      const isAdmin = Boolean(data.profile);
      document.body.classList.toggle('is-admin-authenticated', isAdmin);
      const authLabel = document.getElementById('appAuthLabel');
      const authForm = document.getElementById('appAuthLoginForm');
      const authLoggedIn = document.getElementById('appAuthLoggedIn');
      const authProfile = document.getElementById('appAuthProfile');
      const setupLink = document.getElementById('appAuthSetupLink');
      const status = document.getElementById('appAuthStatus');
      if (authLabel) authLabel.textContent = isAdmin ? 'Admin unlocked' : 'Admin login';
      const authTrigger = document.getElementById('appAuthTrigger');
      if (authTrigger) {
        authTrigger.setAttribute('aria-label', isAdmin ? 'Admin unlocked' : 'Admin login');
        authTrigger.setAttribute('title', isAdmin ? 'Admin unlocked' : 'Admin login');
      }
      if (authForm) authForm.hidden = isAdmin || Number(data.adminCount || 0) === 0;
      if (authLoggedIn) authLoggedIn.hidden = !isAdmin;
      if (authProfile) authProfile.textContent = isAdmin ? `Logged in as ${data.profile.displayName || data.profile.username}` : '';
      if (setupLink) setupLink.hidden = Number(data.adminCount || 0) !== 0;
      if (status && !status.textContent) status.textContent = isAdmin ? 'Configuration changes enabled' : '';
      document.querySelectorAll('[data-admin-nav], [data-admin-surface]').forEach((link) => {
        link.classList.toggle('is-admin-hidden', !isAdmin);
        link.hidden = !isAdmin;
        link.setAttribute('aria-hidden', isAdmin ? 'false' : 'true');
        link.tabIndex = isAdmin ? 0 : -1;
      });
      return data;
    } catch (_) {
      document.querySelectorAll('[data-admin-nav], [data-admin-surface]').forEach((link) => {
        link.classList.add('is-admin-hidden');
        link.hidden = true;
        link.setAttribute('aria-hidden', 'true');
        link.tabIndex = -1;
      });
      return null;
    }
  }

  updateClock();
  loadRuntimeLabels();
  loadAdminChrome();
  loadSystemHealth();
  loadTopbarWeather();
  setInterval(updateClock, 30000);
  setInterval(loadSystemHealth, 300000);
  setInterval(loadTopbarWeather, 30000);
});
