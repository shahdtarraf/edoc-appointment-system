<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !edoc_csrf_verify()) {
    header('location: appointment.php');
    exit;
}
$id = filter_var(isset($_POST['id']) ? $_POST['id'] : 0, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('location: appointment.php');
    exit;
}
edoc_booking_cancel($database, $userid, $id);
header('location: appointment.php');
exit;
