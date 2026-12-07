<?php
$host = getenv('EXP_DB_HOST') ?: 'mariadb';
$port = (int) (getenv('EXP_DB_PORT') ?: 3306);
$user = getenv('EXP_DB_USER') ?: 'loggerexp';
$password = getenv('EXP_DB_PASSWORD') ?: 'loggerexp';
$dbname = getenv('EXP_DB_NAME') ?: 'logexp';

$conn = new mysqli($host, $user, $password, $dbname, $port);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
?>
