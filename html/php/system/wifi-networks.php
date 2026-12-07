<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function wifi_scan_command_exists(string $command): bool {
    $probe = PHP_OS_FAMILY === 'Windows'
        ? "where {$command} 2>NUL"
        : "command -v {$command} 2>/dev/null";
    $output = shell_exec($probe);
    return is_string($output) && trim($output) !== '';
}

function add_wifi_network(array &$networks, string $ssid, string $security = '', ?int $signal = null): void {
    $ssid = trim($ssid);
    if ($ssid === '') {
        return;
    }

    $key = strtolower($ssid);
    if (!isset($networks[$key])) {
        $networks[$key] = [
            'ssid' => $ssid,
            'security' => trim($security),
            'signal' => $signal,
        ];
        return;
    }

    if ($signal !== null && (($networks[$key]['signal'] ?? null) === null || $signal > $networks[$key]['signal'])) {
        $networks[$key]['signal'] = $signal;
    }
    if ($security !== '' && ($networks[$key]['security'] ?? '') === '') {
        $networks[$key]['security'] = trim($security);
    }
}

function parse_nmcli_wifi(string $output): array {
    $networks = [];
    foreach (preg_split('/\R/', trim($output)) as $line) {
        if ($line === '') {
            continue;
        }
        $parts = str_getcsv($line, ':', '\\');
        add_wifi_network($networks, $parts[0] ?? '', $parts[1] ?? '', isset($parts[2]) ? (int) $parts[2] : null);
    }
    return array_values($networks);
}

function parse_netsh_wifi(string $output): array {
    $networks = [];
    $currentSsid = '';
    $security = '';
    foreach (preg_split('/\R/', $output) as $line) {
        if (preg_match('/^\s*SSID\s+\d+\s*:\s*(.+)$/i', $line, $match)) {
            if ($currentSsid !== '') {
                add_wifi_network($networks, $currentSsid, $security);
            }
            $currentSsid = trim($match[1]);
            $security = '';
        } elseif (preg_match('/^\s*Authentication\s*:\s*(.+)$/i', $line, $match)) {
            $security = trim($match[1]);
        }
    }
    if ($currentSsid !== '') {
        add_wifi_network($networks, $currentSsid, $security);
    }
    return array_values($networks);
}

$networks = [];
$source = '';
$message = '';

if (PHP_OS_FAMILY === 'Windows' && wifi_scan_command_exists('netsh')) {
    $output = shell_exec('netsh wlan show networks mode=bssid 2>&1');
    if (is_string($output)) {
        $networks = parse_netsh_wifi($output);
        $source = 'netsh';
    }
} elseif (wifi_scan_command_exists('nmcli')) {
    $output = shell_exec('nmcli -t -f SSID,SECURITY,SIGNAL dev wifi list --rescan yes 2>&1');
    if (is_string($output)) {
        $networks = parse_nmcli_wifi($output);
        $source = 'nmcli';
    }
} else {
    $message = 'WiFi scanning is not available from this container or host.';
}

usort($networks, static function (array $a, array $b): int {
    return (($b['signal'] ?? -1) <=> ($a['signal'] ?? -1)) ?: strcmp($a['ssid'], $b['ssid']);
});

echo json_encode([
    'success' => true,
    'available' => count($networks) > 0,
    'source' => $source,
    'message' => $message,
    'networks' => $networks,
], JSON_UNESCAPED_UNICODE);
?>
