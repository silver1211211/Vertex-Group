ALTER TABLE users
  DROP INDEX idx_users_withdrawal_eligibility,
  DROP COLUMN withdrawal_last_denied_at,
  DROP COLUMN withdrawal_min_vip_level,
  DROP COLUMN withdrawal_denial_count;
