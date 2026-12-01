<?php

function edoc_booking_ref($appoid)
{
    return 'EDC-' . str_pad((string) (int) $appoid, 6, '0', STR_PAD_LEFT);
}

function edoc_booking_ensure($database)
{
    static $done = false;
    if ($done || !($database instanceof mysqli) || $database->connect_error) {
        return;
    }
    $database->query('ALTER TABLE appointment ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL DEFAULT NULL');
    $done = true;
}

function edoc_booking_active_clause($alias = 'a')
{
    return ' (' . $alias . '.cancelled_at IS NULL) ';
}

function edoc_booking_specialties($database)
{
    $out = array();
    $res = $database->query(
        'SELECT s.id, s.sname, COUNT(DISTINCT d.docid) AS docs
         FROM specialties s
         INNER JOIN doctor d ON d.specialties = s.id
         INNER JOIN schedule sch ON sch.docid = d.docid
         WHERE sch.scheduledate >= CURDATE()
         GROUP BY s.id, s.sname
         HAVING COUNT(DISTINCT d.docid) > 0
         ORDER BY s.sname'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

function edoc_booking_doctors($database, $specId)
{
    $out = array();
    $specId = (int) $specId;
    $sql = 'SELECT d.docid, d.docname, d.specialties, s.sname,
                   COUNT(DISTINCT sch.scheduleid) AS open_slots
            FROM doctor d
            INNER JOIN specialties s ON s.id = d.specialties
            INNER JOIN schedule sch ON sch.docid = d.docid
            WHERE d.specialties = ? AND sch.scheduledate >= CURDATE()
            GROUP BY d.docid, d.docname, d.specialties, s.sname
            ORDER BY d.docname';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return $out;
    }
    $stmt->bind_param('i', $specId);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    $stmt->close();
    return $out;
}

function edoc_booking_days($database, $docid)
{
    $out = array();
    $docid = (string) $docid;
    $sql = 'SELECT DISTINCT scheduledate
            FROM schedule
            WHERE docid = ? AND scheduledate >= CURDATE()
            ORDER BY scheduledate ASC
            LIMIT 21';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return $out;
    }
    $stmt->bind_param('s', $docid);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $out[] = $row['scheduledate'];
        }
    }
    $stmt->close();
    return $out;
}

function edoc_booking_slots($database, $docid, $day, $pid = 0)
{
    $out = array();
    $docid = (string) $docid;
    $day = (string) $day;
    $pid = (int) $pid;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
        return $out;
    }
    $today = date('Y-m-d');
    $now = date('H:i:s');
    edoc_booking_ensure($database);
    $sql = 'SELECT sch.scheduleid, sch.scheduledate, sch.scheduletime, sch.nop, sch.title,
                   (SELECT COUNT(*) FROM appointment a WHERE a.scheduleid = sch.scheduleid AND ' . edoc_booking_active_clause('a') . ') AS booked
            FROM schedule sch
            WHERE sch.docid = ? AND sch.scheduledate = ?
            ORDER BY sch.scheduletime';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return $out;
    }
    $stmt->bind_param('ss', $docid, $day);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $booked = (int) $row['booked'];
            $nop = (int) $row['nop'];
            $time = (string) $row['scheduletime'];
            $past = ($day < $today) || ($day === $today && $time <= $now);
            $full = $nop < 1 || $booked >= $nop;
            $mine = false;
            if ($pid > 0) {
                $own = $database->prepare('SELECT appoid FROM appointment WHERE pid = ? AND scheduleid = ? AND cancelled_at IS NULL LIMIT 1');
                if ($own) {
                    $sidRow = (int) $row['scheduleid'];
                    $own->bind_param('ii', $pid, $sidRow);
                    if ($own->execute()) {
                        $mine = (bool) $own->get_result()->fetch_assoc();
                    }
                    $own->close();
                }
            }
            if (!$past && !$full && !$mine) {
                $row['remaining'] = $nop - $booked;
                $out[] = $row;
            }
        }
    }
    $stmt->close();
    return $out;
}

