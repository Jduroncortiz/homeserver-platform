<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../activity/service.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/tado-common.php';

const DASHBOARD_CACHE_SCHEMA_VERSION = 2;

$response = [
  'tempInt' => null,
  'humInt' => null,
  'tempExt' => null,
  'intExt' => null,
  'solarIntensity' => null,
  'weather' => null,
  'source' => 'tado',
];

$forceRefresh = ($_GET['refresh'] ?? '') === '1';
if ($forceRefresh) {
  $response['forcedRefresh'] = true;
}

function dashboard_cache_path() {
  return getenv('DASHBOARD_DATA_CACHE') ?: sys_get_temp_dir() . '/homeserver-dashboard-data.json';
}

function dashboard_error_cache_path() {
  return getenv('DASHBOARD_DATA_ERROR_CACHE') ?: sys_get_temp_dir() . '/homeserver-dashboard-data-error.json';
}

function dashboard_cache_ttl() {
  $ttl = (int) (getenv('DASHBOARD_DATA_CACHE_TTL') ?: 30);
  return max(5, $ttl);
}

function dashboard_error_cache_ttl() {
  $ttl = (int) (getenv('DASHBOARD_DATA_ERROR_CACHE_TTL') ?: 60);
  return max(10, $ttl);
}

function read_dashboard_cache_file($path, $ttlSeconds, $allow_stale = false, $require_tado_source = false) {
  if (!is_readable($path)) {
    return null;
  }

  $raw = @file_get_contents($path);
  $cached = json_decode((string) $raw, true);
  if (!is_array($cached) || !isset($cached['payload']) || !is_array($cached['payload'])) {
    return null;
  }

  if ((int) ($cached['schemaVersion'] ?? 0) !== DASHBOARD_CACHE_SCHEMA_VERSION) {
    return null;
  }

  $createdAt = (int) ($cached['createdAt'] ?? 0);
  $age = time() - $createdAt;
  $ttl = (int) ($cached['ttlSeconds'] ?? $ttlSeconds);
  if (!$allow_stale && $age > max(5, $ttl)) {
    return null;
  }

  $payload = $cached['payload'];
  if ($require_tado_source && ($payload['source'] ?? null) !== 'tado') {
    return null;
  }
  if ($require_tado_source && !dashboard_payload_has_climate($payload)) {
    return null;
  }

  $payload['cacheAgeSeconds'] = max(0, $age);
  $payload['cacheHit'] = true;
  $payload['cacheCreatedAt'] = $createdAt > 0 ? gmdate('c', $createdAt) : null;
  $payload['cacheTtlSeconds'] = max(5, $ttl);
  return $payload;
}

function read_dashboard_cache($allow_stale = false) {
  return read_dashboard_cache_file(
    dashboard_cache_path(),
    dashboard_cache_ttl(),
    $allow_stale,
    true
  );
}

function read_dashboard_error_cache() {
  return read_dashboard_cache_file(
    dashboard_error_cache_path(),
    dashboard_error_cache_ttl(),
    false,
    false
  );
}

function write_dashboard_cache_file($path, $payload, $ttlSeconds) {
  $dir = dirname($path);
  if (!is_dir($dir) || !is_writable($dir)) {
    return;
  }

  $cache = [
    'schemaVersion' => DASHBOARD_CACHE_SCHEMA_VERSION,
    'createdAt' => time(),
    'ttlSeconds' => $ttlSeconds,
    'payload' => $payload,
  ];
  @file_put_contents($path, json_encode($cache), LOCK_EX);
}

function write_dashboard_cache($payload) {
  write_dashboard_cache_file(dashboard_cache_path(), $payload, dashboard_cache_ttl());
}

function write_dashboard_error_cache($payload) {
  write_dashboard_cache_file(dashboard_error_cache_path(), $payload, dashboard_error_cache_ttl());
}

function as_float_or_null($value) {
  return is_numeric($value) ? (float) $value : null;
}

function dashboard_payload_has_climate(array $payload): bool {
  foreach (['tempInt', 'humInt', 'tempExt', 'weather'] as $key) {
    if (($payload[$key] ?? null) !== null && ($payload[$key] ?? '') !== '') {
      return true;
    }
  }
  return false;
}

