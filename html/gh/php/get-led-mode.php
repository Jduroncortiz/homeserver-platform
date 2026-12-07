<?php
require 'db.php';

$sql = "SELECT led1_mode, led2_mode FROM current_status ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    echo json_encode([
        'led1_mode' => $row['led1_mode'],
        'led2_mode' => $row['led2_mode']
    ]);
} else {
    echo json_encode([
        'led1_mode' => 'manual',
        'led2_mode' => 'manual'
    ]);
}
$conn->close();
?>
