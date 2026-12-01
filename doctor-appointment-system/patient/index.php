<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
edoc_booking_ensure($database);

$today = date('Y-m-d');
$now = date('H:i:s');
$st = $database->prepare(
    'SELECT appointment.appoid, schedule.scheduledate, schedule.scheduletime, doctor.docname,
            specialties.id AS spec_id, specialties.sname, appointment.cancelled_at
     FROM appointment
     INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid
     INNER JOIN doctor ON schedule.docid = doctor.docid
     INNER JOIN specialties ON doctor.specialties = specialties.id
     WHERE appointment.pid = ? AND appointment.cancelled_at IS NULL
       AND (schedule.scheduledate > ? OR (schedule.scheduledate = ? AND schedule.scheduletime > ?))
     ORDER BY schedule.scheduledate ASC, schedule.scheduletime ASC
     LIMIT 1'
);
$st->bind_param('isss', $userid, $today, $today, $now);
$st->execute();
$next = $st->get_result()->fetch_assoc();
$st->close();

edoc_app_start(edoc_t('patient_panel'), 'p', $username !== '' ? $username : edoc_t('my_account'), $useremail, 'index.php');
if ($username !== '') {
    echo '<p class="edoc-welcome">' . edoc_h(edoc_t('welcome_name')) . '، ' . edoc_h($username) . '</p>';
} else {
    echo '<p class="edoc-welcome">' . edoc_h(edoc_t('welcome_you')) . '</p>';
}

if ($next) {
    echo '<div class="edoc-appt-hero">';
    echo '<p class="edoc-kicker">' . edoc_h(edoc_t('upcoming_appt')) . '</p>';
    echo '<h2>' . edoc_h($next['docname']) . '</h2>';
    echo '<p>' . edoc_h(edoc_specialty_label((int) $next['spec_id'], $next['sname'])) . '</p>';
    echo '<p class="edoc-appt-when">' . edoc_h(edoc_format_date($next['scheduledate'])) . ' · ' . edoc_h(edoc_format_time($next['scheduletime'])) . '</p>';
    echo '<p>' . edoc_h(edoc_t('book_ref_help')) . ': <strong>' . edoc_h(edoc_booking_ref((int) $next['appoid'])) . '</strong></p>';
    echo edoc_status_pill('upcoming');
    echo '<div class="edoc-hero-actions">';
    echo '<a class="edoc-btn edoc-btn-primary" href="appointment.php">' . edoc_h(edoc_t('appt_details')) . '</a>';
    echo '<form method="post" action="delete-appointment.php" class="edoc-inline-form" onsubmit="return confirm(\'' . edoc_h(edoc_t('cancel_confirm')) . '\');">';
    echo edoc_csrf_field();
    echo '<input type="hidden" name="id" value="' . (int) $next['appoid'] . '">';
    echo '<button class="edoc-btn edoc-btn-danger" type="submit">' . edoc_h(edoc_t('cancel')) . '</button>';
    echo '</form></div></div>';
} else {
    echo '<div class="edoc-empty">';
    echo '<h2>' . edoc_h(edoc_t('no_upcoming_short')) . '</h2>';
    echo '<a class="edoc-btn edoc-btn-primary edoc-btn-lg" href="book.php">' . edoc_h(edoc_t('book_now')) . '</a>';
    echo '</div>';
}
edoc_app_end();
