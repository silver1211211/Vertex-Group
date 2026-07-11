-- Direct BSC withdrawals. Additive; OxaPay deposit tables/settings are untouched.
CREATE TABLE IF NOT EXISTS treasury_wallets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, network VARCHAR(16) NOT NULL,
 public_address CHAR(42) NOT NULL, ciphertext TEXT NOT NULL, iv VARCHAR(32) NOT NULL,
 auth_tag VARCHAR(32) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_treasury_network (network)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blockchain_assets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, symbol VARCHAR(16) NOT NULL,
 network VARCHAR(16) NOT NULL, chain_id INT UNSIGNED NOT NULL,
 contract_address CHAR(42) NULL, decimals TINYINT UNSIGNED NULL,
 is_native TINYINT(1) NOT NULL DEFAULT 0, minimum_withdrawal DECIMAL(36,18) NOT NULL,
 enabled TINYINT(1) NOT NULL DEFAULT 0, verified_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_asset_network (symbol,network)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blockchain_payout_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, withdrawal_id INT NOT NULL,
 attempt_no INT UNSIGNED NOT NULL DEFAULT 1, state VARCHAR(24) NOT NULL,
 asset VARCHAR(16) NOT NULL, chain_id INT UNSIGNED NOT NULL,
 treasury_address CHAR(42) NOT NULL, destination_address CHAR(42) NOT NULL,
 amount_decimal DECIMAL(36,18) NOT NULL, nonce BIGINT UNSIGNED NULL,
 transaction_hash CHAR(66) NULL, gas_limit VARCHAR(78) NULL, gas_price VARCHAR(78) NULL,
 gas_used VARCHAR(78) NULL, network_fee VARCHAR(78) NULL, confirmations INT UNSIGNED NOT NULL DEFAULT 0,
 error_code VARCHAR(64) NULL, broadcast_started_at DATETIME NULL, broadcast_at DATETIME NULL,
 confirmed_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_withdrawal_attempt (withdrawal_id,attempt_no),
 UNIQUE KEY uq_transaction_hash (transaction_hash), INDEX idx_payout_state (state),
 CONSTRAINT fk_payout_withdrawal FOREIGN KEY (withdrawal_id) REFERENCES withdrawals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP PROCEDURE IF EXISTS _bsc_add_col;
DELIMITER $$
CREATE PROCEDURE _bsc_add_col(IN n VARCHAR(64),IN d VARCHAR(255)) BEGIN
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='withdrawals' AND COLUMN_NAME=n) THEN
  SET @q=CONCAT('ALTER TABLE withdrawals ADD COLUMN `',n,'` ',d); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
 END IF;
END$$
DELIMITER ;
CALL _bsc_add_col('asset_symbol','VARCHAR(16) NULL');
CALL _bsc_add_col('payout_mode','VARCHAR(24) NULL');
CALL _bsc_add_col('refunded_at','DATETIME NULL');
CALL _bsc_add_col('confirmation_count','INT UNSIGNED NOT NULL DEFAULT 0');
DROP PROCEDURE IF EXISTS _bsc_add_col;

ALTER TABLE withdrawals MODIFY status ENUM('pending','broadcasting','processing','approved','completed','rejected','cancelled','failed','reverted') NOT NULL DEFAULT 'pending';
INSERT IGNORE INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('direct_payouts_enabled','0','Emergency switch for direct BSC payouts'),
 ('bsc_required_confirmations','3','Confirmations required before completion'),
 ('bsc_min_gas_bnb','0.005','Low gas warning threshold');
INSERT IGNORE INTO blockchain_assets(symbol,network,chain_id,contract_address,decimals,is_native,minimum_withdrawal,enabled,verified_at) VALUES
 ('BNB','testnet',97,NULL,18,1,0.001,1,NOW()),
 ('USDT','testnet',97,NULL,NULL,0,9,0,NULL),
 ('BNB','mainnet',56,NULL,18,1,0.001,0,NOW()),
 ('USDT','mainnet',56,NULL,NULL,0,9,0,NULL);