function as_utc_datetime_or_null($value) {
  if (!$value) {
    return null;
  }
  try {
    return (new DateTimeImmutable((string) $value))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
  } catch (Exception $error) {
    return null;
  }
}

function climate_history_interval_seconds() {
  $seconds = (int) (getenv('CLIMATE_HISTORY_INTERVAL_SECONDS') ?: 900);
  return max(60, $seconds);
}

function climate_history_has_column(mysqli $conn, string $column): bool {
  static $cache = [];
  if (array_key_exists($column, $cache)) {
    return $cache[$column];
  }

  $stmt = $conn->prepare(
    "SELECT 1
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'airco_temphum'
       AND COLUMN_NAME = ?
     LIMIT 1"
  );
  if (!$stmt) {
    $cache[$column] = false;
    return false;
  }
  $stmt->bind_param('s', $column);
  $ok = $stmt->execute();
  $result = $ok ? $stmt->get_result() : null;
  $cache[$column] = $result && $result->num_rows > 0;
  $stmt->close();
  return $cache[$column];
}

function log_climate_history_if_fresh_tado(array &$payload): void {
  global $conn;

  if (!($conn instanceof mysqli)) {
    return;
  }

  if (($payload['source'] ?? null) !== 'tado' || !empty($payload['tadoError']) || !empty($payload['staleWeatherFallback'])) {
    return;
  }

  $tempInt = as_float_or_null($payload['tempInt'] ?? null);
  $humInt = as_float_or_null($payload['humInt'] ?? null);
  if ($tempInt === null || $humInt === null) {
    return;
  }

  $interval = climate_history_interval_seconds();
  $latestStmt = $conn->prepare(
    "SELECT time_stamp FROM airco_temphum
     WHERE tempLiving IS NOT NULL AND humLiving IS NOT NULL
     ORDER BY time_stamp DESC
     LIMIT 1"
  );
  if ($latestStmt && $latestStmt->execute()) {
    $result = $latestStmt->get_result();
    $latest = $result ? $result->fetch_assoc() : null;
    if (!empty($latest['time_stamp'])) {
      $latestUtc = new DateTimeImmutable($latest['time_stamp'], new DateTimeZone('UTC'));
      $ageSeconds = time() - $latestUtc->getTimestamp();
      if ($ageSeconds >= 0 && $ageSeconds < $interval) {
        $payload['climateHistory'] = 'recent';
        $latestStmt->close();
        return;
      }
    }
  }
  if ($latestStmt) {
    $latestStmt->close();
  }

  $hasOutside = climate_history_has_column($conn, 'tempOutside');
  $hasWeather = climate_history_has_column($conn, 'weather');
  $hasSolar = climate_history_has_column($conn, 'solarIntensity');
  $hasInsideTimestamp = climate_history_has_column($conn, 'tadoInsideTimestamp');
  $hasWeatherTimestamp = climate_history_has_column($conn, 'tadoWeatherTimestamp');
  $tempOutside = as_float_or_null($payload['tempExt'] ?? null);
  $solarIntensity = as_float_or_null($payload['solarIntensity'] ?? ($payload['intExt'] ?? null));
  $weather = isset($payload['weather']) ? substr((string) $payload['weather'], 0, 64) : null;
  $insideTimestamp = as_utc_datetime_or_null($payload['tempIntTimestamp'] ?? ($payload['humIntTimestamp'] ?? null));
  $weatherTimestamp = as_utc_datetime_or_null($payload['tempExtTimestamp'] ?? ($payload['weatherTimestamp'] ?? ($payload['intExtTimestamp'] ?? null)));

  if ($hasOutside && $hasWeather && $hasSolar && $hasInsideTimestamp && $hasWeatherTimestamp) {
    $stmt = $conn->prepare(
      "INSERT INTO airco_temphum (time_stamp, tempLiving, humLiving, tempOutside, weather, solarIntensity, tadoInsideTimestamp, tadoWeatherTimestamp)
       VALUES (UTC_TIMESTAMP(), ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
      $stmt->bind_param('dddsdss', $tempInt, $humInt, $tempOutside, $weather, $solarIntensity, $insideTimestamp, $weatherTimestamp);
    }
  } else if ($hasOutside && $hasWeather) {
    $stmt = $conn->prepare(
      "INSERT INTO airco_temphum (time_stamp, tempLiving, humLiving, tempOutside, weather)
       VALUES (UTC_TIMESTAMP(), ?, ?, ?, ?)"
    );
    if ($stmt) {
      $stmt->bind_param('ddds', $tempInt, $humInt, $tempOutside, $weather);
    }
  } else {
    $stmt = $conn->prepare(
      "INSERT INTO airco_temphum (time_stamp, tempLiving, humLiving)
       VALUES (UTC_TIMESTAMP(), ?, ?)"
    );
    if ($stmt) {
      $stmt->bind_param('dd', $tempInt, $humInt);
    }
  }

  if (!$stmt) {
    $payload['climateHistory'] = 'prepare_failed';
    return;
  }

  if ($stmt->execute()) {
    $payload['climateHistory'] = 'logged';
  } else {
    $payload['climateHistory'] = 'write_failed';
    error_log('[Climate History] Failed to write Tado history: ' . $stmt->error);
  }
  $stmt->close();
}

function emit_dashboard_response(array $payload): void {
  log_climate_history_if_fresh_tado($payload);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}

function load_tado_data() {
  $timeout = max(1, (int) (getenv('TADO_TIMEOUT_SECONDS') ?: 10));
  $script = getenv('TADO_DASHBOARD_SCRIPT') ?: 'diagnose.py';
  $result = tado_run_script($script, [], $timeout);

  if (($result['ok'] ?? false) && isset($result['dashboardData']) && is_array($result['dashboardData'])) {
    $data = $result['dashboardData'];
    $data['diagnosticSource'] = $script;
    $data['tadoApiCheckedAt'] = $result['checkedAt'] ?? null;
    $data['resolvedHomeId'] = $result['resolvedHomeId'] ?? null;
    $data['resolvedZoneId'] = $result['resolvedZoneId'] ?? null;
    $data['resolvedZoneName'] = $result['resolvedZoneName'] ?? null;
    return $data;
  }

  // Backwards-compatible fallback for the old lightweight helper shape.
  if (($result['ok'] ?? false) && array_key_exists('tempInt', $result)) {
    $result['diagnosticSource'] = $script;
    return $result;
  }

  return [
    'error' => $result['error'] ?? 'Tado diagnostic did not return dashboard data',
    'exitCode' => $result['exitCode'] ?? null,
    'diagnosticSource' => $script,
    'diagnosticDetails' => $result,
  ];
}

function merge_tado_data(&$response, $tadoData) {
  if (!empty($tadoData['error'])) {
    $response['tadoError'] = $tadoData['error'];
    if (isset($tadoData['exitCode'])) {
      $response['tadoExitCode'] = $tadoData['exitCode'];
    }
    error_log('[Tado Dashboard] ' . $tadoData['error']);
    return;
  }

  foreach (['tempInt', 'humInt', 'tempExt', 'intExt', 'solarIntensity'] as $key) {
    if (array_key_exists($key, $tadoData) && $tadoData[$key] !== null) {
      $response[$key] = as_float_or_null($tadoData[$key]);
    }
  }

  if ($response['solarIntensity'] === null && $response['intExt'] !== null) {
    $response['solarIntensity'] = $response['intExt'];
  }

  if (!empty($tadoData['weather'])) {
    $response['weather'] = $tadoData['weather'];
  }

  foreach (['tempIntTimestamp', 'humIntTimestamp', 'tempExtTimestamp', 'intExtTimestamp', 'weatherTimestamp'] as $key) {
    if (!empty($tadoData[$key])) {
      $response[$key] = $tadoData[$key];
    }
  }

  foreach (['diagnosticSource', 'tadoApiCheckedAt', 'resolvedHomeId', 'resolvedZoneId', 'resolvedZoneName'] as $key) {
    if (array_key_exists($key, $tadoData)) {
      $response[$key] = $tadoData[$key];
    }
  }

  $response['source'] = 'tado';
  $response['cacheHit'] = false;
  $response['tadoFreshFetch'] = true;
  $response['tadoFetchedAt'] = gmdate('c');
}

function log_tado_activity_once(string $message, array $payload = []): void {
  $conn = activity_connection_from_env();
  if (!$conn) {
    return;
  }

  $message = substr(trim($message), 0, 255);
  $stmt = $conn->prepare(
    "SELECT id FROM event_log
     WHERE event_type = 'TADO'
       AND device = 'tado'
       AND message = ?
       AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
     LIMIT 1"
  );
  if ($stmt) {
    $stmt->bind_param('s', $message);
    if ($stmt->execute()) {
      $result = $stmt->get_result();
      if ($result && $result->fetch_assoc()) {
        $stmt->close();
        $conn->close();
        return;
      }
    }
    $stmt->close();
  }

  activity_log_event($conn, 'TADO', 'tado', $message, $payload, 0);
  $conn->close();
}

if (!$forceRefresh) {
  $cached = read_dashboard_cache(false);
  if ($cached !== null) {
    emit_dashboard_response($cached);
  }

  $recentError = read_dashboard_error_cache();
  if ($recentError !== null) {
    $stale = read_dashboard_cache(true);
    if ($stale !== null) {
      foreach (['tempInt', 'humInt', 'tempExt', 'intExt', 'solarIntensity', 'weather', 'tempIntTimestamp', 'humIntTimestamp', 'tempExtTimestamp', 'intExtTimestamp', 'weatherTimestamp', 'tadoFetchedAt'] as $key) {
        if (($response[$key] ?? null) === null && ($stale[$key] ?? null) !== null) {
          $response[$key] = $stale[$key];
        }
      }
      $response['source'] = $stale['source'] ?? $response['source'];
      $response['staleWeatherFallback'] = true;
    }
    $hasUsableStaleClimate = ($response['tempInt'] ?? null) !== null
      || ($response['humInt'] ?? null) !== null
      || ($response['tempExt'] ?? null) !== null
      || ($response['weather'] ?? null) !== null;
    foreach (['tadoError', 'tadoExitCode'] as $key) {
      if (array_key_exists($key, $recentError)) {
        $response[$key] = $recentError[$key];
      }
    }
    if ($hasUsableStaleClimate) {
      $response['source'] = ($stale ?? null) !== null ? ($response['source'] ?? 'tado') : 'unavailable';
      $response['tadoRetryInSeconds'] = max(0, dashboard_error_cache_ttl() - (int) ($recentError['cacheAgeSeconds'] ?? 0));
      emit_dashboard_response($response);
    }
  }
}

$tadoData = load_tado_data();
merge_tado_data($response, $tadoData);

if (empty($response['tadoError']) && $response['source'] === 'tado' && dashboard_payload_has_climate($response)) {
  write_dashboard_cache($response);
} else {
  $stale = read_dashboard_cache(true);
  if ($stale !== null) {
    foreach (['tempInt', 'humInt', 'tempExt', 'intExt', 'solarIntensity', 'weather', 'tempIntTimestamp', 'humIntTimestamp', 'tempExtTimestamp', 'intExtTimestamp', 'weatherTimestamp', 'tadoFetchedAt'] as $key) {
      if (($response[$key] ?? null) === null && ($stale[$key] ?? null) !== null) {
        $response[$key] = $stale[$key];
      }
    }
    $response['staleWeatherFallback'] = true;
  }
  $response['source'] = $stale !== null ? ($response['source'] ?? 'tado') : 'unavailable';
  log_tado_activity_once(
    'Tado unavailable: ' . ($response['tadoError'] ?? 'Unknown Tado error'),
    [
      'error' => $response['tadoError'] ?? null,
      'exitCode' => $response['tadoExitCode'] ?? null,
      'retryInSeconds' => dashboard_error_cache_ttl(),
    ]
  );
  write_dashboard_error_cache([
    'source' => 'tado-error',
    'tadoError' => $response['tadoError'] ?? 'Tado unavailable',
    'tadoExitCode' => $response['tadoExitCode'] ?? null,
  ]);
}

emit_dashboard_response($response);
