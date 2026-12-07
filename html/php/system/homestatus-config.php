<?php
require_once 'service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$settings = get_system_settings($conn);

function homestatus_bool(string $value): bool {
    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

function homestatus_float(string $value, float $fallback): float {
    if (!is_numeric($value)) {
        return $fallback;
    }

    return max(0.0, min(1.0, (float) $value));
}

$config = [
    'night_mode' => [
        'enabled' => homestatus_bool((string) ($settings['homestatus_night_enabled'] ?? '1')),
        'start' => (string) ($settings['homestatus_night_start'] ?? '00:00'),
        'end' => (string) ($settings['homestatus_night_end'] ?? '08:00'),
        'opacity' => homestatus_float((string) ($settings['homestatus_night_opacity'] ?? '0.78'), 0.78),
        'brightness' => homestatus_float((string) ($settings['homestatus_night_brightness'] ?? '0.55'), 0.55),
    ],
];

echo json_encode($config, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
?>
