<?php
require dirname(__DIR__) . '/ai_recommend_client.php';

if (!function_exists('edoc_env')) {
    function edoc_env($name)
    {
        $value = getenv($name);
        return $value === false ? false : $value;
    }
}

putenv('AI_SERVICE_TIMEOUT');
$default = edoc_ai_timeout_seconds();
if ($default !== 90) {
    fwrite(STDERR, "FAIL default timeout {$default}\n");
    exit(1);
}

putenv('AI_SERVICE_TIMEOUT=6');
if (edoc_ai_timeout_seconds() !== 15) {
    fwrite(STDERR, "FAIL min clamp\n");
    exit(1);
}

putenv('AI_SERVICE_TIMEOUT=200');
if (edoc_ai_timeout_seconds() !== 120) {
    fwrite(STDERR, "FAIL max clamp\n");
    exit(1);
}

putenv('AI_SERVICE_TIMEOUT=90');
if (edoc_ai_timeout_seconds() !== 90) {
    fwrite(STDERR, "FAIL keep 90\n");
    exit(1);
}

if (edoc_ai_classify_http_failure(28, 0) !== 'timeout') {
    fwrite(STDERR, "FAIL timeout class\n");
    exit(1);
}
if (edoc_ai_classify_http_failure(0, 401) !== 'unauthorized') {
    fwrite(STDERR, "FAIL unauthorized class\n");
    exit(1);
}
if (edoc_ai_classify_http_failure(0, 503) !== 'unavailable') {
    fwrite(STDERR, "FAIL unavailable class\n");
    exit(1);
}
if (edoc_ai_classify_http_failure(0, 422) !== 'bad_response') {
    fwrite(STDERR, "FAIL 422 class\n");
    exit(1);
}

$good = array(
    'status' => 'recommend',
    'recommendations' => array(array('specialty_id' => 11, 'specialty_name' => 'Dental, oral and maxillo-facial surgery')),
);
if (!edoc_ai_is_recommend_payload($good)) {
    fwrite(STDERR, "FAIL payload recommend\n");
    exit(1);
}
$finished = edoc_ai_finish_recommend(json_encode($good), 200, 0);
if ($finished['ok'] !== true) {
    fwrite(STDERR, "FAIL finish 200 recommend\n");
    exit(1);
}
$unauth = edoc_ai_finish_recommend('{"detail":"Unauthorized"}', 401, 0);
if ($unauth['ok'] !== false || $unauth['transport'] !== 'unauthorized') {
    fwrite(STDERR, "FAIL finish 401\n");
    exit(1);
}
$unavail = edoc_ai_finish_recommend('{"detail":"down"}', 503, 0);
if ($unavail['ok'] !== false || $unavail['transport'] !== 'unavailable') {
    fwrite(STDERR, "FAIL finish 503\n");
    exit(1);
}
$invalid = edoc_ai_finish_recommend('{"hello":true}', 200, 0);
if ($invalid['ok'] !== false || $invalid['transport'] !== 'bad_response') {
    fwrite(STDERR, "FAIL finish invalid json shape\n");
    exit(1);
}

fwrite(STDOUT, "PASS ai timeout bounds\n");
exit(0);
