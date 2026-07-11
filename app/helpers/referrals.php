<?php
// app/helpers/referrals.php — Referral system helpers.
// PHASE B: moved out of config.php verbatim, including the Phase A2 fix
// (the duplicate-fetchAll bug in distribute_referral_commissions() and
// its defensive guards). Same names, params, return values, and side
// effects as before this split — referral rates and commission math
// are unchanged.

// ============================================
// REFERRAL SYSTEM HELPERS
// ============================================

function generate_referral_code() {
    global $pdo;

    do {
        $code = strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6));

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referral_code = ?");
        $stmt->execute([$code]);
        $exists = $stmt->fetchColumn() > 0;

    } while ($exists);

    return $code;
}

function get_user_upline($user_id) {
    global $pdo;

    $upline = [];
    $current_referrer_id = $user_id;

    for ($level = 1; $level <= 3; $level++) {
        try {
            $stmt = $pdo->prepare("SELECT referrer_id FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$current_referrer_id]);
            $user = $stmt->fetch();

            if (!$user || !$user['referrer_id']) {
                break;
            }

            $upline[$level] = $user['referrer_id'];
            $current_referrer_id = $user['referrer_id'];
        } catch (Exception $e) {
            break;
        }
    }

    return $upline;
}

function distribute_referral_commissions($referred_user_id, $amount, $source_type = 'deposit') {
    global $pdo;

    // Defensive: a zero/negative source amount would still "pay" a
    // rounded-down but nonzero commission on some inputs and skews
    // records for no reason — nothing to distribute, so stop here.
    $amount = (float)$amount;
    if ($amount <= 0) {
        app_log("distribute_referral_commissions: skipped, non-positive source amount ({$amount}) for user {$referred_user_id}");
        return;
    }

    $upline = get_user_upline($referred_user_id);

    if (empty($upline)) {
        app_log("No upline found for user {$referred_user_id}");
        return;
    }

    try {
        // PHASE A2 FIX: this query's result set was previously fetched
        // twice via fetchAll() on the same $stmt. The first fetchAll()
        // consumes the cursor, so the second call always returned an
        // empty array and silently overwrote the correctly-populated
        // $rates with [] — meaning every commission loop below skipped
        // every referrer (isset($rates[$level]) was always false) and
        // no commission was ever paid or recorded, with no error raised
        // anywhere. Fixed by fetching once.
        $stmt = $pdo->query("SELECT level, commission_rate FROM referral_settings WHERE status = 'active' ORDER BY level");
        $rawRates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rates = [];
        foreach ($rawRates as $row) {
            $rates[$row['level']] = $row['commission_rate'];
        }

        foreach ($upline as $level => $referrer_id) {
            // Defensive: no active rate configured for this level, or
            // the upline walk produced an empty/invalid referrer id.
            if (!isset($rates[$level]) || empty($referrer_id)) {
                continue;
            }

            $rate = $rates[$level];
            $commission = $amount * $rate;

           $stmt = $pdo->prepare("UPDATE users SET balance = balance + ?, commission_balance = commission_balance + ? WHERE id = ?");
$stmt->execute([$commission, $commission, $referrer_id]);

            $stmt = $pdo->prepare("
                INSERT INTO commissions
                (referrer_user_id, referred_user_id, commission_level, commission_rate, source_type, source_amount, commission_amount, status, paid_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', NOW())
            ");
            $stmt->execute([$referrer_id, $referred_user_id, $level, $rate, $source_type, $amount, $commission]);

            app_log("Commission paid: Level {$level}, Referrer {$referrer_id}, Amount: {$commission}");
        }
    } catch (Exception $e) {
        app_log("Commission distribution error: " . $e->getMessage(), 'ERROR');
    }
}
