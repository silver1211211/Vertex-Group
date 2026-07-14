CREATE TABLE IF NOT EXISTS user_financial_accounts (
 user_id INT NOT NULL PRIMARY KEY,
 deposit_balance DECIMAL(36,18) NOT NULL DEFAULT 0,
 available_balance DECIMAL(36,18) NOT NULL DEFAULT 0,
 reserved_withdrawal_balance DECIMAL(36,18) NOT NULL DEFAULT 0,
 reserved_investment_balance DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_confirmed_deposits DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_investment_principal DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_investment_returns DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_profit_earned DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_referral_commission DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_task_rewards DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_bonus_rewards DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_requested_withdrawals DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_withdrawal_fees DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_completed_withdrawals DECIMAL(36,18) NOT NULL DEFAULT 0,
 total_refunded_withdrawals DECIMAL(36,18) NOT NULL DEFAULT 0,
 risk_counter INT UNSIGNED NOT NULL DEFAULT 0,
 ledger_cutover_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 CONSTRAINT fk_financial_account_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_ledger_entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, entry_reference CHAR(32) NOT NULL,
 idempotency_key VARCHAR(255) NOT NULL, user_id INT NOT NULL,
 account_bucket ENUM('deposit','available','reserved_withdrawal','reserved_investment','memorandum') NOT NULL,
 entry_type VARCHAR(80) NOT NULL, direction ENUM('credit','debit') NOT NULL,
 amount DECIMAL(36,18) NOT NULL, currency VARCHAR(16) NOT NULL DEFAULT 'USDT',
 balance_before DECIMAL(36,18) NOT NULL, balance_after DECIMAL(36,18) NOT NULL,
 related_type VARCHAR(50) NULL, related_id VARCHAR(100) NULL,
 description VARCHAR(500) NOT NULL, metadata_json JSON NULL,
 status ENUM('posted','reversed','pending') NOT NULL DEFAULT 'posted',
 created_by_type ENUM('system','user','admin','worker','migration') NOT NULL,
 created_by_id INT NULL, correction_of_entry_id BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL,
 UNIQUE KEY uq_ledger_reference(entry_reference), UNIQUE KEY uq_ledger_idempotency(idempotency_key),
 KEY idx_ledger_user_time(user_id,created_at,id), KEY idx_ledger_related(related_type,related_id),
 KEY idx_ledger_filter(user_id,entry_type,account_bucket,direction,status),
 CONSTRAINT fk_ledger_user FOREIGN KEY(user_id) REFERENCES users(id),
 CONSTRAINT fk_ledger_correction FOREIGN KEY(correction_of_entry_id) REFERENCES user_ledger_entries(id),
 CHECK(amount > 0), CHECK(balance_after >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ledger_reconciliation_runs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, run_reference CHAR(32) NOT NULL,
 requested_user_id INT NULL, users_checked INT UNSIGNED NOT NULL DEFAULT 0,
 mismatches_found INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('running','matched','mismatch','failed') NOT NULL,
 report_json JSON NULL, operator_reference VARCHAR(100) NULL, started_at DATETIME NOT NULL,
 completed_at DATETIME NULL, UNIQUE KEY uq_reconciliation_reference(run_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ledger_security_alerts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NULL,
 alert_type VARCHAR(100) NOT NULL, severity ENUM('info','warning','critical') NOT NULL,
 event_reference VARCHAR(255) NULL, safe_context_json JSON NULL,
 status ENUM('open','acknowledged','resolved') NOT NULL DEFAULT 'open',
 created_at DATETIME NOT NULL, resolved_at DATETIME NULL,
 KEY idx_ledger_alert_status(status,severity,created_at), KEY idx_ledger_alert_user(user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP PROCEDURE IF EXISTS _ledger_add_col;
DELIMITER $$
CREATE PROCEDURE _ledger_add_col(IN t VARCHAR(64),IN n VARCHAR(64),IN d VARCHAR(255)) BEGIN
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=t AND COLUMN_NAME=n) THEN
  SET @q=CONCAT('ALTER TABLE `',t,'` ADD COLUMN `',n,'` ',d);PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
 END IF;
END$$
DELIMITER ;
CALL _ledger_add_col('pending_deposits','ledger_entry_id','BIGINT UNSIGNED NULL');
CALL _ledger_add_col('investments','principal_ledger_entry_id','BIGINT UNSIGNED NULL');
CALL _ledger_add_col('investments','completion_ledger_reference','CHAR(32) NULL');
CALL _ledger_add_col('withdrawals','reservation_ledger_reference','CHAR(32) NULL');
CALL _ledger_add_col('withdrawals','completion_ledger_reference','CHAR(32) NULL');
CALL _ledger_add_col('withdrawals','refund_ledger_reference','CHAR(32) NULL');
DROP PROCEDURE IF EXISTS _ledger_add_col;

INSERT INTO user_financial_accounts(user_id,deposit_balance,available_balance,reserved_withdrawal_balance,reserved_investment_balance,total_confirmed_deposits,total_investment_principal,total_investment_returns,total_profit_earned,total_referral_commission,total_task_rewards,total_requested_withdrawals,total_withdrawal_fees,total_completed_withdrawals,total_refunded_withdrawals,ledger_cutover_at,created_at,updated_at)
SELECT u.id,u.total_deposited,u.balance,
 COALESCE((SELECT SUM(w.amount) FROM withdrawals w WHERE w.user_id=u.id AND w.status IN('pending','broadcasting','processing','failed') AND w.refunded_at IS NULL),0),
 COALESCE((SELECT SUM(i.principal_amount) FROM investments i WHERE i.user_id=u.id AND i.status='active'),0),
 COALESCE((SELECT SUM(COALESCE(pd.detected_amount,pd.amount)) FROM pending_deposits pd WHERE pd.user_id=u.id AND pd.status='completed'),0),
 COALESCE((SELECT SUM(i.principal_amount) FROM investments i WHERE i.user_id=u.id),0),
 COALESCE((SELECT SUM(i.total_claim_amount) FROM investments i WHERE i.user_id=u.id AND i.status='claimed'),0),
 COALESCE((SELECT SUM(i.profit_amount) FROM investments i WHERE i.user_id=u.id AND i.status='claimed'),0),u.commission_balance,
 COALESCE((SELECT SUM(tc.earnings) FROM task_completions tc WHERE tc.user_id=u.id),0),
 COALESCE((SELECT SUM(w.amount) FROM withdrawals w WHERE w.user_id=u.id),0),
 COALESCE((SELECT SUM(w.withdrawal_fee) FROM withdrawals w WHERE w.user_id=u.id AND w.status='completed'),0),
 COALESCE((SELECT SUM(w.amount) FROM withdrawals w WHERE w.user_id=u.id AND w.status='completed'),0),
 COALESCE((SELECT SUM(w.amount) FROM withdrawals w WHERE w.user_id=u.id AND w.refunded_at IS NOT NULL),0),NOW(),NOW(),NOW()
FROM users u ON DUPLICATE KEY UPDATE user_id=VALUES(user_id);

INSERT IGNORE INTO user_ledger_entries(entry_reference,idempotency_key,user_id,account_bucket,entry_type,direction,amount,balance_before,balance_after,related_type,related_id,description,metadata_json,status,created_by_type,created_at)
SELECT LOWER(HEX(RANDOM_BYTES(16))),CONCAT('opening:available:',id),id,'available','opening_balance','credit',balance,0,balance,'user',id,'Migrated from legacy available balance',JSON_OBJECT('migration','2026_07_13_000011','source_field','users.balance'),'posted','migration',NOW() FROM users WHERE balance>0;
INSERT IGNORE INTO user_ledger_entries(entry_reference,idempotency_key,user_id,account_bucket,entry_type,direction,amount,balance_before,balance_after,related_type,related_id,description,metadata_json,status,created_by_type,created_at)
SELECT LOWER(HEX(RANDOM_BYTES(16))),CONCAT('opening:deposit:',id),id,'deposit','opening_balance','credit',total_deposited,0,total_deposited,'user',id,'Migrated from legacy deposited balance',JSON_OBJECT('migration','2026_07_13_000011','source_field','users.total_deposited'),'posted','migration',NOW() FROM users WHERE total_deposited>0;
INSERT IGNORE INTO user_ledger_entries(entry_reference,idempotency_key,user_id,account_bucket,entry_type,direction,amount,balance_before,balance_after,related_type,related_id,description,metadata_json,status,created_by_type,created_at)
SELECT LOWER(HEX(RANDOM_BYTES(16))),CONCAT('opening:reserved_withdrawal:',u.id),u.id,'reserved_withdrawal','opening_balance','credit',a.reserved_withdrawal_balance,0,a.reserved_withdrawal_balance,'user',u.id,'Migrated from legacy unrefunded withdrawal reservations',JSON_OBJECT('migration','2026_07_13_000011','source_records','withdrawals'),'posted','migration',NOW() FROM users u JOIN user_financial_accounts a ON a.user_id=u.id WHERE a.reserved_withdrawal_balance>0;
INSERT IGNORE INTO user_ledger_entries(entry_reference,idempotency_key,user_id,account_bucket,entry_type,direction,amount,balance_before,balance_after,related_type,related_id,description,metadata_json,status,created_by_type,created_at)
SELECT LOWER(HEX(RANDOM_BYTES(16))),CONCAT('opening:reserved_investment:',u.id),u.id,'reserved_investment','opening_balance','credit',a.reserved_investment_balance,0,a.reserved_investment_balance,'user',u.id,'Migrated from active investment principal',JSON_OBJECT('migration','2026_07_13_000011','source_records','investments'),'posted','migration',NOW() FROM users u JOIN user_financial_accounts a ON a.user_id=u.id WHERE a.reserved_investment_balance>0;

INSERT INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('ledger_mode','shadow','Ledger rollout mode: shadow, authoritative, enforcement'),
 ('ledger_shadow_started_at',NOW(),'Immutable ledger shadow cutover timestamp')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);

-- Production recommendation: grant the application INSERT/SELECT only on
-- user_ledger_entries. This deployment account cannot create triggers while
-- binary logging is enabled, so append-only enforcement remains in the service
-- and should be reinforced through least-privilege database grants at rollout.
