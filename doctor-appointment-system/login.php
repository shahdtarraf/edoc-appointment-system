<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    if (!@session_start()) {
        error_log('Unable to start session');
        http_response_code(500);
        exit('Unable to start session.');
    }
}

$savedLang = isset($_SESSION['edoc_lang']) ? $_SESSION['edoc_lang'] : null;
$_SESSION['user'] = '';
$_SESSION['usertype'] = '';
if (is_string($savedLang) && ($savedLang === 'ar' || $savedLang === 'en')) {
    $_SESSION['edoc_lang'] = $savedLang;
}

date_default_timezone_set('Asia/Damascus');
$_SESSION['date'] = date('Y-m-d');

require_once __DIR__ . '/includes/layout.php';
edoc_bootstrap(true);

function edoc_login_success($email, $usertype, $location)
{
    if (!session_regenerate_id(true)) {
        error_log('session_regenerate_id failed');
        return false;
    }
    $_SESSION['user'] = $email;
    $_SESSION['usertype'] = $usertype;
    header('location: ' . $location);
    exit;
}

function edoc_login_check($database, $role, $email, $password)
{
    $map = array(
        'p' => array('patient', 'ppassword', 'pemail'),
        'a' => array('admin', 'apassword', 'aemail'),
        'd' => array('doctor', 'docpassword', 'docemail'),
    );
    if (!isset($map[$role])) {
        return false;
    }
    list($table, $column, $emailColumn) = $map[$role];
    $sql = 'SELECT `' . $column . '` FROM `' . $table . '` WHERE `' . $emailColumn . '` = ? LIMIT 1';
    $stmt = $database->prepare($sql);
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('s', $email);
    $ok = false;
    $stored = '';
    if ($stmt->execute()) {
        $row = $stmt->get_result()->fetch_assoc();
        if ($row && isset($row[$column])) {
            $stored = (string) $row[$column];
            $ok = edoc_password_ok($password, $stored);
        }
    }
    $stmt->close();
    if ($ok === true) {
        edoc_password_upgrade_after_success($database, $password, $stored, $table, $column, $emailColumn, $email);
    }
    return $ok;
}

$loginFailed = false;
if ($_POST) {
    $email = isset($_POST['useremail']) ? strtolower(trim((string) $_POST['useremail'])) : '';
    $password = isset($_POST['userpassword']) ? (string) $_POST['userpassword'] : '';
    $genericFail = true;
    if (!edoc_csrf_verify()) {
        $loginFailed = true;
    } elseif ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $loginFailed = true;
    } elseif (!isset($database) || !($database instanceof mysqli) || $database->connect_error) {
        error_log('Login aborted: database unavailable');
        $loginFailed = true;
    } else {
        $stmt = $database->prepare('SELECT email, usertype FROM webuser WHERE email = ? LIMIT 1');
        if ($stmt === false) {
            error_log('Login prepare failed');
            $loginFailed = true;
        } else {
            $stmt->bind_param('s', $email);
            if (!$stmt->execute()) {
                error_log('Login execute failed');
                $loginFailed = true;
                $stmt->close();
            } else {
                $result = $stmt->get_result();
                $stmt->close();
                if ($result === false || $result->num_rows !== 1) {
                    $loginFailed = true;
                } else {
                    $utype = $result->fetch_assoc()['usertype'];
                    if ($utype == 'p' && edoc_login_check($database, 'p', $email, $password)) {
                        edoc_login_success($email, 'p', 'patient/index.php');
                    } elseif ($utype == 'a' && edoc_login_check($database, 'a', $email, $password)) {
                        edoc_login_success($email, 'a', 'admin/index.php');
                    } elseif ($utype == 'd' && edoc_login_check($database, 'd', $email, $password)) {
                        edoc_login_success($email, 'd', 'doctor/index.php');
                    } else {
                        $loginFailed = true;
                    }
                }
            }
        }
    }
    if ($genericFail && $loginFailed) {
        // generic only
    }
}

$hero = edoc_prefix() . 'img/brand/hero-clinic.jpg';
$googleClient = edoc_google_client_id();
$googleErr = isset($_GET['google']) && $_GET['google'] === 'err';
$emailUnknown = false;
if ($loginFailed && isset($email) && $email !== '' && isset($database) && $database instanceof mysqli && !$database->connect_error) {
    $look = $database->prepare('SELECT email FROM webuser WHERE email = ? LIMIT 1');
    if ($look) {
        $look->bind_param('s', $email);
        if ($look->execute()) {
            $emailUnknown = $look->get_result()->num_rows !== 1;
        }
        $look->close();
    }
}
$demoLogin = function_exists('edoc_is_demo_database') && edoc_is_demo_database();

