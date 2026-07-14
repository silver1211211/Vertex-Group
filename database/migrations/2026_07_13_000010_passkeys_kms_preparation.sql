CREATE TABLE IF NOT EXISTS admin_passkeys (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id BIGINT UNSIGNED NOT NULL,
 credential_id VARCHAR(1024) NOT NULL, public_key TEXT NOT NULL, counter BIGINT UNSIGNED NOT NULL DEFAULT 0,
 transports VARCHAR(255) NULL, aaguid CHAR(36) NULL, device_id CHAR(64) NOT NULL,
 friendly_name VARCHAR(100) NOT NULL, backup_eligible TINYINT(1) NOT NULL DEFAULT 0,
 backup_state TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
 last_used_at DATETIME NULL, revoked_at DATETIME NULL, revoke_reason VARCHAR(500) NULL,
 UNIQUE KEY uq_passkey_credential (credential_id(255)), KEY idx_passkey_admin (admin_id,revoked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS webauthn_challenges (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, challenge_id CHAR(64) NOT NULL,
 admin_id BIGINT UNSIGNED NOT NULL, ceremony ENUM('registration','authentication','batch_authorization','passkey_replacement','recovery') NOT NULL,
 challenge VARCHAR(255) NOT NULL, rp_id VARCHAR(255) NOT NULL, expected_origin VARCHAR(500) NOT NULL,
 device_id CHAR(64) NULL, session_fingerprint CHAR(64) NOT NULL, binding_hash CHAR(64) NULL,
 context_json JSON NULL, expires_at DATETIME NOT NULL, consumed_at DATETIME NULL,
 created_at DATETIME NOT NULL, UNIQUE KEY uq_webauthn_challenge (challenge_id),
 KEY idx_webauthn_expiry (admin_id,ceremony,expires_at,consumed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS passkey_recovery_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id BIGINT UNSIGNED NOT NULL,
 code_hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, used_at DATETIME NULL,
 invalidated_at DATETIME NULL, UNIQUE KEY uq_recovery_hash (code_hash(255)),
 KEY idx_recovery_admin (admin_id,used_at,invalidated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treasury_signing_providers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider_type ENUM('legacy_encrypted_key','aws_kms') NOT NULL,
 environment ENUM('development','staging','production') NOT NULL,
 kms_key_id VARCHAR(500) NULL, kms_alias VARCHAR(255) NULL, aws_region VARCHAR(64) NULL,
 public_address CHAR(42) NOT NULL, public_key_der LONGTEXT NULL,
 key_status VARCHAR(50) NOT NULL DEFAULT 'unverified', enabled_networks VARCHAR(255) NULL,
 last_health_check_at DATETIME NULL, last_successful_sign_at DATETIME NULL,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_signer_provider_env (provider_type,environment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kms_signing_audit_refs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, provider_id BIGINT UNSIGNED NOT NULL,
 payout_attempt_id BIGINT UNSIGNED NULL, migration_transaction_id BIGINT UNSIGNED NULL,
 request_reference CHAR(64) NOT NULL, digest_sha256 CHAR(64) NOT NULL,
 batch_hash CHAR(64) NULL, aws_request_id VARCHAR(255) NULL, result_code VARCHAR(80) NOT NULL,
 created_at DATETIME NOT NULL, UNIQUE KEY uq_kms_request_ref (request_reference),
 KEY idx_kms_attempt (payout_attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treasury_migrations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, migration_reference CHAR(32) NOT NULL,
 legacy_address CHAR(42) NOT NULL, kms_address CHAR(42) NOT NULL,
 environment VARCHAR(20) NOT NULL, chain_id INT UNSIGNED NOT NULL,
 assets_json JSON NOT NULL, pre_balances_json JSON NULL, intended_amounts_json JSON NULL,
 estimated_gas_json JSON NULL, approval_hash CHAR(64) NULL, passkey_id BIGINT UNSIGNED NULL,
 post_balances_json JSON NULL, admin_id BIGINT UNSIGNED NOT NULL,
 status ENUM('planned','authorized','token_broadcasting','token_confirmed','native_broadcasting','native_confirmed','verified','cutover_complete','failed','manual_review') NOT NULL DEFAULT 'planned',
 failure_reason VARCHAR(500) NULL, authorized_at DATETIME NULL, verified_at DATETIME NULL,
 cutover_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_treasury_migration_ref (migration_reference), KEY idx_migration_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treasury_migration_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, migration_id BIGINT UNSIGNED NOT NULL,
 asset_symbol VARCHAR(16) NOT NULL, transaction_kind ENUM('token','native') NOT NULL,
 chain_id INT UNSIGNED NOT NULL, from_address CHAR(42) NOT NULL, to_address CHAR(42) NOT NULL,
 intended_amount DECIMAL(36,18) NOT NULL, estimated_fee DECIMAL(36,18) NULL,
 nonce BIGINT UNSIGNED NULL, transaction_hash CHAR(66) NULL,
 status ENUM('planned','broadcasting','processing','confirmed','failed','uncertain') NOT NULL DEFAULT 'planned',
 receipt_json JSON NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_migration_kind (migration_id,transaction_kind,asset_symbol),
 UNIQUE KEY uq_migration_tx_hash (transaction_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('passkeys_enabled','0','Production passkey activation switch; requires HTTPS readiness'),
 ('passkey_required_for_treasury','0','Require exact-batch passkey authorization'),
 ('passkey_replacement_freeze_hours','72','Withdrawal freeze after passkey replacement or recovery'),
 ('passkey_security_freeze_until','','Automatic security freeze expiry'),
 ('treasury_signing_mode','legacy','legacy, kms_test, or kms_production'),
 ('kms_signer_enabled','0','Independent KMS signing emergency switch'),
 ('kms_external_audit_status','unverified','Independent CloudTrail audit readiness'),
 ('kms_last_audit_verified_at','','Latest external KMS audit verification'),
 ('treasury_migration_enabled','0','Explicit migration wizard activation switch'),
 ('legacy_signing_enabled','1','Legacy encrypted-key signer switch'),
 ('legacy_key_retirement_state','active','active, disabled, retained, or retired')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
