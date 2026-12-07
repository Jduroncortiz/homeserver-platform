const greenhouseAlarmMetrics = [
  { key: 'temperature', label: 'Temperature' },
  { key: 'humidity', label: 'Humidity' },
  { key: 'soil', label: 'Soil moisture' },
];

function thresholdKey(crop, metric, bound) {
  return `${crop}:${metric}:${bound}`;
}

function renderAlarmCrop(crop, thresholds) {
  const host = document.getElementById(`alarmCrop${crop}Table`);
  if (!host) return;

  host.innerHTML = `
    <div class="alarm-table-header">
      <span>Metric</span>
      <span>Low</span>
      <span>High</span>
    </div>
  `;

  greenhouseAlarmMetrics.forEach((metric) => {
    const low = thresholds[thresholdKey(crop, metric.key, 'low')] || {};
    const high = thresholds[thresholdKey(crop, metric.key, 'high')] || {};
    const row = document.createElement('div');
    row.className = 'alarm-table-row';
    row.innerHTML = `
      <strong>${metric.label}</strong>
      ${alarmControlMarkup(crop, metric.key, 'low', low)}
      ${alarmControlMarkup(crop, metric.key, 'high', high)}
    `;
    host.appendChild(row);
  });
}

function renderSensorHealthAlarm(config) {
  const enabled = document.getElementById('sensorHealthAlarmEnabled');
  const timeout = document.getElementById('sensorHealthTimeoutMinutes');
  if (!enabled || !timeout) return;

  enabled.checked = Boolean(config?.enabled);
  const timeoutSeconds = Number(config?.timeoutSeconds || 300);
  timeout.value = Math.max(1, Math.round(timeoutSeconds / 60));
}

function alarmControlMarkup(crop, metric, bound, threshold) {
  const checked = threshold.enabled ? 'checked' : '';
  const value = threshold.thresholdValue ?? '';
  return `
    <label class="alarm-limit-control">
      <input type="checkbox" data-crop="${crop}" data-metric="${metric}" data-bound="${bound}" ${checked}>
      <input type="number" step="0.01" value="${value}" data-crop="${crop}" data-metric="${metric}" data-bound="${bound}">
    </label>
  `;
}

async function loadAlarmThresholds() {
  const response = await fetch('/gh/php/get-alarms.php');
  const data = await response.json();
  if (!data.success) throw new Error(data.error || 'Unable to load alarms');

  const map = {};
  data.thresholds.forEach((threshold) => {
    map[thresholdKey(threshold.crop, threshold.metric, threshold.bound)] = threshold;
  });
  renderAlarmCrop(1, map);
  renderAlarmCrop(2, map);
  renderSensorHealthAlarm(data.sensorHealthAlarm);
}

async function saveAlarmControl(input) {
  const { crop, metric, bound } = input.dataset;
  const row = input.closest('.alarm-limit-control');
  const checkbox = row.querySelector('input[type="checkbox"]');
  const number = row.querySelector('input[type="number"]');
  const payload = {
    crop: Number(crop),
    metric,
    bound,
    enabled: checkbox.checked,
    thresholdValue: number.value === '' ? null : Number(number.value),
  };

  const response = await fetch('/gh/php/update-alarm.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.error || 'Unable to save alarm');
  }
}

async function saveSensorHealthAlarm() {
  const enabled = document.getElementById('sensorHealthAlarmEnabled');
  const timeout = document.getElementById('sensorHealthTimeoutMinutes');
  const status = document.getElementById('sensorHealthAlarmStatus');
  if (!enabled || !timeout) return;

  const minutes = Number(timeout.value);
  const payload = {
    enabled: enabled.checked,
    timeoutSeconds: Math.max(30, Math.round(minutes * 60)),
  };

  if (!Number.isFinite(minutes) || minutes < 1) {
    throw new Error('Use at least 1 minute for the sensor alarm timeout');
  }

  if (status) status.textContent = 'Saving...';
  const response = await fetch('/gh/php/update-sensor-health-alarm.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.error || 'Unable to save sensor alarm');
  }
  if (status) {
    status.textContent = data.enabled
      ? `Enabled. It will trigger after ${Math.round(data.timeoutSeconds / 60)} min without sensor values.`
      : 'Disabled.';
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  loadCropNames();

  try {
    await loadAlarmThresholds();
  } catch (error) {
    console.error(error);
  }

  document.body.addEventListener('change', async (event) => {
    if (!event.target.closest('.alarm-limit-control')) return;
    try {
      await saveAlarmControl(event.target);
    } catch (error) {
      alert(error.message || 'Unable to save alarm');
    }
  });

  document.getElementById('saveSensorHealthAlarm')?.addEventListener('click', async () => {
    try {
      await saveSensorHealthAlarm();
    } catch (error) {
      alert(error.message || 'Unable to save sensor alarm');
      const status = document.getElementById('sensorHealthAlarmStatus');
      if (status) status.textContent = '';
    }
  });
});
