<?php
if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "This command is CLI-only.\n");
    exit(1);
}

require '/var/www/html/includes/password.php';
require '/var/www/html/connection.php';

$email = getenv('STAGING_ADMIN_EMAIL');
$plain = getenv('STAGING_ADMIN_PASSWORD');
if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Set STAGING_ADMIN_EMAIL to a valid email.\n");
    exit(1);
}
if (!is_string($plain) || strlen($plain) < 12) {
    fwrite(STDERR, "Set STAGING_ADMIN_PASSWORD to at least 12 characters.\n");
    exit(1);
}
if (!isset($database) || !($database instanceof mysqli) || $database->connect_error) {
    fwrite(STDERR, "Database is not available.\n");
    exit(1);
}

$email = strtolower(trim($email));
$hash = edoc_store_password($plain);
if ($hash === false) {
    fwrite(STDERR, "Could not hash the password.\n");
    exit(1);
}

$database->begin_transaction();
$chk = $database->prepare('SELECT usertype FROM webuser WHERE email = ? LIMIT 1');
$chk->bind_param('s', $email);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();
$chk->close();
if ($existing) {
    $database->rollback();
    fwrite(STDERR, "That email already exists.\n");
    exit(1);
}

$w = $database->prepare('INSERT INTO webuser (email, usertype, is_demo, record_source) VALUES (?,\'a\',0,\'staging_bootstrap\')');
$w->bind_param('s', $email);
$a = $database->prepare('INSERT INTO admin (aemail, apassword, is_demo, record_source) VALUES (?,?,0,\'staging_bootstrap\')');
$a->bind_param('ss', $email, $hash);
if (!$w->execute() || !$a->execute()) {
    $database->rollback();
    fwrite(STDERR, "Insert failed.\n");
    exit(1);
}
$w->close();
$a->close();
$database->commit();
fwrite(STDOUT, "Admin account created. Sign in on the public login page.\n");
