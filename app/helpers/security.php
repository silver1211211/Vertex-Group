<?php
// app/helpers/security.php — Shared security utilities (Phase B23).
//
// Everything in this file is NEW — none of it replaces existing logic.
// In particular, api/submit_withdrawal.php + user/withdraw.php already
// have their own working CSRF implementation
// ($_SESSION['withdrawal_csrf'], hash_equals(), token rotation) and are
// deliberately left untouched (per Phase B23: "Preserve existing
// withdrawal CSRF behavior"). These helpers exist for NEW code written
// during/after Phase B to reuse instead of hand-rolling the same
// pattern again; nothing existing has been rewired to call them.

// Generates and stores a CSRF token under an arbitrary session key, so
// multiple independent forms can each have their own token exactly the
// way user/withdraw.php's $_SESSION['withdrawal_csrf'] already works.
function csrf_token(string $sessionKey): string {
    if (empty($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$sessionKey];
}

// Validates a submitted token against the session, using the same
// hash_equals()-based comparison already used for withdrawals, and
// rotates the token afterward so it cannot be replayed.
function csrf_validate(string $sessionKey, ?string $submitted): bool {
    $expected = $_SESSION[$sessionKey] ?? '';
    $submitted = $submitted ?? '';

    if ($expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
        return false;
    }

    $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
    return true;
}

// Redirects only to a path that is unambiguously internal (starts with
// exactly one leading slash, never "//" or "/\" which browsers can
// treat as protocol-relative external URLs), preventing open-redirect
// misuse if a redirect target is ever built from request input.
function safe_redirect(string $path): void {
    if (!preg_match('#^/(?!/|\\\\)#', $path)) {
        $path = '/';
    }
    header('Location: ' . $path);
    exit;
}

function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        if (function_exists('json_error')) {
            json_error('Method not allowed', 405);
        }
        http_response_code(405);
        exit;
    }
}

// Masks a secret for display, showing only that a value exists — never
// its content or length-revealing partial characters. Matches the
// pattern already used in admin/settings.php's Stored Settings viewer.
function mask_secret(?string $value, string $emptyLabel = '(not set)'): string {
    return empty($value) ? $emptyLabel : '••••••••  (saved)';
}
