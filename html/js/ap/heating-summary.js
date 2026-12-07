function heaterSummaryValue(value, suffix = '') {
  return value === null || value === undefined ? '-' : `${value}${suffix}`;
}

let latestClimateHeaterStatus = null;

function climateHeaterPayload(overrides = {}) {
  return {
    enabled: latestClimateHeaterStatus?.enabled ?? false,
    mode: latestClimateHeaterStatus?.mode ?? 'AUTO',
    setpoint: latestClimateHeaterStatus?.setpoint ?? 20,
    kp: latestClimateHeaterStatus?.kp ?? 1,
    ki: latestClimateHeaterStatus?.ki ?? 0,
    kd: latestClimateHeaterStatus?.kd ?? 0,
    sampleIntervalSeconds: latestClimateHeaterStatus?.sampleIntervalSeconds ?? 5,
    ...overrides,
  };
}

function renderClimateHeater(status) {
  latestClimateHeaterStatus = status;
  if (typeof latestStatus !== 'undefined') {
    latestStatus.workingHeat = status.enabled ? 1 : 0;
  }
  document.getElementById('heaterClimateState').textContent = status.healthLabel;

  const toggle = document.getElementById('heatTogglePowerSwitch');
  if (toggle) {
    toggle.checked = Boolean(status.enabled);
  }

  const setpoint = document.getElementById('heatSetpoint');
  if (setpoint) {
    setpoint.value = status.setpoint ?? '';
  }

  const mode = String(status.mode || 'AUTO').toLowerCase();
  const modeInput = document.querySelector(`input[name="heatMode"][value="${mode}"]`);
  if (modeInput) {
    modeInput.checked = true;
  }

  toggleScheduleCard('heat', mode);
}

async function loadHeatingSummary() {
  try {
    const response = await fetch('/php/heater/status.php');
    const data = await response.json();
    renderClimateHeater(data.status);
  } catch (error) {
    document.getElementById('heaterClimateState').textContent = 'Unavailable';
  }
}

async function updateClimateHeater(overrides) {
  if (!latestClimateHeaterStatus) return;

  const response = await fetch('/php/heater/update-config.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(climateHeaterPayload(overrides)),
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.error || 'Unable to save heater settings');
  }
  renderClimateHeater(data.status);
}

function renderHeatSchedule(rows) {
  const list = document.getElementById('heatScheduleList');
  if (!list) return;

  list.innerHTML = '';
  rows.forEach(row => {
    const li = document.createElement('li');
    li.textContent = `${row.action} • ${row.setpoint ?? '--'}°C • ${row.starting_time}`;

    const deleteButton = document.createElement('button');
    deleteButton.textContent = 'Delete';
    deleteButton.addEventListener('click', async () => {
      if (!confirm('Delete this schedule?')) return;
      await fetch('/php/heater/delete-schedule.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: row.id }),
      });
      fetchHeatSchedule();
    });

    li.appendChild(deleteButton);
    list.appendChild(li);
  });
}

async function fetchHeatSchedule() {
  const response = await fetch('/php/heater/get-schedule.php');
  renderHeatSchedule(await response.json());
}

function updateHeatScheduleSetpointRequirement() {
  const action = document.getElementById('heatScheduleAction')?.value;
  const setpoint = document.getElementById('heatScheduleSetpoint');
  if (!setpoint) return;

  const needsSetpoint = action === 'TURN_ON';
  setpoint.required = needsSetpoint;
  setpoint.disabled = !needsSetpoint;
}

document.addEventListener('DOMContentLoaded', () => {
  loadHeatingSummary();
  setInterval(loadHeatingSummary, 30000);

  fetchHeatSchedule();

  document.querySelectorAll('input[name="heatMode"]').forEach(input => {
    input.addEventListener('change', async (event) => {
      const mode = event.target.value.toUpperCase();
      toggleScheduleCard('heat', event.target.value);
      try {
        await updateClimateHeater({ mode });
      } catch (error) {
        console.error(error);
        loadHeatingSummary();
      }
    });
  });

  document.getElementById('heatSetpoint')?.addEventListener('change', async (event) => {
    const setpoint = Number(event.target.value);
    if (!Number.isFinite(setpoint)) return;
    try {
      await updateClimateHeater({ setpoint });
    } catch (error) {
      console.error(error);
      loadHeatingSummary();
    }
  });

  document.getElementById('showHeatAddFormBtn')?.addEventListener('click', () => {
    document.getElementById('heatScheduleForm')?.classList.remove('hidden');
  });
  document.getElementById('cancelHeatScheduleBtn')?.addEventListener('click', () => {
    document.getElementById('heatScheduleForm')?.classList.add('hidden');
  });
  document.getElementById('heatScheduleAction')?.addEventListener('change', updateHeatScheduleSetpointRequirement);
  updateHeatScheduleSetpointRequirement();

  document.getElementById('submitHeatScheduleBtn')?.addEventListener('click', async () => {
    const action = document.getElementById('heatScheduleAction').value;
    const setpoint = document.getElementById('heatScheduleSetpoint').value;
    const starting_time = document.getElementById('heatScheduleTime').value;
    if (!starting_time || (action === 'TURN_ON' && !setpoint)) {
      alert('Fill required fields.');
      return;
    }

    const response = await fetch('/php/heater/add-schedule.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, setpoint, starting_time }),
    });
    const data = await response.json();
    if (!response.ok) {
      alert(data.error || 'Unable to add schedule.');
      return;
    }

    document.getElementById('heatScheduleForm')?.classList.add('hidden');
    fetchHeatSchedule();
  });
});

window.sendHeatingCommand = async function sendHeatingCommand() {
  try {
    await updateClimateHeater({
      enabled: latestStatus.workingHeat === 1,
      setpoint: Number(document.getElementById('heatSetpoint')?.value || latestClimateHeaterStatus?.setpoint),
    });
  } catch (error) {
    console.error(error);
    loadHeatingSummary();
  }
};
