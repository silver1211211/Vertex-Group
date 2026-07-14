SET @q=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pending_deposits' AND COLUMN_NAME='verification_status'),'SELECT 1',"ALTER TABLE pending_deposits ADD COLUMN verification_status ENUM('unverified','verified','failed') NOT NULL DEFAULT 'unverified'");PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
SET @q=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pending_deposits' AND COLUMN_NAME='callback_verified_at'),'SELECT 1','ALTER TABLE pending_deposits ADD COLUMN callback_verified_at DATETIME NULL');PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
SET @q=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pending_deposits' AND COLUMN_NAME='verification_reference'),'SELECT 1','ALTER TABLE pending_deposits ADD COLUMN verification_reference CHAR(64) NULL');PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
SET @q=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pending_deposits' AND COLUMN_NAME='callback_event_id'),'SELECT 1','ALTER TABLE pending_deposits ADD COLUMN callback_event_id BIGINT UNSIGNED NULL');PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS oxapay_callback_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_reference CHAR(32) NOT NULL,
 track_id VARCHAR(100) NULL,transaction_id VARCHAR(255) NULL,merchant_reference CHAR(64) NULL,
 currency VARCHAR(20) NULL,network VARCHAR(100) NULL,amount DECIMAL(36,18) NULL,address VARCHAR(255) NULL,
 provider_status VARCHAR(30) NULL,callback_status ENUM('received','rejected','verified','credited','duplicate') NOT NULL,
 verification_result VARCHAR(100) NULL,raw_body_hash CHAR(64) NOT NULL,hmac_valid TINYINT(1) NOT NULL DEFAULT 0,
 verification_reference CHAR(64) NULL,source_ip VARCHAR(45) NOT NULL,user_agent VARCHAR(255) NOT NULL,
 deposit_id INT NULL,security_alert_id BIGINT UNSIGNED NULL,received_at DATETIME NOT NULL,
 verified_at DATETIME NULL,processed_at DATETIME NULL,credited_at DATETIME NULL,
 UNIQUE KEY uq_oxapay_event_reference(event_reference),KEY idx_oxapay_tx(transaction_id),
 KEY idx_oxapay_track(track_id,received_at),KEY idx_oxapay_status(callback_status,received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS oxapay_callback_rate_limits (
 source_ip VARCHAR(45) NOT NULL,window_started_at DATETIME NOT NULL,request_count INT UNSIGNED NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL,PRIMARY KEY(source_ip,window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @q=IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pending_deposits' AND INDEX_NAME='uq_pending_deposit_tx_hash'),'SELECT 1','ALTER TABLE pending_deposits ADD UNIQUE KEY uq_pending_deposit_tx_hash(tx_hash)');PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
