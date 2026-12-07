<?php
require_once 'db.php';

function greenhouse_alarm_metric_label(string $metric): string {
  return match ($metric) {
    'temperature' => 'temperature',
    'humidity' => 'humidity',
    'soil' => 'soil moisture',
    default => $metric,
  };
}

function greenhouse_crop_label(mysqli $conn, int $crop): string {
  $field = $crop === 1 ? 'name1' : 'name2';
  $result = $conn->query("SELECT {$field} AS crop_name FROM current_status LIMIT 1");
  if ($result && ($row = $result->fetch_assoc())) {
    $label = trim((string) ($row['crop_name'] ?? ''));
    if ($label !== '') {
      return $label;
    }
  }

  return "Crop {$crop}";
}

function greenhouse_alarm_home_connection(): ?mysqli {
  $host = getenv('AP_DB_HOST') ?: 'mariadb';
  $port = (int) (getenv('AP_DB_PORT') ?: 3306);
  $user = getenv('AP_DB_USER') ?: 'esp32airco';
  $password = getenv('AP_DB_PASSWORD') ?: 'changeme';
  $dbname = getenv('AP_DB_NAME') ?: 'home';
  $conn = @new mysqli($host, $user, $password, $dbname, $port);
  return $conn->connect_error ? null : $conn;
}

function greenhouse_alarm_value_map(
  ?float $dht1Temp,
  ?float $dht1Humidity,
  ?float $analog1,
  ?float $dht2Temp,
  ?float $dht2Humidity,
  ?float $analog2
): array {
  return [
    1 => [
      'temperature' => $dht1Temp,
      'humidity' => $dht1Humidity,
      'soil' => $analog1,
    ],
    2 => [
      'temperature' => $dht2Temp,
      'humidity' => $dht2Humidity,
      'soil' => $analog2,
    ],
  ];
}

function evaluate_greenhouse_alarms(
  mysqli $conn,
  ?float $dht1Temp,
  ?float $dht1Humidity,
  ?float $analog1,
  ?float $dht2Temp,
  ?float $dht2Humidity,
  ?float $analog2
): void {
  $thresholdResult = $conn->query(
    'SELECT t.crop, t.metric, t.bound, t.threshold_value, t.enabled, s.active
     FROM alarm_thresholds t
     INNER JOIN alarm_state s
       ON s.crop = t.crop AND s.metric = t.metric AND s.bound = t.bound'
  );
  if (!$thresholdResult) {
    return;
  }

  $homeConn = greenhouse_alarm_home_connection();
  $values = greenhouse_alarm_value_map(
    $dht1Temp,
    $dht1Humidity,
    $analog1,
    $dht2Temp,
    $dht2Humidity,
    $analog2
  );

  while ($row = $thresholdResult->fetch_assoc()) {
    $crop = (int) $row['crop'];
    $metric = $row['metric'];
    $bound = $row['bound'];
    $enabled = (int) $row['enabled'] === 1;
    $threshold = $row['threshold_value'] !== null ? (float) $row['threshold_value'] : null;
    $currentlyActive = (int) $row['active'] === 1;
    $value = $values[$crop][$metric] ?? null;

    if ($value === null || !$enabled || $threshold === null) {
      if ($currentlyActive) {
        greenhouse_set_alarm_state($conn, $crop, $metric, $bound, false, $value);
        greenhouse_clear_home_alarm($homeConn, greenhouse_alarm_key($crop, $metric, $bound));
      }
      continue;
    }

    $breached = $bound === 'low' ? $value < $threshold : $value > $threshold;
    if ($breached === $currentlyActive) {
      greenhouse_set_alarm_state($conn, $crop, $metric, $bound, $currentlyActive, $value, false);
      continue;
    }

    greenhouse_set_alarm_state($conn, $crop, $metric, $bound, $breached, $value, $breached);
    $alarmKey = greenhouse_alarm_key($crop, $metric, $bound);

    if ($breached) {
      greenhouse_create_home_alarm(
        $conn,
        $homeConn,
        $alarmKey,
        $crop,
        $metric,
        $bound,
        $value,
        $threshold
      );
    } else {
      greenhouse_clear_home_alarm($homeConn, $alarmKey);
    }
  }

  if ($homeConn) {
    $homeConn->close();
  }
}

