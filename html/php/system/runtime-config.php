<?php
require_once 'service.php';
require_once __DIR__ . '/../printer/service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo json_encode([
    'success' => true,
    'settings' => public_system_settings(get_system_settings($conn)),
    'areas' => get_areas($conn),
    'rooms' => get_rooms($conn),
    'roomDevices' => get_room_devices($conn),
    'wolDevices' => get_wol_devices($conn),
    'printer' => get_printer_settings($conn),
]);
?>
