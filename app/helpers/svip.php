<?php
// app/helpers/svip.php — SVIP/VIP tier lookup helpers.
// PHASE B: calculate_svip_level() and get_svip_tier() moved out of
// config.php verbatim (same names, params, return values, side effects).
//
// get_active_svip_tiers() is new in Phase B — it did not exist in
// config.php. It replaces an identical, unguarded query
// (`SELECT * FROM svip_tiers WHERE status='active' ORDER BY svip_level ASC`,
// fetched with PDO::FETCH_ASSOC) that was duplicated byte-for-byte in
// user/vip.php and user/dashboard.php (confirmed via direct comparison
// before extraction, per the Phase B16 "only extract when SQL, output
// shape, filtering, ordering, and error behavior are identical" rule).
// Intentionally left without a try/catch, matching the original
// call sites' behavior exactly (an unguarded PDOException on failure).

function calculate_svip_level($amount) {
    global $pdo;

    try {
        $stmt = $pdo->query("
            SELECT svip_level
            FROM svip_tiers
            WHERE unlock_amount <= {$amount}
            AND svip_level > 0
            AND status = 'active'
            ORDER BY unlock_amount DESC
            LIMIT 1
        ");

        $tier = $stmt->fetch();
        return $tier ? $tier['svip_level'] : 0;
    } catch (Exception $e) {
        return 0;
    }
}

function get_svip_tier($level) {
    global $pdo;

    try {
        if ((int)$level < 1) return null;
        $stmt = $pdo->prepare("SELECT * FROM svip_tiers WHERE svip_level = ? AND svip_level > 0 LIMIT 1");
        $stmt->execute([$level]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function get_active_svip_tiers(PDO $pdo): array {
    $stmt = $pdo->query("SELECT * FROM svip_tiers WHERE status='active' AND svip_level > 0 ORDER BY svip_level ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
