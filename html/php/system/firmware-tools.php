<?php
require_once 'admin-guard.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function firmware_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function firmware_source_dir(): string {
    return getenv('FIRMWARE_SOURCE_DIR') ?: '/opt/homeserver/firmware';
}

function firmware_build_dir(): string {
    return getenv('FIRMWARE_BUILD_DIR') ?: '/var/lib/homeserver/firmware-build';
}

function firmware_arduino_home(): string {
    return getenv('ARDUINO_HOME') ?: '/var/lib/homeserver/arduino';
}

function firmware_arduino_config(): string {
    return firmware_arduino_home() . DIRECTORY_SEPARATOR . 'arduino-cli.yaml';
}

function firmware_arduino_cli(): string {
    $env = trim((string) (getenv('ARDUINO_CLI') ?: ''));
    if ($env !== '') {
        return $env;
    }
    $local = firmware_arduino_home() . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'arduino-cli';
    if (is_file($local)) {
        return $local;
    }
    return 'arduino-cli';
}

function firmware_arduino_cmd(string ...$args): array {
    $config = firmware_arduino_config();
    if (is_file($config)) {
        return [firmware_arduino_cli(), '--config-file', $config, ...$args];
    }
    return [firmware_arduino_cli(), ...$args];
}

function firmware_safe_key(string $key): string {
    return preg_replace('/[^a-zA-Z0-9_.-]/', '', $key);
}

function firmware_define_value(string $raw): array {
    $value = trim($raw);
    $quoted = preg_match('/^"(.*)"$/s', $value, $match) === 1;
    return [
        'value' => $quoted ? stripcslashes($match[1]) : preg_replace('/\s+\/\/.*$/', '', $value),
        'quoted' => $quoted,
    ];
}

function firmware_label(string $name): string {
    return ucwords(strtolower(str_replace('_', ' ', $name)));
}

function firmware_field_type(string $name, bool $quoted): string {
    if (str_contains($name, 'PASSWORD') || str_contains($name, 'TOKEN')) {
        return 'password';
    }
    if (!$quoted || str_contains($name, 'PORT') || str_contains($name, 'PIN')) {
        return 'number';
    }
    return 'text';
}

function firmware_parse_defines(string $path): array {
    $contents = @file_get_contents($path);
    if ($contents === false) {
        return [];
    }
    preg_match_all('/^#define\s+([A-Z0-9_]+)\s+(.+)$/m', $contents, $matches, PREG_SET_ORDER);
    $fields = [];
    foreach ($matches as $match) {
        $parsed = firmware_define_value($match[2]);
        $name = $match[1];
        $fields[] = [
            'name' => $name,
            'label' => firmware_label($name),
            'defaultValue' => $parsed['value'],
            'quoted' => $parsed['quoted'],
            'type' => firmware_field_type($name, $parsed['quoted']),
        ];
    }
    return $fields;
}

function firmware_read_title(string $dir, string $key): string {
    $readme = $dir . DIRECTORY_SEPARATOR . 'README.md';
    if (is_file($readme)) {
        $lines = file($readme, FILE_IGNORE_NEW_LINES);
        foreach ($lines ?: [] as $line) {
            if (str_starts_with(trim($line), '# ')) {
                return trim(substr(trim($line), 2));
            }
        }
    }
    return firmware_label($key);
}

function firmware_default_fqbn(string $key): string {
    return str_contains($key, 'switch') ? 'esp8266:esp8266:nodemcuv2' : 'esp32:esp32:esp32';
}

function firmware_catalog(): array {
    $root = firmware_source_dir();
    if (!is_dir($root)) {
        return [];
    }
    $items = [];
    foreach (scandir($root) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $dir = $root . DIRECTORY_SEPARATOR . $entry;
        if (!is_dir($dir)) {
            continue;
        }
        $inoFiles = glob($dir . DIRECTORY_SEPARATOR . '*.ino') ?: [];
        $secrets = $dir . DIRECTORY_SEPARATOR . 'secrets.example.h';
        if (!$inoFiles || !is_file($secrets)) {
            continue;
        }
        $key = firmware_safe_key($entry);
        $items[] = [
            'key' => $key,
            'title' => firmware_read_title($dir, $key),
            'sourcePath' => $dir,
            'sketchFile' => basename($inoFiles[0]),
            'secretsTemplate' => 'secrets.example.h',
            'defaultFqbn' => firmware_default_fqbn($key),
            'fields' => firmware_parse_defines($secrets),
        ];
    }
    usort($items, static fn($a, $b) => strcmp($a['key'], $b['key']));
    return $items;
}

function firmware_find(string $key): ?array {
    foreach (firmware_catalog() as $item) {
        if ($item['key'] === $key) {
            return $item;
        }
    }
    return null;
}

