<?php
// api/enter_craw_mode.php
//
// PHASE A9: the CRAW task-gating system is retired in this stabilization
// phase rather than restored — see database/migrations/2026_07_11_000001_phase_a_stabilization.sql
// header notes. None of the users.craw_* columns this file used to write
// to (craw_mode, craw_task_step, craw_completed_today, craw_entered_at,
// craw_snapshot_balance, craw_balance_after_t1/t2, craw_t3_price,
// craw_recharge_paid) were restored, so the UPDATE this file used to run
// would throw SQLSTATE[42S22] on every call.
//
// user/withdraw.php's JS no longer calls this endpoint as a withdrawal
// gate (see the Phase A fix in that file), but the endpoint is kept —
// returning a clean, honest "not active" response instead of a 500 —
// in case anything still reaches it directly.

require_once __DIR__ . '/../config.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

json_success([
    'already_active' => false,
    'craw_step'      => 0,
    'craw_disabled'  => true,
    'message'        => 'The CRAW task requirement has been retired. You can withdraw without completing any tasks.',
]);
