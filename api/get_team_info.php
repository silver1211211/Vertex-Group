<?php
// api/get_team_info.php - Team / referral statistics for the logged-in user
//
// Data-source corrections made in the Vertex Group Team-page rebuild
// (all confirmed by direct inspection of the live schema and the real
// deposit/withdrawal code paths before writing a single query here):
//
//   - "Valid" and "Team Recharge" no longer read users.total_deposited.
//     That field is a running balance that DECREASES when a user
//     unlocks a VIP tier (see api/unlock_svip.php), so a genuinely
//     deposited, previously-valid user could silently flip back to
//     "invalid" / disappear from the recharge total after spending
//     their own deposit on a VIP purchase. The permanent, append-only
//     source is the deposit ledger itself.
//   - That ledger is `pending_deposits`, not `deposits` — confirmed
//     live: `deposits` has zero rows in this database; every real
//     deposit (see api/deposit_callback.php) is written to
//     `pending_deposits`, and its terminal success status is
//     'completed' (not 'confirmed' — that value is never used here).
//   - "Team Withdrawn" no longer reads users.total_withdrawn. Grepping
//     the whole codebase shows that column is never written by any
//     withdrawal code path (only ever read) — it is permanently 0/stale
//     regardless of real activity. The real source is the `withdrawals`
//     table, status = 'completed' (the confirmed terminal-success value).
//   - "First Recharge" / "First Withdrawal" previously had no time
//     window at all (they just counted Level-1 users with any
//     lifetime deposit/withdrawal > 0). They now mean: of this user's
//     referred team, how many had their FIRST-EVER successful
//     deposit/withdrawal land within *today's* first 12 hours
//     (server day, server clock — see below), counted once per user.
//   - "New Members" / "First Recharge" / "First Withdrawal" are
//     computed over all three referral levels combined, matching how
//     "Total Team" is already defined as a 3-level aggregate elsewhere
//     on this same page.
//   - All "today" boundaries are computed by MySQL (CURDATE()/NOW()),
//     not PHP's date() and not the browser — one clock, the DB
//     server's, for every calculation here.

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../config.php';
require_login();

header('Content-Type: application/json');
global $pdo;
$user = get_logged_in_user();
$uid = $user['id'];

function ids_placeholder(array $ids) {
    return implode(',', array_fill(0, count($ids), '?'));
}

