<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../db.php'; // or modify based on your setup

header('Content-Type: application/json');

try {
  $stmt = $conn->query("SELECT * FROM airco_status");
  $status = $stmt ? $stmt->fetch_assoc() : null;
  echo json_encode($status ?: []);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "Failed to fetch status", "details" => $e->getMessage()]);
}
?>
