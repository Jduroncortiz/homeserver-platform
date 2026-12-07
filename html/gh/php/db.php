<?php
$host = getenv('GH_DB_HOST') ?: 'mariadb';
$port = (int) (getenv('GH_DB_PORT') ?: 3306);
$user = getenv('GH_DB_USER') ?: 'espuser';
$password = getenv('GH_DB_PASSWORD') ?: 'changeme';
$dbname = getenv('GH_DB_NAME') ?: 'greenhouse';

$conn = new mysqli($host, $user, $password, $dbname, $port);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
?>
