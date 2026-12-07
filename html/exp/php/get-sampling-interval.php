<?php
require 'db.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
  $stmt = $conn->query("SELECT sample_rate FROM current_status ORDER BY id DESC LIMIT 1");
  $result = $stmt->fetch_assoc();

  if ($result) {
    echo json_encode(['success' => true, 'interval' => $result['sample_rate']]);
  } else {
    echo json_encode(['success' => false, 'error' => 'No value found']);
  }
} catch (PDOException $e) {
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