function greenhouse_alarm_key(int $crop, string $metric, string $bound): string {
  return "crop{$crop}-{$metric}-{$bound}";
}

function greenhouse_set_alarm_state(
  mysqli $conn,
  int $crop,
  string $metric,
  string $bound,
  bool $active,
  ?float $lastValue,
  bool $markTriggered = false
): void {
  $stmt = $conn->prepare(
    'UPDATE alarm_state
     SET active = ?, last_value = ?, last_triggered_at = IF(?, NOW(), last_triggered_at)
     WHERE crop = ? AND metric = ? AND bound = ?'
  );
  if (!$stmt) {
    return;
  }
  $activeInt = $active ? 1 : 0;
  $triggeredInt = $markTriggered ? 1 : 0;
  $stmt->bind_param('idiiss', $activeInt, $lastValue, $triggeredInt, $crop, $metric, $bound);
  $stmt->execute();
  $stmt->close();
}

function greenhouse_create_home_alarm(
  mysqli $greenhouseConn,
  ?mysqli $homeConn,
  string $alarmKey,
  int $crop,
  string $metric,
  string $bound,
  float $value,
  float $threshold
): void {
  if (!$homeConn) {
    return;
  }

  $cropLabel = greenhouse_crop_label($greenhouseConn, $crop);
  $message = sprintf(
    '%s %s is %s threshold (%.2f vs %.2f)',
    $cropLabel,
    greenhouse_alarm_metric_label($metric),
    $bound === 'low' ? 'below' : 'above',
    $value,
    $threshold
  );
  $payload = json_encode([
    'alarmKey' => $alarmKey,
    'crop' => $crop,
    'metric' => $metric,
    'bound' => $bound,
    'value' => $value,
    'threshold' => $threshold,
    'message' => $message,
  ]);

  $stmt = $homeConn->prepare(
    "INSERT INTO event_log (event_type, device, message, payload_json, active)
     VALUES ('ALARM', 'greenhouse-controller', ?, ?, 1)"
  );
  if ($stmt) {
    $stmt->bind_param('ss', $message, $payload);
    $stmt->execute();
    $eventLogId = $homeConn->insert_id;
    $stmt->close();
    greenhouse_queue_alarm_notifications($homeConn, $eventLogId, $message);
  }
}

function greenhouse_queue_alarm_notifications(mysqli $homeConn, int $eventLogId, string $message): void {
  $settings = [];
  $result = $homeConn->query(
    "SELECT setting_key, setting_value
     FROM system_settings
     WHERE setting_key IN (
       'telegram_enabled', 'telegram_chat_id',
       'email_enabled', 'email_to'
     )"
  );
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $settings[$row['setting_key']] = $row['setting_value'];
    }
  }

  $channels = [];
  if (($settings['telegram_enabled'] ?? '0') === '1' && ($settings['telegram_chat_id'] ?? '') !== '') {
    $channels[] = ['TELEGRAM', $settings['telegram_chat_id'], null];
  }
  if (($settings['email_enabled'] ?? '0') === '1' && ($settings['email_to'] ?? '') !== '') {
    $channels[] = ['EMAIL', $settings['email_to'], 'HomeServer greenhouse alarm'];
  }

  if (!$channels) {
    return;
  }

  $stmt = $homeConn->prepare(
    "INSERT IGNORE INTO notification_outbox (event_log_id, channel, recipient, subject, message)
     VALUES (?, ?, ?, ?, ?)"
  );
  if (!$stmt) {
    return;
  }

  foreach ($channels as [$channel, $recipient, $subject]) {
    $stmt->bind_param('issss', $eventLogId, $channel, $recipient, $subject, $message);
    $stmt->execute();
  }
  $stmt->close();
}

function greenhouse_clear_home_alarm(?mysqli $homeConn, string $alarmKey): void {
  if (!$homeConn) {
    return;
  }

  $stmt = $homeConn->prepare(
    "UPDATE event_log
     SET active = 0
     WHERE event_type = 'ALARM'
       AND active = 1
       AND device = 'greenhouse-controller'
       AND JSON_UNQUOTE(JSON_EXTRACT(payload_json, '$.alarmKey')) = ?"
  );
  if ($stmt) {
    $stmt->bind_param('s', $alarmKey);
    $stmt->execute();
    $stmt->close();
  }
}
?>