try {
    // ── LEVEL 1 (direct referrals) ──
    $s = $pdo->prepare("SELECT id, created_at FROM users WHERE referrer_id = ?");
    $s->execute([$uid]);
    $l1_users = $s->fetchAll(PDO::FETCH_ASSOC);
    $l1_ids = array_column($l1_users, 'id');

    // ── LEVEL 2 ──
    $l2_ids = [];
    if ($l1_ids) {
        $s = $pdo->prepare("SELECT id FROM users WHERE referrer_id IN (" . ids_placeholder($l1_ids) . ")");
        $s->execute($l1_ids);
        $l2_ids = array_column($s->fetchAll(PDO::FETCH_ASSOC), 'id');
    }

    // ── LEVEL 3 ──
    $l3_ids = [];
    if ($l2_ids) {
        $s = $pdo->prepare("SELECT id FROM users WHERE referrer_id IN (" . ids_placeholder($l2_ids) . ")");
        $s->execute($l2_ids);
        $l3_ids = array_column($s->fetchAll(PDO::FETCH_ASSOC), 'id');
    }

    $all_ids = array_merge($l1_ids, $l2_ids, $l3_ids);

    // Count of distinct users, among a given id list, with at least
    // one *completed* deposit — the permanent "valid referral" source.
    function count_valid_depositors(PDO $pdo, array $ids) {
        if (!$ids) return 0;
        $s = $pdo->prepare("
            SELECT COUNT(DISTINCT user_id) FROM pending_deposits
            WHERE user_id IN (" . ids_placeholder($ids) . ") AND status = 'completed'
        ");
        $s->execute($ids);
        return (int)$s->fetchColumn();
    }

    function sum_completed_deposits(PDO $pdo, array $ids) {
        if (!$ids) return 0.0;
        $s = $pdo->prepare("
            SELECT COALESCE(SUM(detected_amount), 0) FROM pending_deposits
            WHERE user_id IN (" . ids_placeholder($ids) . ") AND status = 'completed'
        ");
        $s->execute($ids);
        return (float)$s->fetchColumn();
    }

    function sum_completed_withdrawals(PDO $pdo, array $ids) {
        if (!$ids) return 0.0;
        $s = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0) FROM withdrawals
            WHERE user_id IN (" . ids_placeholder($ids) . ") AND status = 'completed'
        ");
        $s->execute($ids);
        return (float)$s->fetchColumn();
    }

    // Referrer's own commission income for a given level — unchanged
    // from before (already correct: real stored commission_amount from
    // paid commissions, never estimated from deposit totals).
    function sum_commission(PDO $pdo, $referrer_id, $level) {
        $s = $pdo->prepare("
            SELECT COALESCE(SUM(commission_amount), 0)
            FROM commissions
            WHERE referrer_user_id = ? AND commission_level = ? AND status = 'paid'
        ");
        $s->execute([$referrer_id, $level]);
        return (float)$s->fetchColumn();
    }

    // New members today (server day, server clock), across all 3 levels.
    function count_new_today(PDO $pdo, array $ids) {
        if (!$ids) return 0;
        $s = $pdo->prepare("
            SELECT COUNT(*) FROM users
            WHERE id IN (" . ids_placeholder($ids) . ")
              AND created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY
        ");
        $s->execute($ids);
        return (int)$s->fetchColumn();
    }

    // Users (within $ids) whose FIRST-EVER completed deposit timestamp
    // falls within today's first 12 hours. Grouping by user_id first
    // guarantees each user is counted at most once, regardless of how
    // many deposits (today or historically) they have.
    function count_first_recharge_today(PDO $pdo, array $ids) {
        if (!$ids) return 0;
        $s = $pdo->prepare("
            SELECT COUNT(*) FROM (
                SELECT user_id, MIN(completed_at) AS first_completed
                FROM pending_deposits
                WHERE user_id IN (" . ids_placeholder($ids) . ") AND status = 'completed'
                GROUP BY user_id
            ) t
            WHERE first_completed >= CURDATE() AND first_completed < CURDATE() + INTERVAL 12 HOUR
        ");
        $s->execute($ids);
        return (int)$s->fetchColumn();
    }

    // Same logic for the first completed withdrawal per user.
    function count_first_withdrawal_today(PDO $pdo, array $ids) {
        if (!$ids) return 0;
        $s = $pdo->prepare("
            SELECT COUNT(*) FROM (
                SELECT user_id, MIN(completed_at) AS first_completed
                FROM withdrawals
                WHERE user_id IN (" . ids_placeholder($ids) . ") AND status = 'completed'
                GROUP BY user_id
            ) t
            WHERE first_completed >= CURDATE() AND first_completed < CURDATE() + INTERVAL 12 HOUR
        ");
        $s->execute($ids);
        return (int)$s->fetchColumn();
    }

    $rateStmt = $pdo->query("SELECT level, commission_rate FROM referral_settings WHERE status = 'active'");
    $rates = [];
    foreach ($rateStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rates[(int)$row['level']] = (float)$row['commission_rate'];
    }

    json_success([
        'team_size'        => count($all_ids),
        'team_recharge'    => round(sum_completed_deposits($pdo, $all_ids), 2),
        'team_withdrawal'  => round(sum_completed_withdrawals($pdo, $all_ids), 2),
        'new_team'         => count_new_today($pdo, $all_ids),
        'first_recharge'   => count_first_recharge_today($pdo, $all_ids),
        'first_withdrawal' => count_first_withdrawal_today($pdo, $all_ids),
        'level1' => [
            'registered' => count($l1_ids),
            'valid'      => count_valid_depositors($pdo, $l1_ids),
            'income'     => round(sum_commission($pdo, $uid, 1), 2),
            'rate'       => $rates[1] ?? 0,
        ],
        'level2' => [
            'registered' => count($l2_ids),
            'valid'      => count_valid_depositors($pdo, $l2_ids),
            'income'     => round(sum_commission($pdo, $uid, 2), 2),
            'rate'       => $rates[2] ?? 0,
        ],
        'level3' => [
            'registered' => count($l3_ids),
            'valid'      => count_valid_depositors($pdo, $l3_ids),
            'income'     => round(sum_commission($pdo, $uid, 3), 2),
            'rate'       => $rates[3] ?? 0,
        ],
    ]);

} catch (Exception $e) {
    app_log("get_team_info error: " . $e->getMessage(), 'ERROR');
    json_error('We couldn\'t load your team data. Please try again.', 500);
}
