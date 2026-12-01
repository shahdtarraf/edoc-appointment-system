<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$sql = 'SELECT appointment.appoid, appointment.apponum, appointment.appodate,
               schedule.title, schedule.scheduledate, schedule.scheduletime,
               doctor.docname, specialties.id AS spec_id, specialties.sname
        FROM appointment
        INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid
        INNER JOIN doctor ON schedule.docid = doctor.docid
        INNER JOIN specialties ON doctor.specialties = specialties.id
        WHERE appointment.appoid = ? AND appointment.pid = ? LIMIT 1';
$stmt = $database->prepare($sql);
$stmt->bind_param('ii', $id, $userid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

edoc_app_start(edoc_t('book_done_title'), 'p', $username, $useremail, 'appointment.php');
if (!$row) {
    edoc_alert('error', edoc_t('status_err'));
    echo '<a class="edoc-btn edoc-btn-primary" href="appointment.php">' . edoc_h(edoc_t('my_bookings')) . '</a>';
} else {
    echo '<div class="edoc-confirm">';
    echo '<p class="edoc-confirm-kicker">' . edoc_h(edoc_t('book_done_title')) . '</p>';
    echo '<p class="edoc-confirm-ref">' . edoc_h(edoc_booking_ref((int) $row['appoid'])) . '</p>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('book_ref_help')) . '</p>';
    echo '<dl class="edoc-review">';
    echo '<dt>' . edoc_h(edoc_t('doctor')) . '</dt><dd>' . edoc_h($row['docname']) . '</dd>';
    echo '<dt>' . edoc_h(edoc_t('nav_specialties')) . '</dt><dd>' . edoc_h(edoc_specialty_label((int) $row['spec_id'], $row['sname'])) . '</dd>';
    echo '<dt>' . edoc_h(edoc_t('session_date')) . '</dt><dd>' . edoc_h(edoc_format_date($row['scheduledate'])) . '</dd>';
    echo '<dt>' . edoc_h(edoc_t('session_time')) . '</dt><dd>' . edoc_h(substr($row['scheduletime'], 0, 5)) . '</dd>';
    echo '<dt>' . edoc_h(edoc_t('book_status')) . '</dt><dd>' . edoc_h(edoc_t('book_status_ok')) . '</dd>';
    echo '</dl>';
    echo '<a class="edoc-btn edoc-btn-primary" href="appointment.php">' . edoc_h(edoc_t('my_bookings')) . '</a> ';
    echo '<a class="edoc-btn edoc-btn-soft" href="index.php">' . edoc_h(edoc_t('go_dashboard')) . '</a>';
    echo '</div>';
}
edoc_app_end();
