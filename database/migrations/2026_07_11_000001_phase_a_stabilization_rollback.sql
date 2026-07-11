-- ============================================================
-- Rollback for: 2026_07_11_000001_phase_a_stabilization
--
-- Reverts the additive schema changes made by that migration.
-- Idempotent (safe to run more than once / against a DB where
-- some objects are already absent).
--
-- Back up the database before running this in any environment that
-- has accumulated real data in the restored tables/columns — dropping
-- them discards whatever rows were written since the migration ran
-- (task completions' new-column state, spin chances, telegram reward
-- claims, and user_messages rows).
-- ============================================================

DROP PROCEDURE IF EXISTS _pa_drop_col;
DELIMITER $$
CREATE PROCEDURE _pa_drop_col(IN p_table VARCHAR(64), IN p_col VARCHAR(64))
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
  ) THEN
    SET @pa_ddl = CONCAT('ALTER TABLE `', p_table, '` DROP COLUMN `', p_col, '`');
    PREPARE pa_stmt FROM @pa_ddl;
    EXECUTE pa_stmt;
    DEALLOCATE PREPARE pa_stmt;
  END IF;
END$$
DELIMITER ;

-- 1. Daily task system
CALL _pa_drop_col('users', 'daily_tasks_completed');
CALL _pa_drop_col('users', 'last_task_date');

-- 2. Spin wheel
CALL _pa_drop_col('users', 'spin_chances');

-- 3. Withdrawal schema compatibility
--    Dropping the column also drops any index defined solely on it
--    (idx_track_id), so no separate DROP INDEX step is needed.
CALL _pa_drop_col('withdrawals', 'track_id');

-- 3b. Deposit address integrity hash
CALL _pa_drop_col('user_deposit_addresses', 'address_hash');

-- 3c. Commissions source_type enum — NOT reverted automatically.
--    Reverting ENUM('deposit','task_earning','svip_unlock') back to
--    ENUM('deposit','task_earning') will corrupt/truncate any row that
--    was inserted with source_type='svip_unlock' since the forward
--    migration ran (every VIP purchase with an upline creates one).
--    If you are certain no such rows exist (check first:
--    `SELECT COUNT(*) FROM commissions WHERE source_type='svip_unlock'`),
--    revert manually with:
--      ALTER TABLE commissions MODIFY COLUMN source_type ENUM('deposit','task_earning') DEFAULT 'deposit';

-- 3d. Withdrawals status enum — NOT reverted automatically, same reasoning
--    as 3c. Check first: `SELECT COUNT(*) FROM withdrawals WHERE status='failed'`.
--    Revert manually with:
--      ALTER TABLE withdrawals MODIFY COLUMN status ENUM('pending','processing','approved','completed','rejected','cancelled') DEFAULT 'pending';

-- 4. Telegram channel reward
DROP TABLE IF EXISTS telegram_channel_rewards;

-- 5. User messaging
DROP TABLE IF EXISTS user_messages;

DROP PROCEDURE IF EXISTS _pa_drop_col;

-- ------------------------------------------------------------
-- NOT reverted intentionally:
--   - admin_settings rows seeded by step 6 of the forward migration
--     (oxapay_payout_api_key, registration_enabled, deposits_enabled,
--     withdrawals_enabled) — removing them would re-hide the payout
--     key field and re-disable the now-wired feature toggles with no
--     compatibility benefit.
--   - the withdrawal_fee_percentage data correction (step 7) — reverting
--     it to '0' would silently drop the real withdrawal fee to 0% for
--     any code still reading the setting live.
--   If you are certain no code depends on these anymore, revert them
--   manually with a reviewed, one-off UPDATE/DELETE statement.
-- ------------------------------------------------------------
