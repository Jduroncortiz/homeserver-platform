<?php
require 'db.php';

// Read the raw POST data
$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['value'])) {
    $newInterval = intval($data['value']);

    // Update the sampling interval in the database
    $stmt = $conn->prepare("UPDATE current_status SET sample_rate = ? ");
    $stmt->bind_param("i", $newInterval);

    if ($stmt->execute()) {
        echo "Sampling interval updated to $newInterval ms.";
    } else {
        http_response_code(500);
        echo "Failed to update sampling interval.";
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo "Invalid request.";
}

$conn->close();
?>
