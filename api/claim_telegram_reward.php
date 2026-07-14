<?php
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'Telegram bonuses are no longer available.']);
exit;
// api/claim_telegram_reward.php
// One-time reward for joining the Vertex Group Telegram channel.
// Amount is admin-configurable via admin_settings('telegram_reward_amount'),
// not hardcoded or frontend-controlled. Default/spec value: $0.50.
//
// "Once per account for life" is enforced by the UNIQUE(user_id)
// constraint on telegram_channel_rewards (see database/migrations/
// 2026_07_11_000001_phase_a_stabilization.sql) — not by localStorage,
// cookies, or a disabled button. A second concurrent claim attempt
// hits that unique-key violation, its transaction rolls back (no
// balance credit), and it is now reported back as the same clean
// "already claimed" message a straightforward duplicate gets.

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

global $pdo;
$user_id = (int) $_SESSION['user_id'];
$reward  = round((float) get_setting('telegram_reward_amount', 0.50), 2);

// --- Guard: already claimed? (fast pre-check; the UNIQUE key below
//     is the real, race-safe guarantee) ---
$chk = $pdo->prepare("SELECT id FROM telegram_channel_rewards WHERE user_id = ? LIMIT 1");
$chk->execute([$user_id]);
if ($chk->fetch()) {
    json_error('This reward has already been claimed.', 409);
}

// Two concurrent first-time claims can race past the pre-check above
// and both reach the INSERT. Confirmed by live concurrency testing:
// InnoDB does not always resolve that race as a clean 1062 duplicate-
// key error — it can also surface as a 40001 deadlock on either side.
// Both outcomes are financially safe (the losing transaction rolls
// back completely, so the balance credit never double-applies), but
// a deadlock is transient and worth one automatic retry so a genuine
// double-tap doesn't need to fail with a raw "try again" error.
$maxAttempts = 2;
for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    try {
        $pdo->beginTransaction();

        $pdo->prepare("
            INSERT INTO telegram_channel_rewards (user_id, reward, claimed_at)
            VALUES (?, ?, NOW())
        ")->execute([$user_id, $reward]);

        $pdo->prepare("
            UPDATE users SET balance = balance + ? WHERE id = ?
        ")->execute([$reward, $user_id]);

        log_activity($user_id, 'telegram_reward', "Telegram channel reward claimed: +{$reward} USDT");

        $pdo->commit();

        app_log("Telegram reward claimed: User {$user_id}, +{$reward} USDT");

        json_success([
            'reward'  => $reward,
        ], 'Reward claimed! +$' . number_format($reward, 2) . ' USDT added to your balance.');

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        // MySQL 1062 = duplicate key on unique_user_reward — a concurrent
        // request already claimed this between our pre-check and our INSERT.
        if ((int)$e->errorInfo[1] === 1062) {
            json_error('This reward has already been claimed.', 409);
        }

        // MySQL 1213 = deadlock — retry once, then re-check "already
        // claimed" before giving up (the other side may have won).
        if ((int)$e->errorInfo[1] === 1213 && $attempt < $maxAttempts) {
            usleep(100000);
            continue;
        }

        app_log("claim_telegram_reward ERROR: " . $e->getMessage(), 'ERROR');
        $chk->execute([$user_id]);
        if ($chk->fetch()) {
            json_error('This reward has already been claimed.', 409);
        }
        json_error('Failed to claim reward. Please try again.', 500);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        app_log("claim_telegram_reward ERROR: " . $e->getMessage(), 'ERROR');
        json_error('Failed to claim reward.', 500);
    }
}