function edoc_booking_slot_detail($database, $scheduleid)
{
    $scheduleid = (int) $scheduleid;
    $sql = 'SELECT sch.scheduleid, sch.scheduledate, sch.scheduletime, sch.nop, sch.title, sch.docid,
                   d.docname, d.specialties, sp.sname
            FROM schedule sch
            INNER JOIN doctor d ON d.docid = sch.docid
            INNER JOIN specialties sp ON sp.id = d.specialties
            WHERE sch.scheduleid = ? LIMIT 1';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return null;
    }
    $stmt->bind_param('i', $scheduleid);
    $row = null;
    if ($stmt->execute()) {
        $row = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
    return $row ? $row : null;
}

function edoc_booking_confirm($database, $pid, $scheduleid, $expectedSpec = 0)
{
    $pid = (int) $pid;
    $scheduleid = (int) $scheduleid;
    $expectedSpec = (int) $expectedSpec;
    if ($pid < 1 || $scheduleid < 1) {
        return array('ok' => false, 'reason' => 'invalid');
    }
    edoc_booking_ensure($database);
    if (!$database->begin_transaction()) {
        return array('ok' => false, 'reason' => 'tx');
    }
    $stmt = $database->prepare(
        'SELECT sch.scheduleid, sch.nop, sch.scheduledate, sch.scheduletime, d.specialties
         FROM schedule sch
         INNER JOIN doctor d ON d.docid = sch.docid
         WHERE sch.scheduleid = ? FOR UPDATE'
    );
    if ($stmt === false) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'lock');
    }
    $stmt->bind_param('i', $scheduleid);
    if (!$stmt->execute()) {
        $stmt->close();
        $database->rollback();
        return array('ok' => false, 'reason' => 'lock');
    }
    $slot = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$slot) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'missing');
    }
    if ($expectedSpec > 0 && (int) $slot['specialties'] !== $expectedSpec) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'spec');
    }
    $today = date('Y-m-d');
    $now = date('H:i:s');
    $day = (string) $slot['scheduledate'];
    $time = (string) $slot['scheduletime'];
    if ($day < $today || ($day === $today && $time <= $now)) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'past');
    }
    $cnt = $database->prepare('SELECT COUNT(*) AS c, COALESCE(MAX(apponum),0) AS mx FROM appointment WHERE scheduleid = ? AND cancelled_at IS NULL');
    if ($cnt === false) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'count');
    }
    $cnt->bind_param('i', $scheduleid);
    if (!$cnt->execute()) {
        $cnt->close();
        $database->rollback();
        return array('ok' => false, 'reason' => 'count');
    }
    $crow = $cnt->get_result()->fetch_assoc();
    $cnt->close();
    $booked = (int) $crow['c'];
    $nop = (int) $slot['nop'];
    if ($nop < 1 || $booked >= $nop) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'full');
    }
    $dup = $database->prepare('SELECT appoid FROM appointment WHERE pid = ? AND scheduleid = ? AND cancelled_at IS NULL LIMIT 1');
    if ($dup) {
        $dup->bind_param('ii', $pid, $scheduleid);
        if ($dup->execute()) {
            $existing = $dup->get_result()->fetch_assoc();
            if ($existing) {
                $dup->close();
                $database->commit();
                return array('ok' => true, 'appoid' => (int) $existing['appoid'], 'reason' => 'duplicate');
            }
        }
        $dup->close();
    }
    $apponum = (int) $crow['mx'] + 1;
    $appodate = date('Y-m-d');
    if (function_exists('edoc_has_column') && edoc_has_column($database, 'appointment', 'is_demo')) {
        $ins = $database->prepare(
            'INSERT INTO appointment (pid, apponum, scheduleid, appodate, is_demo, record_source, verification_status)
             VALUES (?, ?, ?, ?, 1, ?, ?)'
        );
        $src = 'patient_book';
        $ver = 'confirmed';
        if ($ins === false) {
            $database->rollback();
            return array('ok' => false, 'reason' => 'insert');
        }
        $ins->bind_param('iiisss', $pid, $apponum, $scheduleid, $appodate, $src, $ver);
    } else {
        $ins = $database->prepare('INSERT INTO appointment (pid, apponum, scheduleid, appodate) VALUES (?, ?, ?, ?)');
        if ($ins === false) {
            $database->rollback();
            return array('ok' => false, 'reason' => 'insert');
        }
        $ins->bind_param('iiis', $pid, $apponum, $scheduleid, $appodate);
    }
    if (!$ins->execute()) {
        $ins->close();
        $simple = $database->prepare('INSERT INTO appointment (pid, apponum, scheduleid, appodate) VALUES (?, ?, ?, ?)');
        if ($simple === false) {
            $database->rollback();
            return array('ok' => false, 'reason' => 'insert');
        }
        $simple->bind_param('iiis', $pid, $apponum, $scheduleid, $appodate);
        if (!$simple->execute()) {
            $simple->close();
            $database->rollback();
            return array('ok' => false, 'reason' => 'insert');
        }
        $appoid = (int) $database->insert_id;
        $simple->close();
        if (!$database->commit()) {
            $database->rollback();
            return array('ok' => false, 'reason' => 'commit');
        }
        return array('ok' => true, 'appoid' => $appoid, 'apponum' => $apponum, 'ref' => edoc_booking_ref($appoid));
    }
    $appoid = (int) $database->insert_id;
    $ins->close();
    if (!$database->commit()) {
        $database->rollback();
        return array('ok' => false, 'reason' => 'commit');
    }
    return array('ok' => true, 'appoid' => $appoid, 'apponum' => $apponum, 'ref' => edoc_booking_ref($appoid));
}

