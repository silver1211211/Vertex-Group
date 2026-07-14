<?php
// app/helpers/url.php — Internal URL helpers (Phase B18).
//
// NEW in Phase B — not a migration. Builds on the existing PLATFORM_URL
// constant (unchanged, still the production domain used by
// api/get_deposit_address.php's OxaPay callback URL and by
// require_login()/require_admin()'s redirects). These helpers are
// available for new/updated code to avoid hand-concatenating
// PLATFORM_URL; nothing existing has been forced to adopt them, and no
// route, path, or the OxaPay callback URL construction has changed.

function request_base_path(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (['/'.trim(ADMIN_ROUTE, '/').'/', '/api/', '/user/'] as $marker) {
        $position = strpos($script, $marker);
        if ($position !== false) return rtrim(substr($script, 0, $position), '/');
    }
    return rtrim((string)(parse_url(APP_URL, PHP_URL_PATH) ?? ''), '/');
}

function app_url(string $path = ''): string {
    return request_base_path() . '/' . ltrim($path, '/');
}

function user_url(string $path = ''): string {
    return app_url('user/' . ltrim($path, '/'));
}

function admin_url(string $path = ''): string {
    return app_url(ADMIN_ROUTE . '/' . ltrim($path, '/'));
}

function api_url(string $path = ''): string {
    return app_url('api/' . ltrim($path, '/'));
}

function asset_url(string $path = ''): string {
    return request_base_path() . '/public/assets/' . ltrim($path, '/');
}

function versioned_asset_url(string $path): string {
    $cleanPath = ltrim($path, '/');
    $file = BASE_PATH . '/public/assets/' . $cleanPath;
    $version = is_file($file) ? (string)filemtime($file) : '1';
    return asset_url($cleanPath) . '?v=' . rawurlencode($version);
}
