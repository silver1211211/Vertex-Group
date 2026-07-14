ALTER TABLE pending_deposits DROP INDEX uq_pending_deposit_tx_hash;
ALTER TABLE pending_deposits DROP COLUMN callback_event_id,DROP COLUMN verification_reference,DROP COLUMN callback_verified_at,DROP COLUMN verification_status;
DROP TABLE IF EXISTS oxapay_callback_rate_limits;
DROP TABLE IF EXISTS oxapay_callback_events;
