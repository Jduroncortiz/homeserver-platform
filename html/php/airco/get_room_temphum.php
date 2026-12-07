<?php
require_once '../db.php'; // adjust if needed

header('Content-Type: application/json');

try {
    $query = "SELECT tempRoom, humRoom
                FROM airco_temphum
                WHERE tempRoom IS NOT NULL AND humRoom IS NOT NULL
                ORDER BY id DESC
                LIMIT 1
            ";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    echo json_encode($row ?: []);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to retrieve data']);
}
?>
