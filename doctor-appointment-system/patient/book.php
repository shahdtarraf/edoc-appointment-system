<?php
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/ai_recommend_client.php';

$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
if ($step < 1 || $step > 5) {
    $step = 1;
}
$spec = isset($_GET['spec']) ? (int) $_GET['spec'] : 0;
$docid = isset($_GET['docid']) ? (int) $_GET['docid'] : 0;
$day = isset($_GET['day']) ? (string) $_GET['day'] : '';
$sid = isset($_GET['sid']) ? (int) $_GET['sid'] : 0;
$notice = '';
$suggest = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_book'])) {
    if (!edoc_csrf_verify()) {
        $notice = edoc_t('status_err');
        $step = 5;
    } else {
        $sid = filter_var(isset($_POST['scheduleid']) ? $_POST['scheduleid'] : 0, FILTER_VALIDATE_INT);
        $postedSpec = filter_var(isset($_POST['spec']) ? $_POST['spec'] : 0, FILTER_VALIDATE_INT);
        $result = edoc_booking_confirm(
            $database,
            $userid,
            $sid === false ? 0 : $sid,
            $postedSpec === false ? 0 : $postedSpec
        );
        if (!empty($result['ok'])) {
            header('Location: book-done.php?id=' . (int) $result['appoid']);
            exit;
        }
        $notice = edoc_t('book_taken');
        $step = 4;
        $detail = ($sid ? edoc_booking_slot_detail($database, $sid) : null);
        if ($detail) {
            $spec = (int) $detail['specialties'];
            $docid = (int) $detail['docid'];
            $day = (string) $detail['scheduledate'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ask_spec'])) {
    if (!edoc_csrf_verify()) {
        $notice = edoc_t('status_err');
    } else {
        $text = isset($_POST['symptom_text']) ? trim((string) $_POST['symptom_text']) : '';
        $call = edoc_ai_recommend($text);
        if ($call['ok'] === true) {
            $suggest = $call['payload'];
        } else {
            $kind = isset($call['transport']) ? (string) $call['transport'] : 'unreachable';
            $notice = function_exists('edoc_ai_user_notice') ? edoc_ai_user_notice($kind) : edoc_t('service_unavailable');
        }
    }
    $step = 1;
}

edoc_app_start(edoc_t('book_title'), 'p', $username, $useremail, 'book.php');
echo '<p class="edoc-crumb">' . edoc_h(edoc_t('dashboard')) . ' / ' . edoc_h(edoc_t('book_title')) . '</p>';
echo '<ol class="edoc-wizard-steps">';
$labels = array(1 => 'book_step_spec', 2 => 'book_step_doc', 3 => 'book_step_day', 4 => 'book_step_time', 5 => 'book_step_review');
foreach ($labels as $n => $key) {
    $cls = ($n === $step) ? 'is-on' : (($n < $step) ? 'is-done' : '');
    echo '<li class="' . $cls . '"><span>' . $n . '</span> ' . edoc_h(edoc_t($key)) . '</li>';
}
echo '</ol>';
if ($notice !== '') {
    edoc_alert('error', $notice);
}

if ($step === 1) {
    echo '<div class="edoc-card edoc-assist-inline">';
    echo '<h2>' . edoc_h(edoc_t('book_unsure')) . '</h2>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('assist_hint')) . '</p>';
    echo '<form method="post" action="book.php?step=1">';
    echo edoc_csrf_field();
    echo '<textarea class="edoc-field" name="symptom_text" maxlength="1500" placeholder="' . edoc_h(edoc_t('assist_placeholder')) . '"></textarea>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_waking_hint')) . '</p>';
    echo '<p><button class="edoc-btn edoc-btn-soft" type="submit" name="ask_spec" value="1">' . edoc_h(edoc_t('assist_submit')) . '</button></p>';
    echo '</form>';
    if (is_array($suggest)) {
        $st = isset($suggest['status']) ? $suggest['status'] : '';
        echo '<div class="edoc-alert edoc-alert-info">';
        if ($st === 'recommend' || $st === 'ok') {
            $picked = edoc_ai_select_bookable_recommendation($database, $suggest);
            $rec0 = (isset($picked['rec']) && is_array($picked['rec'])) ? $picked['rec'] : array();
            $name = isset($rec0['specialty_name']) ? $rec0['specialty_name'] : '';
            $sidSug = isset($rec0['specialty_id']) ? (int) $rec0['specialty_id'] : 0;
            $shown = edoc_specialty_label($sidSug, $name);
            if ($sidSug > 0 && !empty($picked['bookable'])) {
                $alt = edoc_specialty_alt_label($sidSug, $name);
                echo '<p>' . edoc_h(edoc_t('book_suggested')) . ': <strong>' . edoc_h($shown) . '</strong>';
                if ($alt !== '') {
                    echo ' <span class="edoc-muted">(' . edoc_h($alt) . ')</span>';
                }
                echo '</p>';
                echo '<a class="edoc-btn edoc-btn-primary" href="book.php?step=2&spec=' . $sidSug . '">' . edoc_h(edoc_t('book_use_suggestion')) . '</a>';
            } elseif ($sidSug > 0) {
                echo '<p>' . edoc_h(edoc_t('book_spec_unavailable')) . '</p>';
                echo '<p>' . edoc_h(edoc_t('book_suggested')) . ': <strong>' . edoc_h($shown) . '</strong></p>';
            } else {
                echo '<p>' . edoc_h(edoc_t('book_no_suggestion')) . '</p>';
            }
        } elseif ($st === 'abstain' || $st === 'no_arabic_content') {
            echo '<p>' . edoc_h(edoc_t('book_no_suggestion')) . '</p>';
        } else {
            echo '<p>' . edoc_h(edoc_t('service_unavailable')) . '</p>';
        }
        echo '</div>';
    }
    echo '</div>';
    echo '<h2>' . edoc_h(edoc_t('book_step_spec')) . '</h2>';
    $specs = edoc_booking_specialties($database);
    if (!$specs) {
        edoc_empty(edoc_t('empty_sessions'), edoc_t('book_no_slots'), 'index.php', edoc_t('go_dashboard'));
    } else {
        echo '<div class="edoc-grid">';
        foreach ($specs as $sp) {
            echo '<a class="edoc-card edoc-card-link" href="book.php?step=2&spec=' . (int) $sp['id'] . '">';
            echo edoc_specialty_html((int) $sp['id'], $sp['sname'], 'h3');
            echo '<p class="edoc-muted">' . (int) $sp['docs'] . ' ' . edoc_h(edoc_t('book_docs_available')) . '</p></a>';
        }
        echo '</div>';
    }
}

