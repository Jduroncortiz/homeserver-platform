document.addEventListener('DOMContentLoaded', () => {
  connectWebSocket();
  setupListeners();
  loadAircoTemperature();
  toggleScheduleCard('heat');
  toggleScheduleCard('cool');
    loadAircoStatus();

});

let latestStatus = {
  working: null,
  fan_status: null,
  setpoint: null,
  mode: null,
  controllerConnected: false
};

function renderCoolingAvailability() {
  const connected = Boolean(latestStatus.controllerConnected);
  const statusSpan = document.getElementById('coolStatus');
  const powerToggle = document.getElementById('coolTogglePowerSwitch');
  const fanToggle = document.getElementById('fanToggle');
  const setpointInput = document.getElementById('coolSetpoint');

  if (statusSpan) {
    statusSpan.textContent = connected
      ? (Number(latestStatus.working) === 1 ? 'On' : 'Off')
      : 'Unavailable';
  }

  if (powerToggle) {
    powerToggle.checked = connected && Number(latestStatus.working) === 1;
  }

  if (fanToggle) {
    fanToggle.disabled = !connected;
  }

  if (setpointInput && !connected) {
    setpointInput.disabled = true;
    setpointInput.title = 'Cooling controller unavailable';
  }
}

function setupListeners() {
  const setpointInput = document.getElementById('coolSetpoint');
  if (setpointInput) {
    setpointInput.addEventListener('change', () => {
      const newSetpoint = parseFloat(setpointInput.value);
      if (!isNaN(newSetpoint) && newSetpoint !== latestStatus.setpoint) {
        latestStatus.setpoint = newSetpoint;
        sendCoolingCommand(); // Setpoint updated
      }
    });
  }

  const modeRadios = document.querySelectorAll('input[name="coolMode"]');
  modeRadios.forEach(radio => {
    radio.addEventListener('change', () => {
      const newMode = radio.value;
      if (newMode !== latestStatus.mode) {
        latestStatus.mode = newMode;
        //updatePowerToggleVisibility(newMode);
        toggleScheduleCard('cool', newMode);
        //toggleScheduleCard('heat', newMode);
        sendCoolingCommand(); // Mode updated
      }
    });
  });
  
  const heatModeRadios = document.querySelectorAll('input[name="heatMode"]');
  heatModeRadios.forEach(radio => {
    radio.addEventListener('change', () => {
      const newMode = radio.value;
      toggleScheduleCard('heat', newMode);
      // Optionally: latestStatus.workingHeat = ...
      //sendHeatingCommand(); // if implemented
    });
  });


   const powerToggle = document.getElementById('coolTogglePowerSwitch');
    if (powerToggle) {
      powerToggle.addEventListener('change', () => {
        if (!powerToggle.disabled) {
          handlePowerToggle(powerToggle);
        }
      });
    }
    
    const heatToggle = document.getElementById('heatTogglePowerSwitch');
    if (heatToggle) {
      heatToggle.addEventListener('change', () => {
        if (!heatToggle.disabled) {
          handleHeatPowerToggle(heatToggle);
        }
      });
    }


}

function handleHeatPowerToggle(checkbox) {
  if (checkbox.disabled) return;
  const isOn = checkbox.checked;

  latestStatus.workingHeat = isOn ? 1 : 0;

  const statusSpan = document.getElementById('heatStatus');
  if (statusSpan) statusSpan.textContent = isOn ? 'On' : 'Off';

  const setpointInput = document.getElementById('heatSetpoint');
  if (setpointInput) {
    setpointInput.disabled = !isOn;
    setpointInput.title = !isOn
      ? "Setpoint can only be changed when heating is running"
      : "";
  }

  sendHeatingCommand(); // ← You should define this just like sendCoolingCommand()
}


function handlePowerToggle(checkbox) {
  if (checkbox.disabled) return; // ⛔ Block event if disabled

  const isOn = checkbox.checked;
  latestStatus.working = isOn ? 1 : 0;

  const statusSpan = document.getElementById('coolStatus');
  if (statusSpan) statusSpan.textContent = isOn ? 'On' : 'Off';
  
  const setpointInput = document.getElementById('coolSetpoint');
  if (setpointInput) {
    setpointInput.disabled = !isOn;
    setpointInput.title = !isOn
      ? "Setpoint can only be changed when airco is running"
      : "";
  }

  sendCoolingCommand(); // trigger update
}

