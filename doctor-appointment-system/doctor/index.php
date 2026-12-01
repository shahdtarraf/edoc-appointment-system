<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/noshow_adapter.php';
edoc_booking_ensure($database);
edoc_noshow_ensure_table($database);

$docidStr = (string) $userid;
$today = date('Y-m-d');
$specName = '';
$specId = (int) $userfetch['specialties'];
$sp = $database->prepare('SELECT sname FROM specialties WHERE id = ? LIMIT 1');
if ($sp) {
    $sp->bind_param('i', $specId);
    if ($sp->execute()) {
        $spRow = $sp->get_result()->fetch_assoc();
        if ($spRow) {
            $specName = (string) $spRow['sname'];
        }
    }
    $sp->close();
}

$viewDay = $today;
$todayRows = edoc_doctor_day_appointments($database, $docidStr, $today);
$usingFallbackDay = false;
if (!$todayRows) {
    $nx = $database->prepare(
        'SELECT MIN(sch.scheduledate) AS d FROM schedule sch
         INNER JOIN appointment a ON a.scheduleid = sch.scheduleid
         WHERE sch.docid = ? AND sch.scheduledate > ? AND a.cancelled_at IS NULL'
    );
    if ($nx) {
        $nx->bind_param('ss', $docidStr, $today);
        if ($nx->execute()) {
            $nr = $nx->get_result()->fetch_assoc();
            if ($nr && !empty($nr['d'])) {
                $viewDay = (string) $nr['d'];
                $todayRows = edoc_doctor_day_appointments($database, $docidStr, $viewDay);
                $usingFallbackDay = true;
            }
        }
        $nx->close();
    }
}

$capSql = $database->prepare(
    'SELECT COALESCE(SUM(sch.nop),0) AS cap,
            COALESCE(SUM((SELECT COUNT(*) FROM appointment a WHERE a.scheduleid = sch.scheduleid AND a.cancelled_at IS NULL)),0) AS booked
     FROM schedule sch WHERE sch.docid = ? AND sch.scheduledate = ?'
);
$cap = 0;
$bookedToday = 0;
if ($capSql) {
    $capSql->bind_param('ss', $docidStr, $today);
    if ($capSql->execute()) {
        $c = $capSql->get_result()->fetch_assoc();
        $cap = (int) $c['cap'];
        $bookedToday = (int) $c['booked'];
    }
    $capSql->close();
}
$upcomingN = 0;
$uq = $database->prepare(
    'SELECT COUNT(*) c FROM appointment a
     INNER JOIN schedule sch ON sch.scheduleid = a.scheduleid
     WHERE sch.docid = ? AND sch.scheduledate >= ? AND a.cancelled_at IS NULL'
);
if ($uq) {
    $uq->bind_param('ss', $docidStr, $today);
    if ($uq->execute()) {
        $upcomingN = (int) $uq->get_result()->fetch_assoc()['c'];
    }
    $uq->close();
}

edoc_app_start(edoc_t('doctor_panel'), 'd', $username, $useremail, 'index.php');
echo '<p class="edoc-welcome">' . edoc_h(edoc_t('welcome_name')) . '، ' . edoc_h($username) . '</p>';
echo '<p class="edoc-muted">' . edoc_h(edoc_specialty_label($specId, $specName)) . '</p>';
echo '<div class="edoc-stats">';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('stat_today')) . '</span><b>' . $bookedToday . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('stat_upcoming')) . '</span><b>' . $upcomingN . '</b></div>';
echo '<div class="edoc-stat"><span>' . edoc_h(edoc_t('stat_remaining')) . '</span><b>' . max(0, $cap - $bookedToday) . '</b></div>';
echo '</div>';

if ($usingFallbackDay) {
    echo '<div class="edoc-alert edoc-alert-info">' . edoc_h(edoc_t('no_today_next')) . ' ' . edoc_h(edoc_format_date($viewDay)) . '</div>';
    echo '<h2>' . edoc_h(edoc_t('next_work_day')) . '</h2>';
} else {
    echo '<h2>' . edoc_h(edoc_t('today_schedule')) . '</h2>';
}

if (!$todayRows) {
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('empty_bookings')) . '</p>';
} else {
    echo '<div class="edoc-table-wrap"><table class="edoc-table"><tr>';
    echo '<th>' . edoc_h(edoc_t('session_time')) . '</th><th>' . edoc_h(edoc_t('patient')) . '</th>';
    echo '<th>' . edoc_h(edoc_t('specialty')) . '</th><th>' . edoc_h(edoc_t('book_status')) . '</th>';
    echo '<th>' . edoc_h(edoc_t('ai_f5')) . '</th></tr>';
    foreach ($todayRows as $row) {
        echo '<tr>';
        echo '<td>' . edoc_h(edoc_format_time($row['scheduletime'])) . '</td>';
        echo '<td>' . edoc_h(edoc_person_label($row['pname'], $row['pemail'])) . '</td>';
        echo '<td>' . edoc_h(edoc_specialty_label((int) $row['spec_id'], $row['sname'])) . '</td>';
        echo '<td>' . edoc_status_pill('confirmed') . '</td>';
        $band = isset($row['risk_band']) ? (string) $row['risk_band'] : '';
        $stSh = isset($row['shadow_status']) ? (string) $row['shadow_status'] : '';
        if ($stSh === '' && $band === '') {
            echo '<td class="edoc-muted">' . edoc_h(edoc_t('f03_pending')) . '</td>';
        } else {
            $short = array('low' => 'f03_low_short', 'medium' => 'f03_med_short', 'high' => 'f03_high_short');
            $k = isset($short[$band]) ? $short[$band] : 'f03_pending';
            echo '<td><span class="edoc-risk-pill edoc-risk-' . edoc_h($band !== '' ? $band : 'pending') . '">' . edoc_h(edoc_t($k)) . '</span></td>';
        }
        echo '</tr>';
    }
    echo '</table></div>';
}
echo '<p class="edoc-muted">' . edoc_h(edoc_t('f03_disclaimer_short')) . '</p>';
echo '<p><a class="edoc-btn edoc-btn-soft" href="appointment.php">' . edoc_h(edoc_t('booked_appts')) . '</a> ';
echo '<a class="edoc-btn edoc-btn-soft" href="schedule.php">' . edoc_h(edoc_t('my_sessions')) . '</a> ';
echo '<a class="edoc-btn edoc-btn-soft" href="ai-features.php">' . edoc_h(edoc_t('ai_f5')) . '</a></p>';
edoc_app_end();
