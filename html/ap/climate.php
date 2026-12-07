<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Apartment - Climate</title>
  <link rel="icon" href="/favicon_new.ico" type="image/x-icon">
  <link rel="shortcut icon" href="/favicon_new.ico" type="image/x-icon">
  <link rel="apple-touch-icon" href="/icon-192.png">
  <link rel="manifest" href="/site.webmanifest">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3"></script>
  <link rel="stylesheet" href="../style.css?v=20260530fix11" />
  <link rel="stylesheet" href="../css/ap/climate.css" />
  <script src="../js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell">

<?php $pageTitle = "Climate"; ?>
<?php include 'header.php'; ?>
<!-- rest of the page -->

<main>
  
    <section class="dashboard">
      <div class="climate-layout">
      <!-- LEFT: Readings card -->
        <div class="readings-column">
          <div class="status-car sensor-card">
            <h3>Readings</h3>
            <canvas id="climateChart" class="climate-chart"></canvas>
            <details class="chart-range-control">
              <summary>Change interval</summary>
              <div class="chart-range-presets" aria-label="Preset climate chart ranges">
                <button type="button" data-hours="6">6 h</button>
                <button type="button" data-hours="12" class="is-active">12 h</button>
                <button type="button" data-hours="24">24 h</button>
                <button type="button" data-hours="72">3 days</button>
                <button type="button" data-hours="168">7 days</button>
              </div>
              <form id="climateRangeForm" class="chart-range-form">
                <label>
                  <span>From</span>
                  <input id="climateRangeStart" type="datetime-local">
                </label>
                <label>
                  <span>To</span>
                  <input id="climateRangeEnd" type="datetime-local">
                </label>
                <button type="submit">Apply</button>
              </form>
            </details>
            <div class="reading-columns">
              <div class="reading-block">
                <strong>Living</strong>
                <div>Temperature: <span id="tempLiving">--</span> °C</div>
                <div>Humidity: <span id="humLiving">--</span> %</div>
              </div>
              <div class="reading-block">
                <strong>Room</strong>
                <div>Temperature: <span id="tempRoom">--</span> °C</div>
                <div>Humidity: <span id="humRoom">--</span> %</div>
              </div>
              <div class="reading-block">
                <strong>Outside</strong>
                <div>Temperature: <span id="tempOutside">--</span> °C</div>
                <div>Weather: <span id="weatherOutside">--</span></div>
                <div>Solar intensity: <span id="solarOutside">--</span> %</div>
                <small>Reading: <span id="outsideReadingTime">--</span></small>
              </div>
            </div>
          </div>
      </div>
      
      <!-- RIGHT: Heating and Cooling blocks stacked -->
      <div class="climate-columns">
        <!-- Heating controller summary -->
        <div class="status-car" style="cursor: pointer;">
          <h3>Heating</h3>
          <div class="status-cards">
            <div class="status-card climate-control-card">
              <p class="climate-status-line">Status: <strong id="heaterClimateState">Loading...</strong></p>
              <p>
                <label class="switch">
                  <input type="checkbox" id="heatTogglePowerSwitch">
                  <span class="slider round"></span>
                </label>
              </p>
              <p class="mode-options">
                <label><input type="radio" name="heatMode" value="auto" checked> Auto</label>
                <label><input type="radio" name="heatMode" value="manual"> Manual</label>
              </p>
              <p>Setpoint: <input type="number" id="heatSetpoint" min="5" max="35" step="0.1"> °C</p>
              <p><a href="/ap/heating.php">Open heating control</a></p>
            </div>
            <div class="status-card schedule-card" id="heatScheduleCard">
              <h3>Schedule</h3>
              <ul id="heatScheduleList" class="schedule-list"></ul>
              <button id="showHeatAddFormBtn" type="button">Add</button>

              <div id="heatScheduleForm" class="schedule-form hidden">
                <select id="heatScheduleAction">
                  <option value="TURN_ON">Turn On</option>
                  <option value="TURN_OFF">Turn Off</option>
                </select>
                <input type="number" id="heatScheduleSetpoint" placeholder="Setpoint" min="5" max="35" step="0.1">
                <input type="datetime-local" id="heatScheduleTime" required>
                <button id="submitHeatScheduleBtn" type="button">Submit</button>
                <button id="cancelHeatScheduleBtn" type="button">Cancel</button>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Climate Section -->
        <div class="status-car" style="cursor: pointer;">
          <h3>Cooling</h3>
          <div class="status-cards">
            <!-- Cooling -->
            <div class="status-card climate-control-card">
              <p class="climate-status-line">Status: <strong id="coolStatus" name="coolStatus">Off</strong></p>
              <p>
                <label class="switch">
                  <input type="checkbox" id="coolTogglePowerSwitch" >
                  <span class="slider round"></span>
                </label>
              </p>
              <p>
                <label><input type="radio" name="coolMode" value="auto" checked onchange="toggleScheduleCard('cool')"> Auto</label>
                <label><input type="radio" name="coolMode" value="manual" onchange="toggleScheduleCard('cool')"> Manual</label>
              </p>
              <p>
                <label for="fanToggle">Fan:</label>
                <label class="switch">
                  <input type="checkbox" id="fanToggle" onchange="handleFanToggle(this)">
                  <span class="slider round"></span>
                </label>
                <span id="fanLabel">Low</span>
              </p>
              <p>Setpoint: <input type="number" id="coolSetpoint" min="16" max="31" step="1"> °C</p>
              
            </div>
            
            <div class="status-card schedule-card" id="coolScheduleCard">
            <h3>Schedule</h3>
            <ul id="scheduleList" class="schedule-list"></ul>
            <button id="showAddFormBtn">Add</button>

            <div id="scheduleForm" class="schedule-form hidden">
              <select id="scheduleAction">
                <option value="TURN_ON">Turn On</option>
                <option value="TURN_OFF">Turn Off</option>
              </select>
              <input type="number" id="scheduleSetpoint" placeholder="Setpoint" min="16" max="31" required />
              <select id="scheduleFan">
                <option value="LOW">Low</option>
                <option value="HIGH">High</option>
              </select>
              <input type="datetime-local" id="scheduleTime" required />
              <button id="submitScheduleBtn">Submit</button>
              <button id="cancelScheduleBtn">Cancel</button>
            </div>
        </div>
      </div>
    </div>
  </div>
</div>
    
</section>
    
</main>

  <script src="../js/airco/config.js?v=20260525b"></script>
  <script src="../js/airco/websocket.js"></script>
  <script src="../js/airco/cooling-control.js"></script>
  <script src="../js/ap/heating-summary.js"></script>
  <script src="../js/ap/populate_climate_graph.js?v=20260525b"></script>
  <script src="../js/ap/scheduler-control.js"></script>

</body>
</html>

