<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function admin_session_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true,
        'adminRequired' => admin_profile_count($conn) > 0,
        'adminCount' => admin_profile_count($conn),
        'profile' => current_admin_profile($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    admin_logout();
    echo json_encode(['success' => true, 'profile' => null]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_session_error(405, 'Invalid request method');
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    admin_session_error(400, 'Invalid JSON body');
}

$username = strtolower(trim((string) ($data['username'] ?? '')));
$password = (string) ($data['password'] ?? '');
if (!validate_admin_username($username) || $password === '') {
    admin_session_error(400, 'Enter a valid username and password');
}

$profile = authenticate_admin_profile($conn, $username, $password);
if (!$profile) {
    admin_session_error(401, 'Invalid admin username or password');
}

admin_login($conn, $profile);
echo json_encode([
    'success' => true,
    'profile' => current_admin_profile($conn),
    'adminCount' => admin_profile_count($conn),
]);
?>
