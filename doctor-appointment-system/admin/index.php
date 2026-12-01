<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
edoc_booking_ensure($database);

$doctors = (int) $database->query('SELECT COUNT(*) c FROM doctor')->fetch_assoc()['c'];
$specs = (int) $database->query('SELECT COUNT(*) c FROM specialties')->fetch_assoc()['c'];
$patients = (int) $database->query('SELECT COUNT(*) c FROM patient')->fetch_assoc()['c'];
$sessions = (int) $database->query('SELECT COUNT(*) c FROM schedule')->fetch_assoc()['c'];
$bookings = (int) $database->query('SELECT COUNT(*) c FROM appointment WHERE cancelled_at IS NULL')->fetch_assoc()['c'];
$todayAppts = (int) $database->query(
    'SELECT COUNT(*) c FROM appointment a
     INNER JOIN schedule sch ON sch.scheduleid = a.scheduleid
     WHERE a.cancelled_at IS NULL AND sch.scheduledate = CURDATE()'
)->fetch_assoc()['c'];
$emptySlots = (int) $database->query(
    'SELECT COUNT(*) c FROM schedule sch
     WHERE sch.scheduledate >= CURDATE()
       AND NOT EXISTS (SELECT 1 FROM appointment a WHERE a.scheduleid = sch.scheduleid AND a.cancelled_at IS NULL)'
)->fetch_assoc()['c'];
$facilities = 0;
if (edoc_has_column($database, 'facility', 'facility_id')) {
    $facilities = (int) $database->query('SELECT COUNT(*) c FROM facility')->fetch_assoc()['c'];
}

edoc_app_start(edoc_t('admin'), 'a', $username, $useremail, 'index.php');
echo '<p class="edoc-welcome">' . edoc_h(edoc_t('welcome_name')) . '، ' . edoc_h($username) . '</p>';
echo '<div class="edoc-stats">';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('stat_today')) . '</span><b>' . $todayAppts . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('bookings_count')) . '</span><b>' . $bookings . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('stat_empty_slots')) . '</span><b>' . $emptySlots . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('doctors_count')) . '</span><b>' . $doctors . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('specs_count')) . '</span><b>' . $specs . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('patients')) . '</span><b>' . $patients . '</b></div>';
echo '</div>';

echo '<div class="edoc-ops">';
$ops = array(
    array('doctors.php', 'nav_staff', $doctors, 'add-new.php', 'add_doctor'),
    array('specialties.php', 'nav_specialties', $specs, '', ''),
    array('patient.php', 'users', $patients, '', ''),
    array('appointment.php', 'booked_appts', $bookings, '', ''),
    array('schedule.php', 'sessions', $sessions, 'add-session.php', 'add_session'),
    array('facilities.php', 'facilities', $facilities, '', ''),
    array('ai-features.php', 'ai_features', '', '', ''),
);
foreach ($ops as $op) {
    echo '<div class="edoc-ops-row">';
    echo '<a href="' . edoc_h($op[0]) . '"><strong>' . edoc_h(edoc_t($op[1])) . '</strong>';
    if ($op[2] !== '') {
        echo ' — ' . (int) $op[2];
    }
    echo '</a>';
    if ($op[3] !== '') {
        echo '<a class="edoc-btn edoc-btn-soft" href="' . edoc_h($op[3]) . '">' . edoc_h(edoc_t($op[4])) . '</a>';
    }
    echo '</div>';
}
echo '</div>';
edoc_app_end();
