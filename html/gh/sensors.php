<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'php/functions.php';
require_once 'php/data-queries.php';
require_once 'php/soil-calibration-service.php';

date_default_timezone_set('Europe/Brussels');

// Fetch start and end times for each graph (with defaults)
$start1 = getParam('start1', date('Y-m-d\TH:i', strtotime('-1 day')));
$end1   = getParam('end1', date('Y-m-d\TH:i'));

$start2 = getParam('start2', date('Y-m-d\TH:i', strtotime('-1 day')));
$end2   = getParam('end2', date('Y-m-d\TH:i'));

// Fetch selected parameters for each graph as arrays
$params1 = isset($_GET['param1']) ? (array) $_GET['param1'] : [];
$params2 = isset($_GET['param2']) ? (array) $_GET['param2'] : [];

$soilCalibration = soil_calibration_rows($conn);
$soilUnit1 = $soilCalibration[1]['unit'] ?? 'soil';
$soilUnit2 = $soilCalibration[2]['unit'] ?? 'soil';

$labelMap = [
  'dht1_temp'     => 'Temperature',
  'dht2_temp'     => 'Temperature',
  'dht1_humidity' => 'Humidity',
  'dht2_humidity' => 'Humidity',
  'analog1'       => 'Soil Moisture (' . $soilUnit1 . ')',
  'analog2'       => 'Soil Moisture (' . $soilUnit2 . ')'
];


// Only fetch data if form is submitted
if (!empty($_GET)) {
    $data1 = getSensorDataByRange($start1, $end1, $params1);
    $data2 = getSensorDataByRange($start2, $end2, $params2);
} else {
    $data1 = [];
    $data2 = [];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Greenhouse - Sensors</title>
  <link rel="stylesheet" href="../style.css?v=20260530fix11" />
  <link rel="stylesheet" href="style.css?v=20260520a" />
  <script src="../js/app-shell.js?v=20260530fix11"></script>
  <script src="libs/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3"></script>

</head>
<body class="app-shell greenhouse-page">
<?php $pageTitle = "Sensors"; ?>
<?php include 'header.php'; ?>

<main>
  <section class="controls">
    <form method="get" action="sensors.php">
      <div class = "controls-container">
        <div class = "controls-set">
          <div class="controls-row">
            <h3 id="sensorSet1">Sensor Set 1</h3>
            <label for="start1">Start:</label>
            <input type="datetime-local" id="start1" name="start1" value="<?= htmlspecialchars($start1) ?>" />
            <label for="end1">End:</label>
            <input type="datetime-local" id="end1" name="end1" value="<?= htmlspecialchars($end1) ?>" />
          </div>

          <div class="controls-row">
            <label><input type="checkbox" name="param1[]" value="dht1_temp" <?= in_array('dht1_temp', $params1) ? 'checked' : '' ?>> Temperature</label>
            <label><input type="checkbox" name="param1[]" value="dht1_humidity" <?= in_array('dht1_humidity', $params1) ? 'checked' : '' ?>> Humidity</label>
            <label><input type="checkbox" name="param1[]" value="analog1" <?= in_array('analog1', $params1) ? 'checked' : '' ?>> Soil moisture</label>
          </div>
        </div>
        <div class ="controls-set">
          <div class="controls-row">
            <h3 id="sensorSet2">Sensor Set 2</h3>
            <label for="start2">Start:</label>
            <input type="datetime-local" id="start2" name="start2" value="<?= htmlspecialchars($start2) ?>" />
            <label for="end2">End:</label>
            <input type="datetime-local" id="end2" name="end2" value="<?= htmlspecialchars($end2) ?>" />
          </div>

          <div class="controls-row">
            <label><input type="checkbox" name="param2[]" value="dht2_temp" <?= in_array('dht2_temp', $params2) ? 'checked' : '' ?>> Temperature</label>
            <label><input type="checkbox" name="param2[]" value="dht2_humidity" <?= in_array('dht2_humidity', $params2) ? 'checked' : '' ?>> Humidity</label>
            <label><input type="checkbox" name="param2[]" value="analog2" <?= in_array('analog2', $params2) ? 'checked' : '' ?>> Soil moisture</label>
          </div>
        </div>
      </div>
      <div class="controls-row">
        <button type="submit">Update</button>
      </div>
    </form>
  </section>

  <section class="sensor-graphs">
    <?php if (!empty($data1) || !empty($data2)): ?>
      <?php if (!empty($data1)): ?>
        <div class="graph-container">
          <h3 id="graphName1">
              Sensor Set 1 -
              <?=
                !empty($params1)
                  ? implode(', ', array_map(function($p) use ($labelMap) {
                      return $labelMap[$p] ?? ucfirst(str_replace('_', ' ', $p));
                    }, $params1))
                  : 'No parameters selected'
              ?>
            </h3>
          <div class="chart-frame"><canvas id="chart1"></canvas></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($data2)): ?>
        <div class="graph-container">
          <h3 id="graphName2">
              Sensor Set 2 -
              <?=
                !empty($params2)
                  ? implode(', ', array_map(function($p) use ($labelMap) {
                      return $labelMap[$p] ?? ucfirst(str_replace('_', ' ', $p));
                    }, $params2))
                  : 'No parameters selected'
              ?>
            </h3>
          <div class="chart-frame"><canvas id="chart2"></canvas></div>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p>No data available for the selected period.</p>
    <?php endif; ?>
  </section>
