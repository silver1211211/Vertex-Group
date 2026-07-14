CREATE TABLE IF NOT EXISTS admin_active_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id BIGINT UNSIGNED NOT NULL,
 session_token_hash CHAR(64) NOT NULL, device_id CHAR(64) NOT NULL, ip_address VARCHAR(45) NOT NULL,
 user_agent VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL,
 invalidated_at DATETIME NULL, invalidation_reason VARCHAR(80) NULL,
 UNIQUE KEY uq_admin_active (admin_id), KEY idx_session_hash (session_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_trusted_devices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id BIGINT UNSIGNED NOT NULL,
 device_id CHAR(64) NOT NULL, friendly_name VARCHAR(100) NOT NULL, browser VARCHAR(100) NOT NULL,
 operating_system VARCHAR(100) NOT NULL, first_seen_at DATETIME NOT NULL, last_used_at DATETIME NOT NULL,
 last_ip VARCHAR(45) NOT NULL, trusted_at DATETIME NULL, removed_at DATETIME NULL,
 UNIQUE KEY uq_admin_device (admin_id,device_id), KEY idx_device_active (admin_id,removed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip_address VARCHAR(45) NOT NULL,
 identifier_hash CHAR(64) NOT NULL, user_id BIGINT UNSIGNED NULL, succeeded TINYINT(1) NOT NULL DEFAULT 0,
 user_agent VARCHAR(255) NOT NULL, attempted_at DATETIME NOT NULL,
 KEY idx_user_login_limit (ip_address,identifier_hash,attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS security_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NULL,
 actor_type ENUM('admin','user','system') NOT NULL, action VARCHAR(100) NOT NULL,
 outcome VARCHAR(30) NOT NULL, ip_address VARCHAR(45) NOT NULL, device_id CHAR(64) NULL,
 user_agent VARCHAR(255) NOT NULL, context_json JSON NULL, created_at DATETIME NOT NULL,
 KEY idx_security_recent (created_at), KEY idx_security_actor (actor_type,actor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_withdrawal_addresses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 network VARCHAR(50) NOT NULL, destination_address VARCHAR(255) NOT NULL,
 locked_from_withdrawal_id BIGINT UNSIGNED NULL, locked_at DATETIME NOT NULL,
 reset_at DATETIME NULL, UNIQUE KEY uq_user_network_address (user_id,network)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS withdrawal_address_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 admin_id BIGINT UNSIGNED NOT NULL, network VARCHAR(50) NOT NULL, old_address VARCHAR(255) NOT NULL,
 new_address VARCHAR(255) NULL, reason VARCHAR(500) NOT NULL, ip_address VARCHAR(45) NOT NULL,
 created_at DATETIME NOT NULL, KEY idx_address_reset_user (user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS file_integrity_baselines (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, file_path VARCHAR(500) NOT NULL,
 sha256 CHAR(64) NOT NULL, file_size BIGINT UNSIGNED NOT NULL, recorded_by BIGINT UNSIGNED NOT NULL,
 recorded_at DATETIME NOT NULL, UNIQUE KEY uq_integrity_path (file_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admin_settings(setting_key,setting_value,setting_description) VALUES
('security_admin_idle_timeout','1800','Admin idle timeout in seconds'),
('security_admin_absolute_timeout','28800','Admin absolute timeout in seconds'),
('security_user_idle_timeout','1800','User idle timeout in seconds'),
('security_user_absolute_timeout','28800','User absolute timeout in seconds'),
('emergency_treasury_freeze','0','Emergency treasury freeze'),
('withdrawal_max_single','0','Maximum single withdrawal; zero disables'),
('withdrawal_max_daily','0','Maximum daily withdrawal per user; zero disables'),
('withdrawal_large_threshold','0','Large payout alert threshold; zero disables'),
('last_backup_at','','Operator supplied last backup timestamp')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
