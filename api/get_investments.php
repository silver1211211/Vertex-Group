<?php
// api/get_investments.php - List the logged-in user's investment cycles
//
// Read-only. Splits rows into active (not yet matured), claimable
// (matured, not yet claimed), and a paginated claimed history, plus a
// compact summary. Eligibility fields (is_mature) are computed by the
// database server via NOW() so the client never has to trust its own
// clock — the countdown shown in the UI is presentational only and
// has no bearing on what api/claim_investment.php will actually allow.

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    json_error('Authentication required.', 401);
}

global $pdo;
$user_id = (int) $_SESSION['user_id'];

$history_limit  = isset($_GET['history_limit'])  ? max(1, min(50, (int)$_GET['history_limit']))  : 10;
$history_offset = isset($_GET['history_offset']) ? max(0, (int)$_GET['history_offset']) : 0;

try {
    $stmt = $pdo->prepare("
        SELECT id, svip_level, principal_amount, return_percentage, profit_amount,
               total_claim_amount, started_at, matures_at, claimed_at, status,
               (status = 'active' AND matures_at <= NOW()) AS is_mature
        FROM investments
        WHERE user_id = ? AND status = 'active'
        ORDER BY matures_at ASC
    ");
    $stmt->execute([$user_id]);
    $open = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $active     = [];
    $claimable  = [];
    foreach ($open as $row) {
        $row['is_mature'] = (bool)$row['is_mature'];
        if ($row['is_mature']) {
            $claimable[] = $row;
        } else {
            $active[] = $row;
        }
    }

    $stmt = $pdo->prepare("
        SELECT id, svip_level, principal_amount, return_percentage, profit_amount,
               total_claim_amount, started_at, matures_at, claimed_at, status
        FROM investments
        WHERE user_id = ? AND status = 'claimed'
        ORDER BY claimed_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $history_limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(3, $history_offset, PDO::PARAM_INT);
    $stmt->execute();
    $historyRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $history_has_more = count($historyRows) > $history_limit;
    $history = array_slice($historyRows, 0, $history_limit);

    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS completed_count, COALESCE(SUM(profit_amount), 0) AS total_returns
        FROM investments WHERE user_id = ? AND status = 'claimed'
    ");
    $stmt->execute([$user_id]);
    $historyStats = $stmt->fetch(PDO::FETCH_ASSOC);

    $claimable_amount = 0.0;
    foreach ($claimable as $row) { $claimable_amount += (float)$row['total_claim_amount']; }

    $stmt = $pdo->query("SELECT NOW() AS server_now");
    $serverNow = $stmt->fetch(PDO::FETCH_ASSOC)['server_now'];

    json_success([
        'active'            => $active,
        'claimable'         => $claimable,
        'history'           => $history,
        'history_has_more'  => $history_has_more,
        'summary' => [
            'active_count'     => count($active) + count($claimable),
            'claimable_amount' => round($claimable_amount, 2),
            'completed_count'  => (int)$historyStats['completed_count'],
            'total_returns'    => round((float)$historyStats['total_returns'], 2),
        ],
        'server_now' => $serverNow,
    ], 'Investments retrieved');

} catch (Exception $e) {
    app_log('get_investments error: ' . $e->getMessage(), 'ERROR');
    json_error('We couldn\'t load your investments. Please try again.', 500);
}
