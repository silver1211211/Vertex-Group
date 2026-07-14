DROP TABLE IF EXISTS withdrawal_approval_batch_items;
DROP TABLE IF EXISTS withdrawal_approval_batches;
DELETE FROM admin_settings WHERE setting_key IN ('withdrawal_approval_batch_max','withdrawal_approval_expiry_seconds','payout_max_single','payout_max_batch_total','payout_max_daily_total','payout_large_batch_reauth_threshold');
