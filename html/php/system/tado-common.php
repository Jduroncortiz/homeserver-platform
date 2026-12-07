<?php
function tado_script_path(string $script): string {
    $dir = getenv('TADO_SCRIPT_DIR') ?: '/opt/homeserver/tado';
    return rtrim($dir, '/') . '/' . $script;
}

function tado_run_script(string $script, array $args = [], int $timeoutSeconds = 20): array {
    if (!function_exists('proc_open')) {
        return ['ok' => false, 'error' => 'proc_open is not available'];
    }

    $python = getenv('TADO_PYTHON') ?: '/usr/bin/python3';
    $path = tado_script_path($script);
    if (!is_readable($path)) {
        return ['ok' => false, 'error' => "Tado script is not readable: {$path}"];
    }

    $command = array_merge([$python, $path], $args);
    $descriptorSpec = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptorSpec, $pipes, dirname($path));
    if (!is_resource($process)) {
        return ['ok' => false, 'error' => 'Unable to start Tado helper'];
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout = '';
    $stderr = '';
    $deadline = microtime(true) + max(1, $timeoutSeconds);
    $timedOut = false;

    do {
        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        if (microtime(true) >= $deadline) {
            $timedOut = true;
            proc_terminate($process);
            usleep(100000);
            $status = proc_get_status($process);
            if ($status['running']) {
                proc_terminate($process, 9);
            }
            break;
        }
        usleep(50000);
    } while (true);

    $stdout .= stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr .= stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($timedOut) {
        return ['ok' => false, 'error' => "Tado helper timed out after {$timeoutSeconds}s"];
    }

    $decoded = json_decode(trim($stdout), true);
    if (is_array($decoded)) {
        if (!isset($decoded['ok'])) {
            $decoded['ok'] = $exitCode === 0 && empty($decoded['error']);
        }
        if ($exitCode !== 0 && empty($decoded['error']) && empty($decoded['ok'])) {
            $decoded['error'] = trim($stderr) ?: 'Tado helper failed';
        }
        return $decoded;
    }

    return [
        'ok' => false,
        'error' => trim($stderr) ?: trim($stdout) ?: 'Tado helper returned invalid JSON',
        'exitCode' => $exitCode,
    ];
}
?>