function firmware_shell_run(array $command, int $timeoutSeconds = 120): array {
    if (!getenv('HOME')) {
        putenv('HOME=' . firmware_arduino_home());
    }
    $descriptor = [
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = @proc_open($command, $descriptor, $pipes);
    if (!is_resource($process)) {
        return ['exitCode' => 127, 'stdout' => '', 'stderr' => 'Unable to start command: ' . implode(' ', $command)];
    }
    $start = time();
    $stdout = '';
    $stderr = '';
    $exitCode = null;
    $timedOut = false;
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    while (true) {
        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            $exitCode = is_int($status['exitcode']) ? $status['exitcode'] : null;
            break;
        }
        if (time() - $start > $timeoutSeconds) {
            proc_terminate($process);
            $stderr .= "\nCommand timed out.";
            $timedOut = true;
            break;
        }
        usleep(100000);
    }
    $stdout .= stream_get_contents($pipes[1]);
    $stderr .= stream_get_contents($pipes[2]);
    foreach ($pipes as $pipe) {
        fclose($pipe);
    }
    $closedExitCode = proc_close($process);
    if ($timedOut) {
        $exitCode = 124;
    } elseif ($exitCode === null || $exitCode < 0) {
        $exitCode = $closedExitCode;
    }
    return ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr];
}

function firmware_ensure_arduino_dirs(): void {
    foreach ([
        firmware_arduino_home(),
        firmware_arduino_home() . DIRECTORY_SEPARATOR . 'bin',
        firmware_arduino_home() . DIRECTORY_SEPARATOR . 'data',
        firmware_arduino_home() . DIRECTORY_SEPARATOR . 'downloads',
        firmware_arduino_home() . DIRECTORY_SEPARATOR . 'user',
    ] as $path) {
        if (!is_dir($path)) {
            mkdir($path, 0775, true);
        }
    }
}

function firmware_write_arduino_config(): void {
    firmware_ensure_arduino_dirs();
    $home = firmware_arduino_home();
    $config = [
        'board_manager:',
        '  additional_urls:',
        '    - https://raw.githubusercontent.com/espressif/arduino-esp32/gh-pages/package_esp32_index.json',
        '    - https://arduino.esp8266.com/stable/package_esp8266com_index.json',
        'directories:',
        "  data: '" . $home . "/data'",
        "  downloads: '" . $home . "/downloads'",
        "  user: '" . $home . "/user'",
        'library:',
        '  enable_unsafe_install: false',
        'logging:',
        '  level: info',
        '',
    ];
    file_put_contents(firmware_arduino_config(), implode("\n", $config));
}

function firmware_cli_download_url(): string {
    $machine = strtolower(php_uname('m'));
    $arch = match (true) {
        in_array($machine, ['x86_64', 'amd64'], true) => 'Linux_64bit',
        in_array($machine, ['aarch64', 'arm64'], true) => 'Linux_ARM64',
        str_starts_with($machine, 'armv7') || str_starts_with($machine, 'armv6') => 'Linux_ARMv7',
        default => '',
    };
    if ($arch === '') {
        throw new RuntimeException('Unsupported container CPU architecture: ' . php_uname('m'));
    }
    return 'https://downloads.arduino.cc/arduino-cli/arduino-cli_1.4.1_' . $arch . '.tar.gz';
}

function firmware_core_specs(): array {
    return [
        getenv('ARDUINO_ESP8266_CORE') ?: 'esp8266:esp8266@3.1.2',
        getenv('ARDUINO_ESP32_CORE') ?: 'esp32:esp32@2.0.17',
    ];
}

function firmware_download_file(string $url, string $target): array {
    return firmware_shell_run([
        'python3',
        '-c',
        'import sys, urllib.request; urllib.request.urlretrieve(sys.argv[1], sys.argv[2])',
        $url,
        $target,
    ], 240);
}

