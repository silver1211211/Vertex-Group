<?php
// api/get_withdrawal_limits.php
// PHASE A7: this endpoint was called by user/withdraw.php (loadLimits(),
// via `Authorization: Bearer <auth_token>`) but never existed, so the
// call always failed silently (caught by an empty try/catch on that
// page) and `usedToday` stayed at its default of 0.
//
// Session authentication is used here for consistency with the rest of
// the withdrawal page (require_login()), rather than introducing a new
// auth mechanism. The Bearer header withdraw.php already sends is
// harmless but unused, matching the same pattern already accepted by
// other endpoints on this page (api/submit_withdrawal.php, api/enter_craw_mode.php).
//
// Response shape matches exactly what user/withdraw.php:795-801 reads:
// { success: bool, used_today: number, ...extra informational fields }

require_once __DIR__ . '/../config.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

try {
    $user = get_logged_in_user();
    if (!$user) {
        json_error('User not found', 404);
    }

    global $pdo;
    $user_id = (int)$user['id'];

    // Same "used today" concept the withdraw page's Max-amount button
    // needs: how much has this user already requested today, across
    // any withdrawal that wasn't rejected/cancelled/failed. Read-only —
    // does not duplicate or replace the authoritative
    // daily_withdrawal_count/daily_withdrawal_limit check that
    // api/submit_withdrawal.php already enforces server-side.
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0)
        FROM withdrawals
        WHERE user_id = ?
          AND DATE(requested_at) = CURDATE()
          AND status NOT IN ('rejected', 'failed', 'cancelled')
    ");
    $stmt->execute([$user_id]);
    $used_today = (float)$stmt->fetchColumn();

    // Same canonical settings api/submit_withdrawal.php reads, so the
    // two endpoints never disagree about what the real limits are.
    $min_withdrawal   = max(0.01, (float)get_setting('min_withdrawal_amount', 0.01));
    $fee_percentage   = (float)get_setting('withdrawal_fee_percentage', 16);
    $daily_limit      = (int)get_setting('daily_withdrawal_limit', 1);
    $withdrawals_open = get_setting('withdrawals_enabled', '1') !== '0';

    json_success([
        'used_today'             => $used_today,
        'min_withdrawal'         => $min_withdrawal,
        'withdrawal_fee_percent' => $fee_percentage,
        'daily_withdrawal_limit' => $daily_limit,
        'daily_withdrawal_count' => (int)($user['daily_withdrawal_count'] ?? 0),
        'withdrawals_enabled'    => $withdrawals_open,
    ], 'Withdrawal limits retrieved');

} catch (Exception $e) {
    app_log('get_withdrawal_limits error: ' . $e->getMessage(), 'ERROR');
    json_error('Failed to load withdrawal limits.', 500);
}
