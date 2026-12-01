<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/noshow_client.php';
require_once dirname(__DIR__) . '/noshow_adapter.php';

$noshowHosted = edoc_noshow_is_configured();
edoc_app_start(edoc_t('ai_f5'), 'd', $username, $useremail, 'ai-features.php');
echo '<p class="edoc-f03-disclaimer">' . edoc_h(edoc_t('f03_disclaimer')) . '</p>';
echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_shadow_help')) . '</p>';

if (!$noshowHosted) {
    echo '<div class="edoc-card"><p>' . edoc_h(edoc_t('ai_f5_not_hosted_help')) . '</p></div>';
    edoc_app_end();
    return;
}

edoc_noshow_ensure_table($database);
$filterDay = isset($_GET['day']) ? (string) $_GET['day'] : '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDay)) {
    $filterDay = '';
}

$docidStr = (string) $userid;
$sql = 'SELECT a.appoid, sch.scheduledate, sch.scheduletime, p.pname,
               sh.status, sh.calibrated_score, sh.risk_band, sh.skip_reason, sh.scored_at
        FROM appointment a
        INNER JOIN schedule sch ON a.scheduleid = sch.scheduleid
        INNER JOIN patient p ON a.pid = p.pid
        LEFT JOIN (
            SELECT s1.appoid, s1.status, s1.calibrated_score, s1.risk_band, s1.skip_reason, s1.scored_at
            FROM ai_noshow_shadow s1
            INNER JOIN (
                SELECT appoid, MAX(shadow_id) AS mx FROM ai_noshow_shadow GROUP BY appoid
            ) latest ON latest.mx = s1.shadow_id
        ) sh ON sh.appoid = a.appoid
        WHERE sch.docid = ?';
$types = 's';
$params = array($docidStr);
if ($filterDay !== '') {
    $sql .= ' AND sch.scheduledate = ?';
    $types .= 's';
    $params[] = $filterDay;
}
$sql .= ' ORDER BY CASE WHEN sh.risk_band = \'high\' THEN 0 ELSE 1 END, sch.scheduledate DESC, sch.scheduletime DESC
          LIMIT 40';
$stmt = $database->prepare($sql);
if ($stmt === false) {
    echo '<div class="edoc-card"><p>' . edoc_h(edoc_t('ai_f5_not_hosted_help')) . '</p></div>';
    edoc_app_end();
    return;
}
edoc_stmt_bind($stmt, $types, $params);
$stmt->execute();
$res = $stmt->get_result();

echo '<form class="edoc-filters" method="get">';
echo '<label class="edoc-label">' . edoc_h(edoc_t('session_date')) . '<input class="edoc-field" type="date" name="day" value="' . edoc_h($filterDay) . '"></label>';
echo '<button class="edoc-btn edoc-btn-soft" type="submit">' . edoc_h(edoc_t('apply_filters')) . '</button>';
echo '<a class="edoc-btn edoc-btn-soft" href="ai-features.php">' . edoc_h(edoc_t('reset_filters')) . '</a>';
echo '</form>';

echo '<div class="edoc-table-wrap"><table class="edoc-table"><tr>';
echo '<th>' . edoc_h(edoc_t('patient')) . '</th><th>' . edoc_h(edoc_t('session_date')) . '</th>';
echo '<th>' . edoc_h(edoc_t('book_status')) . '</th><th>' . edoc_h(edoc_t('ai_f5')) . '</th>';
echo '<th>' . edoc_h(edoc_t('f03_scored_at')) . '</th></tr>';
$n = 0;
while ($row = $res->fetch_assoc()) {
    $n++;
    $status = (string) $row['status'];
    $band = (string) $row['risk_band'];
    $key = edoc_noshow_band_key($status, $band);
    echo '<tr class="edoc-risk-row edoc-risk-' . edoc_h($key) . '">';
    echo '<td>' . edoc_h($row['pname']) . '</td>';
    echo '<td>' . edoc_h($row['scheduledate']) . ' ' . edoc_h(substr((string) $row['scheduletime'], 0, 5)) . '</td>';
    echo '<td>' . edoc_h(edoc_t('book_status_ok')) . '</td>';
    $shortMap = array('low' => 'f03_low_short', 'medium' => 'f03_med_short', 'high' => 'f03_high_short', 'pending' => 'f03_pending', 'failed' => 'f03_failed');
    $lab = isset($shortMap[$key]) ? $shortMap[$key] : 'f03_pending';
    echo '<td><span class="edoc-risk-pill edoc-risk-' . edoc_h($key) . '">' . edoc_h(edoc_t($lab)) . '</span>';
    if ($status === 'scored' && $row['calibrated_score'] !== null && $row['calibrated_score'] !== '') {
        echo '<span class="edoc-muted"> · ' . edoc_h((string) $row['calibrated_score']) . '</span>';
    }
    echo '</td>';
    echo '<td>' . edoc_h($row['scored_at'] ? (string) $row['scored_at'] : '—') . '</td>';
    echo '</tr>';
}
echo '</table></div>';
if ($n === 0) {
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('empty_bookings')) . '</p>';
}
$stmt->close();
edoc_app_end();