function firmware_install_toolchain(): array {
    firmware_ensure_arduino_dirs();
    firmware_write_arduino_config();
    $home = firmware_arduino_home();
    $archive = $home . DIRECTORY_SEPARATOR . 'arduino-cli.tar.gz';
    $steps = [];
    $localCli = $home . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'arduino-cli';

    if (is_executable($localCli)) {
        $version = firmware_shell_run(firmware_arduino_cmd('version'), 30);
        $steps[] = ['step' => 'verify arduino-cli', ...$version];
        if ($version['exitCode'] !== 0) {
            return ['success' => false, 'steps' => $steps];
        }
    } else {
        $download = firmware_download_file(firmware_cli_download_url(), $archive);
        $steps[] = ['step' => 'download arduino-cli', ...$download];
        if ($download['exitCode'] !== 0) {
            return ['success' => false, 'steps' => $steps];
        }

        $extract = firmware_shell_run(['tar', '-xzf', $archive, '-C', $home . DIRECTORY_SEPARATOR . 'bin'], 60);
        $steps[] = ['step' => 'extract arduino-cli', ...$extract];
        if ($extract['exitCode'] !== 0) {
            return ['success' => false, 'steps' => $steps];
        }
        @chmod($localCli, 0755);
    }

    $updateIndex = firmware_shell_run(firmware_arduino_cmd('core', 'update-index'), 300);
    $steps[] = ['step' => 'update board indexes', ...$updateIndex];
    if ($updateIndex['exitCode'] !== 0) {
        return ['success' => false, 'steps' => $steps];
    }

    foreach (firmware_core_specs() as $core) {
        $install = firmware_shell_run(firmware_arduino_cmd('core', 'install', $core), 900);
        $steps[] = ['step' => 'install ' . $core, ...$install];
        if ($install['exitCode'] !== 0) {
            return ['success' => false, 'steps' => $steps];
        }
    }

    $libraryIndex = firmware_shell_run(firmware_arduino_cmd('lib', 'update-index'), 300);
    $steps[] = ['step' => 'update library index', ...$libraryIndex];
    if ($libraryIndex['exitCode'] !== 0) {
        return ['success' => false, 'steps' => $steps];
    }

    $libraries = [
        'ArduinoJson',
        'ArduinoWebsockets',
        'DHT sensor library',
        'Adafruit Unified Sensor',
        'IRremote',
        'ESP_EEPROM',
    ];
    foreach ($libraries as $library) {
        $install = firmware_shell_run(firmware_arduino_cmd('lib', 'install', $library), 600);
        $steps[] = ['step' => 'install library ' . $library, ...$install];
        if ($install['exitCode'] !== 0) {
            return ['success' => false, 'steps' => $steps];
        }
    }

    return ['success' => true, 'steps' => $steps];
}

function firmware_installed_cores_summary(): string {
    $packages = firmware_arduino_home() . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'packages';
    if (!is_dir($packages)) {
        return 'No platforms installed.';
    }
    $lines = [];
    foreach (glob($packages . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'hardware' . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . '*') ?: [] as $versionPath) {
        if (!is_dir($versionPath)) {
            continue;
        }
        $version = basename($versionPath);
        $arch = basename(dirname($versionPath));
        $vendor = basename(dirname(dirname(dirname($versionPath))));
        $lines[] = $vendor . ':' . $arch . ' ' . $version;
    }
    sort($lines);
    return $lines ? implode("\n", $lines) : 'No platforms installed.';
}

function firmware_tool_status(): array {
    $arduino = firmware_arduino_cli();
    firmware_write_arduino_config();
    $version = firmware_shell_run(firmware_arduino_cmd('version'), 8);
    return [
        'arduinoCli' => $arduino,
        'arduinoHome' => firmware_arduino_home(),
        'config' => firmware_arduino_config(),
        'available' => $version['exitCode'] === 0,
        'versionOutput' => trim($version['stdout'] . "\n" . $version['stderr']),
        'coresOutput' => firmware_installed_cores_summary(),
    ];
}

function firmware_ports(): array {
    $result = firmware_shell_run(firmware_arduino_cmd('board', 'list', '--format', 'json'), 8);
    if ($result['exitCode'] === 0) {
        $decoded = json_decode($result['stdout'], true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(static function ($item) {
                $address = $item['address'] ?? $item['port']['address'] ?? null;
                if (!$address) return null;
                return [
                    'address' => $address,
                    'label' => trim(($item['protocolLabel'] ?? $item['label'] ?? 'Serial port') . ' ' . $address),
                ];
            }, $decoded)));
        }
    }
    $ports = [];
    foreach (array_merge(glob('/dev/ttyUSB*') ?: [], glob('/dev/ttyACM*') ?: []) as $port) {
        $ports[] = ['address' => $port, 'label' => basename($port)];
    }
    return $ports;
}

