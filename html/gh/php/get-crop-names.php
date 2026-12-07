<?php
// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'db.php'; // Make sure the DB connection is included

// Query to fetch current crop names
$sql = "SELECT name1, name2 FROM current_status LIMIT 1"; // Adjust the query as necessary for your schema
$result = $conn->query($sql);

// Check for errors in the query
if ($result === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch crop names.']);
    exit;
}

$row = $result->fetch_assoc();

if ($row) {
    // Return the crop names as a JSON response
    echo json_encode([
        'name1' => $row['name1'],
        'name2' => $row['name2']
    ]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'No crop names found.']);
}

// Close the database connection
$conn->close();
?>
