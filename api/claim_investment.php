<?php
// api/claim_investment.php - Claim a matured investment (principal + profit)
//
// Authenticated, POST-only. Server time and server-side state are the
// only source of truth for maturity/ownership/claim-status — the
// browser countdown on the Investments page is presentational only.
//
// Locking pattern mirrors api/unlock_svip.php: a SELECT ... FOR UPDATE
// re-checks eligibility under an exclusive row lock immediately before
// the write, so two concurrent claim requests for the same investment
// cannot both pass the same stale checks before either commits. The
// final UPDATE additionally guards on `status = 'active'` so even a
// theoretical lock-bypass cannot double-credit.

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

$raw            = file_get_contents('php://input');
$input          = json_decode($raw, true);
$investment_id  = $input['investment_id'] ?? ($_POST['investment_id'] ?? null);

if ($investment_id === null || !is_numeric($investment_id)) {
    json_error('Invalid investment.', 400);
}
$investment_id = (int)$investment_id;

global $pdo;
$user_id = (int)$_SESSION['user_id'];

$pdo->beginTransaction();

try {
    $lockStmt = $pdo->prepare("
        SELECT *, (matures_at <= NOW()) AS is_mature
        FROM investments
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");
    $lockStmt->execute([$investment_id, $user_id]);
    $inv = $lockStmt->fetch(PDO::FETCH_ASSOC);

    if (!$inv) {
        $pdo->rollBack();
        json_error('Investment not found.', 404);
    }

    if ($inv['status'] === 'claimed') {
        $pdo->rollBack();
        json_error('This reward has already been claimed.', 409);
    }

    if ($inv['status'] !== 'active') {
        $pdo->rollBack();
        json_error('This investment is not eligible to claim.', 400);
    }

    if (!$inv['is_mature']) {
        $pdo->rollBack();
        json_error('This investment is not ready to claim yet.', 400);
    }

    $totalClaim = (float)$inv['total_claim_amount'];

    $upd = $pdo->prepare("
        UPDATE investments
        SET status = 'claimed', claimed_at = NOW()
        WHERE id = ? AND user_id = ? AND status = 'active'
    ");
    $upd->execute([$investment_id, $user_id]);

    if ($upd->rowCount() !== 1) {
        // Lost a race to another request between the lock read above
        // and this write — do not credit twice.
        $pdo->rollBack();
        json_error('This reward has already been claimed.', 409);
    }

    $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
        ->execute([$totalClaim, $user_id]);
    $completionLedger=ledger_complete_investment($pdo,$user_id,$investment_id,(string)$inv['principal_amount'],(string)$inv['profit_amount']);
    $pdo->prepare('UPDATE investments SET completion_ledger_reference=? WHERE id=?')->execute([$completionLedger['principalCredit']['entry_reference'],$investment_id]);

    log_activity($user_id, 'investment_claimed', "Investment #{$investment_id} claimed: principal {$inv['principal_amount']} + profit {$inv['profit_amount']} = {$totalClaim} USDT");

    $pdo->commit();

    app_log("Investment claimed: user {$user_id}, investment {$investment_id}, total {$totalClaim}");

    json_success([
        'investment_id'  => $investment_id,
        'principal'      => (float)$inv['principal_amount'],
        'profit'         => (float)$inv['profit_amount'],
        'total_claimed'  => $totalClaim,
    ], 'Investment claimed! $' . number_format($totalClaim, 2) . ' USDT added to your balance.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('claim_investment error for user ' . $user_id . ': ' . $e->getMessage(), 'ERROR');
    json_error('Failed to claim investment. Please try again.', 500);
}
