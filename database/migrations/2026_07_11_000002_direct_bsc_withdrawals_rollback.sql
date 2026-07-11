-- Disable first. Data is deliberately preserved for audit/rollback safety.
UPDATE admin_settings SET setting_value='0' WHERE setting_key='direct_payouts_enabled';
-- Do not drop payout tables or columns while any payout record may reference them.
