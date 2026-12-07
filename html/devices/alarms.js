function formatAlarmDate(value) {
  if (!value) return '-';
  return new Intl.DateTimeFormat(undefined, {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(value.replace(' ', 'T')));
}

async function acknowledgeAlarm(deviceId) {
  const body = new FormData();
  body.append('device_id', deviceId);
  await fetch('/php/ap/ack_alarms.php', {
    method: 'POST',
    body
  });
  loadAlarmPanels();
}

async function loadActiveAlarms() {
  const container = document.getElementById('activeAlarmList');
  try {
    const response = await fetch('/php/ap/get_active_alarms.php');
    const alarms = await response.json();
    if (!alarms.length) {
      container.innerHTML = '<p class="empty-state">No active alarms.</p>';
      return;
    }

    container.innerHTML = alarms.map((alarm) => `
      <div class="alarm-row">
        <div>
          <strong>${alarm.device_name}</strong>
          <span>${alarm.count} active · last ${formatAlarmDate(alarm.last_time)}</span>
        </div>
        <button data-device="${alarm.device}">Acknowledge</button>
      </div>
    `).join('');

    container.querySelectorAll('button[data-device]').forEach((button) => {
      button.addEventListener('click', () => acknowledgeAlarm(button.dataset.device));
    });
  } catch (error) {
    container.innerHTML = '<p class="empty-state">Unable to load active alarms.</p>';
  }
}

async function loadAlarmHistory() {
  const container = document.getElementById('alarmHistoryList');
  try {
    const response = await fetch('/php/ap/get_alarm_history.php?limit=8');
    const history = await response.json();
    if (!history.length) {
      container.innerHTML = '<p class="empty-state">No alarm history yet.</p>';
      return;
    }

    container.innerHTML = history.map((item) => `
      <div class="alarm-history-row">
        <strong>${item.device_name}</strong>
        <span>${formatAlarmDate(item.created_at)}</span>
        <em>${item.active ? 'Active' : 'Acknowledged'}</em>
      </div>
    `).join('');
  } catch (error) {
    container.innerHTML = '<p class="empty-state">Unable to load alarm history.</p>';
  }
}

function loadAlarmPanels() {
  loadActiveAlarms();
  loadAlarmHistory();
}

document.addEventListener('DOMContentLoaded', () => {
  loadAlarmPanels();
  setInterval(loadAlarmPanels, 30000);
});
