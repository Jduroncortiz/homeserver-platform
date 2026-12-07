const DEGREE_C = ` ${String.fromCharCode(176)}C`;

const tadoUi = {
  statusPill: document.getElementById('tadoStatusPill'),
  message: document.getElementById('tadoStatusMessage'),
  diagnostics: document.getElementById('tadoDiagnostics'),
  diagnosticsHint: document.getElementById('tadoDiagnosticsHint'),
  rawResponse: document.getElementById('tadoRawResponseBody'),
  refreshButton: document.getElementById('tadoRefreshNow'),
  panel: document.getElementById('tadoLoginPanel'),
  startButton: document.getElementById('tadoStartLogin'),
  loginLink: document.getElementById('tadoLoginLink'),
  hint: document.getElementById('tadoLoginHint'),
  pollTimer: null,
  deviceCode: null,
  pollIntervalMs: 5000,
};

function setTadoStatus(label, ok = false) {
  if (tadoUi.statusPill) {
    tadoUi.statusPill.textContent = label;
    tadoUi.statusPill.classList.toggle('is-online', ok);
    tadoUi.statusPill.classList.toggle('is-offline', !ok);
  }
}

function setTadoMessage(message) {
  if (tadoUi.message) {
    tadoUi.message.textContent = message;
  }
}

function setLoginPanelVisible(visible) {
  if (tadoUi.panel) {
    tadoUi.panel.hidden = !visible;
  }
}

function tadoErrorNeedsAuth(message) {
  return /token|refresh_token|device_flow_login|missing|credential|auth|invalid_grant/i.test(String(message || ''));
}

