<?php
header('Content-Type: application/json');

// Include DB connection
require_once 'db.php';

// Validate POST inputs
if (!isset($_POST['led'], $_POST['state'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required parameters']);
    exit;
}

$led = intval($_POST['led']);
$state = $_POST['state'];
$value = isset($_POST['value']) ? intval($_POST['value']) : null;

// Prepare query
$stmt = $conn->prepare("INSERT INTO led_states (led, state, value, timestamp) VALUES (?, ?, ?, NOW())");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to prepare statement']);
    exit;
}

$stmt->bind_param("isi", $led, $state, $value);

// Execute query
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to execute statement']);
}

$stmt->close();
$conn->close();
?>

