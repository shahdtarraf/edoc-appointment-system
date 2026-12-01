<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
edoc_booking_ensure($database);
$res = $database->query(
    'SELECT a.appoid, a.apponum, a.cancelled_at, p.pname, p.pemail, d.docname, s.title, s.scheduledate, s.scheduletime
     FROM appointment a
     INNER JOIN patient p ON a.pid = p.pid
     INNER JOIN schedule s ON a.scheduleid = s.scheduleid
     INNER JOIN doctor d ON s.docid = d.docid
     ORDER BY a.appoid DESC LIMIT 150'
);
edoc_app_start(edoc_t('booked_appts'), 'a', $username, $useremail, 'schedule.php');
echo '<p><a class="edoc-btn edoc-btn-soft" href="schedule.php">' . edoc_h(edoc_t('sessions')) . '</a></p>';
echo '<div class="edoc-table-wrap"><table class="edoc-table"><tr><th>' . edoc_h(edoc_t('book_ref_help')) . '</th><th>' . edoc_h(edoc_t('patients')) . '</th><th>' . edoc_h(edoc_t('doctor_name')) . '</th><th>' . edoc_h(edoc_t('session_date')) . '</th><th>' . edoc_h(edoc_t('book_status')) . '</th></tr>';
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $kind = edoc_booking_lifecycle($row['scheduledate'], $row['scheduletime'], $row['cancelled_at']);
        echo '<tr><td>' . edoc_h(edoc_booking_ref((int) $row['appoid'])) . '</td>';
        echo '<td>' . edoc_h(edoc_person_label($row['pname'], $row['pemail'])) . '</td>';
        echo '<td>' . edoc_h($row['docname']) . '</td>';
        echo '<td>' . edoc_h(edoc_format_date($row['scheduledate'])) . ' ' . edoc_h(edoc_format_time($row['scheduletime'])) . '</td>';
        echo '<td>' . edoc_status_pill($kind) . '</td></tr>';
    }
}
echo '</table></div>';
edoc_app_end();
