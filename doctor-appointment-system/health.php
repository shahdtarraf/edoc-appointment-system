<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('EDOC_HEALTH_CHECK', true);

$status = array(
    'ok' => true,
    'app' => 'edoc',
    'php' => true,
    'database' => false
);

include __DIR__ . '/connection.php';

if (isset($database) && $database instanceof mysqli && empty($database->connect_error)) {
    $result = @$database->query('SELECT 1');
    if ($result) {
        $status['database'] = true;
        $result->free();
    }
}

$status['ssl'] = !empty($useSsl);
$status['host_configured'] = (isset($servername) && $servername !== '' && strcasecmp($servername, 'localhost') !== 0 && $servername !== '127.0.0.1');
$status['port'] = isset($port) ? $port : 0;
if (isset($database) && $database instanceof mysqli && !empty($database->connect_errno)) {
    $status['mysql_errno'] = (int) $database->connect_errno;
}

$status['ok'] = (bool) $status['database'];
$status['tls_requested'] = !empty($useSsl);
$status['ca_configured'] = ($caFile !== '');
http_response_code($status['database'] ? 200 : 503);

echo json_encode($status);
