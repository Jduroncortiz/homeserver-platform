<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'success' => true,
    'settings' => public_system_settings(get_system_settings($conn)),
    'rooms' => get_rooms($conn),
    'roomDevices' => get_room_devices($conn),
    'wolDevices' => get_wol_devices($conn),
]);
?>
