
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Greenhouse - Lights</title>
  <link rel="stylesheet" href="../style.css?v=20260530fix11" />
  <link rel="stylesheet" href="style.css?v=20260525b" />
  <script src="../js/app-shell.js?v=20260530fix11"></script>
  <script src="libs/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3"></script>
</head>
<body class="app-shell greenhouse-page">

<?php $pageTitle = "Lights"; ?>
<?php include 'header.php'; ?>

<main>

  <section class="greenhouse-socket-status" id="greenhouseSocketStatus" role="status">
    <span class="socket-status-dot" aria-hidden="true"></span>
    <span>Live connection: checking WebSocket...</span>
  </section>

  <!-- LED Controls -->
  <section class="led-control-container" id="led1">
    <div class="led-control">
      <div style="text-align: center; padding:0rem 0rem 1rem 0rem; ">
      <h2 id="ledName1">LED 1</h2>
        <div class="button-group">
          <button class="on-button" onclick="turnOn(1)">On</button>
          <button class="off-button" onclick="turnOff(1)">Off</button>
        </div>
        <div class="slider-control">
          <input type="range" id="brightnessSlider1" min="0" max="255" value="0" oninput="updatePWM(1)">
          <span id="brightnessValue1">0</span>
        </div>
        <div class="switch-container">
          <span id="modeLabel1">Manual</span>
          <label class="switch">
            <input type="checkbox" id="modeSwitch1" onchange="toggleMode(1)">
            <span class="slider"></span>
          </label>
        </div>
      </div>
      <div class="schedule-container" id="scheduleContainer1" style="display: none;">
        <h3>Schedule</h3>
        <table>
          <thead>
            <tr>
              <th>Day</th>
              <th>On Time</th>
              <th>Off Time</th>
            </tr>
          </thead>
          <tbody>
            <tr><td>Monday</td><td><input type="time" id="L_on1"></td><td><input type="time" id="L_off1"></td></tr>
            <tr><td>Tuesday</td><td><input type="time" id="M_on1"></td><td><input type="time" id="M_off1"></td></tr>
            <tr><td>Wednesday</td><td><input type="time" id="X_on1"></td><td><input type="time" id="X_off1"></td></tr>
            <tr><td>Thursday</td><td><input type="time" id="J_on1"></td><td><input type="time" id="J_off1"></td></tr>
            <tr><td>Friday</td><td><input type="time" id="V_on1"></td><td><input type="time" id="V_off1"></td></tr>
            <tr><td>Saturday</td><td><input type="time" id="S_on1"></td><td><input type="time" id="S_off1"></td></tr>
            <tr><td>Sunday</td><td><input type="time" id="D_on1"></td><td><input type="time" id="D_off1"></td></tr>
          </tbody>
        </table>
        <div class="bulk-time" style="text-align: center;">
          <div>
          <label>Set All On:</label> <input type="time" id="allOnTime1">
          </div>
          <div>
          <label>Set All Off:</label> <input type="time" id="allOffTime1">
          </div>
          <button onclick="applyBulkTimes(1)">Apply to All</button>
        </div>
          <div style="text-align: center;">
            <button class= "buttonSchedule" onclick="saveSchedule(1)">Save Schedule</button>
          </div>
      </div>
    </div>

    <div class="led-control" id="led2">
      <div style="text-align: center; padding:0rem 0rem 1rem 0rem">
        <h2 id="ledName2">LED 2</h2>
        <div class="button-group">
          <button class="on-button" onclick="turnOn(2)">On</button>
          <button class="off-button" onclick="turnOff(2)">Off</button>
        </div>
        <div class="slider-control">
          <input type="range" id="brightnessSlider2" min="0" max="255" value="0" oninput="updatePWM(2)">
          <span id="brightnessValue2">0</span>
        </div>
        <div class="switch-container">
          <span id="modeLabel2">Manual</span>
          <label class="switch">
            <input type="checkbox" id="modeSwitch2" onchange="toggleMode(2)">
            <span class="slider"></span>
          </label>
        </div>
      </div>
      <div class="schedule-container" id="scheduleContainer2" style="display: none;">
        <h3>Schedule</h3>
        <table>
          <thead>
            <tr>
              <th>Day</th>
              <th>On Time</th>
              <th>Off Time</th>
            </tr>
          </thead>
          <tbody>
            <tr><td>Monday</td><td><input type="time" id="L_on2"></td><td><input type="time" id="L_off2"></td></tr>
            <tr><td>Tuesday</td><td><input type="time" id="M_on2"></td><td><input type="time" id="M_off2"></td></tr>
            <tr><td>Wednesday</td><td><input type="time" id="X_on2"></td><td><input type="time" id="X_off2"></td></tr>
            <tr><td>Thursday</td><td><input type="time" id="J_on2"></td><td><input type="time" id="J_off2"></td></tr>
            <tr><td>Friday</td><td><input type="time" id="V_on2"></td><td><input type="time" id="V_off2"></td></tr>
            <tr><td>Saturday</td><td><input type="time" id="S_on2"></td><td><input type="time" id="S_off2"></td></tr>
            <tr><td>Sunday</td><td><input type="time" id="D_on2"></td><td><input type="time" id="D_off2"></td></tr>
          </tbody>
        </table>
        <div class="bulk-time" style="text-align: center;">
          <div>
          <label>Set All On:</label> <input type="time" id="allOnTime2">
          </div>
          <div>
          <label>Set All Off:</label> <input type="time" id="allOffTime2">
          </div>
          <button onclick="applyBulkTimes(2)">Apply to All</button>
        </div>
          <div style="text-align: center;">
            <button onclick="saveSchedule(2)">Save Schedule</button>
          </div>
      </div>
    </div>
    
  </section>

  <!-- JS Libraries and Modules -->
  <script src="js/config.js?v=20260525b"></script>
  <script src="js/controller-health.js?v=20260518"></script>
  <script src="js/websocket.js?v=20260525a"></script>
  <script src="js/led-control.js?v=20260525a"></script>
  <script src="js/data-fetch.js?v=20260520a"></script>
    <script src="js/crop-names.js"></script>


  <!-- Inline JS: Entry Point -->
  <script>
    window.addEventListener('greenhouse-websocket-status', (event) => {
      const status = document.getElementById('greenhouseSocketStatus');
      if (!status) return;
      const label = status.querySelector('span:last-child');
      if (label) {
        label.textContent = event.detail?.message || 'WebSocket status unavailable';
      } else {
        status.textContent = event.detail?.message || 'WebSocket status unavailable';
      }
      status.dataset.state = event.detail?.state || 'info';
    });
    document.addEventListener('DOMContentLoaded', async () => {
      await loadGreenhouseConfig();
      connectWebSocket();
      loadLEDStates();
      loadCurrentMode();
      loadCropNames();
      setInterval(loadLEDStates, CONFIG.fetchInterval);
    });

    function loadCurrentMode() {
  fetch('php/get-led-mode.php')
    .then(response => response.json())
    .then(data => {
      // LED 1
      const led1Mode = data.led1_mode;
      document.getElementById("modeLabel1").textContent = led1Mode;
      document.getElementById("modeSwitch1").checked = (led1Mode === "Schedule");

      // LED 2
      const led2Mode = data.led2_mode;
      document.getElementById("modeLabel2").textContent = led2Mode;
      document.getElementById("modeSwitch2").checked = (led2Mode === "Schedule");

      // Display the schedule containers if mode is Schedule
      if (led1Mode === "Schedule") {
        document.getElementById("scheduleContainer1").style.display = "block";
        loadSchedule(1); // Populate LED 1 schedule if in Schedule mode
      } else {
        document.getElementById("scheduleContainer1").style.display = "none";
      }

      if (led2Mode === "Schedule") {
        document.getElementById("scheduleContainer2").style.display = "block";
        loadSchedule(2);
      } else {
        document.getElementById("scheduleContainer2").style.display = "none";
      }

      // Disable manual controls if mode is Schedule
      toggleManualControls(1, led1Mode);
      toggleManualControls(2, led2Mode);
    })
    .catch(error => console.error('Error fetching LED modes:', error));
}


