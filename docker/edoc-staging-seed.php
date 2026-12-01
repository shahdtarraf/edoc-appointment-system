<?php
if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "This command is CLI-only.\n");
    exit(1);
}

if (getenv('STAGING_SEED_ON_EMPTY') !== '1') {
    fwrite(STDOUT, "Seed disabled.\n");
    exit(0);
}

$plain = getenv('STAGING_DEMO_PASSWORD');
if (!is_string($plain) || strlen($plain) < 12) {
    fwrite(STDERR, "Set STAGING_DEMO_PASSWORD to at least 12 characters.\n");
    exit(1);
}

require '/var/www/html/includes/password.php';
require '/var/www/html/connection.php';

if (!isset($database) || !($database instanceof mysqli) || $database->connect_error) {
    fwrite(STDERR, "Database is not available.\n");
    exit(1);
}

function edoc_seed_run_sql_file(mysqli $db, $path)
{
    if (!is_readable($path)) {
        fwrite(STDERR, "Missing SQL file.\n");
        return false;
    }
    $sql = file_get_contents($path);
    if ($sql === false || $sql === '') {
        return false;
    }
    if (!$db->multi_query($sql)) {
        fwrite(STDERR, "SQL import failed.\n");
        return false;
    }
    while ($db->more_results()) {
        $db->next_result();
    }
    return true;
}

$tables = $database->query("SHOW TABLES LIKE 'webuser'");
if ($tables === false || $tables->num_rows === 0) {
    if (!edoc_seed_run_sql_file($database, '/opt/edoc-sql/staging_schema_only.sql')) {
        exit(1);
    }
}

$specCount = $database->query('SELECT COUNT(*) AS n FROM specialties');
$nSpec = $specCount ? (int) $specCount->fetch_assoc()['n'] : 0;
if ($nSpec === 0) {
    if (!edoc_seed_run_sql_file($database, '/opt/edoc-sql/staging_specialties.sql')) {
        exit(1);
    }
}

$users = $database->query('SELECT COUNT(*) AS n FROM webuser');
$nUsers = $users ? (int) $users->fetch_assoc()['n'] : 0;
if ($nUsers > 0) {
    fwrite(STDOUT, "Database already has users; seed not repeated.\n");
    exit(0);
}

$hash = edoc_store_password($plain);
if ($hash === false) {
    fwrite(STDERR, "Could not hash the password.\n");
    exit(1);
}

$adminEmail = 'admin@edoc-demo.example';
$patientEmail = 'patient@edoc-demo.example';
$doctors = array(
    array('email' => 'doctor.gp@edoc-demo.example', 'name' => 'Demo GP', 'spec' => 18, 'tel' => '0000000001'),
    array('email' => 'doctor.cardio@edoc-demo.example', 'name' => 'Demo Cardiology', 'spec' => 5, 'tel' => '0000000002'),
    array('email' => 'doctor.derm@edoc-demo.example', 'name' => 'Demo Dermatology', 'spec' => 13, 'tel' => '0000000003'),
);

$database->begin_transaction();

$w = $database->prepare('INSERT INTO webuser (email, usertype, is_demo, record_source) VALUES (?, ?, 1, \'staging_seed\')');
$a = $database->prepare('INSERT INTO admin (aemail, apassword, is_demo, record_source) VALUES (?, ?, 1, \'staging_seed\')');
$role = 'a';
$w->bind_param('ss', $adminEmail, $role);
$a->bind_param('ss', $adminEmail, $hash);
if (!$w->execute() || !$a->execute()) {
    $database->rollback();
    fwrite(STDERR, "Admin insert failed.\n");
    exit(1);
}

