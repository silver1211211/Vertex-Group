-- Historical referral qualifications and address ownership may have been used
-- after deployment, so rollback intentionally preserves those evidence rows.
UPDATE referral_settings SET commission_rate=CASE level WHEN 1 THEN 0.0500 WHEN 2 THEN 0.0200 WHEN 3 THEN 0.0100 ELSE commission_rate END WHERE level IN(1,2,3);
