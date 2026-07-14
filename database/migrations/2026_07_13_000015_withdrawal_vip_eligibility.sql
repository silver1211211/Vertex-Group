-- Withdrawal-policy metadata only; no financial or ledger values are changed.
ALTER TABLE users
  ADD COLUMN withdrawal_denial_count INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN withdrawal_min_vip_level INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN withdrawal_last_denied_at DATETIME NULL DEFAULT NULL,
  ADD INDEX idx_users_withdrawal_eligibility (withdrawal_min_vip_level, svip_level);
