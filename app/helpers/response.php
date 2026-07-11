<?php
// app/helpers/response.php — JSON API response helpers.
// PHASE B: moved out of config.php verbatim. Response shape
// ({success, ok, message, data} / HTTP status codes) is unchanged —
// every existing API endpoint's contract is preserved exactly.

function json_success($data = [], $message = 'Success') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'ok' => true,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error($message = 'Error', $code = 400, $data = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'ok' => false,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
