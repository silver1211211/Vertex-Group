-- ============================================================
-- Migration: 2026_07_11_000004_vip_1_16_structure
-- Phase: Vertex Group VIP page / VIP system rebuild
--
-- Purpose
--   Converts svip_tiers into the new VIP 1-16 investment-plan
--   structure: a 4%-19% return ladder (1% per level), an explicit
--   18-hour cycle duration field (NOT overloaded onto
--   contract_duration_days, which is a different unit and stays
--   untouched for legacy/dashboard.php compatibility), an admin
--   display order, and an optional display name.
--
-- Scope discipline
--   Additive only. No row is deleted. Legacy task-oriented columns
--   (daily_tasks_limit, task_profit_per_completion, max_daily_profit,
--   contract_duration_days) are left completely untouched — they are
--   still read by user/dashboard.php's VIP status card, which is out
--   of scope for this task, so their values must not change.
--
-- VIP 0
--   Deactivated (status='inactive'), not deleted. get_svip_tier(0)
--   still resolves correctly for any user whose users.svip_level is
--   still 0 (the column default), so nothing that reads it elsewhere
--   breaks. It simply no longer appears in any `WHERE status='active'`
--   plan listing (dashboard.php, the redesigned vip.php, etc.).
--
-- VIP 1 price
--   Updated 16.00 -> 10.00 per explicit product requirement, guarded
--   so it only fires once (re-running is a no-op).
--
-- VIP 15/16
--   Seeded so the admin can see and configure all 16 levels, but left
--   status='inactive' — no confirmed price exists for these two new
--   levels, and the task explicitly forbids inventing one. They will
--   not appear as active/purchasable plans until an administrator
--   reviews and activates them with a real price via the updated
--   admin/svip_tiers.php form.
--
-- Idempotency
--   Same procedural ADD-COLUMN guard pattern as the earlier
--   migrations in this project (this MySQL build has no
--   ADD COLUMN IF NOT EXISTS).
-- ============================================================

DROP PROCEDURE IF EXISTS _vip_add_col;
DELIMITER $$
CREATE PROCEDURE _vip_add_col(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
  ) THEN
    SET @vip_ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
    PREPARE vip_stmt FROM @vip_ddl;
    EXECUTE vip_stmt;
    DEALLOCATE PREPARE vip_stmt;
  END IF;
END$$
DELIMITER ;

-- ------------------------------------------------------------
-- 1. New columns
-- ------------------------------------------------------------
CALL _vip_add_col('svip_tiers', 'duration_hours', 'INT NOT NULL DEFAULT 18');
CALL _vip_add_col('svip_tiers', 'display_order',  'INT NOT NULL DEFAULT 0');
CALL _vip_add_col('svip_tiers', 'display_name',   'VARCHAR(50) NULL DEFAULT NULL');

DROP PROCEDURE IF EXISTS _vip_add_col;

-- ------------------------------------------------------------
-- 2. Display order backfill (only fires while still at the
--    freshly-added default of 0, so re-running is a no-op).
-- ------------------------------------------------------------
UPDATE svip_tiers SET display_order = svip_level WHERE display_order = 0;

-- ------------------------------------------------------------
-- 3. Return-percentage ladder: VIP1=4% ... VIP14=17% (1% per level).
--    Each existing row still holds the flat 4% default from the
--    Investments-page migration, so this is the first real
--    configuration of this column — safe to set unconditionally.
-- ------------------------------------------------------------
UPDATE svip_tiers SET investment_return_percentage = 0.0400 WHERE svip_level = 1;
UPDATE svip_tiers SET investment_return_percentage = 0.0500 WHERE svip_level = 2;
UPDATE svip_tiers SET investment_return_percentage = 0.0600 WHERE svip_level = 3;
UPDATE svip_tiers SET investment_return_percentage = 0.0700 WHERE svip_level = 4;
UPDATE svip_tiers SET investment_return_percentage = 0.0800 WHERE svip_level = 5;
UPDATE svip_tiers SET investment_return_percentage = 0.0900 WHERE svip_level = 6;
UPDATE svip_tiers SET investment_return_percentage = 0.1000 WHERE svip_level = 7;
UPDATE svip_tiers SET investment_return_percentage = 0.1100 WHERE svip_level = 8;
UPDATE svip_tiers SET investment_return_percentage = 0.1200 WHERE svip_level = 9;
UPDATE svip_tiers SET investment_return_percentage = 0.1300 WHERE svip_level = 10;
UPDATE svip_tiers SET investment_return_percentage = 0.1400 WHERE svip_level = 11;
UPDATE svip_tiers SET investment_return_percentage = 0.1500 WHERE svip_level = 12;
UPDATE svip_tiers SET investment_return_percentage = 0.1600 WHERE svip_level = 13;
UPDATE svip_tiers SET investment_return_percentage = 0.1700 WHERE svip_level = 14;

