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

function app_url(string $path = ''): string {
    return rtrim(PLATFORM_URL, '/') . '/' . ltrim($path, '/');
}

function user_url(string $path = ''): string {
    return app_url('user/' . ltrim($path, '/'));
}

function admin_url(string $path = ''): string {
    return app_url('admin/' . ltrim($path, '/'));
}

function api_url(string $path = ''): string {
    return app_url('api/' . ltrim($path, '/'));
}
