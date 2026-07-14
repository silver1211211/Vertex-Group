DELETE FROM admin_settings WHERE setting_key IN ('security_admin_idle_timeout','security_admin_absolute_timeout','security_user_idle_timeout','security_user_absolute_timeout','emergency_treasury_freeze','withdrawal_max_single','withdrawal_max_daily','withdrawal_large_threshold','last_backup_at');
DROP TABLE IF EXISTS file_integrity_baselines;
DROP TABLE IF EXISTS withdrawal_address_resets;
DROP TABLE IF EXISTS user_withdrawal_addresses;
DROP TABLE IF EXISTS security_events;
DROP TABLE IF EXISTS user_login_attempts;
DROP TABLE IF EXISTS admin_trusted_devices;
DROP TABLE IF EXISTS admin_active_sessions;
