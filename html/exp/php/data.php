<?php
require_once 'functions.php';
require_once 'data-queries.php';

$limit = getParam('limit', 20);

$data = getLatestSensorData($limit);

jsonResponse($data);
?>
