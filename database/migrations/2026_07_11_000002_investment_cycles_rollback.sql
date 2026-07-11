-- ============================================================
-- Rollback: 2026_07_11_000002_investment_cycles
-- Reverses the additive changes in the matching forward migration.
-- Safe only if no real investment data needs to be preserved —
-- dropping `investments` destroys any rows it contains.
-- ============================================================

DELETE FROM admin_settings WHERE setting_key = 'telegram_reward_amount';

DROP TABLE IF EXISTS investments;

ALTER TABLE svip_tiers DROP COLUMN IF EXISTS investment_return_percentage;