function loadAircoStatus() {
  fetch('/php/airco/get_airco_status.php')
    .then(res => res.json())
    .then(data => {
      if (!data) return;

      latestStatus.working = Number(data.working);
      latestStatus.fan_status = data.fan_status;
      latestStatus.setpoint = parseFloat(data.setpoint);
      latestStatus.mode = data.mode;

      const setpointInput = document.getElementById('coolSetpoint');
      if (setpointInput) {
        setpointInput.value = data.setpoint;
        setpointInput.disabled = Number(data.working) !== 1;
        setpointInput.title = setpointInput.disabled
          ? "Setpoint can only be changed when airco is running"
          : "";
      }

      const modeInput = document.querySelector(`input[name="coolMode"][value="${data.mode?.toLowerCase()}"]`);
      if (modeInput) modeInput.checked = true;

      renderCoolingAvailability();
      
      /*const powerToggle = document.getElementById('coolTogglePowerSwitch');
      if (powerToggle) {
        powerToggle.checked = Number(data.working) === 1;
      }*/
      
      const powerToggle = document.getElementById('coolTogglePowerSwitch');
if (powerToggle) {
  const shouldBeChecked = latestStatus.controllerConnected && Number(data.working) === 1;
  powerToggle.checked = shouldBeChecked;

  //console.log('[loadAircoStatus] .checked set to', shouldBeChecked);

  const realDescriptor = Object.getOwnPropertyDescriptor(Object.getPrototypeOf(powerToggle), 'checked');
  if (realDescriptor && realDescriptor.configurable) {
    Object.defineProperty(powerToggle, 'checked', {
      get() {
        return realDescriptor.get.call(this);
      },
      set(value) {
        //console.log('[!!] powerToggle.checked SET TO:', value, new Error().stack);
        return realDescriptor.set.call(this, value);
      },
      configurable: true
    });
  }
}

      const heatToggle = document.getElementById('heatTogglePowerSwitch');
      if (heatToggle) {
        //heatToggle.checked = Number(data.working) === 1; // or use data.workingHeat if available
        heatToggle.checked = 0;
      }

      //updatePowerToggleVisibility(data.mode);
      toggleScheduleCard('cool', data.mode);
      toggleScheduleCard('heat', data.mode);

      const fanToggle = document.getElementById('fanToggle');
      const fanLabel = document.getElementById('fanLabel');
      if (fanToggle) fanToggle.checked = data.fan_status?.toUpperCase() === 'HIGH';
      if (fanLabel) fanLabel.textContent = data.fan_status?.toUpperCase() === 'HIGH' ? 'High' : 'Low';
    })
    .catch(err => console.error('Failed to load airco status:', err));
}

function loadAircoTemperature() {
  fetch('/php/airco/get_room_temphum.php')
    .then(res => res.json())
    .then(data => {
      const tempEl = document.getElementById('tempInt2');
      const humEl = document.getElementById('humInt2');
      if (tempEl && data.tempRoom !== undefined) tempEl.textContent = `${data.tempRoom} °C`;
      if (humEl && data.humRoom !== undefined) humEl.textContent = `${data.humRoom} %`;
    })
    .catch(err => console.error('Failed to load airco temperature/humidity:', err));
}

function sendCoolingCommand() {
  const payload = {
    state: latestStatus.working === 1 ? 'ON' : 'OFF',
    setpoint: latestStatus.setpoint,
    mode: latestStatus.mode,
    fan: latestStatus.fan_status,
    sleep: false
  };

  const command = {
    target: 'AIRCO',
    action: 'SET',
    payload
  };

  sendCommand(command);
}

function handleFanToggle(el) {
  const newFan = el.checked ? 'HIGH' : 'LOW';
  latestStatus.fan_status = newFan;

  const label = document.getElementById('fanLabel');
  if (label) label.textContent = newFan.charAt(0) + newFan.slice(1).toLowerCase();

  sendCoolingCommand();
}

/*function updatePowerToggleVisibility(currentMode = null) {
  const mode = currentMode || document.querySelector('input[name="coolMode"]:checked')?.value;
  const toggle = document.getElementById('coolPowerToggle');
  if (toggle) toggle.style.display = (mode === 'manual') ? 'block' : 'none';
}*/

function toggleScheduleCard(mode, forcedMode = null) {

  const selectedMode = forcedMode || document.querySelector(`input[name="${mode}Mode"]:checked`)?.value;
  //const selectedMode = document.querySelector(`input[name="${mode}Mode"]:checked`)?.value;
  const isAuto = selectedMode === 'auto';

  const powerToggle = document.getElementById(`${mode}TogglePowerSwitch`);
  const setpoint = document.getElementById(`${mode}Setpoint`);

  //console.log(`[toggleScheduleCard] mode=${mode}, isAuto=${isAuto}, powerToggle.checked=${powerToggle?.checked}`);

  if (powerToggle) {
    powerToggle.disabled = isAuto;
    //powerToggle.readOnly = isAuto;  // prevents user interaction but keeps appearance

    powerToggle.title = isAuto
      ? "Power toggle is disabled in AUTO mode"
      : "";
  }

  if (setpoint) {
    let isOff = true;

    if (mode === 'cool') {
      isOff = Number(latestStatus.working) !== 1;
    } else if (mode === 'heat') {
      isOff = Number(latestStatus.workingHeat ?? 0) !== 1; // fallback to 0 (off) if undefined
    }

    setpoint.disabled = isAuto || isOff;
    setpoint.title = setpoint.disabled
      ? "Setpoint can only be changed in manual mode and when airco is running"
      : "";
  }
  
  const card = document.getElementById(`${mode}ScheduleCard`);
  if (card) {
    card.style.display = isAuto ? 'block' : 'none';
  }
  
}

window.handleFanToggle = handleFanToggle;
window.handlePowerToggle = handlePowerToggle;

window.addEventListener('airco-controller-status', (event) => {
  latestStatus.controllerConnected = Boolean(event.detail?.connected);
  renderCoolingAvailability();
  toggleScheduleCard('cool', latestStatus.mode);
});

