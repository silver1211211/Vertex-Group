<?php
// app/bootstrap/app.php
//
// PHASE B: split out of the former monolithic config.php. This file
// owns environment/error-reporting settings, timezone, all platform
// constants, and filesystem paths — nothing else. Every constant name
// and resolved value is unchanged from before the split.

define('BASE_PATH', dirname(__DIR__, 2));

$vertexInstalledConfig = [];
$vertexInstalledConfigFile = BASE_PATH . '/storage/config.php';
if (is_file($vertexInstalledConfigFile)) {
    $installedCandidate = require $vertexInstalledConfigFile;
    if (is_array($installedCandidate)) $vertexInstalledConfig = $installedCandidate;
    unset($installedCandidate);
}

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
    global $vertexLocalEnv, $vertexInstalledConfig;
    $installedValue = $vertexInstalledConfig[$name] ?? null;
    if (is_string($installedValue) && $installedValue !== '') return $installedValue;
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
date_default_timezone_set(vertex_env('APP_TIMEZONE', 'UTC'));

// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', vertex_env('DB_HOST', 'localhost'));
define('DB_PORT', (int)vertex_env('DB_PORT', '3306'));
define('DB_NAME', vertex_env('DB_DATABASE', 'allycoop_db'));
define('DB_USER', vertex_env('DB_USERNAME', 'allycoop_user'));
define('DB_PASS', vertex_env('DB_PASSWORD', 'allycoop_user'));
define('DB_CHARSET', 'utf8mb4');

// ============================================
// PLATFORM CONFIGURATION
// ============================================
define('PLATFORM_NAME', vertex_env('APP_NAME', 'Vertex Group'));
define('PLATFORM_URL', vertex_env('PLATFORM_URL', rtrim(vertex_env('APP_URL', 'http://localhost/Vertex%20Group/'), '/') . '/'));
define('APP_URL', rtrim(vertex_env('APP_URL', PLATFORM_URL), '/'));
define('APP_CURRENCY', vertex_env('APP_CURRENCY', 'USD'));
define('APP_KEY', vertex_env('APP_KEY', ''));
define('ENCRYPTION_KEY', vertex_env('ENCRYPTION_KEY', ''));
define('SESSION_SECRET', vertex_env('SESSION_SECRET', ''));
define('CSRF_SECRET', vertex_env('CSRF_SECRET', ''));
define('COOKIE_SECRET', vertex_env('COOKIE_SECRET', ''));
define('JWT_SECRET', vertex_env('JWT_SECRET', ''));
define('ADMIN_EMAIL', vertex_env('ADMIN_EMAIL', 'support@vertexgroup.local'));
// Change ADMIN_ROUTE in the environment to rotate the concealed admin path.
// The deployed directory name must match this value.
define('ADMIN_ROUTE', trim(vertex_env('ADMIN_ROUTE', 'silver/1211'), '/'));
define('ADMIN_LOGIN_METHOD', in_array(vertex_env('ADMIN_LOGIN_METHOD', 'passkey_only'), ['password','passkey_optional','passkey_only'], true) ? vertex_env('ADMIN_LOGIN_METHOD', 'passkey_only') : 'passkey_only');
define('WEBAUTHN_RP_ID', strtolower(vertex_env('WEBAUTHN_RP_ID', '')));
define('WEBAUTHN_RP_NAME', vertex_env('WEBAUTHN_RP_NAME', 'Vertex Group'));
define('WEBAUTHN_ORIGIN', rtrim(vertex_env('WEBAUTHN_ORIGIN', ''), '/'));
define('AWS_REGION', vertex_env('AWS_REGION', ''));
define('AWS_KMS_KEY_ID', vertex_env('AWS_KMS_KEY_ID', ''));

// ============================================
// SECURITY SETTINGS
// ============================================
define('PASSWORD_MIN_LENGTH', 8);
define('SESSION_LIFETIME', 86400);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_WINDOW', 900);
define('ADMIN_IDLE_TIMEOUT', 1800);
define('ADMIN_ABSOLUTE_TIMEOUT', 28800);
define('USER_IDLE_TIMEOUT', 1800);
define('USER_ABSOLUTE_TIMEOUT', 28800);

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
