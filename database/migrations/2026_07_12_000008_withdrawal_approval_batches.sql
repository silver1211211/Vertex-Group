CREATE TABLE IF NOT EXISTS withdrawal_approval_batches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_reference CHAR(32) NOT NULL,
  admin_id INT NOT NULL,
  session_fingerprint CHAR(64) NOT NULL,
  batch_hash CHAR(64) NOT NULL,
  challenge_nonce CHAR(64) NOT NULL,
  authorization_method ENUM('password_reauth','passkey') NOT NULL DEFAULT 'password_reauth',
  status ENUM('review','authorized','executing','completed','partial','failed','expired','cancelled') NOT NULL DEFAULT 'review',
  idempotency_key CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  authorized_at DATETIME NULL,
  consumed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_withdrawal_batch_reference (batch_reference),
  UNIQUE KEY uq_withdrawal_batch_hash (batch_hash),
  UNIQUE KEY uq_withdrawal_batch_idempotency (idempotency_key),
  INDEX idx_withdrawal_batch_admin (admin_id,status,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS withdrawal_approval_batch_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_id BIGINT UNSIGNED NOT NULL,
  withdrawal_id INT NOT NULL,
  user_id INT NOT NULL,
  requested_amount DECIMAL(36,18) NOT NULL,
  fee_amount DECIMAL(36,18) NOT NULL,
  net_amount DECIMAL(36,18) NOT NULL,
  asset_symbol VARCHAR(16) NOT NULL,
  network VARCHAR(16) NOT NULL,
  chain_id INT UNSIGNED NOT NULL,
  destination_address CHAR(42) NOT NULL,
  request_timestamp DATETIME NOT NULL,
  execution_status VARCHAR(32) NOT NULL DEFAULT 'pending',
  safe_result_code VARCHAR(64) NULL,
  transaction_hash CHAR(66) NULL,
  payout_attempt_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_batch_withdrawal (batch_id,withdrawal_id),
  INDEX idx_batch_item_withdrawal (withdrawal_id),
  CONSTRAINT fk_batch_item_batch FOREIGN KEY (batch_id) REFERENCES withdrawal_approval_batches(id) ON DELETE CASCADE,
  CONSTRAINT fk_batch_item_withdrawal FOREIGN KEY (withdrawal_id) REFERENCES withdrawals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('withdrawal_approval_batch_max','20','Maximum withdrawals in one approval batch'),
 ('withdrawal_approval_expiry_seconds','300','Approval batch lifetime in seconds'),
 ('payout_max_single','0','Disabled when zero: maximum single on-chain payout'),
 ('payout_max_batch_total','0','Disabled when zero: maximum approval batch net total'),
 ('payout_max_daily_total','0','Disabled when zero: maximum daily approved payout total'),
 ('payout_large_batch_reauth_threshold','0','Reserved passkey/step-up threshold; disabled when zero');
