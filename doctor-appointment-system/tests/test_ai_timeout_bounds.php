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

fwrite(STDOUT, "PASS ai timeout bounds\n");
exit(0);
