
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Greenhouse - Options</title>
  <link rel="stylesheet" href="style.css?v=20260520a" />
  <link rel="stylesheet" href="../style.css?v=20260530fix11" />
  <script src="../js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell greenhouse-page">

<?php $pageTitle = "Options"; ?>
<?php include 'header.php'; ?>
<!-- rest of the page -->

<main>
  <section class="controls-options">

    <div>
      <div>
        <h3>Controller Connection</h3>
      </div>
      <p class="settings-note">
        The ESP32 connects outward to the Raspberry Pi WebSocket server and registers itself as the configured controller.
        No controller IP address is required in the website.
      </p>
    </div>
    
    <!-- Sampling Interval Section -->
    <div >
      <div>
        <h3>Sampling Interval (s)</h3>
      </div>
      <div class="inline-input-button interval-input-row">
        <label class="visually-hidden" for="samplingInterval">Sampling interval seconds</label>
        <input type="number" id="samplingInterval" name="samplingInterval" min="0" max="14400" autocomplete="off" placeholder="Enter sampling interval (s)">
        <button id="setIntervalBtn" type="button">Set Interval</button>
      </div>
    </div>

    <!-- Crop Names Section -->
    <div >
      <div>
        <h3>Crop Names</h3>
      </div>
      <div >
        <div class="inline-input-button crop-name-row">
          <label class="visually-hidden" for="crop1">Crop 1 name</label>
          <input type="text" id="crop1" name="crop1" autocomplete="off" placeholder="Enter Crop 1 name">
          <button id="setCropName1" type="button">Set Name Crop 1</button>
        </div>
        <div class="inline-input-button crop-name-row">
          <label class="visually-hidden" for="crop2">Crop 2 name</label>
          <input type="text" id="crop2" name="crop2" autocomplete="off" placeholder="Enter Crop 2 name">
          <button id="setCropName2" type="button">Set Name Crop 2</button>
        </div>
      </div>
    </div>

    <div>
      <div>
        <h3>Soil moisture linearization</h3>
      </div>
      <p class="settings-note">
        The ESP32 sends raw ADC counts. For each crop, define the two raw endpoints and the matching engineering values.
        New readings are stored using the scaled value, while the raw reading is preserved for traceability.
      </p>
      <div class="soil-calibration-grid">
        <form id="soilCalibration1" class="soil-calibration-form" data-crop="1">
          <h4 id="soilCropName1">Crop 1</h4>
          <label><span>Raw min</span><input id="soil1RawMin" type="number" step="0.01" required></label>
          <label><span>Raw max</span><input id="soil1RawMax" type="number" step="0.01" required></label>
          <label><span>Value at raw min</span><input id="soil1ValueMin" type="number" step="0.01" required></label>
          <label><span>Value at raw max</span><input id="soil1ValueMax" type="number" step="0.01" required></label>
          <label><span>Engineering unit</span><input id="soil1Unit" type="text" maxlength="24" placeholder="%" required></label>
          <button id="soilCalibrationButton1" type="submit">Save crop 1 scaling</button>
          <span id="soilCalibrationStatus1" class="form-status" role="status"></span>
        </form>

        <form id="soilCalibration2" class="soil-calibration-form" data-crop="2">
          <h4 id="soilCropName2">Crop 2</h4>
          <label><span>Raw min</span><input id="soil2RawMin" type="number" step="0.01" required></label>
          <label><span>Raw max</span><input id="soil2RawMax" type="number" step="0.01" required></label>
          <label><span>Value at raw min</span><input id="soil2ValueMin" type="number" step="0.01" required></label>
          <label><span>Value at raw max</span><input id="soil2ValueMax" type="number" step="0.01" required></label>
          <label><span>Engineering unit</span><input id="soil2Unit" type="text" maxlength="24" placeholder="%" required></label>
          <button id="soilCalibrationButton2" type="submit">Save crop 2 scaling</button>
          <span id="soilCalibrationStatus2" class="form-status" role="status"></span>
        </form>
      </div>
    </div>
    
  </section>
</main>

<script src="js/config.js?v=20260518"></script>
<script src="js/controller-health.js?v=20260518"></script>
<script src="js/websocket.js?v=20260518"></script>
<script src="js/options.js?v=20260518"></script>
</body>
</html>

