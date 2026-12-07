<?php
include('db.php');

// Fetch latest entry for each LED separately and combine with UNION
$sql = "
(
  SELECT led, state, value 
  FROM led_states 
  WHERE led = 1 
  ORDER BY timestamp DESC 
  LIMIT 1
)
UNION
(
  SELECT led, state, value 
  FROM led_states 
  WHERE led = 2 
  ORDER BY timestamp DESC 
  LIMIT 1
)
";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $ledStates = [];
    while ($row = $result->fetch_assoc()) {
        $ledStates[$row['led']] = [
            'state' => $row['state'],
            'value' => $row['value']
        ];
    }
    echo json_encode($ledStates);
} else {
    echo json_encode(['error' => 'No LED state data found']);
}

$conn->close();
?>
