<?php
function upsert_greenhouse_controller_device(?string $ipAddress): void {
  $homeHost = getenv('AP_DB_HOST') ?: 'mariadb';
  $homePort = (int) (getenv('AP_DB_PORT') ?: 3306);
  $homeUser = getenv('AP_DB_USER') ?: 'esp32airco';
  $homePassword = getenv('AP_DB_PASSWORD') ?: 'changeme';
  $homeDb = getenv('AP_DB_NAME') ?: 'home';

  $homeConn = @new mysqli($homeHost, $homeUser, $homePassword, $homeDb, $homePort);
  if ($homeConn->connect_error) {
    return;
  }

  $stmt = $homeConn->prepare(
    "INSERT INTO remote_devices (device_id, device_name, state, type, ip_address, last_seen)
     VALUES ('greenhouse-controller', 'Greenhouse controller', 'ONLINE', 'Controller', ?, NOW())
     ON DUPLICATE KEY UPDATE
       device_name = COALESCE(NULLIF(device_name, ''), VALUES(device_name)),
       state = 'ONLINE',
       type = 'Controller',
       ip_address = VALUES(ip_address),
       last_seen = NOW()"
  );

  if ($stmt) {
    $stmt->bind_param('s', $ipAddress);
    $stmt->execute();
    $stmt->close();
  }

  $homeConn->close();
}
?>
