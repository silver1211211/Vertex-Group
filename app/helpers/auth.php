<?php
// app/helpers/auth.php — Authentication helpers.
// PHASE B: moved out of config.php verbatim. Same names, params, return
// values, and side effects as before the split. Session key names
// ($_SESSION['user_id'], ['is_admin']) are unchanged.

// ============================================
// AUTHENTICATION HELPERS
// ============================================
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . PLATFORM_URL . 'user/login.php');
        exit;
    }
    $now=time();$started=(int)($_SESSION['user_session_started_at']??$now);$last=(int)($_SESSION['user_last_activity']??$now);
    if(($now-$last)>USER_IDLE_TIMEOUT||($now-$started)>USER_ABSOLUTE_TIMEOUT){$uid=(int)$_SESSION['user_id'];log_activity($uid,'user_session_timeout','User session timed out');$_SESSION=[];session_regenerate_id(true);header('Location: '.PLATFORM_URL.'user/login.php?timeout=1');exit;}
    $_SESSION['user_session_started_at']=$started;$_SESSION['user_last_activity']=$now;
    global $pdo;$v=$pdo->prepare('SELECT session_version FROM users WHERE id=? LIMIT 1');$v->execute([(int)$_SESSION['user_id']]);$version=$v->fetchColumn();if($version===false||(int)$version!==(int)($_SESSION['user_session_version']??1)){$_SESSION=[];session_regenerate_id(true);header('Location: '.PLATFORM_URL.'user/login.php?reset=1');exit;}
}

function require_admin() {
    admin_security_headers();
    enforce_admin_ip_allowlist();
    if (!is_admin()) {
        header('Location: ' . admin_url('login.php'));
        exit;
    }
    enforce_admin_session();
}

// Renamed from get_current_user() to get_logged_in_user() prior to Phase B.
function get_logged_in_user() {
    if (!is_logged_in()) {
        return null;
    }

    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}
