function greenhouseHealthTone(state) {
  if (state === 'good') return 'is-ok';
  if (state === 'offline') return 'is-warning';
  return 'is-muted';
}

function greenhouseHealthMessage(data) {
  if (data.healthState === 'offline') {
    return 'No recent controller heartbeat. Live commands are paused until the controller reconnects to the Raspberry Pi.';
  }
  if (data.healthState === 'no-data') {
    return 'The controller is connected, but no sensor readings have been recorded yet.';
  }
  if (data.healthState === 'stale') {
    return 'The controller is connected, but the latest sensor reading is older than expected.';
  }
  return 'Controller connected and recent sensor data is available.';
}

function ensureGreenhouseHealthBanner() {
  let banner = document.getElementById('greenhouseHealthBanner');
  if (banner) return banner;

  banner = document.createElement('section');
  banner.id = 'greenhouseHealthBanner';
  banner.className = 'greenhouse-health-banner is-loading';
  banner.innerHTML = `
    <div>
      <strong id="greenhouseHealthTitle">Checking controller</strong>
      <span id="greenhouseHealthCopy">Collecting the latest greenhouse status.</span>
    </div>
    <small id="greenhouseHealthMeta"></small>
  `;

  const main = document.querySelector('main');
  const intro = main?.querySelector('.page-intro');
  if (main && intro) {
    intro.insertAdjacentElement('afterend', banner);
  } else if (main) {
    main.prepend(banner);
  }

  return banner;
}

function formatGreenhouseBytes(bytes) {
  const value = Number(bytes);
  if (!Number.isFinite(value) || value < 0) return null;
  if (value < 1024) return `${value} B`;
  if (value < 1024 * 1024) return `${Math.round(value / 1024)} KB`;
  return `${(value / 1024 / 1024).toFixed(1)} MB`;
}

function formatGreenhouseUptime(seconds) {
  const value = Number(seconds);
  if (!Number.isFinite(value) || value < 0) return null;
  const days = Math.floor(value / 86400);
  const hours = Math.floor((value % 86400) / 3600);
  const minutes = Math.floor((value % 3600) / 60);
  if (days > 0) return `${days}d ${hours}h`;
  if (hours > 0) return `${hours}h ${minutes}m`;
  return `${minutes}m`;
}

function renderGreenhouseHealth(data) {
  const banner = ensureGreenhouseHealthBanner();
  const tone = greenhouseHealthTone(data.healthState);
  banner.classList.remove('is-ok', 'is-warning', 'is-muted', 'is-loading');
  banner.classList.add(tone);

  const title = document.getElementById('greenhouseHealthTitle');
  const copy = document.getElementById('greenhouseHealthCopy');
  const meta = document.getElementById('greenhouseHealthMeta');
  if (title) title.textContent = data.healthLabel || 'Unavailable';
  if (copy) copy.textContent = greenhouseHealthMessage(data);
  if (meta) {
    if (data.controllerLastSeenAt && data.controllerAgeSeconds !== null) {
      const clock = data.controllerLocalTime
        ? ` - clock ${data.controllerLocalTime.slice(11, 16)}`
        : '';
      const offset = data.controllerUtcOffsetMinutes !== null && data.controllerUtcOffsetMinutes !== undefined
        ? ` (UTC${data.controllerUtcOffsetMinutes >= 0 ? '+' : ''}${data.controllerUtcOffsetMinutes / 60})`
        : '';
      const diagnostics = [];
      if (data.controllerFirmwareVersion) {
        diagnostics.push(data.controllerFirmwareVersion);
      }
      if (data.controllerWifiRssiDbm !== null && data.controllerWifiRssiDbm !== undefined) {
        diagnostics.push(`RSSI ${data.controllerWifiRssiDbm} dBm`);
      }
      const heap = formatGreenhouseBytes(data.controllerFreeHeapBytes);
      if (heap) {
        diagnostics.push(`heap ${heap}`);
      }
      const uptime = formatGreenhouseUptime(data.controllerUptimeSeconds);
      if (uptime) {
        diagnostics.push(`uptime ${uptime}`);
      }
      if (data.controllerConsecutiveHttpFailures || data.controllerConsecutiveWebSocketFailures) {
        diagnostics.push(`failures HTTP ${data.controllerConsecutiveHttpFailures || 0} / WS ${data.controllerConsecutiveWebSocketFailures || 0}`);
      }
      if (data.controllerResetReason) {
        diagnostics.push(`reset ${data.controllerResetReason}`);
      }
      meta.textContent = [
        `Heartbeat ${data.controllerAgeSeconds}s ago${clock}${offset}`,
        ...diagnostics,
      ].join(' - ');
    } else if (data.latestReadingAt && data.readingAgeSeconds !== null) {
      meta.textContent = `Latest reading ${data.readingAgeSeconds}s ago`;
    } else {
      meta.textContent = 'No sensor reading recorded';
    }
  }

  document.body.dataset.greenhouseHealth = data.healthState || 'unknown';
  window.greenhouseHealth = data;
  window.dispatchEvent(new CustomEvent('greenhouse-health-changed', { detail: data }));
}

async function refreshGreenhouseHealth() {
  try {
    const response = await fetch('/gh/php/get-dashboard-status.php');
    const data = await response.json();
    renderGreenhouseHealth(data);
    return data;
  } catch (error) {
    renderGreenhouseHealth({
      healthState: 'offline',
      healthLabel: 'Unavailable',
      controllerReachable: false,
      latestReadingAt: null,
      readingAgeSeconds: null
    });
    return null;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  refreshGreenhouseHealth();
  setInterval(refreshGreenhouseHealth, 30000);
});
