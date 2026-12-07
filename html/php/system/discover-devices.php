<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function json_error(string $message, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function is_private_ipv4(string $ip): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }

    $long = ip2long($ip);
    $ranges = [
        ['10.0.0.0', '10.255.255.255'],
        ['172.16.0.0', '172.31.255.255'],
        ['192.168.0.0', '192.168.255.255'],
    ];

    foreach ($ranges as [$start, $end]) {
        if ($long >= ip2long($start) && $long <= ip2long($end)) {
            return true;
        }
    }

    return false;
}

function network_from_ip(string $ip): ?string {
    if (!is_private_ipv4($ip)) {
        return null;
    }

    $parts = explode('.', $ip);
    return sprintf('%d.%d.%d.0/24', $parts[0], $parts[1], $parts[2]);
}

function normalize_cidr(string $cidr): ?string {
    $cidr = trim($cidr);
    if ($cidr === '') {
        return null;
    }

    if (filter_var($cidr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return network_from_ip($cidr);
    }

    if (!preg_match('/^(\d{1,3}\.\d{1,3}\.\d{1,3})\.0\/24$/', $cidr, $matches)) {
        return null;
    }

    $baseIp = $matches[1] . '.1';
    if (!is_private_ipv4($baseIp)) {
        return null;
    }

    return $matches[1] . '.0/24';
}

function infer_cidr(mysqli $conn): ?string {
    $requested = normalize_cidr((string) ($_GET['cidr'] ?? ''));
    if ($requested) {
        return $requested;
    }

    $envCidr = normalize_cidr((string) (getenv('HOME_NETWORK_CIDR') ?: ''));
    if ($envCidr) {
        return $envCidr;
    }

    $settings = get_system_settings($conn);
    foreach (get_wol_devices($conn) as $device) {
        $candidate = network_from_ip((string) ($device['host'] ?? ''));
        if ($candidate) {
            return $candidate;
        }
    }

    foreach (['nas_host', 'server_host'] as $key) {
        $candidate = network_from_ip((string) ($settings[$key] ?? ''));
        if ($candidate) {
            return $candidate;
        }
    }

    return null;
}

function ips_for_cidr(string $cidr): array {
    [$prefix] = explode('/', $cidr, 2);
    $parts = explode('.', $prefix);
    $base = sprintf('%d.%d.%d', $parts[0], $parts[1], $parts[2]);
    $ips = [];
    for ($i = 1; $i <= 254; $i++) {
        $ips[] = $base . '.' . $i;
    }
    return $ips;
}

function read_arp_table(): array {
    $arp = [];
    $path = '/proc/net/arp';
    if (!is_readable($path)) {
        return $arp;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach (array_slice($lines, 1) as $line) {
        $columns = preg_split('/\s+/', trim($line));
        if (count($columns) >= 4 && filter_var($columns[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $arp[$columns[0]] = $columns[3] !== '00:00:00:00:00:00' ? $columns[3] : '';
        }
    }
    return $arp;
}

function ping_batch(array $ips): array {
    $online = [];
    $processes = [];

    foreach ($ips as $ip) {
        $cmd = 'ping -c 1 -W 1 ' . escapeshellarg($ip);
        $processes[$ip] = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        if (is_resource($processes[$ip])) {
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $processes[$ip] = ['process' => $processes[$ip], 'pipes' => $pipes];
        } else {
            unset($processes[$ip]);
        }
    }

    $deadline = microtime(true) + 2.2;
    while ($processes && microtime(true) < $deadline) {
        foreach ($processes as $ip => $proc) {
            $status = proc_get_status($proc['process']);
            if (!$status['running']) {
                foreach ($proc['pipes'] as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }
                $exitCode = $status['exitcode'];
                proc_close($proc['process']);
                if ($exitCode === 0) {
                    $online[] = $ip;
                }
                unset($processes[$ip]);
            }
        }
        usleep(25000);
    }

    foreach ($processes as $proc) {
        proc_terminate($proc['process']);
        foreach ($proc['pipes'] as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($proc['process']);
    }

    return $online;
}

$cidr = infer_cidr($conn);
if (!$cidr) {
    json_error('Unable to infer a private /24 network. Enter a CIDR like 192.168.0.0/24.');
}

$ips = ips_for_cidr($cidr);
$online = [];
foreach (array_chunk($ips, 48) as $batch) {
    $online = array_merge($online, ping_batch($batch));
}

sort($online, SORT_NATURAL);
$arp = read_arp_table();
$wolByHost = [];
foreach (get_wol_devices($conn) as $device) {
    if (!empty($device['host'])) {
        $wolByHost[$device['host']] = $device;
    }
}
$devices = [];
foreach ($online as $ip) {
    $hostname = @gethostbyaddr($ip);
    $configured = $wolByHost[$ip] ?? null;
    $devices[] = [
        'ip' => $ip,
        'name' => $configured['displayName'] ?? ($hostname && $hostname !== $ip ? $hostname : ''),
        'status' => 'online',
        'mac' => $configured['macAddress'] ?? ($arp[$ip] ?? ''),
        'configuredKey' => $configured['deviceKey'] ?? '',
    ];
}

echo json_encode([
    'success' => true,
    'cidr' => $cidr,
    'scanned' => count($ips),
    'found' => count($devices),
    'devices' => $devices,
]);
?>
