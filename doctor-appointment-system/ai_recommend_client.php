<?php

function edoc_ai_service_url()
{
    if (!function_exists('edoc_env')) {
        return '';
    }
    $url = edoc_env('AI_SERVICE_URL');
    if ($url === false || $url === '') {
        return '';
    }
    return rtrim((string) $url, '/');
}

function edoc_ai_timeout_seconds()
{
    $fallback = 90;
    if (!function_exists('edoc_env')) {
        return $fallback;
    }
    $value = edoc_env('AI_SERVICE_TIMEOUT');
    if ($value === false || $value === '') {
        return $fallback;
    }
    $seconds = (int) $value;
    if ($seconds < 15) {
        return 15;
    }
    if ($seconds > 120) {
        return 120;
    }
    return $seconds;
}

function edoc_ai_classify_http_failure($errno, $http)
{
    if ((int) $errno === 28) {
        return 'timeout';
    }
    $code = (int) $http;
    if ($code === 401 || $code === 403) {
        return 'unauthorized';
    }
    if ($code === 429) {
        return 'rate_limited';
    }
    if ($code === 502 || $code === 503 || $code === 504) {
        return 'unavailable';
    }
    if ($code === 400 || $code === 404 || $code === 422) {
        return 'bad_response';
    }
    return 'unreachable';
}

function edoc_ai_is_recommend_payload($decoded)
{
    if (!is_array($decoded) || !isset($decoded['status']) || !is_string($decoded['status'])) {
        return false;
    }
    $status = $decoded['status'];
    if (!in_array($status, array('recommend', 'ok', 'abstain', 'error', 'no_arabic_content'), true)) {
        return false;
    }
    if (!isset($decoded['recommendations']) || !is_array($decoded['recommendations'])) {
        return false;
    }
    return true;
}

function edoc_ai_finish_recommend($body, $http, $errno)
{
    $http = (int) $http;
    $decoded = json_decode((string) $body, true);
    if ($errno !== 0) {
        error_log('AI recommend transport failed');
        return array(
            'ok' => false,
            'transport' => edoc_ai_classify_http_failure($errno, $http),
            'payload' => null,
        );
    }
    if ($http >= 200 && $http < 300 && edoc_ai_is_recommend_payload($decoded)) {
        return array(
            'ok' => true,
            'transport' => 'ok',
            'payload' => $decoded,
        );
    }
    error_log('AI recommend HTTP ' . $http);
    $transport = edoc_ai_classify_http_failure(0, $http);
    if ($http < 200 || $http >= 300) {
        return array(
            'ok' => false,
            'transport' => $transport,
            'payload' => null,
        );
    }
    error_log('AI recommend response invalid');
    return array(
        'ok' => false,
        'transport' => 'bad_response',
        'payload' => null,
    );
}

function edoc_specialty_in_directory($database, $specialtyId)
{
    if (!($database instanceof mysqli) || $database->connect_error) {
        return false;
    }
    $stmt = $database->prepare('SELECT id FROM specialties WHERE id = ? LIMIT 1');
    if ($stmt === false) {
        return false;
    }
    $id = (int) $specialtyId;
    $stmt->bind_param('i', $id);
    $ok = false;
    if ($stmt->execute()) {
        $row = $stmt->get_result()->fetch_assoc();
        $ok = (bool) $row;
    }
    $stmt->close();
    return $ok;
}

function edoc_ai_select_bookable_recommendation($database, $payload)
{
    $empty = array(
        'rec' => null,
        'bookable' => false,
        'in_directory' => false,
    );
    if (!is_array($payload) || empty($payload['recommendations']) || !is_array($payload['recommendations'])) {
        return $empty;
    }
    $fallback = $empty;
    foreach ($payload['recommendations'] as $rec) {
        if (!is_array($rec)) {
            continue;
        }
        $sid = isset($rec['specialty_id']) ? (int) $rec['specialty_id'] : 0;
        if ($sid <= 0) {
            continue;
        }
        $inDirectory = edoc_specialty_in_directory($database, $sid);
        $bookable = false;
        if (function_exists('edoc_booking_doctors')) {
            $bookable = count(edoc_booking_doctors($database, $sid)) > 0;
        } else {
            $bookable = edoc_doctor_count_by_specialty($database, $sid) > 0;
        }
        $row = array(
            'rec' => $rec,
            'bookable' => $bookable,
            'in_directory' => $inDirectory,
        );
        if ($fallback['rec'] === null) {
            $fallback = $row;
        }
        if ($bookable) {
            return $row;
        }
    }
    return $fallback;
}

function edoc_ai_user_notice($transport)
{
    if ($transport === 'timeout' || $transport === 'unavailable') {
        return function_exists('edoc_t') ? edoc_t('ai_waking') : 'The AI service is waking up. Wait up to a minute and try once more.';
    }
    if ($transport === 'unauthorized') {
        return function_exists('edoc_t') ? edoc_t('service_unavailable') : 'The helper is unavailable.';
    }
    return function_exists('edoc_t') ? edoc_t('service_unavailable') : 'The helper is unavailable.';
}

function edoc_ai_service_token()
{
    if (!function_exists('edoc_env')) {
        return '';
    }
    $token = edoc_env('AI_SERVICE_TOKEN');
    if ($token === false) {
        return '';
    }
    return trim((string) $token);
}

function edoc_ai_recommend($text)
{
    $base = edoc_ai_service_url();
    if ($base === '') {
        return array(
            'ok' => false,
            'transport' => 'not_configured',
            'payload' => null,
        );
    }

    $token = edoc_ai_service_token();
    if ($token === '') {
        return array(
            'ok' => false,
            'transport' => 'not_configured',
            'payload' => null,
        );
    }

    $payload = json_encode(array('text' => (string) $text), JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        return array(
            'ok' => false,
            'transport' => 'encode_failed',
            'payload' => null,
        );
    }

    $timeout = edoc_ai_timeout_seconds();
    $url = $base . '/recommend';
    $headers = array(
        'Content-Type: application/json; charset=utf-8',
        'Accept: application/json',
        'X-AI-Service-Token: ' . $token,
        'Authorization: Bearer ' . $token,
    );
    $isHttps = (stripos($url, 'https://') === 0);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $isHttps ? true : false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $isHttps ? 2 : 0);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false) {
            $body = '';
        }
        return edoc_ai_finish_recommend($body, $http, $errno);
    }

    $ssl = array();
    if ($isHttps) {
        $ssl = array(
            'verify_peer' => true,
            'verify_peer_name' => true,
        );
    }
    $context = stream_context_create(array(
        'http' => array(
            'method' => 'POST',
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $payload,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ),
        'ssl' => $ssl,
    ));
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        error_log('AI recommend transport failed');
        return array(
            'ok' => false,
            'transport' => 'unreachable',
            'payload' => null,
        );
    }
    $http = 0;
    if (isset($http_response_header) && is_array($http_response_header) && isset($http_response_header[0])) {
        if (preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
            $http = (int) $match[1];
        }
    }
    return edoc_ai_finish_recommend($body, $http, 0);
}

function edoc_doctor_count_by_specialty($database, $specialtyId)
{
    if ($database === null) {
        return 0;
    }
    $stmt = $database->prepare('SELECT COUNT(*) AS n FROM doctor WHERE specialties = ?');
    if ($stmt === false) {
        return 0;
    }
    $id = (int) $specialtyId;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? (int) $row['n'] : 0;
}
