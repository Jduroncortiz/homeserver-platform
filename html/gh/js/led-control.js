function turnOn(led) {
  let value = document.getElementById(`brightnessSlider${led}`).value;
  if (value === "0") {
    value = "255";
    document.getElementById(`brightnessSlider${led}`).value = 255;
    document.getElementById(`brightnessValue${led}`).textContent = "255";
  }
  if (!sendCommand("on", parseInt(value), led)) {
    return;
  }
  updateLEDState(led, "on", parseInt(value));

  // Highlight On/Off buttons
  highlightButtons(led, "on");
}

function turnOff(led) {
  if (!sendCommand("off", 0, led)) {
    return;
  }
  updateLEDState(led, "off", 0);
  document.getElementById(`brightnessSlider${led}`).value = 0;
  document.getElementById(`brightnessValue${led}`).textContent = "0";

  // Highlight On/Off buttons
  highlightButtons(led, "off");
}

function updatePWM(led) {
  const value = parseInt(document.getElementById(`brightnessSlider${led}`).value);
  document.getElementById(`brightnessValue${led}`).textContent = value;

  const state = value > 0 ? "on" : "off";
  const commandSent = sendCommand(state, value, led);

  // Highlight On/Off buttons
  highlightButtons(led, state);

  if (!commandSent) {
    return;
  }

  // Debounce DB update
  clearTimeout(debounceTimers[led]);
  debounceTimers[led] = setTimeout(() => {
    updateLEDState(led, state, value);
  }, 300); // Adjust debounce time if needed
}

function applyBulkTimes(led) {
  const allOn = document.getElementById(`allOnTime${led}`).value;
  const allOff = document.getElementById(`allOffTime${led}`).value;
  const days = ['L','M','X','J','V','S','D'];

  days.forEach(day => {
    document.getElementById(`${day}_on${led}`).value = allOn;
    document.getElementById(`${day}_off${led}`).value = allOff;
  });
}

function saveSchedule(led) {
  const days = ['L','M','X','J','V','S','D'];
  const data = { led };

  days.forEach(day => {
    data[`${day}_on`] = document.getElementById(`${day}_on${led}`).value;
    data[`${day}_off`] = document.getElementById(`${day}_off${led}`).value;
  });

  fetch('php/update-led-schedule.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  })
  .then(res => res.json())
  .then(response => {
    if (response.success) {
      sendGreenhouseCommand('REFRESH_CONFIG', {});
      alert(`Schedule for LED ${led} saved successfully!`);
    } else {
      alert(`Failed to save schedule for LED ${led}`);
    }
  })
  .catch(err => {
    console.error(err);
    alert('Error saving schedule.');
  });
}



function loadSchedule(led) {
  fetch(`php/get-led-schedule.php?led=${led}`)
    .then(res => res.json())
    .then(data => {
      const days = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
      days.forEach(day => {
        document.getElementById(`${day}_on${led}`).value = data[`${day}_on`] || "00:00";
        document.getElementById(`${day}_off${led}`).value = data[`${day}_off`] || "00:00";
      });
    })
    .catch(err => {
      console.error(`Failed to load schedule for LED ${led}:`, err);
    });
}


function sendCommand(state, pwm, led = 1) {
  return sendGreenhouseCommand('SET', { state, pwm, led });
}

// ✅ DB update function via fetch
function updateLEDState(led, state, value = null) {
  fetch('php/update-led-state.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `led=${led}&state=${state}&value=${value}`
  })
  .then(response => response.text())
  .then(data => console.log('DB update:', data))
  .catch(error => console.error('Error:', error));
}

// ✅ Debounce timer holder
let debounceTimers = {};

// Function to highlight buttons based on state
function highlightButtons(led, state) {
  const onButton = document.querySelector(`#led${led} .button-group .on-button`);
  const offButton = document.querySelector(`#led${led} .button-group .off-button`);

  if (state === "on") {
    onButton.classList.add("button-on");
    onButton.classList.remove("button-default");
    offButton.classList.remove("button-off");
    offButton.classList.add("button-default");
  } else {
    offButton.classList.add("button-off");
    offButton.classList.remove("button-default");
    onButton.classList.remove("button-on");
    onButton.classList.add("button-default");
  }
}

function loadLEDStates() {
  fetch('php/get-led-state.php')
    .then(response => response.json())
    .then(data => {
      for (const led in data) {
        const state = data[led].state;
        const pwm = data[led].value;

        // Update slider value
        const slider = document.getElementById(`brightnessSlider${led}`);
        if (slider) {
          slider.value = pwm;
        }

        // Update displayed brightness value
        const span = document.getElementById(`brightnessValue${led}`);
        if (span) {
          span.textContent = pwm;
        }

        // Highlight buttons based on state
        highlightButtons(parseInt(led), state);
      }
    })
    .catch(error => console.error('Error fetching LED states:', error));
}

function applyControllerAvailability(health) {
  const controllerReachable = !!health?.controllerReachable;
  document.querySelectorAll('.on-button, .off-button, input[type="range"]').forEach((element) => {
    element.disabled = !controllerReachable;
    element.title = controllerReachable
      ? ''
      : 'Live controls are disabled while the greenhouse controller is offline';
  });
}

window.addEventListener('greenhouse-health-changed', (event) => {
  applyControllerAvailability(event.detail);
});