if ($step === 2) {
    $docs = edoc_booking_doctors($database, $spec);
    echo '<p><a class="edoc-btn edoc-btn-soft" href="book.php?step=1">' . edoc_h(edoc_t('prev')) . '</a></p>';
    echo '<h2>' . edoc_h(edoc_t('book_step_doc')) . '</h2>';
    if (!$docs) {
        edoc_empty(edoc_t('empty_doctors'), edoc_t('book_no_slots'), 'book.php?step=1', edoc_t('prev'));
    } else {
        echo '<div class="edoc-grid">';
        foreach ($docs as $d) {
            echo '<a class="edoc-card edoc-card-link" href="book.php?step=3&spec=' . (int) $spec . '&docid=' . (int) $d['docid'] . '">';
            echo '<div class="edoc-doc">' . edoc_avatar_html($d['docname']) . '<div>';
            echo '<h3>' . edoc_h($d['docname']) . '</h3>';
            echo '<p class="edoc-muted">' . edoc_h(edoc_specialty_label((int) $d['specialties'], $d['sname'])) . '</p>';
            $altDoc = edoc_specialty_alt_label((int) $d['specialties'], $d['sname']);
            if ($altDoc !== '') {
                echo '<p class="edoc-muted edoc-spec-alt">' . edoc_h($altDoc) . '</p>';
            }
            echo '<p>' . edoc_h(edoc_t('book_open_slots')) . ': ' . (int) $d['open_slots'] . '</p>';
            echo '</div></div></a>';
        }
        echo '</div>';
    }
}

if ($step === 3) {
    $days = edoc_booking_days($database, $docid);
    echo '<p><a class="edoc-btn edoc-btn-soft" href="book.php?step=2&spec=' . (int) $spec . '">' . edoc_h(edoc_t('prev')) . '</a></p>';
    echo '<h2>' . edoc_h(edoc_t('book_step_day')) . '</h2>';
    if (!$days) {
        edoc_empty(edoc_t('book_no_days'), edoc_t('book_no_slots'), 'book.php?step=2&spec=' . (int) $spec, edoc_t('prev'));
    } else {
        echo '<div class="edoc-day-grid">';
        foreach ($days as $d) {
            echo '<a class="edoc-day-chip" href="book.php?step=4&spec=' . (int) $spec . '&docid=' . (int) $docid . '&day=' . urlencode($d) . '">' . edoc_h(edoc_format_date($d)) . '</a>';
        }
        echo '</div>';
    }
}

