<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}
require_admin_profile($conn);

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
    exit;
}

$updates = [
    'telegram_enabled' => !empty($data['telegramEnabled']) ? '1' : '0',
    'telegram_bot_token' => trim((string) ($data['telegramBotToken'] ?? '')),
    'telegram_chat_id' => trim((string) ($data['telegramChatId'] ?? '')),
    'email_enabled' => !empty($data['emailEnabled']) ? '1' : '0',
    'email_host' => trim((string) ($data['emailHost'] ?? '')),
    'email_port' => trim((string) ($data['emailPort'] ?? '587')),
    'email_secure' => !empty($data['emailSecure']) ? '1' : '0',
    'email_username' => trim((string) ($data['emailUsername'] ?? '')),
    'email_password' => (string) ($data['emailPassword'] ?? ''),
    'email_from' => trim((string) ($data['emailFrom'] ?? '')),
    'email_to' => trim((string) ($data['emailTo'] ?? '')),
];

if ($updates['telegram_enabled'] === '1'
    && ($updates['telegram_bot_token'] === '' || $updates['telegram_chat_id'] === '')) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Telegram requires a bot token and chat ID']);
    exit;
}

if ($updates['email_enabled'] === '1') {
    if ($updates['email_host'] === '' || $updates['email_from'] === '' || $updates['email_to'] === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Email requires SMTP host, sender, and recipient']);
        exit;
    }
    if (!ctype_digit($updates['email_port']) || (int) $updates['email_port'] <= 0 || (int) $updates['email_port'] > 65535) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Email port must be between 1 and 65535']);
        exit;
    }
    if (!validate_optional_email($updates['email_from']) || !validate_optional_email($updates['email_to'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Enter valid sender and recipient email addresses']);
        exit;
    }
}

foreach ($updates as $key => $value) {
    if (!save_system_config_value($conn, $key, $value)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save notification settings']);
        exit;
    }
}

echo json_encode([
    'success' => true,
    'settings' => get_notification_settings($conn),
]);
?>
