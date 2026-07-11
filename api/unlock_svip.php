<?php
// api/unlock_svip.php - Purchase/unlock an SVIP tier
//
// PHASE A CHANGES (production stabilization, no business-rule changes):
//   - Removed the temporary debug build (custom error/exception/shutdown
//     handlers, request/response dump to unlock_debug.log). That logging
//     leaked internal error text and full user rows to the debug log on
//     every request and was never removed after the original bug was
//     diagnosed. Errors are now logged server-side via app_log()/error_log
//     only, and the client only ever receives a generic message.
//   - The referral-commission payout (upline walk + rate lookup + balance
//     credit + commissions insert) previously lived here as a private
//     inline copy that duplicated config.php's distribute_referral_commissions().
//     A line-by-line comparison found the two implementations financially
//     identical (same rate source, same upline depth, same commission
//     formula, same INSERT shape) — the only difference was that this
//     file didn't call app_log() per commission. Since distribute_referral_commissions()
//     has been fixed (see config.php) and uses the same global $pdo/
//     transaction, this file now calls the shared function instead of
//     maintaining a second copy that can silently drift out of sync again.
//   - The spin-chance award (a non-essential gamification bonus) is now
//     isolated in its own try/catch so that if it ever fails again for
//     any reason, it cannot roll back an otherwise-valid VIP purchase,
//     its referral commissions, and its activity log entry the way the
//     missing `spin_chances` column previously did.
//   - Added a SELECT ... FOR UPDATE row lock (same pattern already used
//     in api/submit_withdrawal.php) so two concurrent unlock requests for
//     the same user can no longer both pass the eligibility check before
//     either write commits.
// Response shape, field names, and purchase/eligibility rules are
// unchanged from before this file.

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_error('Please login first', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$raw             = file_get_contents('php://input');
$input           = json_decode($raw, true);
$requested_level = $input['svip_level'] ?? ($_POST['svip_level'] ?? null);

if ($requested_level === null || !is_numeric($requested_level)) {
    json_error('Invalid SVIP level', 400);
}
$requested_level = (int)$requested_level;

global $pdo;
$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    json_error('User not found', 404);
}

$stmt = $pdo->prepare("SELECT * FROM svip_tiers WHERE svip_level = ? AND status = 'active' LIMIT 1");
$stmt->execute([$requested_level]);
$tier = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$tier) {
    json_error('SVIP tier not found', 404);
}

$balance       = (float)$user['total_deposited'];
$unlock_amount = (float)$tier['unlock_amount'];

if ($requested_level <= (int)$user['svip_level']) {
    json_error('You already have this level or higher', 400);
}

if ($balance < $unlock_amount) {
    json_error("Insufficient balance. Need " . number_format($unlock_amount - $balance, 2) . " more USDT.", 400);
}

$pdo->beginTransaction();

try {
    // Re-check eligibility under an exclusive row lock so a second,
    // concurrent unlock request for this user cannot pass the same
    // stale checks above before this one commits (TOCTOU close).
    $lockStmt = $pdo->prepare("SELECT total_deposited, svip_level FROM users WHERE id = ? FOR UPDATE");
    $lockStmt->execute([$user_id]);
    $locked = $lockStmt->fetch(PDO::FETCH_ASSOC);

    if (!$locked) {
        throw new Exception('User not found during purchase.');
    }
    if ($requested_level <= (int)$locked['svip_level']) {
        $pdo->rollBack();
        json_error('You already have this level or higher', 400);
    }
    if ((float)$locked['total_deposited'] < $unlock_amount) {
        $pdo->rollBack();
        json_error('Insufficient balance. Please refresh and try again.', 400);
    }

    $expires_at = date('Y-m-d H:i:s', strtotime('+' . (int)$tier['contract_duration_days'] . ' days'));

    $stmt = $pdo->prepare("
        UPDATE users
        SET total_deposited    = total_deposited - ?,
            svip_level         = ?,
            svip_expires_at    = ?,
            svip_activated_at  = NOW(),
            svip_unlock_amount = ?
        WHERE id = ?
    ");
    $stmt->execute([$unlock_amount, $requested_level, $expires_at, $unlock_amount, $user_id]);

    // Referral commissions on the unlock amount — shared implementation,
    // participates in this same transaction via the global $pdo.
    distribute_referral_commissions($user_id, $unlock_amount, 'svip_unlock');

    // Spin-chance bonus for the referrer (SVIP 3+ only). Isolated so a
    // failure here (e.g. a future schema drift) cannot roll back the
    // purchase, the commissions just paid, or the activity log below.
    if ($requested_level >= 3 && !empty($user['referrer_id'])) {
        try {
            $pdo->prepare("UPDATE users SET spin_chances = spin_chances + 1 WHERE id = ?")
                ->execute([$user['referrer_id']]);
        } catch (Exception $spinEx) {
            app_log("unlock_svip: spin-chance award failed (non-fatal): " . $spinEx->getMessage(), 'ERROR');
        }
    }

    log_activity($user_id, 'svip_unlock', "Unlocked SVIP {$requested_level} for {$unlock_amount} USDT");

    $pdo->commit();

    json_success([
        'new_level'   => $requested_level,
        'new_balance' => $balance - $unlock_amount,
        'expires_at'  => $expires_at,
        'amount_paid' => $unlock_amount
    ], "Successfully unlocked SVIP {$requested_level}!");

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log("unlock_svip error for user {$user_id}: " . $e->getMessage(), 'ERROR');
    error_log("unlock_svip error for user {$user_id}: " . $e->getMessage());
    json_error('Failed to unlock SVIP. Please try again or contact support.', 500);
}
