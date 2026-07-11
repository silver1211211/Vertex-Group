<?php
// app/bootstrap/app.php
//
// PHASE B: split out of the former monolithic config.php. This file
// owns environment/error-reporting settings, timezone, all platform
// constants, and filesystem paths — nothing else. Every constant name
// and resolved value is unchanged from before the split.

define('BASE_PATH', dirname(__DIR__, 2));

// Environment values from the web/CLI process are always authoritative.
// Local Laragon may use an ignored PHP config when Apache does not inherit
// Windows user variables. The fallback is accepted only when it explicitly
// identifies itself as development configuration.
$vertexLocalEnv = [];
$vertexLocalEnvFile = BASE_PATH . '/storage/local.env.php';
if (is_file($vertexLocalEnvFile)) {
    $candidate = require $vertexLocalEnvFile;
    if (is_array($candidate) && ($candidate['APP_ENV'] ?? null) === 'development') {
        $vertexLocalEnv = $candidate;
    }
    unset($candidate);
}
function vertex_env(string $name, ?string $default = null): ?string {
    $processValue = getenv($name);
    if ($processValue !== false && $processValue !== '') return $processValue;
    global $vertexLocalEnv;
    $localValue = $vertexLocalEnv[$name] ?? null;
    return is_string($localValue) && $localValue !== '' ? $localValue : $default;
}

// ============================================
// ERROR REPORTING SETTINGS
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 0); // Hide errors from users
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/logs/php_errors.log');

// ============================================
// TIMEZONE SETTINGS
// ============================================
date_default_timezone_set('UTC');

// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'allycoop_db');
define('DB_USER', 'allycoop_user');
define('DB_PASS', 'allycoop_user');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// PLATFORM CONFIGURATION
// ============================================
define('PLATFORM_NAME', 'Vertex Group');
define('PLATFORM_URL', vertex_env('PLATFORM_URL', 'http://localhost/Vertex%20Group/'));
define('ADMIN_EMAIL', vertex_env('ADMIN_EMAIL', 'support@vertexgroup.local'));

// ============================================
// SECURITY SETTINGS
// ============================================
define('PASSWORD_MIN_LENGTH', 6);
define('SESSION_LIFETIME', 86400);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_WINDOW', 900);

// ============================================
// FILE PATHS
// ============================================
define('ASSETS_PATH', BASE_PATH . '/assets');
define('LOGS_PATH', BASE_PATH . '/logs');

if (!file_exists(LOGS_PATH)) {
    @mkdir(LOGS_PATH, 0755, true);
}

// ============================================
// ENVIRONMENT (Phase B27 — new, additive)
// ============================================
// Not used anywhere yet; existing error-display/logging behavior above
// is untouched. Source: an environment variable set outside version
// control (e.g. by Apache's SetEnv, or the OS), never request input.
// Defaults to 'production' (the safe default for an existing deployed
// site) if unset — explicitly NOT inferred from the Host header.
if (!defined('APP_ENV')) {
    define('APP_ENV', vertex_env('APP_ENV', 'production'));
}
