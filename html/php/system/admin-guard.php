<?php
function require_homeserver_admin(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $adminId = (int) ($_SESSION['admin_profile_id'] ?? 0);

    $host = getenv('AP_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('AP_DB_PORT') ?: 3306);
    $user = getenv('AP_DB_USER') ?: 'esp32airco';
    $password = getenv('AP_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('AP_DB_NAME') ?: 'home';
    $adminConn = @new mysqli($host, $user, $password, $dbname, $port);
    if ($adminConn->connect_error) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Unable to verify admin session']);
        exit;
    }

    if ($adminId <= 0) {
        $countResult = $adminConn->query('SELECT COUNT(*) AS count FROM admin_profiles WHERE enabled = 1');
        $countRow = $countResult ? $countResult->fetch_assoc() : ['count' => 1];
        if ((int) ($countRow['count'] ?? 1) === 0) {
            $adminConn->close();
            return;
        }
    }

    $stmt = $adminConn->prepare('SELECT id FROM admin_profiles WHERE id = ? AND enabled = 1 LIMIT 1');
    if (!$stmt) {
        $adminConn->close();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Unable to verify admin session']);
        exit;
    }

    $stmt->bind_param('i', $adminId);
    $ok = false;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $ok = (bool) $result->fetch_assoc();
    }
    $stmt->close();
    $adminConn->close();

    if (!$ok) {
        unset($_SESSION['admin_profile_id']);
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Admin login required']);
        exit;
    }
}
?>
