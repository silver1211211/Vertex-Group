DROP PROCEDURE IF EXISTS _security_add_col;
DELIMITER $$
CREATE PROCEDURE _security_add_col(IN t VARCHAR(64),IN n VARCHAR(64),IN d VARCHAR(255)) BEGIN
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=t AND COLUMN_NAME=n) THEN
  SET @q=CONCAT('ALTER TABLE `',t,'` ADD COLUMN `',n,'` ',d);PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
 END IF;
END$$
DELIMITER ;
CALL _security_add_col('users','registration_ip','VARCHAR(45) NULL');
CALL _security_add_col('users','registration_user_agent','VARCHAR(255) NULL');
CALL _security_add_col('users','registration_country','CHAR(2) NULL');
CALL _security_add_col('users','registration_recorded_at','DATETIME NULL');
CALL _security_add_col('users','risk_score','INT UNSIGNED NOT NULL DEFAULT 0');
CALL _security_add_col('users','password_reset_at','DATETIME NULL');
CALL _security_add_col('users','session_version','INT UNSIGNED NOT NULL DEFAULT 1');
DROP PROCEDURE IF EXISTS _security_add_col;

CREATE TABLE IF NOT EXISTS registration_ip_claims (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip_address VARCHAR(45) NOT NULL,
 ip_hash CHAR(64) NOT NULL, first_user_id INT NULL, registrations_used INT UNSIGNED NOT NULL DEFAULT 0,
 extra_registrations_allowed INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('restricted','unrestricted') NOT NULL DEFAULT 'restricted',
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_registration_ip_hash(ip_hash), KEY idx_registration_ip(ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS registration_ip_overrides (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip_claim_id BIGINT UNSIGNED NOT NULL,
 admin_id INT NOT NULL, action ENUM('allow_one','remove_restriction','restore_restriction') NOT NULL,
 reason VARCHAR(500) NOT NULL, ip_address VARCHAR(45) NOT NULL, created_at DATETIME NOT NULL,
 KEY idx_registration_override_claim(ip_claim_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_login_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,login_ip VARCHAR(45) NOT NULL,
 device_id CHAR(64) NOT NULL,browser VARCHAR(100) NOT NULL,operating_system VARCHAR(100) NOT NULL,
 country CHAR(2) NULL,outcome ENUM('success','failure') NOT NULL,created_at DATETIME NOT NULL,
 KEY idx_login_user_time(user_id,created_at),KEY idx_login_ip_time(login_ip,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS referral_deposit_qualifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,referred_user_id INT NOT NULL,
 qualifying_deposit_id INT NOT NULL,qualifying_amount DECIMAL(36,18) NOT NULL,qualified_at DATETIME NOT NULL,
 UNIQUE KEY uq_referral_first_deposit_user(referred_user_id),UNIQUE KEY uq_referral_first_deposit_record(qualifying_deposit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS referral_reward_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,idempotency_key VARCHAR(255) NOT NULL,
 deposit_id INT NOT NULL,beneficiary_user_id INT NOT NULL,referred_user_id INT NOT NULL,
 referral_level TINYINT UNSIGNED NOT NULL,qualifying_amount DECIMAL(36,18) NOT NULL,
 commission_rate DECIMAL(10,8) NOT NULL,commission_amount DECIMAL(36,18) NOT NULL,
 commission_id INT NULL,created_at DATETIME NOT NULL,
 UNIQUE KEY uq_referral_reward_idempotency(idempotency_key),
 UNIQUE KEY uq_referral_deposit_beneficiary_level(deposit_id,beneficiary_user_id,referral_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS withdrawal_address_ownership (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,address_family VARCHAR(50) NOT NULL,
 normalized_address VARCHAR(255) NOT NULL,display_address VARCHAR(255) NOT NULL,
 locked_from_withdrawal_id INT NOT NULL,locked_at DATETIME NOT NULL,last_successful_withdrawal_at DATETIME NULL,
 UNIQUE KEY uq_family_address(address_family,normalized_address),UNIQUE KEY uq_user_family(user_id,address_family),
 KEY idx_address_owner(user_id,locked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS withdrawal_address_reset_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,address_family VARCHAR(50) NOT NULL,
 old_address VARCHAR(255) NOT NULL,new_address VARCHAR(255) NULL,admin_id INT NOT NULL,
 reason VARCHAR(500) NOT NULL,admin_ip VARCHAR(45) NOT NULL,created_at DATETIME NOT NULL,
 KEY idx_address_reset_user(user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO registration_ip_claims(ip_address,ip_hash,first_user_id,registrations_used,extra_registrations_allowed,status,created_at,updated_at)
SELECT registration_ip,SHA2(registration_ip,256),MIN(id),COUNT(*),0,'restricted',MIN(COALESCE(registration_recorded_at,created_at)),NOW() FROM users WHERE registration_ip IS NOT NULL GROUP BY registration_ip
ON DUPLICATE KEY UPDATE registrations_used=VALUES(registrations_used),first_user_id=VALUES(first_user_id),updated_at=NOW();
