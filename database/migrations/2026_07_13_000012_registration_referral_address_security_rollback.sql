DROP TABLE IF EXISTS withdrawal_address_reset_audit;
DROP TABLE IF EXISTS withdrawal_address_ownership;
DROP TABLE IF EXISTS referral_reward_events;
DROP TABLE IF EXISTS referral_deposit_qualifications;
DROP TABLE IF EXISTS user_login_history;
DROP TABLE IF EXISTS registration_ip_overrides;
DROP TABLE IF EXISTS registration_ip_claims;
ALTER TABLE users DROP COLUMN session_version,DROP COLUMN password_reset_at,DROP COLUMN risk_score,DROP COLUMN registration_recorded_at,DROP COLUMN registration_country,DROP COLUMN registration_user_agent,DROP COLUMN registration_ip;