edoc_head(edoc_t('login_title'));
echo '<div class="edoc-login-split">';
echo '<aside class="edoc-login-visual" style="background-image:url(\'' . edoc_h($hero) . '\')"></aside>';
echo '<div class="edoc-login-pane"><div class="edoc-auth-card">';
echo '<a class="edoc-brand" href="index.php">' . edoc_h(edoc_t('brand')) . '<span>' . edoc_h(edoc_t('tagline')) . '</span></a>';
echo '<h1>' . edoc_h(edoc_t('login_title')) . '</h1>';
echo '<p class="edoc-muted">' . edoc_h(edoc_t('login_sub')) . '</p>';
if ($loginFailed) {
    edoc_alert('error', ($demoLogin && $emailUnknown) ? edoc_t('login_email_unknown') : edoc_t('wrong_credentials'));
}
if ($googleErr) {
    edoc_alert('error', edoc_t('google_failed'));
}
if ($googleClient !== '') {
    echo '<div id="edoc-google-btn" class="edoc-google-wrap"></div>';
    echo '<p class="edoc-muted edoc-or">' . edoc_h(edoc_t('or_email_login')) . '</p>';
}
$shownEmail = ($loginFailed && isset($email)) ? $email : '';
echo '<form method="post" action="login.php" class="edoc-login-form" id="edoc-login-form">';
echo edoc_csrf_field();
echo '<label class="edoc-label">' . edoc_h(edoc_t('email')) . '<input class="edoc-field" type="email" name="useremail" id="edoc-email" required maxlength="255" value="' . edoc_h($shownEmail) . '" autocomplete="username" autocapitalize="none" spellcheck="false"></label>';
echo '<label class="edoc-label">' . edoc_h(edoc_t('password'));
echo '<span class="edoc-pass-wrap"><input class="edoc-field" type="password" name="userpassword" id="edoc-pass" required autocomplete="current-password">';
echo '<button type="button" class="edoc-pass-toggle" data-show="' . edoc_h(edoc_t('show_password')) . '" data-hide="' . edoc_h(edoc_t('hide_password')) . '">' . edoc_h(edoc_t('show_password')) . '</button></span></label>';
echo '<button class="edoc-btn edoc-btn-primary edoc-btn-lg" type="submit">' . edoc_h(edoc_t('login_btn')) . '</button>';
echo '</form>';
echo '<p>' . edoc_h(edoc_t('no_account')) . ' <a href="signup.php">' . edoc_h(edoc_t('nav_signup')) . '</a></p>';
echo '<p><a href="' . edoc_h(edoc_lang_toggle_url()) . '">' . edoc_h(edoc_t('lang_switch')) . '</a> · <a href="index.php">' . edoc_h(edoc_t('nav_home')) . '</a></p>';
echo '</div></div></div>';
echo '<script>
(function(){
  var t=document.querySelector(".edoc-pass-toggle");
  var i=document.getElementById("edoc-pass");
  var f=document.getElementById("edoc-login-form");
  if(t&&i){t.addEventListener("click",function(){var on=i.type==="password";i.type=on?"text":"password";t.textContent=on?t.getAttribute("data-hide"):t.getAttribute("data-show");});}
  if(f){f.addEventListener("submit",function(){var b=f.querySelector("button[type=submit]");if(b){b.disabled=true;b.textContent="…";}});}
})();
</script>';
if ($googleClient !== '') {
    $csrfJs = edoc_csrf_token();
    echo '<script>
function edocGoogleInit(){
  if (!window.google || !google.accounts) return;
  google.accounts.id.initialize({
    client_id: ' . json_encode($googleClient) . ',
    callback: function(resp){
      fetch("google-login.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({id_token: resp.credential, csrf_token: ' . json_encode($csrfJs) . '})
      }).then(function(r){ return r.json(); }).then(function(d){
        if (d && d.ok && d.redirect) { window.location = d.redirect; return; }
        window.location = "login.php?google=err";
      }).catch(function(){ window.location = "login.php?google=err"; });
    }
  });
  var el=document.getElementById("edoc-google-btn");
  if(el){ google.accounts.id.renderButton(el, {theme:"outline", size:"large", width:320, text:"continue_with", locale:' . json_encode(edoc_lang() === 'en' ? 'en' : 'ar') . '}); }
}
</script>';
    echo '<script src="https://accounts.google.com/gsi/client" async defer onload="edocGoogleInit()"></script>';
}
edoc_page_end();
