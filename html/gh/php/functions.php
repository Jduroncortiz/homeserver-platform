<?php
/**
 * Safely get a GET parameter with an optional default value
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getParam($key, $default = null) {
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}

/**
 * Send a JSON response and set appropriate HTTP code
 *
 * @param mixed $data
 * @param int $code
 */
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
