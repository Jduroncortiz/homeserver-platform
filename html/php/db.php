<?php
$host = getenv('AP_DB_HOST') ?: 'mariadb';
$port = (int) (getenv('AP_DB_PORT') ?: 3306);
$user = getenv('AP_DB_USER') ?: 'esp32airco';
$password = getenv('AP_DB_PASSWORD') ?: 'changeme';
$dbname = getenv('AP_DB_NAME') ?: 'home';

$conn = new mysqli($host, $user, $password, $dbname, $port);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
?>
