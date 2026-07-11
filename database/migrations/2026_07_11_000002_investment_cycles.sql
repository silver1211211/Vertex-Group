-- ============================================================
-- Migration: 2026_07_11_000002_investment_cycles
-- Phase: Vertex Group Task/Investment page rebuild
--
-- Purpose
--   Adds the backing schema for the new 18-hour investment-claim
--   model shown on the redesigned user/tasks.php ("Investments")
--   page. No such lifecycle (started_at/matures_at/claimed_at/status)
--   existed anywhere in the project before this migration — confirmed
--   by inspecting every table in the live database.
--
-- Scope discipline
--   Additive only. No table is dropped, no column is renamed, no
--   existing row is deleted. OxaPay, deposits, withdrawals, auth,
--   referral_settings, and commissions are untouched. The legacy
--   daily-task tables (daily_tasks, task_completions) and the
--   telegram_channel_rewards table are left exactly as they are —
--   the latter is reused (not duplicated) for the one-time Telegram
--   bonus, per the "reuse an existing working table" rule.
--
-- Idempotency
--   Same procedural guard pattern as
--   2026_07_11_000001_phase_a_stabilization.sql (this MySQL 8.4.3
--   build does not support ADD COLUMN IF NOT EXISTS). Safe to re-run.
-- ============================================================

DROP PROCEDURE IF EXISTS _inv_add_col;
DELIMITER $$
CREATE PROCEDURE _inv_add_col(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
  ) THEN
    SET @inv_ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
    PREPARE inv_stmt FROM @inv_ddl;
    EXECUTE inv_stmt;
    DEALLOCATE PREPARE inv_stmt;
  END IF;
END$$
DELIMITER ;

-- ------------------------------------------------------------
-- 1. svip_tiers.investment_return_percentage
--    The tier's return rate for an investment cycle (e.g. 0.0400 = 4%),
--    snapshotted into each investment row at creation time so a later
--    admin edit here never changes the terms of an already-active or
--    already-claimed investment. Defaults to 4% (matches the example
--    in the spec) for every existing tier; an admin can adjust per
--    tier later via a direct settings update — no UI for that is
--    added in this pass (out of this task's admin-impact scope).
-- ------------------------------------------------------------
CALL _inv_add_col('svip_tiers', 'investment_return_percentage', 'DECIMAL(6,4) NOT NULL DEFAULT 0.0400');

-- ------------------------------------------------------------
-- 2. investments — one row per investment cycle.
--    status: 'active' | 'claimed' | 'cancelled'. Deliberately no
--    'claimable' status — eligibility is always derived at read/claim
--    time as (status = 'active' AND matures_at <= NOW()), per the
--    "choose the simplest safe model" instruction.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS investments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    svip_level INT NOT NULL,
    principal_amount DECIMAL(20,2) NOT NULL,
    return_percentage DECIMAL(6,4) NOT NULL,
    profit_amount DECIMAL(20,2) NOT NULL,
    total_claim_amount DECIMAL(20,2) NOT NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    matures_at DATETIME NOT NULL,
    claimed_at DATETIME DEFAULT NULL,
    status ENUM('active','claimed','cancelled') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status),
    INDEX idx_user_matures (user_id, matures_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. Telegram one-time reward amount, made admin-configurable
--    instead of hardcoded in api/claim_telegram_reward.php. Seeded to
--    0.50 per this task's spec. INSERT IGNORE never overwrites a
--    value an admin may already have set.
-- ------------------------------------------------------------
INSERT IGNORE INTO admin_settings (setting_key, setting_value, setting_description) VALUES
  ('telegram_reward_amount', '0.50', 'One-time Telegram channel join reward, in USDT (claimable once per account for life)');

-- ------------------------------------------------------------
-- Cleanup
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS _inv_add_col;
