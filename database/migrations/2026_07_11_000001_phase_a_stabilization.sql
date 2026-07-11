-- ============================================================
-- Migration: 2026_07_11_000001_phase_a_stabilization
-- Phase: A (Production Stabilization) — precedes the Vertex Group rebuild
--
-- Purpose
--   Restores database objects that the live PHP code depends on but
--   that were never present in database/schema.sql or the live
--   database, so those code paths stop throwing and stop being
--   silently disabled. Also seeds settings keys that Phase A wires
--   into real runtime checks, and corrects one setting value that is
--   about to start being read live (see step 7).
--
-- Scope discipline
--   Additive only. No table is dropped, no column is renamed, no
--   existing row is deleted, no OxaPay/auth/referral-rate table or
--   column is touched. database/schema.sql is left as the untouched
--   baseline/reference schema — this file supplements it.
--
-- Idempotency
--   Every operation checks information_schema before acting, via the
--   two helper procedures below. Safe to run this file multiple
--   times; re-running is a no-op once applied. (This MySQL 8.4.3
--   build does not support `ADD COLUMN/INDEX IF NOT EXISTS`, hence
--   the procedural guard instead of relying on that clause.)
--
-- Modules deliberately NOT restored here (see Phase A report §A9):
--   - CRAW system (craw_mode, craw_task_step, craw_snapshot_balance,
--     craw_entered_at, craw_gap, craw_recharge_paid,
--     craw_balance_after_t1/t2, craw_t2_price/t3_price, craw_sessions)
--     — disabled in code instead of recreated.
--   - reviews / review_settings — disabled in code instead of recreated.
-- ============================================================

DROP PROCEDURE IF EXISTS _pa_add_col;
DELIMITER $$
CREATE PROCEDURE _pa_add_col(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
  ) THEN
    SET @pa_ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
    PREPARE pa_stmt FROM @pa_ddl;
    EXECUTE pa_stmt;
    DEALLOCATE PREPARE pa_stmt;
  END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS _pa_add_index;
DELIMITER $$
CREATE PROCEDURE _pa_add_index(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_def VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
  ) THEN
    SET @pa_ddl = CONCAT('ALTER TABLE `', p_table, '` ADD INDEX `', p_index, '` ', p_def);
    PREPARE pa_stmt FROM @pa_ddl;
    EXECUTE pa_stmt;
    DEALLOCATE PREPARE pa_stmt;
  END IF;
END$$
DELIMITER ;

-- ------------------------------------------------------------
-- 1. Daily task system (api/complete_task.php)
--    Restores the two columns that currently cause every task
--    completion attempt to throw SQLSTATE[42S22].
-- ------------------------------------------------------------
CALL _pa_add_col('users', 'daily_tasks_completed', 'INT NOT NULL DEFAULT 0');
CALL _pa_add_col('users', 'last_task_date',         'DATE NULL DEFAULT NULL');

-- ------------------------------------------------------------
-- 2. Spin wheel (api/unlock_svip.php step 5, user/ajax_spin_claim.php)
--    Restores the column whose absence rolls back an entire VIP
--    purchase transaction for referred users buying level >= 3.
--    ajax_spin_claim.php's decrement is already race-safe
--    (`WHERE spin_chances > 0` inside a transaction) — no app
--    change needed there once the column exists.
-- ------------------------------------------------------------
CALL _pa_add_col('users', 'spin_chances', 'INT UNSIGNED NOT NULL DEFAULT 0');

-- ------------------------------------------------------------
-- 3. Withdrawal schema compatibility (api/submit_withdrawal.php)
--    `fee` -> existing `withdrawal_fee` column (app fixed, no DB change)
--    `txid` -> existing `transaction_hash` column (app fixed, no DB change)
--    `note` -> existing `admin_notes` column (app fixed, no DB change)
--    `track_id` has no existing equivalent and is needed to safely
--    reconcile a payout with OxaPay's own reference — added here.
-- ------------------------------------------------------------
CALL _pa_add_col('withdrawals', 'track_id', 'VARCHAR(100) NULL DEFAULT NULL');
CALL _pa_add_index('withdrawals', 'idx_track_id', '(track_id)');

-- ------------------------------------------------------------
-- 3b. Deposit address integrity hash (api/get_deposit_address.php)
--    PROTECTED FILE — this does not touch the OxaPay algorithm, the
--    callback URL, the static-address payload, or the credit formula.
--    It restores a storage column the protected file already tries to
--    INSERT/compare against (hash_hmac of the address using the OxaPay
--    API key, to detect direct DB tampering of a saved address). Its
--    absence currently makes every NEW deposit-address request fail
--    with a caught, but real, "Failed to save address" DB error —
--    existing/previously-issued addresses are unaffected either way.
-- ------------------------------------------------------------
CALL _pa_add_col('user_deposit_addresses', 'address_hash', 'VARCHAR(64) NULL DEFAULT NULL');

