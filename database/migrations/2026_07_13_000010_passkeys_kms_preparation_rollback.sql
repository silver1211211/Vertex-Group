DELETE FROM admin_settings WHERE setting_key IN ('passkeys_enabled','passkey_required_for_treasury','passkey_replacement_freeze_hours','passkey_security_freeze_until','treasury_signing_mode','kms_signer_enabled','kms_external_audit_status','kms_last_audit_verified_at','treasury_migration_enabled','legacy_signing_enabled','legacy_key_retirement_state');
DROP TABLE IF EXISTS treasury_migration_transactions;
DROP TABLE IF EXISTS treasury_migrations;
DROP TABLE IF EXISTS kms_signing_audit_refs;
DROP TABLE IF EXISTS treasury_signing_providers;
DROP TABLE IF EXISTS passkey_recovery_codes;
DROP TABLE IF EXISTS webauthn_challenges;
DROP TABLE IF EXISTS admin_passkeys;
