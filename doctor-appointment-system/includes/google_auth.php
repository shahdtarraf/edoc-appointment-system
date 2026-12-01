<?php

function edoc_google_fetch_tokeninfo($idToken)
{
    $idToken = trim((string) $idToken);
    if ($idToken === '' || strlen($idToken) > 4096) {
        return null;
    }
    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken);
    $json = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        $json = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || !is_string($json)) {
            return null;
        }
    } else {
        $ctx = stream_context_create(array('http' => array('timeout' => 8, 'ignore_errors' => true)));
        $json = @file_get_contents($url, false, $ctx);
        if (!is_string($json) || $json === '') {
            return null;
        }
    }
    $payload = json_decode($json, true);
    return is_array($payload) ? $payload : null;
}

function edoc_google_login_patient($database, $idToken)
{
    $clientId = edoc_google_client_id();
    if ($clientId === '' || !($database instanceof mysqli) || $database->connect_error) {
        return array('ok' => false);
    }
    $payload = edoc_google_fetch_tokeninfo($idToken);
    if (!$payload) {
        return array('ok' => false);
    }
    $aud = isset($payload['aud']) ? (string) $payload['aud'] : '';
    $email = isset($payload['email']) ? strtolower(trim((string) $payload['email'])) : '';
    $verified = isset($payload['email_verified']) && ($payload['email_verified'] === true || $payload['email_verified'] === 'true');
    if ($aud !== $clientId || !$verified || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return array('ok' => false);
    }
    $given = isset($payload['given_name']) ? trim((string) $payload['given_name']) : '';
    $full = isset($payload['name']) ? trim((string) $payload['name']) : '';
    $name = $given !== '' ? $given : $full;
    if (edoc_is_placeholder_person_name($name)) {
        $name = '';
    }
    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 80, 'UTF-8');
    } else {
        $name = substr($name, 0, 80);
    }

    $roleStmt = $database->prepare('SELECT usertype FROM webuser WHERE email = ? LIMIT 1');
    if ($roleStmt === false) {
        return array('ok' => false);
    }
    $roleStmt->bind_param('s', $email);
    $roleStmt->execute();
    $roleRow = $roleStmt->get_result()->fetch_assoc();
    $roleStmt->close();
    if ($roleRow && isset($roleRow['usertype']) && $roleRow['usertype'] !== 'p') {
        return array('ok' => false);
    }

    $stmt = $database->prepare('SELECT pid, pname FROM patient WHERE pemail = ? LIMIT 1');
    if ($stmt === false) {
        return array('ok' => false);
    }
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $stored = isset($row['pname']) ? (string) $row['pname'] : '';
        if ($name !== '' && edoc_is_placeholder_person_name($stored)) {
            $up = $database->prepare('UPDATE patient SET pname = ? WHERE pemail = ? LIMIT 1');
            if ($up) {
                $up->bind_param('ss', $name, $email);
                $up->execute();
                $up->close();
            }
        } elseif ($name === '') {
            $name = edoc_patient_display_name($stored, $email);
        }
        return array('ok' => true, 'email' => $email, 'name' => $name);
    }

    $password = edoc_store_password(bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16)));
    if ($password === false) {
        return array('ok' => false);
    }
    $address = '';
    $nic = '';
    $dob = '2000-01-01';
    $tele = '';
    $display = $name !== '' ? $name : '';
    if (edoc_has_column($database, 'patient', 'is_demo')) {
        $ins = $database->prepare(
            'INSERT INTO patient (pemail, pname, ppassword, paddress, pnic, pdob, ptel, is_demo, record_source, verification_status)
             VALUES (?,?,?,?,?,?,?,0,?,?)'
        );
        $src = 'google';
        $ver = 'google_verified';
        if ($ins === false) {
            return array('ok' => false);
        }
        $ins->bind_param('sssssssss', $email, $display, $password, $address, $nic, $dob, $tele, $src, $ver);
    } else {
        $ins = $database->prepare('INSERT INTO patient (pemail, pname, ppassword, paddress, pnic, pdob, ptel) VALUES (?,?,?,?,?,?,?)');
        if ($ins === false) {
            return array('ok' => false);
        }
        $ins->bind_param('sssssss', $email, $display, $password, $address, $nic, $dob, $tele);
    }
    if (!$ins->execute()) {
        $ins->close();
        return array('ok' => false);
    }
    $ins->close();

    if (!$roleRow) {
        if (edoc_has_column($database, 'webuser', 'is_demo')) {
            $w = $database->prepare('INSERT INTO webuser (email, usertype, is_demo, record_source) VALUES (?,\'p\',0,\'google\')');
        } else {
            $w = $database->prepare('INSERT INTO webuser (email, usertype) VALUES (?,\'p\')');
        }
        if ($w) {
            $w->bind_param('s', $email);
            $w->execute();
            $w->close();
        }
    }
    return array('ok' => true, 'email' => $email, 'name' => $display);
}
