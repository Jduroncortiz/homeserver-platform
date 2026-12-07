<?php
require_once __DIR__ . '/../db.php';

function printer_defaults(): array {
    return [
        'printer_connection_mode' => 'local_socket',
        'printer_cups_server' => '',
        'printer_queue' => '',
        'printer_default_tray' => 'main',
        'printer_default_duplex' => 'single',
        'printer_default_resolution' => '600dpi',
        'printer_default_density' => '5',
    ];
}

function get_printer_settings(mysqli $conn): array {
    $settings = printer_defaults();
    $keys = array_keys($settings);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $types = str_repeat('s', count($keys));

    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    if (!$stmt) {
        return $settings;
    }

    $stmt->bind_param($types, ...$keys);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    $stmt->close();

    return $settings;
}

function save_system_setting(mysqli $conn, string $key, string $value): bool {
    $stmt = $conn->prepare("
        INSERT INTO system_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $key, $value);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function printer_command_env(array $settings): array {
    $env = getenv();
    $mode = $settings['printer_connection_mode'] ?? 'local_socket';

    if ($mode === 'local_socket') {
        $env['CUPS_SERVER'] = getenv('PRINTER_SOCKET_PATH') ?: '/run/cups/cups.sock';
    } elseif ($mode === 'network' && !empty($settings['printer_cups_server'])) {
        $env['CUPS_SERVER'] = $settings['printer_cups_server'];
    }

    return $env;
}

function run_printer_command(array $command, array $settings): array {
    $descriptorSpec = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptorSpec, $pipes, null, printer_command_env($settings));
    if (!is_resource($process)) {
        return ['exitCode' => 1, 'stdout' => '', 'stderr' => 'Unable to start printer command'];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [
        'exitCode' => $exitCode,
        'stdout' => trim((string) $stdout),
        'stderr' => trim((string) $stderr),
    ];
}

function parse_available_printers(string $output): array {
    $printers = [];
    foreach (preg_split('/\R/', trim($output)) as $line) {
        if (preg_match('/^printer\s+(\S+)/', trim($line), $matches)) {
            $printers[] = $matches[1];
        }
    }
    return array_values(array_unique($printers));
}

function get_printer_status(array $settings): array {
    $mode = $settings['printer_connection_mode'] ?? 'local_socket';
    $queue = trim($settings['printer_queue'] ?? '');
    $socketPath = getenv('PRINTER_SOCKET_PATH') ?: '/run/cups/cups.sock';

    if ($mode === 'local_socket' && !file_exists($socketPath)) {
        return [
            'serverReachable' => false,
            'configured' => $queue !== '',
            'queue' => $queue,
            'availablePrinters' => [],
            'message' => "Local CUPS socket not available at $socketPath",
        ];
    }

    $server = run_printer_command(['lpstat', '-r'], $settings);
    if ($server['exitCode'] !== 0) {
        return [
            'serverReachable' => false,
            'configured' => $queue !== '',
            'queue' => $queue,
            'availablePrinters' => [],
            'message' => $server['stderr'] ?: $server['stdout'] ?: 'Unable to reach CUPS server',
        ];
    }

    $available = run_printer_command(['lpstat', '-p'], $settings);
    $printers = $available['exitCode'] === 0 ? parse_available_printers($available['stdout']) : [];

    $queueStatus = null;
    if ($queue !== '') {
        $queueStatus = run_printer_command(['lpstat', '-p', $queue], $settings);
    }

    return [
        'serverReachable' => true,
        'configured' => $queue !== '',
        'queue' => $queue,
        'availablePrinters' => $printers,
        'queueReachable' => $queueStatus ? $queueStatus['exitCode'] === 0 : false,
        'message' => $queueStatus
            ? ($queueStatus['stdout'] ?: $queueStatus['stderr'])
            : 'Printer queue not configured yet',
    ];
}

function printer_job_dir(): string {
    $configured = getenv('PRINTER_JOB_DIR');
    if ($configured) {
        return $configured;
    }

    return dirname(__DIR__, 3) . '/data/print-jobs';
}

function validate_printer_queue(string $queue): bool {
    return $queue !== '' && preg_match('/^[^\s\/#]+$/', $queue) === 1;
}

function validate_cups_server(string $server): bool {
    if ($server === '') {
        return false;
    }

    return preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $server) === 1;
}
?>
