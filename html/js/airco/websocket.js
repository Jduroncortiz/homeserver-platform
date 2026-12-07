let ws;
let websocketReconnectTimer = null;
const alarmToasts = new Map();

function injectAlarmStyles() {
  if (document.getElementById('alarm-style')) return;
  const style = document.createElement('style');
  style.id = 'alarm-style';
  style.textContent = `
    #toast-container { position: fixed; top: 12px; right: 12px; z-index: 9999; display: grid; gap: 10px; }
    .toast { min-width: 220px; max-width: 360px; padding: 12px 14px; border-radius: 12px; background: rgba(16, 36, 63, 0.94); color: white; box-shadow: 0 16px 32px rgba(16, 36, 63, 0.22); }
    @keyframes toast-blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.25; } }
    .toast.blink { animation: toast-blink 0.7s linear infinite; }
    @keyframes card-flicker { 0%, 100% { box-shadow: none; } 50% { box-shadow: 0 0 0 6px rgba(220,53,69,0.2); background: #ffecee; } }
    .status-card.alarm-flicker { animation: card-flicker 1.2s ease-in-out infinite; border-color: #dc3545 !important; }
    .btn-ack { min-height: 38px; padding: 0 0.9rem; border: 0; border-radius: 10px; cursor: pointer; background: #dc3545; color: #fff; font-weight: 800; }
    .btn-ack:disabled { opacity: 0.7; cursor: default; }
  `;
  document.head.appendChild(style);
}

function ensureToastContainer() {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  return container;
}

function showAlarmToast(deviceId, count, lastTime) {
  if (!deviceId) return;
  const container = ensureToastContainer();
  let toast = alarmToasts.get(deviceId);
  if (!toast) {
    toast = document.createElement('div');
    toast.className = 'toast blink';
    alarmToasts.set(deviceId, toast);
    container.appendChild(toast);
  }
  const label = (window.deviceNameMap && window.deviceNameMap[deviceId]) || deviceId;
  toast.textContent = `ALARM — ${label} (${count || 1}) • ${lastTime || ''}`;
}

function clearAlarmToast(deviceId) {
  const toast = alarmToasts.get(deviceId);
  if (toast) {
    toast.remove();
    alarmToasts.delete(deviceId);
  }
}

function setAlarmVisuals(deviceId, active) {
  const card = document.querySelector(`.status-card[data-device-id="${CSS.escape(deviceId)}"]`);
  if (!card) return;
  card.classList.toggle('alarm-flicker', Boolean(active));
  ensureAckButton(card, deviceId, Boolean(active));
}

function ensureAckButton(card, deviceId, show) {
  let wrap = card.querySelector('.alarm-actions');
  if (!wrap) {
    wrap = document.createElement('div');
    wrap.className = 'alarm-actions';
    wrap.style.display = 'flex';
    wrap.style.gap = '0.5rem';
    wrap.style.justifyContent = 'center';
    wrap.style.marginTop = '0.5rem';
    card.appendChild(wrap);
  }
  let button = wrap.querySelector('.btn-ack');
  if (!button) {
    button = document.createElement('button');
    button.className = 'btn-ack';
    button.textContent = 'Acknowledge';
    button.addEventListener('click', () => acknowledgeDevice(deviceId, button));
    wrap.appendChild(button);
  }
  button.style.display = show ? '' : 'none';
}

function acknowledgeDevice(deviceId, button) {
  button.disabled = true;
  const formData = new FormData();
  formData.append('device_id', deviceId);
  fetch('../php/ap/ack_alarms.php', {method: 'POST', body: formData})
    .then(response => response.json())
    .then(({success, error}) => {
      if (!success) alert(error || 'Acknowledge failed');
      clearAlarmToast(deviceId);
      setAlarmVisuals(deviceId, false);
    })
    .catch(() => alert('Acknowledge request failed'))
    .finally(() => { button.disabled = false; });
}

function handleMessage(event) {
  if (typeof event.data !== 'string') return;
  const first = event.data.charAt(0);
  if (first !== '{' && first !== '[') return;

  let message;
  try {
    message = JSON.parse(event.data);
  } catch (_) {
    return;
  }

  if (!message || message.target !== 'WEB') return;

  if (message.action === 'ALARM_SNAPSHOT') {
    [...alarmToasts.keys()].forEach(clearAlarmToast);
    document.querySelectorAll('.status-card.alarm-flicker').forEach(element => element.classList.remove('alarm-flicker'));
    (message.payload || []).forEach(({device, count, last_time}) => {
      showAlarmToast(device, count, last_time);
      setAlarmVisuals(device, true);
    });
    return;
  }

  if (message.action === 'ALARM_ON') {
    const {device_id, count, last_time} = message.payload || {};
    showAlarmToast(device_id, count, last_time);
    setAlarmVisuals(device_id, true);
    return;
  }

  if (message.action === 'ALARM_OFF') {
    const {device_id} = message.payload || {};
    clearAlarmToast(device_id);
    setAlarmVisuals(device_id, false);
    return;
  }

  if (message.action === 'AIRCO_CONTROLLER_STATUS') {
    window.aircoControllerConnected = Boolean(message.payload?.connected);
    window.dispatchEvent(new CustomEvent('airco-controller-status', {detail: message.payload || {}}));
    return;
  }

  if (message.action === 'REMOTE_DEVICE_STATE') {
    window.dispatchEvent(new CustomEvent('remote-device-state', {detail: message.payload || {}}));
  }
}

function connectWebSocket() {
  if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) return ws;

  if (websocketReconnectTimer) {
    clearTimeout(websocketReconnectTimer);
    websocketReconnectTimer = null;
  }

  ws = new WebSocket(CONFIG.websocketUrl);
  ws.onopen = () => {
    ws.send('WEB');
    window.ws = ws;
    window.dispatchEvent(new CustomEvent('websocket-status', {detail: {connected: true}}));
  };
  ws.onmessage = handleMessage;
  ws.onclose = () => {
    window.dispatchEvent(new CustomEvent('websocket-status', {detail: {connected: false}}));
    websocketReconnectTimer = setTimeout(connectWebSocket, 3000);
  };
  ws.onerror = (error) => console.error('WebSocket error:', error);
  return ws;
}

function sendCommand(command) {
  if (ws && ws.readyState === WebSocket.OPEN) {
    ws.send(JSON.stringify(command));
    return true;
  }
  console.warn('WebSocket not connected');
  return false;
}

injectAlarmStyles();
window.connectWebSocket = connectWebSocket;
window.sendCommand = sendCommand;