-- ------------------------------------------------------------
-- 3c. Commissions source_type enum (config.php distribute_referral_commissions(),
--    api/unlock_svip.php) — CONFIRMED BY LIVE TESTING, not just code
--    inspection: `commissions.source_type` is ENUM('deposit','task_earning').
--    api/unlock_svip.php has always called the commission-payout logic
--    with source_type='svip_unlock', which is not a valid value for this
--    enum. Under this server's sql_mode that insert throws
--    SQLSTATE[01000] "Data truncated for column 'source_type'", which
--    distribute_referral_commissions()'s own try/catch swallows —
--    aborting the upline loop after level 1 (whose balance credit had
--    already executed via a separate statement, but whose commissions
--    audit row was also lost) and never reaching levels 2/3 at all.
--    Confirmed via an end-to-end test purchase in this Phase A pass
--    (see test report). Adding the missing enum value is the smallest
--    possible fix — it does not touch 'deposit' or 'task_earning' or
--    any existing row.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS _pa_add_enum_value;
DELIMITER $$
CREATE PROCEDURE _pa_add_enum_value(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_new_type VARCHAR(255), IN p_needle VARCHAR(64))
BEGIN
  DECLARE v_current_type VARCHAR(255);
  SELECT COLUMN_TYPE INTO v_current_type
    FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col;

  IF v_current_type IS NOT NULL AND INSTR(v_current_type, p_needle) = 0 THEN
    SET @pa_ddl = CONCAT('ALTER TABLE `', p_table, '` MODIFY COLUMN `', p_col, '` ', p_new_type);
    PREPARE pa_stmt FROM @pa_ddl;
    EXECUTE pa_stmt;
    DEALLOCATE PREPARE pa_stmt;
  END IF;
END$$
DELIMITER ;

CALL _pa_add_enum_value(
  'commissions', 'source_type',
  "ENUM('deposit','task_earning','svip_unlock') DEFAULT 'deposit'",
  'svip_unlock'
);

-- ------------------------------------------------------------
-- 3d. Withdrawals status enum (api/submit_withdrawal.php refund_withdrawal())
--    CONFIRMED BY LIVE TESTING: `withdrawals.status` is
--    ENUM('pending','processing','approved','completed','rejected','cancelled')
--    — it has never included 'failed'. api/submit_withdrawal.php sets
--    status='failed' in two places (refund_withdrawal(), and the
--    OxaPay-rejected branch). Confirmed live: refund_withdrawal() runs
--    the balance-credit UPDATE and the status UPDATE as two separate
--    statements with no transaction between them, so the balance
--    refund succeeds but the status UPDATE throws (invalid enum value)
--    and is swallowed by that function's catch block — every
--    failed/refunded withdrawal has been silently stuck at whatever
--    status it had before (typically 'processing') forever, in both
--    the user's own history view and the admin withdrawals list.
-- ------------------------------------------------------------
CALL _pa_add_enum_value(
  'withdrawals', 'status',
  "ENUM('pending','processing','approved','completed','rejected','cancelled','failed') DEFAULT 'pending'",
  'failed'
);

DROP PROCEDURE IF EXISTS _pa_add_enum_value;

-- ------------------------------------------------------------
-- 4. Telegram channel reward (api/claim_telegram_reward.php)
--    UNIQUE(user_id) enforces "claim once" at the DB layer, closing
--    the TOCTOU gap the app-level pre-check alone could not close.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS telegram_channel_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward DECIMAL(20,2) NOT NULL DEFAULT 3.20,
    claimed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_reward (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. User messaging (admin/messages.php, api/notifications.php,
--    api/mark_message_read.php) — columns match exactly what those
--    three files already read/write; read_at added since
--    mark_message_read.php is extended in this phase to set it.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    admin_id INT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    msg_type ENUM('all','svip','specific') NOT NULL DEFAULT 'specific',
    svip_level INT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 6. Settings — seed only missing keys, never overwrite an
--    existing row (INSERT IGNORE relies on the UNIQUE setting_key).
-- ------------------------------------------------------------
INSERT IGNORE INTO admin_settings (setting_key, setting_value, setting_description) VALUES
  ('oxapay_payout_api_key', '', 'OxaPay payout (withdrawal) API key — required for withdrawals to process'),
  ('registration_enabled',  '1', 'Allow new user registrations (1=on, 0=off)'),
  ('deposits_enabled',      '1', 'Allow issuance of new deposit addresses (1=on, 0=off)'),
  ('withdrawals_enabled',   '1', 'Allow withdrawal submissions (1=on, 0=off)');

-- ------------------------------------------------------------
-- 7. Data correction: withdrawal_fee_percentage.
--    This key has never been read by any code path — submit_withdrawal.php
--    hardcodes 16% regardless of its value. Phase A wires the setting
--    to actually take effect. To avoid silently changing the real fee
--    the moment that happens, this corrects the value to 16 (the fee
--    that has ACTUALLY been charged) — but ONLY if the row still holds
--    the untouched schema.sql seed value ('0'). A value an admin may
--    already have deliberately changed is left alone.
-- ------------------------------------------------------------
UPDATE admin_settings
   SET setting_value = '16', updated_at = NOW()
 WHERE setting_key = 'withdrawal_fee_percentage' AND setting_value = '0';

-- ------------------------------------------------------------
-- Cleanup
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS _pa_add_col;
DROP PROCEDURE IF EXISTS _pa_add_index;
