<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
edoc_booking_ensure($database);

$sql = 'SELECT appointment.appoid, appointment.appodate, appointment.cancelled_at,
               schedule.title, schedule.scheduledate, schedule.scheduletime, doctor.docname,
               specialties.id AS spec_id, specialties.sname
        FROM appointment
        INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid
        INNER JOIN doctor ON schedule.docid = doctor.docid
        INNER JOIN specialties ON doctor.specialties = specialties.id
        WHERE appointment.pid = ?
        ORDER BY schedule.scheduledate DESC, schedule.scheduletime DESC';
$stmt = $database->prepare($sql);
$stmt->bind_param('i', $userid);
$stmt->execute();
$res = $stmt->get_result();
$groups = array('upcoming' => array(), 'past' => array(), 'cancelled' => array());
while ($row = $res->fetch_assoc()) {
    $kind = edoc_booking_lifecycle($row['scheduledate'], $row['scheduletime'], $row['cancelled_at']);
    $groups[$kind][] = $row;
}
$stmt->close();

edoc_app_start(edoc_t('my_bookings'), 'p', $username, $useremail, 'appointment.php');
if (isset($_GET['action']) && $_GET['action'] === 'booking-added') {
    edoc_alert('ok', edoc_t('status_ok'));
}
echo '<p><a class="edoc-btn edoc-btn-primary" href="book.php">' . edoc_h(edoc_t('book_now')) . '</a></p>';

$any = $groups['upcoming'] || $groups['past'] || $groups['cancelled'];
if (!$any) {
    edoc_empty(edoc_t('empty_bookings'), edoc_t('no_upcoming_short'), 'book.php', edoc_t('book_now'));
} else {
    foreach (array('upcoming' => 'book_group_upcoming', 'past' => 'book_group_past', 'cancelled' => 'book_group_cancelled') as $kind => $titleKey) {
        if (!$groups[$kind]) {
            continue;
        }
        echo '<h2>' . edoc_h(edoc_t($titleKey)) . '</h2>';
        echo '<div class="edoc-table-wrap"><table class="edoc-table"><tr>';
        echo '<th>' . edoc_h(edoc_t('doctor')) . '</th><th>' . edoc_h(edoc_t('specialty')) . '</th>';
        echo '<th>' . edoc_h(edoc_t('session_date')) . '</th><th>' . edoc_h(edoc_t('session_time')) . '</th>';
        echo '<th>' . edoc_h(edoc_t('book_status')) . '</th><th></th></tr>';
        foreach ($groups[$kind] as $row) {
            echo '<tr>';
            echo '<td>' . edoc_h($row['docname']) . '</td>';
            echo '<td>' . edoc_h(edoc_specialty_label((int) $row['spec_id'], $row['sname'])) . '</td>';
            echo '<td>' . edoc_h(edoc_format_date($row['scheduledate'])) . '</td>';
            echo '<td>' . edoc_h(edoc_format_time($row['scheduletime'])) . '</td>';
            echo '<td>' . edoc_status_pill($kind) . '</td><td>';
            echo '<span class="edoc-muted">' . edoc_h(edoc_booking_ref((int) $row['appoid'])) . '</span> ';
            if ($kind === 'upcoming') {
                echo '<form method="post" action="delete-appointment.php" class="edoc-inline-form" onsubmit="return confirm(\'' . edoc_h(edoc_t('cancel_confirm')) . '\');">';
                echo edoc_csrf_field();
                echo '<input type="hidden" name="id" value="' . (int) $row['appoid'] . '">';
                echo '<button class="edoc-btn edoc-btn-danger" type="submit">' . edoc_h(edoc_t('cancel')) . '</button></form>';
            }
            echo '</td></tr>';
        }
        echo '</table></div>';
    }
}
edoc_app_end();
