<?php
require_once __DIR__ . '/../../config.php';
require_admin();
global $pdo;
$page_title = 'Crawl Control'; $active_nav = 'crawl';

/*
 * PHASE A9: the CRAW task-gating system is retired in this stabilization
 * phase. Its backing columns on `users` (craw_mode, craw_task_step,
 * craw_completed_today, craw_snapshot_balance, craw_entered_at, craw_gap,
 * craw_recharge_paid, craw_balance_after_t1/t2, craw_t2_price/t3_price)
 * were never restored (see database/migrations/2026_07_11_000001_phase_a_stabilization.sql),
 * so this page's original query — which filtered and selected those
 * columns directly — threw an uncaught PDOException on every load.
 *
 * This page now renders a clear "retired" notice instead of a fatal
 * error, and the nav link to it is hidden in admin/_layout.php. It is
 * kept (rather than deleted) so the URL doesn't 404 for anyone who has
 * it bookmarked, and so the historical intent is documented for whoever
 * builds the Vertex Group VIP/investment system that replaces it.
 */
include '_layout.php';
?>
<div class="card">
  <div class="card-head"><div class="card-title"><i class="fa-solid fa-spider"></i> Crawl Control — Retired</div></div>
  <div style="text-align:center;padding:40px 20px;color:var(--tm);">
    <i class="fa-solid fa-circle-info" style="font-size:32px;display:block;margin-bottom:14px;opacity:.5;"></i>
    <p style="font-size:14px;font-weight:600;color:var(--tp);margin-bottom:8px;">The CRAW task-gating feature has been retired.</p>
    <p style="font-size:13px;max-width:480px;margin:0 auto;line-height:1.6;">
      Its database columns were never present on this installation, so every crawl action was already failing.
      It no longer gates withdrawals for any user (see Phase A stabilization notes). Per-user crawl controls have
      been removed from the Users page as well. This console is kept only so the URL still resolves.
    </p>
  </div>
</div>
<?php include '_layout_end.php'; ?>