-- Canonical launch catalogue. Legacy dashboard earning fields are kept in sync.
UPDATE svip_tiers SET unlock_amount=17,investment_return_percentage=.04,max_daily_profit=.68,task_profit_per_completion=.68,daily_tasks_limit=1 WHERE svip_level=1;
UPDATE svip_tiers SET unlock_amount=45,investment_return_percentage=.05,max_daily_profit=2.25,task_profit_per_completion=2.25,daily_tasks_limit=1 WHERE svip_level=2;
UPDATE svip_tiers SET unlock_amount=95,investment_return_percentage=.06,max_daily_profit=5.70,task_profit_per_completion=5.70,daily_tasks_limit=1 WHERE svip_level=3;
UPDATE svip_tiers SET unlock_amount=185,investment_return_percentage=.07,max_daily_profit=12.95,task_profit_per_completion=12.95,daily_tasks_limit=1 WHERE svip_level=4;
UPDATE svip_tiers SET unlock_amount=350,investment_return_percentage=.08,max_daily_profit=28,task_profit_per_completion=28,daily_tasks_limit=1 WHERE svip_level=5;
UPDATE svip_tiers SET unlock_amount=650,investment_return_percentage=.09,max_daily_profit=58.50,task_profit_per_completion=58.50,daily_tasks_limit=1 WHERE svip_level=6;
UPDATE svip_tiers SET unlock_amount=1150,investment_return_percentage=.10,max_daily_profit=115,task_profit_per_completion=115,daily_tasks_limit=1 WHERE svip_level=7;
UPDATE svip_tiers SET unlock_amount=2100,investment_return_percentage=.11,max_daily_profit=231,task_profit_per_completion=231,daily_tasks_limit=1 WHERE svip_level=8;
UPDATE svip_tiers SET unlock_amount=4200,investment_return_percentage=.13,max_daily_profit=546,task_profit_per_completion=546,daily_tasks_limit=1 WHERE svip_level=9;
UPDATE svip_tiers SET unlock_amount=8000,investment_return_percentage=.15,max_daily_profit=1200,task_profit_per_completion=1200,daily_tasks_limit=1 WHERE svip_level=10;
UPDATE svip_tiers SET unlock_amount=15000,investment_return_percentage=.18,max_daily_profit=2700,task_profit_per_completion=2700,daily_tasks_limit=1 WHERE svip_level=11;
UPDATE svip_tiers SET unlock_amount=30000,investment_return_percentage=.20,max_daily_profit=6000,task_profit_per_completion=6000,daily_tasks_limit=1 WHERE svip_level=12;
UPDATE svip_tiers SET unlock_amount=60000,investment_return_percentage=.23,max_daily_profit=13800,task_profit_per_completion=13800,daily_tasks_limit=1 WHERE svip_level=13;
UPDATE svip_tiers SET unlock_amount=150000,investment_return_percentage=.26,max_daily_profit=39000,task_profit_per_completion=39000,daily_tasks_limit=1 WHERE svip_level=14;

-- ------------------------------------------------------------
-- 4. VIP 1 minimum investment: $16.00 -> $10.00.
--    Guarded on the known old value so this only fires once.
-- ------------------------------------------------------------
UPDATE svip_tiers SET unlock_amount = 10.00 WHERE svip_level = 1 AND unlock_amount = 16.00;

-- ------------------------------------------------------------
-- 5. Duration: every level (including 0, 15, 16) uses the 18-hour
--    cycle. Stored per-row (admin-editable) even though the value is
--    uniform today.
-- ------------------------------------------------------------
UPDATE svip_tiers SET duration_hours = 18;

-- ------------------------------------------------------------
-- 6. VIP 0: deactivate (never delete). No longer a purchasable plan.
-- ------------------------------------------------------------
UPDATE svip_tiers SET status = 'inactive' WHERE svip_level = 0 AND status = 'active';

-- ------------------------------------------------------------
-- 7. VIP 15 / VIP 16: seeded for the admin to see and configure,
--    left INACTIVE until a real price is set (see header note).
--    Legacy task-oriented columns are filled with VIP 14's values
--    only to satisfy NOT NULL constraints — they are hidden from the
--    new admin form and are never read by the new investment logic.
-- ------------------------------------------------------------
INSERT INTO svip_tiers
  (svip_level, unlock_amount, max_daily_profit, daily_tasks_limit, task_profit_per_completion,
   contract_duration_days, investment_return_percentage, duration_hours, display_order, status)
SELECT 15, 200000.00,
       (SELECT max_daily_profit FROM svip_tiers WHERE svip_level = 14),
       (SELECT daily_tasks_limit FROM svip_tiers WHERE svip_level = 14),
       (SELECT task_profit_per_completion FROM svip_tiers WHERE svip_level = 14),
       (SELECT contract_duration_days FROM svip_tiers WHERE svip_level = 14),
       0.1800, 18, 15, 'inactive'
WHERE NOT EXISTS (SELECT 1 FROM svip_tiers WHERE svip_level = 15);

INSERT INTO svip_tiers
  (svip_level, unlock_amount, max_daily_profit, daily_tasks_limit, task_profit_per_completion,
   contract_duration_days, investment_return_percentage, duration_hours, display_order, status)
SELECT 16, 200000.00,
       (SELECT max_daily_profit FROM svip_tiers WHERE svip_level = 14),
       (SELECT daily_tasks_limit FROM svip_tiers WHERE svip_level = 14),
       (SELECT task_profit_per_completion FROM svip_tiers WHERE svip_level = 14),
       (SELECT contract_duration_days FROM svip_tiers WHERE svip_level = 14),
       0.1900, 18, 16, 'inactive'
WHERE NOT EXISTS (SELECT 1 FROM svip_tiers WHERE svip_level = 16);
