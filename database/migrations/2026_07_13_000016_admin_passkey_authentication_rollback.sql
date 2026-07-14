DELETE FROM admin_settings WHERE setting_key IN ('admin_login_method','passkey_login_rate_limit');
ALTER TABLE admin_passkeys DROP COLUMN successful_test_at;
ALTER TABLE withdrawal_approval_batches DROP COLUMN passkey_id, DROP COLUMN authorization_challenge_id;
