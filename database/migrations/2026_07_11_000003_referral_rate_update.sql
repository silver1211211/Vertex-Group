-- ============================================================
-- Migration: 2026_07_11_000003_referral_rate_update
-- Phase: Vertex Group Team/Referral page rebuild
--
-- Purpose
--   Updates the active Level 1 referral commission rate from 14% to
--   5%, per explicit user authorization. Level 2 (2%) and Level 3 (1%)
--   are already correct and are left untouched.
--
-- Why this is safe
--   app/helpers/referrals.php's distribute_referral_commissions()
--   already reads rates dynamically from `referral_settings WHERE
--   status='active'` at the moment each commission is paid, and each
--   `commissions` row stores its own `commission_rate` snapshot at
--   creation time. So this is a pure data change: it only affects
--   commissions paid AFTER this migration runs. Every existing row in
--   `commissions` keeps the rate (and amount) that applied when it
--   was created — nothing here touches that table.
--   admin/commissions.php reads `referral_settings` directly too, so
--   its rate-editor UI reflects this change automatically.
--
-- Idempotency
--   A plain UPDATE guarded by the current known value is safe to
--   re-run: it only fires once (the first time it finds 0.1400), and
--   is a no-op on every subsequent run.
-- ============================================================

UPDATE referral_settings
   SET commission_rate = 0.0500, updated_at = NOW()
 WHERE level = 1 AND commission_rate = 0.1400;
