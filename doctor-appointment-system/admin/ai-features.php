<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/assistant_client.php';
require_once dirname(__DIR__) . '/noshow_client.php';
require_once dirname(__DIR__) . '/noshow_adapter.php';

$noshowHosted = edoc_noshow_is_configured();
if ($noshowHosted) {
    edoc_noshow_ensure_table($database);
}

$notice = '';
$noticeKind = 'ok';
$scanCounts = null;
if ($noshowHosted && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['shadow_scan'])) {
    if (!edoc_csrf_verify()) {
        $notice = edoc_t('status_err');
        $noticeKind = 'error';
    } else {
        $scanCounts = edoc_noshow_shadow_scan($database, 25);
        $notice = edoc_t('ai_shadow_ran') . ' ' . (int) $scanCounts['written']
            . ' — ' . edoc_t('f03_scored_n') . ' ' . (int) $scanCounts['scored']
            . ' — ' . edoc_t('f03_failed_n') . ' ' . (int) $scanCounts['failed'];
        if ((int) $scanCounts['written'] < 1) {
            $noticeKind = 'error';
            $notice = edoc_t('f03_scan_none');
        }
    }
}

$h1 = edoc_ai_health('AI_SERVICE_URL', '/health');
$h2 = edoc_ai_health('ASSISTANT_URL', '/health');
$h3 = $noshowHosted
    ? edoc_ai_health('NOSHOW_URL', '/health')
    : array('ok' => false, 'error' => 'not_configured');

$filterDoc = isset($_GET['docid']) ? (int) $_GET['docid'] : 0;
$filterDay = isset($_GET['day']) ? (string) $_GET['day'] : '';
$filterBand = isset($_GET['band']) ? (string) $_GET['band'] : '';
$filterStatus = isset($_GET['st']) ? (string) $_GET['st'] : '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDay)) {
    $filterDay = '';
}
$allowedBands = array('low', 'medium', 'high');
if (!in_array($filterBand, $allowedBands, true)) {
    $filterBand = '';
}
$allowedStatus = array('scored', 'not_scored');
if (!in_array($filterStatus, $allowedStatus, true)) {
    $filterStatus = '';
}

edoc_app_start(edoc_t('ai_board_title'), 'a', $username, $useremail, 'ai-features.php');
echo '<p class="edoc-f03-disclaimer">' . edoc_h(edoc_t('f03_disclaimer')) . '</p>';
echo '<details class="edoc-legal"><summary>' . edoc_h(edoc_t('f03_more_info')) . '</summary><p class="edoc-muted">' . edoc_h(edoc_t('ai_shadow_help')) . '</p></details>';
if ($notice !== '') {
    edoc_alert($noticeKind, $notice);
}

function edoc_ai_status_card($title, $payload, $kind)
{
    $ok = is_array($payload) && !empty($payload['ok']);
    $label = $ok ? edoc_t('ai_live') : edoc_t('ai_wip');
    if ($kind === 'noshow') {
        if (!empty($payload['error']) && $payload['error'] === 'not_configured') {
            $label = edoc_t('ai_f5_not_hosted');
        } elseif ($ok) {
            $label = edoc_t('f03_experimental');
        } else {
            $label = edoc_t('f03_service_down');
        }
    }
    echo '<div class="edoc-card">';
    echo '<span class="edoc-badge ' . ($ok ? 'edoc-badge-live' : 'edoc-badge-wip') . '">' . edoc_h($label) . '</span>';
    echo '<h3>' . edoc_h($title) . '</h3>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_checked_at')) . ': ' . edoc_h(date('H:i:s')) . '</p>';
    if (isset($payload['documents'])) {
        echo '<p>' . edoc_h(edoc_t('f03_docs')) . ': ' . (int) $payload['documents'] . '</p>';
    }
    if (isset($payload['n_specialties'])) {
        echo '<p>' . edoc_h(edoc_t('nav_specialties')) . ': ' . (int) $payload['n_specialties'] . '</p>';
    }
    if (array_key_exists('ready_for_inference', $payload)) {
        echo '<p>' . edoc_h(edoc_t('f03_model_loaded')) . ': '
            . edoc_h(!empty($payload['ready_for_inference']) ? edoc_t('yes') : edoc_t('no')) . '</p>';
    }
    if (isset($payload['mode'])) {
        echo '<p>' . edoc_h(edoc_t('f03_mode')) . ': ' . edoc_h((string) $payload['mode']) . '</p>';
    }
    if (isset($payload['model_version'])) {
        echo '<p class="edoc-muted">' . edoc_h((string) $payload['model_version']) . '</p>';
    }
    if (isset($payload['license'])) {
        echo '<p class="edoc-muted">' . edoc_h((string) $payload['license']) . '</p>';
    }
    if (isset($payload['fairness_note'])) {
        echo '<p class="edoc-muted">' . edoc_h((string) $payload['fairness_note']) . '</p>';
    }
    echo '</div>';
}

