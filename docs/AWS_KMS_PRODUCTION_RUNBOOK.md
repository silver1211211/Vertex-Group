# Vertex Group AWS KMS production runbook

This runbook is preparation only. Do not create or activate production signing until the final HTTPS domain and explicit owner approval are available.

## Required AWS boundary

- Security owner: separate human-controlled identity with MFA. It owns key creation, key policy, CloudTrail, alarms and emergency disablement. It is never configured in PHP or Node.
- Application signer role: workload identity with short-lived credentials. Its only KMS data-plane permissions are `kms:GetPublicKey` and `kms:Sign` on the one treasury key ARN.
- Application role must have no KMS administration, IAM mutation, CloudTrail mutation, S3 audit deletion, passkey administration or platform-setting permissions.

## Key

- Type: asymmetric
- Usage: `SIGN_VERIFY`
- Spec: `ECC_SECG_P256K1`
- Alias: `alias/vertex-production-treasury`
- Rotation/cutover is an explicit migration, not an automatic address change.

Minimal application policy (replace placeholders):

```json
{
  "Version": "2012-10-17",
  "Statement": [{
    "Sid": "UseOnlyVertexTreasurySigner",
    "Effect": "Allow",
    "Action": ["kms:GetPublicKey", "kms:Sign"],
    "Resource": "arn:aws:kms:REGION:ACCOUNT:key/KEY_ID"
  }]
}
```

The key policy must grant this role only those operations and retain a separate security-owner administration statement. Never place root access keys or long-lived IAM user keys on the server.

## Independent audit

Create an organization/account trail with management events including KMS events. Deliver logs to a protected S3 bucket in a security account where practical, enable log-file validation, retention/object lock according to policy, and alert through CloudWatch/EventBridge/SNS for `Sign`, denied KMS calls, `PutKeyPolicy`, `DisableKey`, `ScheduleKeyDeletion`, signer-role anomalies and CloudTrail configuration changes. The application role must not change event selectors or delete logs.

## Emergency actions

1. Enable the in-application treasury freeze.
2. Disable the application KMS signer switch.
3. Revoke the workload role session/attachment externally.
4. If necessary, have the security owner disable the KMS key.
5. Preserve CloudTrail and application evidence; reconcile every broadcasting, processing or uncertain attempt before any recovery.

## Cutover gate

Remain in `legacy`, then use `kms_test` only for an explicitly approved tiny BNB test and tiny USDT test. `kms_production` requires verified receipts, CloudTrail Sign events, correct recovered signer, adequate new-wallet gas/token balances, reconciled old attempts, tested freeze/rollback, and explicit Admin confirmation.