if ($step === 4) {
    $slots = edoc_booking_slots($database, $docid, $day, $userid);
    echo '<p><a class="edoc-btn edoc-btn-soft" href="book.php?step=3&spec=' . (int) $spec . '&docid=' . (int) $docid . '">' . edoc_h(edoc_t('prev')) . '</a></p>';
    echo '<h2>' . edoc_h(edoc_t('book_step_time')) . ' — ' . edoc_h($day) . '</h2>';
    if (!$slots) {
        echo '<div class="edoc-alert edoc-alert-info">' . edoc_h(edoc_t('book_no_times')) . '</div>';
    } else {
        echo '<div class="edoc-time-grid">';
        foreach ($slots as $sl) {
            $href = 'book.php?step=5&spec=' . (int) $spec . '&docid=' . (int) $docid . '&day=' . urlencode($day) . '&sid=' . (int) $sl['scheduleid'];
            echo '<a class="edoc-time-chip" href="' . edoc_h($href) . '">' . edoc_h(substr($sl['scheduletime'], 0, 5)) . '</a>';
        }
        echo '</div>';
    }
}

if ($step === 5) {
    $detail = edoc_booking_slot_detail($database, $sid);
    $openSlots = $detail
        ? edoc_booking_slots($database, $detail['docid'], (string) $detail['scheduledate'], $userid)
        : array();
    $stillOpen = false;
    foreach ($openSlots as $os) {
        if ((int) $os['scheduleid'] === (int) $sid) {
            $stillOpen = true;
            break;
        }
    }
    echo '<p><a class="edoc-btn edoc-btn-soft" href="book.php?step=4&spec=' . (int) $spec . '&docid=' . (int) $docid . '&day=' . urlencode($day) . '">' . edoc_h(edoc_t('prev')) . '</a></p>';
    echo '<h2>' . edoc_h(edoc_t('book_step_review')) . '</h2>';
    $specMismatch = $detail && $spec > 0 && (int) $detail['specialties'] !== (int) $spec;
    if (!$detail || !$stillOpen) {
        edoc_alert('error', edoc_t('book_taken'));
    } elseif ($specMismatch) {
        edoc_alert('error', edoc_t('book_taken'));
    } else {
        echo '<div class="edoc-card">';
        echo '<dl class="edoc-review">';
        echo '<dt>' . edoc_h(edoc_t('doctor')) . '</dt><dd>' . edoc_h($detail['docname']) . '</dd>';
        echo '<dt>' . edoc_h(edoc_t('nav_specialties')) . '</dt><dd>' . edoc_h(edoc_specialty_label((int) $detail['specialties'], $detail['sname']));
        $altRev = edoc_specialty_alt_label((int) $detail['specialties'], $detail['sname']);
        if ($altRev !== '') {
            echo '<br><span class="edoc-muted">' . edoc_h($altRev) . '</span>';
        }
        echo '</dd>';
        echo '<dt>' . edoc_h(edoc_t('session_date')) . '</dt><dd>' . edoc_h(edoc_format_date($detail['scheduledate'])) . '</dd>';
        echo '<dt>' . edoc_h(edoc_t('session_time')) . '</dt><dd>' . edoc_h(substr($detail['scheduletime'], 0, 5)) . '</dd>';
        echo '<dt>' . edoc_h(edoc_t('patient')) . '</dt><dd>' . edoc_h($username) . '</dd>';
        echo '</dl>';
        echo '<form method="post" action="book.php" class="edoc-book-confirm">';
        echo edoc_csrf_field();
        echo '<input type="hidden" name="confirm_book" value="1">';
        echo '<input type="hidden" name="scheduleid" value="' . (int) $sid . '">';
        echo '<input type="hidden" name="spec" value="' . (int) $spec . '">';
        echo '<button class="edoc-btn edoc-btn-primary" type="submit" data-once="1">' . edoc_h(edoc_t('book_confirm')) . '</button>';
        echo '</form></div>';
    }
}

echo '<script>document.querySelectorAll("form.edoc-book-confirm").forEach(function(f){f.addEventListener("submit",function(){var b=f.querySelector("[data-once]");if(b){b.setAttribute("aria-busy","true");b.style.pointerEvents="none";}});});</script>';
edoc_app_end();