</main>

    <script src="js/controller-health.js?v=20260518"></script>
    <script src="js/crop-names.js"></script>


<script>

  loadCropNames();

document.addEventListener('DOMContentLoaded', function () {
  const data1 = <?= json_encode($data1) ?>;
  const data2 = <?= json_encode($data2) ?>;
  const params1 = <?= json_encode($params1) ?>;
  const params2 = <?= json_encode($params2) ?>;
  const isMobile = window.matchMedia('(max-width: 700px)').matches;

  const labelMap = {
    dht1_temp: `Temperature (${String.fromCharCode(176)}C)`,
    dht2_temp: `Temperature (${String.fromCharCode(176)}C)`,
    dht1_humidity: 'Humidity (%)',
    dht2_humidity: 'Humidity (%)',
    analog1: <?= json_encode('Soil Moisture (' . $soilUnit1 . ')') ?>,
    analog2: <?= json_encode('Soil Moisture (' . $soilUnit2 . ')') ?>
  };

  function axisForParam(param) {
    return param.includes('_temp') ? 'yTemperature' : 'yMoisture';
  }

  function colorForParam(param) {
    if (param.includes('_temp')) return '#d94841';
    if (param.includes('humidity')) return '#2374d1';
    return '#2f9e44';
  }

  function extractData(data, params) {
    return {
      datasets: params.map((param) => ({
        label: labelMap[param] || param.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()),
        data: data.map(row => ({ x: row.timestamp, y: row[param] })),
        yAxisID: axisForParam(param),
        fill: false,
        borderColor: colorForParam(param),
        backgroundColor: colorForParam(param),
        tension: 0.18,
        borderWidth: isMobile ? 2.5 : 2,
        pointRadius: isMobile ? 2 : 3,
        pointHoverRadius: 6
      }))
    };
  }

  function renderChart(ctx, data, params) {
    if (!params.length) return;

    return new Chart(ctx, {
      type: 'line',
      data: extractData(data, params),
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: 'nearest',
          intersect: false
        },
        scales: {
          x: {
            type: 'time',
            time: {
              tooltipFormat: 'yyyy-MM-dd HH:mm',
              displayFormats: {
                minute: 'HH:mm',
                hour: 'MMM d HH:mm',
                day: 'MMM d'
              }
            },
            ticks: {
              autoSkip: true,
              maxTicksLimit: isMobile ? 5 : 10,
              maxRotation: isMobile ? 0 : 45,
              minRotation: 0
            },
            title: {
              display: !isMobile,
              text: 'Date & Time'
            }
          },
          yTemperature: {
            type: 'linear',
            position: 'left',
            beginAtZero: false,
            title: {
              display: true,
              text: `Temperature (${String.fromCharCode(176)}C)`
            },
            grid: {
              drawOnChartArea: true
            }
          },
          yMoisture: {
            type: 'linear',
            position: 'right',
            beginAtZero: false,
            title: {
              display: true,
              text: 'Humidity / soil moisture'
            },
            grid: {
              drawOnChartArea: false
            }
          }
        },
        plugins: {
          tooltip: {
            callbacks: {
              label: function (tooltipItem) {
                return `${tooltipItem.dataset.label}: ${tooltipItem.formattedValue}`;
              }
            }
          },
          legend: {
            position: isMobile ? 'bottom' : 'top',
            labels: {
              boxWidth: isMobile ? 10 : 14,
              usePointStyle: true
            }
          }
        }
      }
    });
  }

  if (data1.length && params1.length) {
    const ctx1 = document.getElementById('chart1').getContext('2d');
    renderChart(ctx1, data1, params1);
  }

  if (data2.length && params2.length) {
    const ctx2 = document.getElementById('chart2').getContext('2d');
    renderChart(ctx2, data2, params2);
  }
})
</script>

</body>
</html>

