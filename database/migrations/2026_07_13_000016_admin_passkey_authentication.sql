DROP PROCEDURE IF EXISTS _passkey_add_col;
DELIMITER $$
CREATE PROCEDURE _passkey_add_col(IN t VARCHAR(64),IN n VARCHAR(64),IN d VARCHAR(255)) BEGIN
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=t AND COLUMN_NAME=n) THEN
  SET @q=CONCAT('ALTER TABLE `',t,'` ADD COLUMN `',n,'` ',d);PREPARE s FROM @q;EXECUTE s;DEALLOCATE PREPARE s;
 END IF;
END$$
DELIMITER ;
CALL _passkey_add_col('admin_passkeys','successful_test_at','DATETIME NULL');
CALL _passkey_add_col('withdrawal_approval_batches','passkey_id','BIGINT UNSIGNED NULL');
CALL _passkey_add_col('withdrawal_approval_batches','authorization_challenge_id','CHAR(64) NULL');
DROP PROCEDURE IF EXISTS _passkey_add_col;
INSERT INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('admin_login_method','passkey_only','Admin web login method: passkey_only'),
 ('passkey_login_rate_limit','8','Maximum passkey login challenges per five-minute browser session')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
