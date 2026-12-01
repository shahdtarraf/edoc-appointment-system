<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
edoc_booking_ensure($database);
$docidStr = (string) $userid;
$stmt = $database->prepare(
    'SELECT a.appoid, a.appodate, a.cancelled_at, s.title, s.scheduledate, s.scheduletime, p.pname, p.pemail
     FROM appointment a
     INNER JOIN schedule s ON a.scheduleid = s.scheduleid
     INNER JOIN patient p ON a.pid = p.pid
     WHERE s.docid = ?
     ORDER BY s.scheduledate DESC, s.scheduletime DESC'
);
$stmt->bind_param('s', $docidStr);
$stmt->execute();
$res = $stmt->get_result();
edoc_app_start(edoc_t('booked_appts'), 'd', $username, $useremail, 'appointment.php');
echo '<div class="edoc-table-wrap"><table class="edoc-table"><tr>';
echo '<th>' . edoc_h(edoc_t('session_date')) . '</th><th>' . edoc_h(edoc_t('session_time')) . '</th>';
echo '<th>' . edoc_h(edoc_t('patient')) . '</th><th>' . edoc_h(edoc_t('book_status')) . '</th></tr>';
$n = 0;
while ($row = $res->fetch_assoc()) {
    $n++;
    $kind = edoc_booking_lifecycle($row['scheduledate'], $row['scheduletime'], $row['cancelled_at']);
    echo '<tr><td>' . edoc_h(edoc_format_date($row['scheduledate'])) . '</td>';
    echo '<td>' . edoc_h(edoc_format_time($row['scheduletime'])) . '</td>';
    echo '<td>' . edoc_h(edoc_person_label($row['pname'], $row['pemail'])) . '</td>';
    echo '<td>' . edoc_status_pill($kind) . '</td></tr>';
}
echo '</table></div>';
if ($n === 0) {
    edoc_empty(edoc_t('empty_bookings'), edoc_t('no_upcoming_short'));
}
edoc_app_end();