echo '<div class="edoc-grid">';
edoc_ai_status_card(edoc_t('ai_f1'), $h1, 'f1');
edoc_ai_status_card(edoc_t('ai_assist_card'), $h2, 'assist');
edoc_ai_status_card(edoc_t('ai_f5'), $h3, 'noshow');
echo '</div>';

echo '<div class="edoc-card" style="margin-top:16px">';
echo '<h2>' . edoc_h(edoc_t('ai_f2')) . ' / ' . edoc_h(edoc_t('ai_f3')) . ' / ' . edoc_h(edoc_t('ai_f4')) . '</h2>';
echo '<p>' . edoc_h(edoc_t('ai_no_fake')) . '</p></div>';

if (!$noshowHosted) {
    echo '<div class="edoc-card" style="margin-top:16px">';
    echo '<h2>' . edoc_h(edoc_t('ai_shadow_title')) . '</h2>';
    echo '<p>' . edoc_h(edoc_t('ai_f5_not_hosted_help')) . '</p></div>';
    edoc_app_end();
    return;
}

echo '<div class="edoc-card" style="margin-top:16px">';
echo '<h2>' . edoc_h(edoc_t('ai_shadow_title')) . '</h2>';
$cnt = $database->query("SELECT COUNT(*) AS n, SUM(status='not_scored') AS skipped, SUM(status='scored') AS scored FROM ai_noshow_shadow");
if ($cnt) {
    $c = $cnt->fetch_assoc();
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('f03_rows')) . ': ' . (int) $c['n']
        . ' · ' . edoc_h(edoc_t('f03_scored_n')) . ' ' . (int) $c['scored']
        . ' · ' . edoc_h(edoc_t('f03_failed_n')) . ' ' . (int) $c['skipped'] . '</p>';
}
echo '<form method="post" class="edoc-shadow-scan" id="edoc-shadow-scan">';
echo edoc_csrf_field();
echo '<button class="edoc-btn edoc-btn-primary edoc-btn-lg" type="submit" name="shadow_scan" value="1" data-once="1">'
    . edoc_h(edoc_t('ai_shadow_run')) . '</button>';
echo '</form>';

$docs = $database->query('SELECT docid, docname FROM doctor ORDER BY docname');
echo '<form class="edoc-filters" method="get" action="ai-features.php">';
echo '<label class="edoc-label">' . edoc_h(edoc_t('doctor')) . '<select class="edoc-field" name="docid">';
echo '<option value="0">' . edoc_h(edoc_t('f03_all_doctors')) . '</option>';
if ($docs) {
    while ($d = $docs->fetch_assoc()) {
        $sel = ((int) $d['docid'] === $filterDoc) ? ' selected' : '';
        echo '<option value="' . (int) $d['docid'] . '"' . $sel . '>' . edoc_h($d['docname']) . '</option>';
    }
}
echo '</select></label>';
echo '<label class="edoc-label">' . edoc_h(edoc_t('session_date')) . '<input class="edoc-field" type="date" name="day" value="' . edoc_h($filterDay) . '"></label>';
echo '<label class="edoc-label">' . edoc_h(edoc_t('f03_band')) . '<select class="edoc-field" name="band">';
echo '<option value="">' . edoc_h(edoc_t('f03_all_bands')) . '</option>';
foreach ($allowedBands as $b) {
    $sel = ($filterBand === $b) ? ' selected' : '';
    echo '<option value="' . edoc_h($b) . '"' . $sel . '>' . edoc_h(edoc_t('f03_' . $b)) . '</option>';
}
echo '</select></label>';
echo '<label class="edoc-label">' . edoc_h(edoc_t('f03_eval_status')) . '<select class="edoc-field" name="st">';
echo '<option value="">' . edoc_h(edoc_t('f03_all_status')) . '</option>';
echo '<option value="scored"' . ($filterStatus === 'scored' ? ' selected' : '') . '>' . edoc_h(edoc_t('f03_scored')) . '</option>';
echo '<option value="not_scored"' . ($filterStatus === 'not_scored' ? ' selected' : '') . '>' . edoc_h(edoc_t('f03_failed')) . '</option>';
echo '</select></label>';
echo '<button class="edoc-btn edoc-btn-soft" type="submit">' . edoc_h(edoc_t('apply_filters')) . '</button>';
echo '<a class="edoc-btn edoc-btn-soft" href="ai-features.php">' . edoc_h(edoc_t('reset_filters')) . '</a>';
echo '</form>';

