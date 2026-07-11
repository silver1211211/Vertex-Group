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
}

function require_admin() {
    if (!is_admin()) {
        header('Location: ' . PLATFORM_URL . 'admin/login.php');
        exit;
    }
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
