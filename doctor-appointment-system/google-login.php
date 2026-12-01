<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/includes/layout.php';
edoc_bootstrap(true);
require_once __DIR__ . '/includes/google_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('ok' => false));
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}
if (is_array($data) && isset($data['csrf_token'])) {
    $_POST['csrf_token'] = $data['csrf_token'];
}
if (!edoc_csrf_verify()) {
    http_response_code(403);
    echo json_encode(array('ok' => false));
    exit;
}

$token = isset($data['id_token']) ? (string) $data['id_token'] : '';
$result = edoc_google_login_patient($database, $token);
if (empty($result['ok'])) {
    http_response_code(401);
    echo json_encode(array('ok' => false));
    exit;
}

if (!session_regenerate_id(true)) {
    http_response_code(500);
    echo json_encode(array('ok' => false));
    exit;
}
$_SESSION['user'] = $result['email'];
$_SESSION['usertype'] = 'p';
$_SESSION['display_name'] = $result['name'];
echo json_encode(array('ok' => true, 'redirect' => 'patient/index.php'));
