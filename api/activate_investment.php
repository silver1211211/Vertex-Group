<?php
// api/activate_investment.php - Activate an 18-hour VIP investment cycle
//
// This is the new activation endpoint for the Vertex Group VIP 1-16
// investment structure. It replaces api/unlock_svip.php as the flow
// user/vip.php calls, but does not modify or delete that file — it
// stays in place, untouched, simply uncalled from the redesigned page.
//
// Design decisions (see the VIP-page redesign report for full reasoning):
//   - Debits users.total_deposited, not users.balance. This matches the
//     existing, already-live api/unlock_svip.php precedent exactly
//     (same field, same "spend your deposited capital" semantics) and
//     is the only pool real deposits (api/deposit_callback.php) ever
//     credit. api/claim_investment.php already credits total_claim to
//     `balance` on the way out — so the cycle is: deposit funds
//     total_deposited -> activation spends total_deposited -> claim
//     pays out to the withdrawable `balance`.
//   - Every plan value (principal, percentage, duration) is read fresh
//     from svip_tiers and snapshotted into the investments row at
//     creation time. Editing a plan later never changes an
//     already-active or already-claimed investment's terms.
//   - One-active-investment is enforced with the same lock-then-recheck
//     pattern already used by api/unlock_svip.php and
//     api/claim_investment.php: SELECT ... FOR UPDATE on the user row,
//     re-check eligibility under that lock, conditional UPDATE with a
//     rowCount() guard, all in one transaction.
//   - users.svip_level / svip_activated_at are updated as a best-effort
//     legacy mirror only (user/dashboard.php, which is out of scope for
//     this task, still reads svip_level for its own VIP badge). They
//     are NOT used as the authority for eligibility anywhere in this
//     file or in api/get_investments.php — the `investments` table is
//     the sole source of truth for "is there an active investment".

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    json_error('Authentication required.', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$raw             = file_get_contents('php://input');
$input           = json_decode($raw, true);
$requested_level = $input['svip_level'] ?? ($_POST['svip_level'] ?? null);

if ($requested_level === null || !is_numeric($requested_level)) {
    json_error('Invalid VIP level', 400);
}
$requested_level = (int)$requested_level;

global $pdo;
$user_id = (int)$_SESSION['user_id'];

$tierStmt = $pdo->prepare("SELECT * FROM svip_tiers WHERE svip_level = ? AND status = 'active' LIMIT 1");
$tierStmt->execute([$requested_level]);
$tier = $tierStmt->fetch(PDO::FETCH_ASSOC);

if (!$tier || (int)$tier['svip_level'] === 0) {
    json_error('This VIP plan is currently unavailable.', 404);
}

$principal  = round((float)$tier['unlock_amount'], 2);
$rate       = (float)$tier['investment_return_percentage'];
$hours      = max(1, (int)$tier['duration_hours']);
$profit     = round($principal * $rate, 2);
$totalClaim = round($principal + $profit, 2);

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$user_id]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    json_error('User not found.', 404);
}

if ((float)$user['total_deposited'] < $principal) {
    json_error('Insufficient deposited balance. Need ' . number_format($principal - (float)$user['total_deposited'], 2) . ' more USDT.', 400);
}

$pdo->beginTransaction();

try {
    $lockStmt = $pdo->prepare("SELECT total_deposited FROM users WHERE id = ? FOR UPDATE");
    $lockStmt->execute([$user_id]);
    $locked = $lockStmt->fetch(PDO::FETCH_ASSOC);

    if (!$locked) {
        throw new Exception('User not found during activation.');
    }

    if ((float)$locked['total_deposited'] < $principal) {
        $pdo->rollBack();
        json_error('Insufficient deposited balance. Please refresh and try again.', 400);
    }

    $activeStmt = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id = ? AND status = 'active'");
    $activeStmt->execute([$user_id]);
    if ((int)$activeStmt->fetchColumn() > 0) {
        $pdo->rollBack();
        json_error('Investment already active. Complete or claim your current investment before starting another.', 409);
    }

    $upd = $pdo->prepare("
        UPDATE users SET total_deposited = total_deposited - ?
        WHERE id = ? AND total_deposited >= ?
    ");
    $upd->execute([$principal, $user_id, $principal]);

    if ($upd->rowCount() !== 1) {
        $pdo->rollBack();
        json_error('Insufficient deposited balance. Please refresh and try again.', 400);
    }

    $startedAt = date('Y-m-d H:i:s');
    $maturesAt = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));

    $insStmt = $pdo->prepare("
        INSERT INTO investments
          (user_id, svip_level, principal_amount, return_percentage, profit_amount,
           total_claim_amount, started_at, matures_at, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $insStmt->execute([$user_id, $requested_level, $principal, $rate, $profit, $totalClaim, $startedAt, $maturesAt]);
    $investmentId = $pdo->lastInsertId();
    $principalLedger=ledger_reserve_investment($pdo,$user_id,(int)$investmentId,(string)$tier['unlock_amount']);
    $pdo->prepare('UPDATE investments SET principal_ledger_entry_id=? WHERE id=?')->execute([(int)$principalLedger['debit']['id'],(int)$investmentId]);

    // Legacy mirror only — not read for eligibility anywhere.
    $pdo->prepare("UPDATE users SET svip_level = ?, svip_activated_at = NOW() WHERE id = ?")
        ->execute([$requested_level, $user_id]);

    distribute_referral_commissions($user_id, $principal, 'svip_unlock');

    log_activity($user_id, 'investment_activated', "VIP {$requested_level} investment activated: principal {$principal}, rate {$rate}, matures {$maturesAt}");

    $pdo->commit();

    app_log("Investment activated: user {$user_id}, VIP {$requested_level}, principal {$principal}, investment #{$investmentId}");

    json_success([
        'investment_id' => (int)$investmentId,
        'svip_level'    => $requested_level,
        'principal'     => $principal,
        'rate'          => $rate,
        'profit'        => $profit,
        'total_claim'   => $totalClaim,
        'started_at'    => $startedAt,
        'matures_at'    => $maturesAt,
    ], "VIP {$requested_level} investment activated!");

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log("activate_investment error for user {$user_id}: " . $e->getMessage(), 'ERROR');
    json_error('Failed to activate investment. Please try again.', 500);
}