function toggleManualControls(led, mode) {
  const isProgram = mode === 'Schedule';
  document.querySelector(`#led${led} .on-button`).disabled = isProgram;
  document.querySelector(`#led${led} .off-button`).disabled = isProgram;
  document.querySelector(`#brightnessSlider${led}`).disabled = isProgram;
}

function toggleMode(led) {
  const isSchedule = document.getElementById(`modeSwitch${led}`).checked;
  const mode = isSchedule ? 'Schedule' : 'Manual';
  document.getElementById(`modeLabel${led}`).textContent = mode;

  // Call the PHP endpoint to update the mode in the database
  fetch('php/set-led-mode.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `led=${led}&mode=${mode}`
  })
  .then(response => response.json())
  .then(data => {
    if (data.status === 'success') {
      sendGreenhouseCommand('REFRESH_CONFIG', {});
      // Toggle manual controls based on mode
      toggleManualControls(led, mode);

      // If switching to Schedule, load the schedule
      if (isSchedule) {
        loadSchedule(led);  // This will call the get_led_schedule.php endpoint
        document.getElementById(`scheduleContainer${led}`).style.display = 'block';
      } else {
        document.getElementById(`scheduleContainer${led}`).style.display = 'none';
      }
    }
  })
  .catch(error => console.error('Error setting mode:', error));
}



    function disableManualControls() {
      document.querySelectorAll(".on-button, .off-button, input[type=range]").forEach(el => el.disabled = true);
    }

    function enableManualControls() {
      document.querySelectorAll(".on-button, .off-button, input[type=range]").forEach(el => el.disabled = false);
    }
  </script>

</main>

</body>
</html>

