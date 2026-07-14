INSERT INTO admin_settings (setting_key,setting_value,setting_description) VALUES
('oxapay_fee_percentage','2','OxaPay merchant fee percentage used to reconstruct gross deposits')
ON DUPLICATE KEY UPDATE setting_description=VALUES(setting_description);

UPDATE admin_settings SET setting_value='10' WHERE setting_key='min_deposit_amount';
UPDATE admin_settings SET setting_value='2' WHERE setting_key='withdrawal_fee_percentage';
