<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function admin_profiles_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require_admin_profile($conn);
    echo json_encode([
        'success' => true,
        'profiles' => get_admin_profiles($conn),
        'currentProfile' => current_admin_profile($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_profiles_error(405, 'Invalid request method');
}

require_admin_profile($conn);
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    admin_profiles_error(400, 'Invalid JSON body');
}

$id = (int) ($data['id'] ?? 0);
$username = strtolower(trim((string) ($data['username'] ?? '')));
$displayName = trim((string) ($data['displayName'] ?? ''));
$password = (string) ($data['password'] ?? '');
$enabled = !array_key_exists('enabled', $data) || !empty($data['enabled']);

if ($displayName === '' || strlen($displayName) > 128) {
    admin_profiles_error(400, 'Enter a display name');
}

if ($id > 0) {
    if ($password !== '' && strlen($password) < 10) {
        admin_profiles_error(400, 'New passwords must be at least 10 characters');
    }
    if (!$enabled && admin_profile_count($conn) <= 1 && (current_admin_profile($conn)['id'] ?? 0) === $id) {
        admin_profiles_error(400, 'At least one enabled admin profile is required');
    }
    if (!update_admin_profile($conn, $id, $displayName, $enabled, $password)) {
        admin_profiles_error(500, 'Failed to update admin profile');
    }
} else {
    if (!validate_admin_username($username)) {
        admin_profiles_error(400, 'Use a lowercase username with at least 3 letters, numbers, dashes, or underscores');
    }
    if (strlen($password) < 10) {
        admin_profiles_error(400, 'Passwords must be at least 10 characters');
    }
    $profile = create_admin_profile($conn, $username, $displayName, $password);
    if (!$profile) {
        admin_profiles_error(500, 'Failed to create admin profile. The username may already exist.');
    }
}

echo json_encode([
    'success' => true,
    'profiles' => get_admin_profiles($conn),
    'currentProfile' => current_admin_profile($conn),
]);
?>
