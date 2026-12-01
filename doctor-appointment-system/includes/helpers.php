<?php

function edoc_prefix()
{
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    if (preg_match('#/(patient|doctor|admin)/#', $script)) {
        return '../';
    }
    return '';
}

function edoc_stmt_bind($stmt, $types, $params)
{
    if ($stmt === false || $types === '') {
        return;
    }
    $bind = array($types);
    foreach ($params as $k => $_) {
        $bind[] = &$params[$k];
    }
    call_user_func_array(array($stmt, 'bind_param'), $bind);
}

function edoc_has_column($database, $table, $column)
{
    static $cache = array();
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $cache[$key] = false;
    if (!($database instanceof mysqli) || $database->connect_error) {
        return false;
    }
    $stmt = $database->prepare(
        'SELECT COUNT(*) AS c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('ss', $table, $column);
    if ($stmt->execute()) {
        $row = $stmt->get_result()->fetch_assoc();
        $cache[$key] = isset($row['c']) && (int) $row['c'] > 0;
    }
    $stmt->close();
    return $cache[$key];
}

function edoc_avatar_html($name)
{
    $name = trim((string) $name);
    $parts = preg_split('/\s+/', $name);
    $first = isset($parts[0]) ? $parts[0] : 'E';
    $second = isset($parts[1]) ? $parts[1] : 'D';
    $a = strtoupper(substr($first, 0, 1));
    $b = strtoupper(substr($second, 0, 1));
    if ($a === '') {
        $a = 'E';
    }
    if ($b === '') {
        $b = 'D';
    }
    $hue = abs(crc32($name)) % 50 + 150;
    $bg = 'hsl(' . $hue . ',42%,88%)';
    $fg = 'hsl(' . $hue . ',38%,28%)';
    return '<span class="edoc-avatar" style="background:' . $bg . ';color:' . $fg . '">' . edoc_h($a . $b) . '</span>';
}

function edoc_demo_badge($kind = 'doctor')
{
    $role = isset($_SESSION['usertype']) ? $_SESSION['usertype'] : '';
    if ($role !== 'a') {
        return '';
    }
    if ($kind === 'appointment') {
        return '<span class="edoc-badge edoc-badge-demo">' . edoc_h(edoc_t('badge_demo_appt')) . '</span>';
    }
    if ($kind === 'session') {
        return '<span class="edoc-badge edoc-badge-demo">' . edoc_h(edoc_t('badge_demo_session')) . '</span>';
    }
    return '<span class="edoc-badge edoc-badge-demo">' . edoc_h(edoc_t('badge_demo_doctor')) . '</span>';
}

function edoc_empty($title, $text, $href = '', $cta = '')
{
    echo '<div class="edoc-empty">';
    echo '<div class="edoc-empty-icon">◇</div>';
    echo '<h3>' . edoc_h($title) . '</h3>';
    echo '<p>' . edoc_h($text) . '</p>';
    if ($href !== '') {
        echo '<a class="edoc-btn edoc-btn-primary" href="' . edoc_h($href) . '">' . edoc_h($cta) . '</a>';
    }
    echo '</div>';
}

function edoc_alert($type, $message)
{
    echo '<div class="edoc-alert edoc-alert-' . edoc_h($type) . '">' . edoc_h($message) . '</div>';
}

function edoc_is_placeholder_person_name($name)
{
    $name = trim((string) $name);
    if ($name === '') {
        return true;
    }
    $lower = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    $blocked = array(
        'مريض تجريبي',
        'demo patient',
        'demo patient one',
        'demo patient two',
        'test patient',
        'sample patient',
    );
    if (in_array($lower, $blocked, true)) {
        return true;
    }
    if (strpos($lower, 'تجريب') !== false || strpos($lower, 'demo patient') !== false) {
        return true;
    }
    return false;
}

function edoc_format_date($date)
{
    $date = trim((string) $date);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) {
        return $date;
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $lang = function_exists('edoc_lang') ? edoc_lang() : 'ar';
    if ($lang !== 'ar') {
        return date('D j M Y', $ts);
    }
    $days = array('الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت');
    $months = array(
        1 => 'كانون الثاني', 2 => 'شباط', 3 => 'آذار', 4 => 'نيسان',
        5 => 'أيار', 6 => 'حزيران', 7 => 'تموز', 8 => 'آب',
        9 => 'أيلول', 10 => 'تشرين الأول', 11 => 'تشرين الثاني', 12 => 'كانون الأول',
    );
    $w = (int) date('w', $ts);
    $mo = (int) $m[2];
    $day = (int) $m[3];
    $month = isset($months[$mo]) ? $months[$mo] : $m[2];
    return $days[$w] . ' ' . $day . ' ' . $month;
}

function edoc_format_time($time)
{
    $time = trim((string) $time);
    if (strlen($time) >= 5) {
        return substr($time, 0, 5);
    }
    return $time;
}

function edoc_person_label($name, $email = '')
{
    $shown = edoc_patient_display_name($name, $email);
    if ($shown !== '') {
        return $shown;
    }
    return function_exists('edoc_t') ? edoc_t('patient') : '';
}

function edoc_status_pill($kind)
{
    $map = array(
        'upcoming' => array('st-upcoming', 'book_status_upcoming'),
        'past' => array('st-past', 'book_status_past'),
        'cancelled' => array('st-cancelled', 'book_status_cancelled'),
        'confirmed' => array('st-upcoming', 'book_status_ok'),
    );
    $row = isset($map[$kind]) ? $map[$kind] : array('st-past', 'book_status_ok');
    return '<span class="edoc-status ' . $row[0] . '">' . edoc_h(edoc_t($row[1])) . '</span>';
}

function edoc_patient_display_name($pname, $email = '')
{
    if (!empty($_SESSION['display_name'])) {
        $fromSession = trim((string) $_SESSION['display_name']);
        if ($fromSession !== '' && !edoc_is_placeholder_person_name($fromSession)) {
            return $fromSession;
        }
    }
    $pname = trim((string) $pname);
    if ($pname !== '' && !edoc_is_placeholder_person_name($pname)) {
        return $pname;
    }
    return '';
}

function edoc_google_client_id()
{
    if (!function_exists('edoc_env')) {
        return '';
    }
    $id = edoc_env('GOOGLE_CLIENT_ID');
    return is_string($id) ? trim($id) : '';
}

function edoc_require_role($role)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $prefix = edoc_prefix();
    if (!isset($_SESSION['user']) || $_SESSION['user'] === '' || $_SESSION['usertype'] !== $role) {
        header('location: ' . $prefix . 'login.php');
        exit;
    }
}
