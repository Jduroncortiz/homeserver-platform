<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';
require_once 'device-registry.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method not allowed']);
  exit;
}

$expectedToken = getenv('GH_INGEST_TOKEN') ?: '';
if ($expectedToken !== '') {
  $providedToken = $_SERVER['HTTP_X_GREENHOUSE_TOKEN'] ?? '';
  if (!hash_equals($expectedToken, $providedToken)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
  }
}

$input = json_decode(file_get_contents('php://input'), true);
$firmwareVersion = is_array($input) ? trim((string) ($input['firmwareVersion'] ?? '')) : '';
$controllerLocalTime = is_array($input) ? trim((string) ($input['localTime'] ?? '')) : '';
$controllerUtcTime = is_array($input) ? trim((string) ($input['utcTime'] ?? '')) : '';
$controllerUtcOffsetMinutes = is_array($input) && isset($input['utcOffsetMinutes'])
  ? (int) $input['utcOffsetMinutes']
  : null;
$controllerTimeSynchronized = is_array($input) && !empty($input['timeSynchronized']) ? 1 : 0;
$uptimeSeconds = is_array($input) && isset($input['uptimeSeconds']) ? max(0, (int) $input['uptimeSeconds']) : null;
$freeHeapBytes = is_array($input) && isset($input['freeHeapBytes']) ? max(0, (int) $input['freeHeapBytes']) : null;
$wifiRssiDbm = is_array($input) && isset($input['wifiRssiDbm']) ? (int) $input['wifiRssiDbm'] : null;
$controllerLocalIp = is_array($input) ? trim((string) ($input['localIp'] ?? '')) : '';
$consecutiveHttpFailures = is_array($input) && isset($input['consecutiveHttpFailures'])
  ? max(0, min(255, (int) $input['consecutiveHttpFailures']))
  : null;
$consecutiveWebSocketFailures = is_array($input) && isset($input['consecutiveWebSocketFailures'])
  ? max(0, min(255, (int) $input['consecutiveWebSocketFailures']))
  : null;
$resetReason = is_array($input) ? trim((string) ($input['resetReason'] ?? '')) : '';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$serverUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$serverLocal = $serverUtc->setTimezone(new DateTimeZone('Europe/Brussels'));
$serverUtcOffsetMinutes = (int) ($serverLocal->getOffset() / 60);
upsert_greenhouse_controller_device($ipAddress);

$stmt = $conn->prepare(
  'INSERT INTO controller_status (
      id, last_seen, firmware_version, ip_address,
      controller_local_time, controller_utc_time,
      controller_utc_offset_minutes, controller_time_synchronized,
      uptime_seconds, free_heap_bytes, wifi_rssi_dbm, local_ip,
      consecutive_http_failures, consecutive_websocket_failures, reset_reason
    )
   VALUES (
      1, NOW(), NULLIF(?, \'\'), ?,
      NULLIF(?, \'\'), NULLIF(?, \'\'), ?, ?,
      ?, ?, ?, NULLIF(?, \'\'), ?, ?, NULLIF(?, \'\')
    )
   ON DUPLICATE KEY UPDATE
     last_seen = NOW(),
     firmware_version = NULLIF(VALUES(firmware_version), \'\'),
     ip_address = VALUES(ip_address),
     controller_local_time = VALUES(controller_local_time),
     controller_utc_time = VALUES(controller_utc_time),
     controller_utc_offset_minutes = VALUES(controller_utc_offset_minutes),
     controller_time_synchronized = VALUES(controller_time_synchronized),
     uptime_seconds = VALUES(uptime_seconds),
     free_heap_bytes = VALUES(free_heap_bytes),
     wifi_rssi_dbm = VALUES(wifi_rssi_dbm),
     local_ip = VALUES(local_ip),
     consecutive_http_failures = VALUES(consecutive_http_failures),
     consecutive_websocket_failures = VALUES(consecutive_websocket_failures),
     reset_reason = VALUES(reset_reason)'
);

if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

$stmt->bind_param(
  'ssssiiiiisiis',
  $firmwareVersion,
  $ipAddress,
  $controllerLocalTime,
  $controllerUtcTime,
  $controllerUtcOffsetMinutes,
  $controllerTimeSynchronized,
  $uptimeSeconds,
  $freeHeapBytes,
  $wifiRssiDbm,
  $controllerLocalIp,
  $consecutiveHttpFailures,
  $consecutiveWebSocketFailures,
  $resetReason
);
if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Heartbeat update failed']);
  exit;
}

echo json_encode([
  'success' => true,
  'serverTimeZone' => 'Europe/Brussels',
  'serverLocalTime' => $serverLocal->format('Y-m-d H:i:s'),
  'serverUtcTime' => $serverUtc->format('Y-m-d H:i:s'),
  'serverUtcOffsetMinutes' => $serverUtcOffsetMinutes,
]);
