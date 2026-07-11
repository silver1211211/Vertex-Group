<?php
// app/helpers/formatting.php — Formatting and validation helpers.
// PHASE B: moved out of config.php verbatim. Same names, params, return
// values, and side effects as before the split.
//
// Note: format_currency(), format_date(), and sanitize_input() have no
// callers anywhere in the codebase as of Phase A's inspection — kept
// here unchanged rather than removed (see docs/PHASE_B_REFACTOR.md,
// "remaining duplication / dead code" section).

function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function format_currency($amount, $currency = 'USDT') {
    return number_format($amount, 2, '.', ',') . ' ' . $currency;
}

function format_date($datetime, $format = 'Y-m-d H:i:s') {
    if (empty($datetime)) {
        return '';
    }
    return date($format, strtotime($datetime));
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone($phone) {
    return preg_match('/^[0-9]{10,15}$/', $phone);
}
