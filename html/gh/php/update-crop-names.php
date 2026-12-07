<?php
// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../php/system/admin-guard.php';
require_homeserver_admin();
require_once 'db.php'; // Ensure db.php contains the correct $conn connection setup

// Get the raw POST data
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['field'], $data['value'])) {
    http_response_code(400);
    echo "Invalid input data.";
    exit;
}

$field = $data['field'];
$value = $data['value'];

// Validate allowed fields to prevent SQL injection via field name
$allowedFields = ['name1', 'name2'];
if (!in_array($field, $allowedFields)) {
    http_response_code(400);
    echo "Invalid field.";
    exit;
}

// Prepare and execute the update query using mysqli
$sql = "UPDATE current_status SET $field = ?"; // Using placeholder for value binding
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo "Failed to prepare the query.";
    exit;
}

// Bind the value parameter
$stmt->bind_param('s', $value); // 's' denotes a string parameter

// Execute the query and check for errors
if ($stmt->execute()) {
    echo "Crop name updated successfully.";
} else {
    http_response_code(500);
    echo "Failed to update crop name.";
}

// Close the statement
$stmt->close();
?>
