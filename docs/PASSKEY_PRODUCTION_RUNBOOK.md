# Vertex Group passkey production runbook

Passkeys remain unavailable unless all server-side production readiness checks pass and `passkeys_enabled=1` is explicitly set after deployment verification.

Required environment values:

```text
APP_ENV=production
APP_URL=https://FINAL_DOMAIN
PLATFORM_URL=https://FINAL_DOMAIN/
WEBAUTHN_RP_ID=FINAL_DOMAIN
WEBAUTHN_RP_NAME=Vertex Group
WEBAUTHN_ORIGIN=https://FINAL_DOMAIN
```

The RP ID and origin come only from server configuration. Localhost, `vertex-group.test`, IP-address hosts and `trycloudflare.com` are rejected. Registration requires an authenticated Admin, current password, approved IP, trusted current device, CSRF and a short-lived single-use server challenge. Authentication requires user verification. Vertex Group stores credential ID, public key, counter, transports, AAGUID and backup flags; it never receives biometric or private passkey data.

Adding a second passkey must require an existing passkey assertion plus password. Replacing or recovering a passkey must invalidate outstanding WebAuthn challenges and withdrawal batches and set the automatic treasury freeze for the configured 48–72 hour period. The final active passkey cannot be removed through an ordinary session.

Recovery codes are generated with a cryptographic RNG, shown once and stored as Argon2id hashes. Regeneration invalidates all unused codes. Recovery-code use freezes withdrawals and requires offline review before unfreezing.
