/*document.addEventListener('DOMContentLoaded', () => {
  fetch('../php/ap/get_devices.php')
    .then(res => res.json())
    .then(renderDevices)
    .catch(err => console.error('Error loading devices:', err));
});


function renderDevices(devices) {
  const container = document.querySelector('.dashboard');
  if (!container) return;

  const group = document.createElement('div');
  group.className = 'status-car';

  const title = document.createElement('h3');
  title.textContent = 'Controls';
  group.appendChild(title);

  const cardWrapper = document.createElement('div');
  cardWrapper.className = 'status-cards';

  devices.forEach(device => {
    const name = device.device_name?.trim() || 'Unnamed';
    const isOn = device.state === 'ON';
    const isAuto = device.mode === 'AUTO';
    const checked = isOn ? 'checked' : '';
    const label = isOn ? 'On' : 'Off';
    
    const autoChecked = isAuto ? 'checked' : '';
    const manualChecked = !isAuto ? 'checked' : '';

    const card = document.createElement('div');
    card.className = 'status-card';

    card.innerHTML = `
      <h3 style="text-align:center;">${name}</h3>
      <p style="text-align:center;">
               	 
       <span class="status-label">${label}</span></p> 
		  <label class="switch">
			<input type="checkbox" ${checked} data-id="${device.device_id}">
			<span class="slider round"></span>
		  </label>
    <p>
      <label><input type="radio" name="mode-${device.device_id}" value="AUTO" ${autoChecked}> Auto</label>
      <label><input type="radio" name="mode-${device.device_id}" value="MANUAL" ${manualChecked}> Manual</label>
    </p>	
    `;

    const checkbox = card.querySelector('input[type="checkbox"]');
    checkbox.addEventListener('change', () => {
      toggleDevice(device.device_id, checkbox);
    });

    cardWrapper.appendChild(card);
  });

  group.appendChild(cardWrapper);
  container.appendChild(group);
}


function toggleDevice(device_id, el) {
  const newState = el.checked ? 'ON' : 'OFF';
  const label = el.closest('.status-card').querySelector('.status-label');
  label.textContent = el.checked ? 'On' : 'Off';

  const command = {
    target: device_id,
    action: 'SET',
    payload: { state: newState }
  };

  if (window.sendCommand) {
    sendCommand(command);
  } else {
    console.warn('WebSocket sendCommand() not available.');
  }
}*/

/*document.addEventListener('DOMContentLoaded', () => {
  fetch('../php/ap/get_devices.php')
    .then(res => res.json())
    .then(renderDevices)
    .catch(err => console.error('Error loading devices:', err));
});*/

document.addEventListener('DOMContentLoaded', () => {
  fetch('../php/ap/get_devices.php')
    .then(res => res.json())
    .then(devices => {
      // 👇 make IDs → names available to websocket.js to show nice toasts
      window.deviceNameMap = Object.fromEntries(
        devices.map(d => [d.device_id, d.device_name || d.device_id])
      );

      renderDevices(devices);

      // (Optional) connect after names are ready so the initial snapshot uses names
      if (!window.ws || window.ws.readyState !== WebSocket.OPEN) {
        connectWebSocket();
      }
    })
    .catch(err => console.error('Error loading devices:', err));
});


function renderDevices(devices) {
  const container = document.querySelector('.dashboard');
  if (!container) return;

  const group = document.createElement('div');
  group.className = 'status-car';

  const title = document.createElement('h3');
  title.textContent = 'Controls';
  group.appendChild(title);

  const cardWrapper = document.createElement('div');
  cardWrapper.className = 'status-cards';

  devices.forEach(device => {
    const name = device.device_name?.trim() || 'Unnamed';
    const isOn = device.state === 'ON';
    const checked = isOn ? 'checked' : '';
    const label = isOn ? 'On' : 'Off';

    // If your DB doesn't provide mode, this defaults to MANUAL visually
    const isAuto = device.mode === 'AUTO';
    const autoChecked = isAuto ? 'checked' : '';
    const manualChecked = !isAuto ? 'checked' : '';

    const card = document.createElement('div');
    card.className = 'status-card';
    card.dataset.deviceId = device.device_id;  // <-- add this

    card.innerHTML = `
      <h3 style="text-align:center;">${name}</h3>
      <p style="text-align:center;">
        <span class="status-label">${label}</span>
      </p>
      <label class="switch">
        <input type="checkbox" ${checked} data-id="${device.device_id}">
        <span class="slider round"></span>
      </label>
      <p>
        <label><input type="radio" name="mode-${device.device_id}" value="AUTO" ${autoChecked}> Auto</label>
        <label><input type="radio" name="mode-${device.device_id}" value="MANUAL" ${manualChecked}> Manual</label>
      </p>
    `;

    // Toggle ON/OFF
    const checkbox = card.querySelector('input[type="checkbox"]');
    checkbox.addEventListener('change', () => {
      toggleDevice(device.device_id, checkbox);
    });

    // Add "Calibrate" button for Alarm-type devices
    if ((device.type || '').toLowerCase() === 'alarm') {
      const btn = document.createElement('button');
      btn.textContent = 'Calibrate';
      btn.className = 'btn-calibrate';
      btn.addEventListener('click', () => calibrateDevice(device.device_id, btn));
      // nice spacing under radios
      const btnWrap = document.createElement('div');
      btnWrap.style.display = 'flex';
      btnWrap.style.justifyContent = 'center';
      btnWrap.style.marginTop = '0.5rem';
      btnWrap.appendChild(btn);
      card.appendChild(btnWrap);
    }

    cardWrapper.appendChild(card);
  });

  group.appendChild(cardWrapper);
  container.appendChild(group);
}

function toggleDevice(device_id, el) {
  const newState = el.checked ? 'ON' : 'OFF';
  const label = el.closest('.status-card').querySelector('.status-label');
  label.textContent = el.checked ? 'On' : 'Off';

  const command = {
    target: device_id,
    action: 'SET',
    payload: { state: newState }
  };

  if (window.sendCommand) {
    sendCommand(command);
  } else {
    console.warn('WebSocket sendCommand() not available.');
  }
}

// NEW: Calibrate button handler (Alarm devices only)
function calibrateDevice(device_id, buttonEl) {
  const command = { target: device_id, action: 'CALIBRATE' };

  if (!window.sendCommand) {
    console.warn('WebSocket sendCommand() not available.');
    return;
  }

  // UX: disable briefly and show busy
  const originalText = buttonEl.textContent;
  buttonEl.disabled = true;
  buttonEl.textContent = 'Calibrating…';

  try {
    sendCommand(command);
  } finally {
    // Re-enable after a short delay (we could upgrade to react to ACK later)
    setTimeout(() => {
      buttonEl.disabled = false;
      buttonEl.textContent = originalText;
    }, 1500);
  }
}