function firmware_delete_tree(string $path, string $base): void {
    $realBase = realpath($base);
    $realPath = realpath($path);
    if (!$realBase || !$realPath || !str_starts_with($realPath, $realBase)) {
        throw new RuntimeException('Refusing to clear unsafe firmware build path');
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($realPath, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($realPath);
}

function firmware_copy_tree(string $source, string $target): void {
    mkdir($target, 0775, true);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        $targetPath = $target . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
        if ($item->isDir()) {
            if (!is_dir($targetPath)) mkdir($targetPath, 0775, true);
        } else {
            copy($item->getPathname(), $targetPath);
        }
    }
}

function firmware_cpp_string(string $value): string {
    return '"' . addcslashes($value, "\\\"\n\r\t") . '"';
}

function firmware_write_secrets(array $firmware, array $defines, string $workspace): void {
    $lines = ["#pragma once", "", "// Generated by HomeServer firmware workspace. Do not commit this file."];
    foreach ($firmware['fields'] as $field) {
        $name = $field['name'];
        $value = array_key_exists($name, $defines) ? (string) $defines[$name] : (string) $field['defaultValue'];
        if ($field['quoted']) {
            $rendered = firmware_cpp_string($value);
        } else {
            $rendered = preg_match('/^-?[0-9]+$/', trim($value)) ? trim($value) : (string) $field['defaultValue'];
        }
        $lines[] = '#define ' . $name . ' ' . $rendered;
    }
    file_put_contents($workspace . DIRECTORY_SEPARATOR . 'secrets.h', implode("\n", $lines) . "\n");
}

function firmware_prepare_workspace(array $firmware, array $defines): string {
    $base = firmware_build_dir();
    if (!is_dir($base)) {
        mkdir($base, 0775, true);
    }
    $workspace = $base . DIRECTORY_SEPARATOR . $firmware['key'];
    if (is_dir($workspace)) {
        firmware_delete_tree($workspace, $base);
    }
    firmware_copy_tree($firmware['sourcePath'], $workspace);
    firmware_write_secrets($firmware, $defines, $workspace);
    return $workspace;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    firmware_json([
        'success' => true,
        'sourceDir' => firmware_source_dir(),
        'buildDir' => firmware_build_dir(),
        'firmwares' => firmware_catalog(),
        'tool' => firmware_tool_status(),
        'ports' => firmware_ports(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    firmware_json(['success' => false, 'error' => 'Method not allowed'], 405);
}

require_homeserver_admin();

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    firmware_json(['success' => false, 'error' => 'Invalid JSON body'], 400);
}

$action = (string) ($input['action'] ?? 'prepare');

if ($action === 'install-toolchain') {
    $result = firmware_install_toolchain();
    firmware_json([
        'success' => $result['success'],
        'action' => 'install-toolchain',
        'tool' => firmware_tool_status(),
        'steps' => $result['steps'],
    ], $result['success'] ? 200 : 500);
}

$key = firmware_safe_key((string) ($input['firmwareKey'] ?? ''));
$firmware = firmware_find($key);
if (!$firmware) {
    firmware_json(['success' => false, 'error' => 'Unknown firmware'], 404);
}

$defines = is_array($input['defines'] ?? null) ? $input['defines'] : [];
$fqbn = trim((string) ($input['fqbn'] ?? $firmware['defaultFqbn']));
$workspace = firmware_prepare_workspace($firmware, $defines);

if ($action === 'prepare') {
    firmware_json([
        'success' => true,
        'message' => 'Firmware workspace prepared',
        'workspace' => $workspace,
    ]);
}

if ($action === 'build' || $action === 'upload') {
    $tool = firmware_tool_status();
    if (!$tool['available']) {
        firmware_json([
            'success' => false,
            'error' => 'Arduino CLI is not available in the web container. Install arduino-cli or set ARDUINO_CLI to the executable path before compiling or uploading.',
            'workspace' => $workspace,
            'tool' => $tool,
        ], 503);
    }
    $compile = firmware_shell_run(firmware_arduino_cmd('compile', '--fqbn', $fqbn, $workspace), 300);
    if ($compile['exitCode'] !== 0 || $action === 'build') {
        firmware_json([
            'success' => $compile['exitCode'] === 0,
            'action' => 'build',
            'workspace' => $workspace,
            'exitCode' => $compile['exitCode'],
            'stdout' => $compile['stdout'],
            'stderr' => $compile['stderr'],
        ], $compile['exitCode'] === 0 ? 200 : 500);
    }

    $port = trim((string) ($input['port'] ?? ''));
    if ($port === '') {
        firmware_json(['success' => false, 'error' => 'Choose a USB serial port before uploading', 'workspace' => $workspace], 400);
    }
    $upload = firmware_shell_run(firmware_arduino_cmd('upload', '-p', $port, '--fqbn', $fqbn, $workspace), 300);
    firmware_json([
        'success' => $upload['exitCode'] === 0,
        'action' => 'upload',
        'workspace' => $workspace,
        'exitCode' => $upload['exitCode'],
        'stdout' => $compile['stdout'] . "\n" . $upload['stdout'],
        'stderr' => $compile['stderr'] . "\n" . $upload['stderr'],
    ], $upload['exitCode'] === 0 ? 200 : 500);
}

firmware_json(['success' => false, 'error' => 'Unsupported firmware action'], 400);
?>
