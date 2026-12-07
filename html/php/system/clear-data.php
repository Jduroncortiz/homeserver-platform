<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}
require_admin_profile($conn);

$input = json_decode(file_get_contents('php://input'), true);
$target = $input['target'] ?? '';
$confirmation = trim((string) ($input['confirmation'] ?? ''));

$targets = [
    'climate' => 'DELETE CLIMATE DATA',
    'crop1' => 'DELETE CROP 1 DATA',
    'crop2' => 'DELETE CROP 2 DATA',
];

if (!isset($targets[$target])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown data target']);
    exit;
}

if ($confirmation !== $targets[$target]) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Confirmation text does not match']);
    exit;
}

function greenhouse_connection(): mysqli {
    $host = getenv('GH_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('GH_DB_PORT') ?: 3306);
    $user = getenv('GH_DB_USER') ?: 'espuser';
    $password = getenv('GH_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('GH_DB_NAME') ?: 'greenhouse';
    return new mysqli($host, $user, $password, $dbname, $port);
}

if ($target === 'climate') {
    $ok = $conn->query('DELETE FROM airco_temphum');
    if (!$ok) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to clear climate data']);
        exit;
    }

    echo json_encode(['success' => true, 'target' => $target]);
    exit;
}

$greenhouse = greenhouse_connection();
if ($greenhouse->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to connect to greenhouse database']);
    exit;
}

$greenhouse->begin_transaction();
try {
    if ($target === 'crop1') {
        $ok = $greenhouse->query(
            'UPDATE sensor_readings
             SET dht1_temp = NULL,
                 dht1_humidity = NULL,
                 analog1_raw = NULL,
                 analog1 = NULL'
        );
    } else {
        $ok = $greenhouse->query(
            'UPDATE sensor_readings
             SET dht2_temp = NULL,
                 dht2_humidity = NULL,
                 analog2_raw = NULL,
                 analog2 = NULL'
        );
    }
    if (!$ok) {
        throw new RuntimeException('Update failed');
    }

    $cleanupOk = $greenhouse->query(
        'DELETE FROM sensor_readings
         WHERE dht1_temp IS NULL
           AND dht1_humidity IS NULL
           AND analog1_raw IS NULL
           AND analog1 IS NULL
           AND dht2_temp IS NULL
           AND dht2_humidity IS NULL
           AND analog2_raw IS NULL
           AND analog2 IS NULL
           AND analog3 IS NULL'
    );
    if (!$cleanupOk) {
        throw new RuntimeException('Cleanup failed');
    }

    $greenhouse->commit();
    echo json_encode(['success' => true, 'target' => $target]);
} catch (Throwable $error) {
    $greenhouse->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to clear greenhouse data']);
}
?>
