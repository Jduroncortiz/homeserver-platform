
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Greenhouse - Options</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<header>
  <nav>
    <ul>
      <li><a href="index.html">Home</a></li>
      <li><a href="lights.php">Lights</a></li>
      <li><a href="sensors.php">Sensors</a></li>
      <li><a href="options.php">Options</a></li> 
    </ul>
  </nav>
  <h1>Options</h1>
</header>

<main>
  <section class="controls-options">
    <!-- Sampling Interval Section -->
    <div class="inline-input-button">
      <h2>Sampling Interval (ms)</h2>
      <input type="number" id="samplingInterval" min="0" max="14400" placeholder="Enter sampling interval">
      <button id="setIntervalBtn">Set Interval</button>
    </div>

    <!-- Crop Names Section -->
    <div class="inline-input-button">
      <h2>Crop Names</h2>
      <input type="text" id="crop1" placeholder="Enter Crop 1 name">
      <button id="setCropName1">Set Crop 1 name</button>

      <input type="text" id="crop2" placeholder="Enter Crop 2 name">
      <button id="setCropName2">Set Crop 2 name</button>
    </div>
  </section>
</main>

<script src="js/config.js"></script>
<script src="js/options.js"></script>
</body>
</html>
