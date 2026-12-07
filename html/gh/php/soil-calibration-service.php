<?php
require_once 'db.php';

function soil_calibration_rows(mysqli $conn): array {
  $result = $conn->query(
    'SELECT crop, raw_min, raw_max, value_min, value_max, unit_label
     FROM soil_calibration
     ORDER BY crop ASC'
  );

  $rows = [];
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $rows[(int) $row['crop']] = [
        'crop' => (int) $row['crop'],
        'rawMin' => (float) $row['raw_min'],
        'rawMax' => (float) $row['raw_max'],
        'valueMin' => (float) $row['value_min'],
        'valueMax' => (float) $row['value_max'],
        'unit' => $row['unit_label'] ?: 'soil',
      ];
    }
  }

  return $rows;
}

function soil_linearized_value(?float $rawValue, array $calibration): ?float {
  if ($rawValue === null) {
    return null;
  }

  $rawMin = (float) $calibration['rawMin'];
  $rawMax = (float) $calibration['rawMax'];
  $valueMin = (float) $calibration['valueMin'];
  $valueMax = (float) $calibration['valueMax'];

  if ($rawMax == $rawMin) {
    return null;
  }

  return round(
    $valueMin + (($rawValue - $rawMin) * ($valueMax - $valueMin) / ($rawMax - $rawMin)),
    2
  );
}

function recalculate_soil_history(mysqli $conn, int $crop, array $calibration): bool {
  $rawColumn = $crop === 1 ? 'analog1_raw' : 'analog2_raw';
  $scaledColumn = $crop === 1 ? 'analog1' : 'analog2';
  $rawMin = (float) $calibration['rawMin'];
  $rawMax = (float) $calibration['rawMax'];
  $valueMin = (float) $calibration['valueMin'];
  $valueMax = (float) $calibration['valueMax'];

  if ($rawMax == $rawMin) {
    return false;
  }

  $stmt = $conn->prepare(
    "UPDATE sensor_readings
     SET $scaledColumn = ROUND(
       ? + (($rawColumn - ?) * (? - ?) / (? - ?)),
       2
     )
     WHERE $rawColumn IS NOT NULL"
  );
  if (!$stmt) {
    return false;
  }

  $stmt->bind_param('dddddd', $valueMin, $rawMin, $valueMax, $valueMin, $rawMax, $rawMin);
  $ok = $stmt->execute();
  $stmt->close();
  return $ok;
}
?>
