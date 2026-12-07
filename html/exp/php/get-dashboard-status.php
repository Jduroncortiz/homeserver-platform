<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
require 'db.php';  // your database connection config

$response = [
  'led1Mode' => '-',
  'led2Mode' => '-',
  'logMode' => '-',
  'sampleRate' => '-',
  'led1State' => '-',
  'led1Brightness' => '-',
  'led2State' => '-',
  'led2Brightness' => '-',
  'temp1' => '-',
  'hum1' => '-',
  'analog1' => '-',
  'temp2' => '-',
  'hum2' => '-',
  'analog2' => '-'
];

//$conn = getDatabaseConnection();  // your PDO connection function

// Fetch current_status (latest row)
$statusStmt = $conn->query("SELECT * FROM current_status ORDER BY id DESC LIMIT 1");
if ($statusRow = $statusStmt->fetch_assoc()) {
  $response['led1Mode'] = $statusRow['led1_mode'];
  $response['led2Mode'] = $statusRow['led2_mode'];
  $response['logMode'] = $statusRow['log_mode'];
  $response['sampleRate'] = $statusRow['sample_rate'];
}

// Fetch latest led_states for LED 1
$led1Stmt = $conn->query("SELECT * FROM led_states WHERE led=1 ORDER BY id DESC LIMIT 1");
if ($led1Row = $led1Stmt->fetch_assoc()) {
  $response['led1State'] = $led1Row['state'];
  $response['led1Brightness'] = $led1Row['value'];
}

// Fetch latest led_states for LED 2
$led2Stmt = $conn->query("SELECT * FROM led_states WHERE led=2 ORDER BY id DESC LIMIT 1");
if ($led2Row = $led2Stmt->fetch_assoc()) {
  $response['led2State'] = $led2Row['state'];
  $response['led2Brightness'] = $led2Row['value'];
}

// Fetch latest sensor values (assuming a sensor_data table)
$sensorStmt = $conn->query("SELECT * FROM sensor_readings ORDER BY id DESC LIMIT 1");
if ($sensorRow = $sensorStmt->fetch_assoc()) {
  $response['temp1'] = $sensorRow['dht1_temp'];
  $response['hum1'] = $sensorRow['dht1_humidity'];
  $response['analog1'] = $sensorRow['analog1'];
  $response['temp2'] = $sensorRow['dht2_temp'];
  $response['hum2'] = $sensorRow['dht2_humidity'];
  $response['analog2'] = $sensorRow['analog2'];
}

echo json_encode($response);
?>