$role = 'p';
$w->bind_param('ss', $patientEmail, $role);
if (!$w->execute()) {
    $database->rollback();
    fwrite(STDERR, "Patient webuser insert failed.\n");
    exit(1);
}
$p = $database->prepare(
    'INSERT INTO patient (pemail, pname, ppassword, paddress, pnic, pdob, ptel, is_demo, record_source, verification_status)
     VALUES (?,?,?,?,?,?,?,1,\'staging_seed\',\'synthetic_unverified\')'
);
$pname = 'Demo Patient';
$paddr = 'Latakia demo area';
$pnic = 'NOT-A-NATIONAL-ID';
$pdob = '1990-01-15';
$ptel = '0000000099';
$p->bind_param('sssssss', $patientEmail, $pname, $hash, $paddr, $pnic, $pdob, $ptel);
if (!$p->execute()) {
    $database->rollback();
    fwrite(STDERR, "Patient insert failed.\n");
    exit(1);
}
$patientId = (int) $database->insert_id;

$d = $database->prepare(
    'INSERT INTO doctor (docemail, docname, docpassword, docnic, doctel, specialties, is_demo, record_source, verification_status)
     VALUES (?,?,?,?,?,?,1,\'staging_seed\',\'synthetic_unverified\')'
);
$docIds = array();
$role = 'd';
foreach ($doctors as $doc) {
    $w->bind_param('ss', $doc['email'], $role);
    $nic = 'NOT-A-NATIONAL-ID';
    $d->bind_param('sssssi', $doc['email'], $doc['name'], $hash, $nic, $doc['tel'], $doc['spec']);
    if (!$w->execute() || !$d->execute()) {
        $database->rollback();
        fwrite(STDERR, "Doctor insert failed.\n");
        exit(1);
    }
    $docIds[] = (int) $database->insert_id;
}

$sch = $database->prepare(
    'INSERT INTO schedule (docid, title, scheduledate, scheduletime, nop, is_demo, record_source, verification_status)
     VALUES (?,?,?,?,?,1,\'staging_seed\',\'synthetic_unverified\')'
);
$times = array('10:00:00', '11:00:00');
$daysAdded = 0;
$cursor = new DateTime('tomorrow');
$firstFutureId = 0;
while ($daysAdded < 5) {
    $dow = (int) $cursor->format('N');
    if ($dow <= 5) {
        foreach ($docIds as $docid) {
            $docidStr = (string) $docid;
            $date = $cursor->format('Y-m-d');
            foreach ($times as $time) {
                $title = 'Demo session';
                $nop = 2;
                $sch->bind_param('ssssi', $docidStr, $title, $date, $time, $nop);
                if (!$sch->execute()) {
                    $database->rollback();
                    fwrite(STDERR, "Schedule insert failed.\n");
                    exit(1);
                }
                if ($firstFutureId === 0 && $docid === $docIds[0] && $time === '10:00:00') {
                    $firstFutureId = (int) $database->insert_id;
                }
            }
        }
        $daysAdded++;
    }
    $cursor->modify('+1 day');
}

$past = (new DateTime('-7 days'))->format('Y-m-d');
$pastDoc = (string) $docIds[0];
$title = 'Past demo session';
$time = '09:00:00';
$nop = 2;
$sch->bind_param('ssssi', $pastDoc, $title, $past, $time, $nop);
if (!$sch->execute()) {
    $database->rollback();
    fwrite(STDERR, "Past schedule insert failed.\n");
    exit(1);
}
$pastSid = (int) $database->insert_id;

$ap = $database->prepare(
    'INSERT INTO appointment (pid, apponum, scheduleid, appodate, cancelled_at, is_demo, record_source, verification_status)
     VALUES (?,?,?,?,NULL,1,\'staging_seed\',\'synthetic_unverified\')'
);
$apponum = 1;
$ap->bind_param('iiis', $patientId, $apponum, $pastSid, $past);
if (!$ap->execute()) {
    $database->rollback();
    fwrite(STDERR, "Past appointment insert failed.\n");
    exit(1);
}

$database->commit();
fwrite(STDOUT, "Synthetic staging seed completed. Demo emails are the @edoc-demo.example accounts; password is only in Render env.\n");
exit(0);
