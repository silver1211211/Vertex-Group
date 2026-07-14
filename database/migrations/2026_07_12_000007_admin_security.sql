CREATE TABLE IF NOT EXISTS admin_allowed_ips (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL UNIQUE,
  added_by_admin_id INT NOT NULL,
  added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  INDEX idx_admin_allowed_ips_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_login_attempts (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  identifier_hash CHAR(64) NOT NULL,
  admin_id INT NULL,
  succeeded TINYINT(1) NOT NULL DEFAULT 0,
  user_agent VARCHAR(255) NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_login_rate (ip_address, succeeded, attempted_at),
  INDEX idx_admin_login_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admin_settings(setting_key,setting_value,setting_description,created_at,updated_at)
VALUES('admin_ip_restriction_enabled','0','Restrict concealed admin route to approved IP addresses',NOW(),NOW())
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