$sql = 'SELECT s.shadow_id, s.appoid, s.status, s.skip_reason, s.calibrated_score, s.risk_band,
               s.recommended_admin_action, s.model_version, s.ood_warnings, s.scored_at,
               sch.scheduledate, d.docid, d.docname
        FROM ai_noshow_shadow s
        INNER JOIN appointment a ON a.appoid = s.appoid
        INNER JOIN schedule sch ON sch.scheduleid = a.scheduleid
        INNER JOIN doctor d ON d.docid = sch.docid
        WHERE 1=1';
$types = '';
$params = array();
if ($filterDoc > 0) {
    $sql .= ' AND d.docid = ?';
    $types .= 'i';
    $params[] = $filterDoc;
}
if ($filterDay !== '') {
    $sql .= ' AND sch.scheduledate = ?';
    $types .= 's';
    $params[] = $filterDay;
}
if ($filterBand !== '') {
    $sql .= ' AND s.risk_band = ?';
    $types .= 's';
    $params[] = $filterBand;
}
if ($filterStatus !== '') {
    $sql .= ' AND s.status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
$sql .= ' ORDER BY s.shadow_id DESC LIMIT 50';
$stmt = $database->prepare($sql);
if ($stmt && $types !== '') {
    edoc_stmt_bind($stmt, $types, $params);
}
$rows = array();
if ($stmt && $stmt->execute()) {
    $shadow = $stmt->get_result();
    while ($shadow && ($s = $shadow->fetch_assoc())) {
        $rows[] = $s;
    }
}
if ($stmt) {
    $stmt->close();
}

echo '<p class="edoc-muted">' . edoc_h(edoc_t('f03_filter_count')) . ': ' . count($rows) . '</p>';
echo '<div class="edoc-table-wrap" style="margin-top:12px"><table class="edoc-table"><tr>';
echo '<th>' . edoc_h(edoc_t('f03_id')) . '</th><th>' . edoc_h(edoc_t('f03_appt')) . '</th>';
echo '<th>' . edoc_h(edoc_t('doctor')) . '</th><th>' . edoc_h(edoc_t('session_date')) . '</th>';
echo '<th>' . edoc_h(edoc_t('f03_eval_status')) . '</th><th>' . edoc_h(edoc_t('f03_band')) . '</th>';
echo '<th>' . edoc_h(edoc_t('f03_score')) . '</th><th>' . edoc_h(edoc_t('f03_scored_at')) . '</th></tr>';
foreach ($rows as $s) {
    $cls = edoc_noshow_band_key($s['status'], $s['risk_band']);
    echo '<tr class="edoc-risk-row edoc-risk-' . edoc_h($cls) . '">';
    echo '<td>' . (int) $s['shadow_id'] . '</td><td>' . (int) $s['appoid'] . '</td>';
    echo '<td>' . edoc_h($s['docname']) . '</td><td>' . edoc_h($s['scheduledate']) . '</td>';
    echo '<td>' . edoc_h($s['status'] === 'scored' ? edoc_t('f03_scored') : edoc_t('f03_failed')) . '</td>';
    echo '<td><span class="edoc-risk-pill edoc-risk-' . edoc_h($cls) . '">' . edoc_h(edoc_noshow_band_label($s['status'], $s['risk_band'])) . '</span></td>';
    echo '<td>' . edoc_h((string) $s['calibrated_score']) . '</td>';
    echo '<td>' . edoc_h((string) $s['scored_at']) . '</td></tr>';
}
echo '</table></div></div>';
echo '<script>document.getElementById("edoc-shadow-scan")&&document.getElementById("edoc-shadow-scan").addEventListener("submit",function(){var b=this.querySelector("[data-once]");if(b){b.setAttribute("aria-busy","true");b.style.pointerEvents="none";b.textContent=' . json_encode(edoc_t('loading')) . ';}});</script>';
edoc_app_end();
