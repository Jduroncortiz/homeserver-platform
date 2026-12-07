
<?php
require 'db.php';

$led = $_POST['led'];
$mode = $_POST['mode'];

if ($led != 1 && $led != 2) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid LED']);
  exit;
}

$column = ($led == 1) ? 'led1_mode' : 'led2_mode';

// Update mode for the LED in the row with id=1
$sql = "UPDATE current_status SET $column = ? WHERE id = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $mode);

if ($stmt->execute()) {
  echo json_encode(['status' => 'success']);
} else {
  http_response_code(500);
  echo json_encode(['error' => 'Failed to update mode']);
}
$stmt->close();
$conn->close();
?>
