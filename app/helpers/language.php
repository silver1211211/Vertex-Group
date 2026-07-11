<?php
// app/helpers/language.php — Language/i18n helpers.
// PHASE B: moved out of config.php verbatim, including the top-level
// `$translations = load_language();` call — this file must load AFTER
// session.php (get_language() reads $_SESSION) and database.php
// (get_language() reads $pdo) for that call to behave identically to
// the original config.php load order.

// ============================================
// LANGUAGE SUPPORT
// ============================================
function get_language() {
    if (isset($_SESSION['user_id'])) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT language FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if ($user) {
                return $user['language'];
            }
        } catch (Exception $e) {
            // Silent fail
        }
    }

    if (isset($_SESSION['language'])) {
        return $_SESSION['language'];
    }

    if (isset($_COOKIE['language'])) {
        return $_COOKIE['language'];
    }

    return 'en';
}

function load_language($lang = null) {
    if ($lang === null) {
        $lang = get_language();
    }

    $langFile = BASE_PATH . "/languages/{$lang}.php";
    if (file_exists($langFile)) {
        return include $langFile;
    }

    $defaultLang = BASE_PATH . "/languages/en.php";
    if (file_exists($defaultLang)) {
        return include $defaultLang;
    }

    return [];
}

$translations = load_language();

function t($key, $default = '') {
    global $translations;
    return $translations[$key] ?? $default ?? $key;
}
