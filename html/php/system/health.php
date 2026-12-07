<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'service.php';

$uptimeSeconds = null;
if (is_readable('/proc/uptime')) {
    $contents = trim((string) file_get_contents('/proc/uptime'));
    $parts = preg_split('/\s+/', $contents);
    if (isset($parts[0]) && is_numeric($parts[0])) {
        $uptimeSeconds = (int) floor((float) $parts[0]);
    }
}

$trackedFiles = [
    dirname(__DIR__, 2) . '/index.php',
    dirname(__DIR__, 2) . '/style.css',
    dirname(__DIR__, 2) . '/partials/app-header.php',
];

$backupDir = getenv('BACKUP_DIR') ?: '/var/lib/homeserver/backups';
$latestBackup = null;
if (is_dir($backupDir)) {
    $files = glob(rtrim($backupDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*');
    if ($files) {
        usort($files, static fn($a, $b) => filemtime($b) <=> filemtime($a));
        $latestBackup = $files[0];
    }
}

$backupTimestamp = $latestBackup && is_file($latestBackup) ? filemtime($latestBackup) : null;
$backupAgeSeconds = $backupTimestamp ? max(0, time() - $backupTimestamp) : null;
$backupStatus = 'not-configured';
if ($backupTimestamp !== null) {
    $backupStatus = $backupAgeSeconds <= 86400 ? 'fresh' : 'stale';
}

$storagePath = is_dir($backupDir) ? $backupDir : dirname(__DIR__, 2);
$diskFreeBytes = @disk_free_space($storagePath);
$diskTotalBytes = @disk_total_space($storagePath);
$diskUsedPercent = null;
if ($diskFreeBytes !== false && $diskTotalBytes !== false && $diskTotalBytes > 0) {
    $diskUsedPercent = round((1 - ($diskFreeBytes / $diskTotalBytes)) * 100, 1);
}

$lastUpdateTimestamp = 0;
foreach ($trackedFiles as $file) {
    if (is_file($file)) {
        $lastUpdateTimestamp = max($lastUpdateTimestamp, filemtime($file));
    }
}

$wolDevices = get_wol_devices($conn);
$configuredWolDevices = array_values(array_filter($wolDevices, static fn($device) => $device['enabled'] && $device['macAddress'] !== ''));
$rooms = get_rooms($conn);
$roomDevices = get_room_devices($conn);

echo json_encode([
    'status' => 'healthy',
    'uptimeSeconds' => $uptimeSeconds,
    'lastUpdate' => $lastUpdateTimestamp > 0 ? date(DATE_ATOM, $lastUpdateTimestamp) : null,
    'version' => getenv('APP_VERSION') ?: 'v1.0.0',
    'storage' => [
        'path' => $storagePath,
        'freeBytes' => $diskFreeBytes !== false ? (int) $diskFreeBytes : null,
        'totalBytes' => $diskTotalBytes !== false ? (int) $diskTotalBytes : null,
        'usedPercent' => $diskUsedPercent,
    ],
    'backups' => [
        'status' => $backupStatus,
        'latestBackup' => $backupTimestamp ? date(DATE_ATOM, $backupTimestamp) : null,
        'ageSeconds' => $backupAgeSeconds,
    ],
    'updates' => [
        'status' => 'version-only',
        'label' => getenv('APP_VERSION') ?: 'v1.0.0',
    ],
    'configuration' => [
        'rooms' => count($rooms),
        'roomDevices' => count($roomDevices),
        'wolDevices' => count($wolDevices),
        'configuredWolDevices' => count($configuredWolDevices),
    ],
]);
?>