function escapeHtml(value) {
  return String(value ?? '-')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

function formatNumber(value, suffix = '') {
  if (value === null || value === undefined || value === '') return '-';
  const numeric = Number(value);
  return Number.isFinite(numeric) ? `${numeric.toFixed(1)}${suffix}` : `${value}${suffix}`;
}

function formatDateTime(value) {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleString([], { dateStyle: 'short', timeStyle: 'medium' });
}

function formatAge(seconds) {
  const value = Number(seconds);
  if (!Number.isFinite(value)) return '-';
  if (value < 0) return 'expired';
  if (value < 60) return `${Math.round(value)} s`;
  if (value < 3600) return `${Math.round(value / 60)} min`;
  return `${(value / 3600).toFixed(1)} h`;
}

function formatClimatePair(first, firstSuffix, second, secondSuffix) {
  const left = formatNumber(first, firstSuffix);
  const right = formatNumber(second, secondSuffix);
  if (left === '-' && right === '-') return '-';
  return `${left} - ${right}`;
}

function renderRows(rows) {
  if (!tadoUi.diagnostics) return;
  tadoUi.diagnostics.innerHTML = rows.map(([label, value]) => `
    <div>
      <span>${escapeHtml(label)}</span>
      <strong>${escapeHtml(value)}</strong>
    </div>
  `).join('');
}

function renderRawResponse(details) {
  if (!tadoUi.rawResponse) return;
  const raw = details?.apiResponses || details || {};
  tadoUi.rawResponse.textContent = JSON.stringify(raw, null, 2);
}

function liveValuesFromDetails(details) {
  return details?.dashboardData || {};
}

function renderLiveDiagnostics(result, options = {}) {
  const details = result?.details || {};
  const values = liveValuesFromDetails(details);
  const token = details.token || {};
  const config = details.config || {};

  const rows = [
    ['API check', result?.status || 'unknown'],
    ['Checked at', formatDateTime(details.checkedAt)],
    ['Duration', details.durationMs !== undefined ? `${details.durationMs} ms` : '-'],
    ['Home / zone', [details.resolvedHomeId, details.resolvedZoneName || details.resolvedZoneId].filter(Boolean).join(' / ') || '-'],
    ['Living', formatClimatePair(values.tempInt, DEGREE_C, values.humInt, ' % humidity')],
    ['Outside', formatClimatePair(values.tempExt, DEGREE_C, values.weather, '')],
    ['Token file', token.tokenFileExists ? 'present' : 'missing'],
    ['Refresh token', token.hasRefreshToken ? 'present' : 'missing'],
    ['Access token expires', token.expiresInSeconds !== null && token.expiresInSeconds !== undefined ? formatAge(token.expiresInSeconds) : '-'],
    ['Token refreshed now', details.tokenRefreshed ? 'yes' : 'no'],
    ['Client ID', config.hasClientId ? config.clientIdSource || 'configured' : 'missing'],
  ];

  if (details.error || result?.message) rows.push(['Message', details.error || result.message]);
  if (options.manual) rows.push(['Manual check', 'requested now']);

  renderRows(rows);
  renderRawResponse(details);

  if (tadoUi.diagnosticsHint) {
    if (result?.ok) {
      tadoUi.diagnosticsHint.textContent = 'This is a live Tado API check. The raw response below comes directly from the zone state and weather endpoints.';
    } else if (result?.needsAuth || tadoErrorNeedsAuth(details.error || result?.message)) {
      tadoUi.diagnosticsHint.textContent = 'Tado credentials are missing or expired. Use Renew credentials, approve the Tado login, then run Check Tado now again.';
    } else {
      tadoUi.diagnosticsHint.textContent = 'The live Tado API check failed. The message above is the helper/API error returned by the server.';
    }
  }
}

async function loadTadoStatus(options = {}) {
  const manual = Boolean(options.manual);
  if (manual) {
    setTadoStatus('Checking', false);
    setTadoMessage('Running a live Tado API check...');
    if (tadoUi.refreshButton) tadoUi.refreshButton.disabled = true;
  }

  try {
    const response = await fetch('/php/system/tado-live-check.php', { cache: 'no-store' });
    const result = await response.json();
    renderLiveDiagnostics(result, { manual });

    const values = liveValuesFromDetails(result.details);
    if (response.ok && result.ok) {
      const parts = [];
      if (values.tempInt !== null && values.tempInt !== undefined) parts.push(`Living ${formatNumber(values.tempInt, DEGREE_C)}`);
      if (values.humInt !== null && values.humInt !== undefined) parts.push(`${formatNumber(values.humInt, ' % humidity')}`);
      if (values.tempExt !== null && values.tempExt !== undefined) parts.push(`Outside ${formatNumber(values.tempExt, DEGREE_C)}`);
      if (values.weather) parts.push(String(values.weather));

      setTadoStatus('Connected', true);
      setTadoMessage(parts.length ? `Live Tado API response: ${parts.join(' - ')}.` : 'Live Tado API check succeeded.');
      setLoginPanelVisible(false);
      return;
    }

    const message = result.message || result.details?.error || 'Live Tado API check failed.';
    const needsAuth = Boolean(result.needsAuth || tadoErrorNeedsAuth(message));
    setTadoStatus(needsAuth ? 'Needs login' : 'Error', false);
    setTadoMessage(message);
    setLoginPanelVisible(needsAuth || Boolean(result.needsConfig));
  } catch (error) {
    const message = error.message || String(error);
    setTadoStatus('Error', false);
    setTadoMessage(`Unable to check Tado: ${message}`);
    renderLiveDiagnostics({ ok: false, status: 'error', message, details: { error: message } });
    setLoginPanelVisible(true);
  } finally {
    if (tadoUi.refreshButton) tadoUi.refreshButton.disabled = false;
  }
}

async function pollTadoLogin() {
  if (!tadoUi.deviceCode) return;

  const body = new FormData();
  body.append('device_code', tadoUi.deviceCode);

  try {
    const response = await fetch('/php/system/tado-poll-login.php', {
      method: 'POST',
      body,
    });
    const data = await response.json();

    if (data.ok && data.status === 'authorized') {
      clearInterval(tadoUi.pollTimer);
      tadoUi.pollTimer = null;
      tadoUi.deviceCode = null;
      if (tadoUi.hint) tadoUi.hint.textContent = 'Tado credentials renewed. Running a live API check...';
      await loadTadoStatus({ manual: true });
      return;
    }

    if (data.ok && (data.status === 'authorization_pending' || data.status === 'slow_down')) {
      if (tadoUi.hint) tadoUi.hint.textContent = 'Waiting for Tado approval...';
      return;
    }

    throw new Error(data.error || data.details || 'Tado login failed');
  } catch (error) {
    clearInterval(tadoUi.pollTimer);
    tadoUi.pollTimer = null;
    if (tadoUi.hint) tadoUi.hint.textContent = `Login failed: ${error.message || error}`;
  }
}

async function startTadoLogin() {
  if (!tadoUi.startButton) return;

  tadoUi.startButton.disabled = true;
  if (tadoUi.hint) tadoUi.hint.textContent = 'Requesting a Tado login link...';

  try {
    const response = await fetch('/php/system/tado-start-login.php', { method: 'POST' });
    const data = await response.json();
    if (!response.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${response.status}`);
    }

    tadoUi.deviceCode = data.device_code;
    tadoUi.pollIntervalMs = Math.max(3000, Number(data.interval || 5) * 1000);
    if (tadoUi.loginLink) {
      tadoUi.loginLink.href = data.verification_uri_complete || data.verification_uri || '#';
      tadoUi.loginLink.hidden = false;
      tadoUi.loginLink.focus();
    }
    if (tadoUi.hint) {
      tadoUi.hint.textContent = data.user_code
        ? `Use Tado code ${data.user_code}. This page will detect approval automatically.`
        : 'Open the Tado login link. This page will detect approval automatically.';
    }

    if (tadoUi.pollTimer) clearInterval(tadoUi.pollTimer);
    tadoUi.pollTimer = setInterval(pollTadoLogin, tadoUi.pollIntervalMs);
  } catch (error) {
    if (tadoUi.hint) tadoUi.hint.textContent = `Unable to start Tado login: ${error.message || error}`;
  } finally {
    tadoUi.startButton.disabled = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  tadoUi.startButton?.addEventListener('click', startTadoLogin);
  tadoUi.refreshButton?.addEventListener('click', () => loadTadoStatus({ manual: true }));
  loadTadoStatus();
});
