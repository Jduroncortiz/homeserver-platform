<?php
header('Content-Type: application/json; charset=utf-8');
require 'soil-calibration-service.php';

$rows = soil_calibration_rows($conn);
echo json_encode([
  'success' => true,
  'calibrations' => [
    '1' => $rows[1] ?? null,
    '2' => $rows[2] ?? null,
  ],
]);
?>
