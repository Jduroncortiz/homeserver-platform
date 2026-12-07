<?php
require_once 'data-queries.php';

// Check if the correct parameters are provided
if (isset($_GET['sensorSet']) && isset($_GET['params'])) {
    $sensorSet = $_GET['sensorSet'];
    $params = json_decode($_GET['params'], true);
    
    // Default to 20 readings if not specified
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

    // Fetch data based on the sensor set and parameters
    if ($sensorSet == 1) {
        // Fetch latest data for Sensor Set 1
        $data = getLatestSensorData($limit); // You could replace this with a more specific query if needed
    } elseif ($sensorSet == 2) {
        // Fetch latest data for Sensor Set 2
        $data = getLatestSensorData($limit); // Same function or you can use another based on your needs
    }

    // Fetch the data for the selected parameters
    if ($params) {
        // Filter the data based on selected parameters
        $filteredData = array_map(function ($row) use ($params) {
            $filteredRow = ['timestamp' => $row['timestamp']];
            foreach ($params as $param) {
                if (isset($row[$param])) {
                    $filteredRow[$param] = $row[$param];
                }
            }
            return $filteredRow;
        }, $data);
    } else {
        $filteredData = $data; // No parameters selected, return all data
    }

    // Return the filtered data as JSON
    echo json_encode([
        'data' => $filteredData,
        'params' => $params
    ]);
}
?>
