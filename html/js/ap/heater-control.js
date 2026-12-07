let heaterSocket;
let latestHeaterStatus = null;

function heaterWsUrl() {
  const protocol = location.protocol === 'https:' ? 'wss:' : 'ws:';
  return `${protocol}//${location.hostname}:8081`;
}

function formatHeaterTemperature(value) {
  return value === null || value === undefined ? '-' : `${value} °C`;
}

function formatLastSeen(status) {
  if (!status.lastSeen) return 'Never';
  if (status.lastSeenAgeSeconds === null) return status.lastSeen;
  return `${status.lastSeenAgeSeconds}s ago`;
}

function renderHeaterStatus(status) {
  latestHeaterStatus = status;
  document.getElementById('heaterControllerState').textContent = status.healthLabel;
  document.getElementById('heaterMeasuredTemp').textContent = formatHeaterTemperature(status.measuredTemperature);
  document.getElementById('heaterOutputState').textContent = status.outputState || '-';
  document.getElementById('heaterLastSeen').textContent = formatLastSeen(status);
  document.getElementById('heaterEnabled').value = status.enabled ? 'true' : 'false';
  document.getElementById('heaterMode').value = status.mode || 'AUTO';
  document.getElementById('heaterSetpoint').value = status.setpoint ?? '';
  document.getElementById('heaterKp').value = status.kp ?? '';
  document.getElementById('heaterKi').value = status.ki ?? '';
  document.getElementById('heaterKd').value = status.kd ?? '';
  document.getElementById('heaterSampleInterval').value = status.sampleIntervalSeconds ?? 5;
}

async function loadHeaterStatus() {
  const response = await fetch('/php/heater/status.php');
  const data = await response.json();
  renderHeaterStatus(data.status);
}

function connectHeaterSocket() {
  heaterSocket = new WebSocket(heaterWsUrl());
  heaterSocket.onopen = () => heaterSocket.send('WEB');
  heaterSocket.onmessage = (event) => {
    if (typeof event.data !== 'string' || !event.data.startsWith('{')) return;
    try {
      const message = JSON.parse(event.data);
      if (message.target === 'WEB' && message.action === 'HEATER_STATUS') {
        loadHeaterStatus();
      }
    } catch (error) {
      console.warn('Invalid heater websocket payload', error);
    }
  };
  heaterSocket.onclose = () => setTimeout(connectHeaterSocket, 3000);
}

function sendHeaterCommand(payload) {
  if (!heaterSocket || heaterSocket.readyState !== WebSocket.OPEN) {
    return false;
  }

  heaterSocket.send(JSON.stringify({
    target: 'HEATER',
    action: 'SET',
    payload
  }));
  return true;
}

document.addEventListener('DOMContentLoaded', () => {
  loadHeaterStatus();
  connectHeaterSocket();
  setInterval(loadHeaterStatus, 30000);

  document.getElementById('heaterConfigForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const status = document.getElementById('heaterConfigStatus');
    const payload = {
      enabled: document.getElementById('heaterEnabled').value === 'true',
      mode: document.getElementById('heaterMode').value,
      setpoint: Number(document.getElementById('heaterSetpoint').value),
      kp: Number(document.getElementById('heaterKp').value),
      ki: Number(document.getElementById('heaterKi').value),
      kd: Number(document.getElementById('heaterKd').value),
      sampleIntervalSeconds: Number(document.getElementById('heaterSampleInterval').value)
    };

    status.textContent = 'Saving…';
    try {
      const response = await fetch('/php/heater/update-config.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Unable to save');
      }

      renderHeaterStatus(data.status);
      const commandQueued = sendHeaterCommand(payload);
      status.textContent = commandQueued && latestHeaterStatus?.controllerOnline
        ? 'Saved and sent'
        : 'Saved; controller not connected';
    } catch (error) {
      status.textContent = error.message || 'Unable to save';
    }
  });
});
