-- Rollback: 2026_07_11_000003_referral_rate_update
UPDATE referral_settings
   SET commission_rate = 0.1400, updated_at = NOW()
 WHERE level = 1 AND commission_rate = 0.0500;