function edoc_doctor_day_appointments($database, $docidStr, $day)
{
    edoc_booking_ensure($database);
    $sql = 'SELECT a.appoid, sch.scheduletime, sch.title, p.pname, p.pemail, sp.id AS spec_id, sp.sname,
                   sh.risk_band, sh.status AS shadow_status
            FROM appointment a
            INNER JOIN schedule sch ON sch.scheduleid = a.scheduleid
            INNER JOIN patient p ON p.pid = a.pid
            INNER JOIN doctor d ON d.docid = sch.docid
            INNER JOIN specialties sp ON sp.id = d.specialties
            LEFT JOIN (
                SELECT s1.appoid, s1.status, s1.risk_band
                FROM ai_noshow_shadow s1
                INNER JOIN (SELECT appoid, MAX(shadow_id) mx FROM ai_noshow_shadow GROUP BY appoid) x ON x.mx = s1.shadow_id
            ) sh ON sh.appoid = a.appoid
            WHERE sch.docid = ? AND sch.scheduledate = ? AND a.cancelled_at IS NULL
            ORDER BY sch.scheduletime';
    $stmt = $database->prepare($sql);
    $out = array();
    if ($stmt === false) {
        return $out;
    }
    $stmt->bind_param('ss', $docidStr, $day);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    $stmt->close();
    return $out;
}

function edoc_booking_lifecycle($scheduledate, $scheduletime, $cancelledAt = null)
{
    if ($cancelledAt) {
        return 'cancelled';
    }
    $today = date('Y-m-d');
    $now = date('H:i:s');
    $day = (string) $scheduledate;
    $time = (string) $scheduletime;
    if ($day > $today || ($day === $today && $time > $now)) {
        return 'upcoming';
    }
    return 'past';
}

function edoc_booking_cancel($database, $pid, $appoid)
{
    edoc_booking_ensure($database);
    $pid = (int) $pid;
    $appoid = (int) $appoid;
    if ($pid < 1 || $appoid < 1) {
        return false;
    }
    $sql = 'UPDATE appointment a
            INNER JOIN schedule sch ON sch.scheduleid = a.scheduleid
            SET a.cancelled_at = NOW()
            WHERE a.appoid = ? AND a.pid = ? AND a.cancelled_at IS NULL
              AND (sch.scheduledate > CURDATE() OR (sch.scheduledate = CURDATE() AND sch.scheduletime > CURTIME()))';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('ii', $appoid, $pid);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    return $ok === true && $n > 0;
}
