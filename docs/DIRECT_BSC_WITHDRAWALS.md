# Direct BNB Smart Chain withdrawals

## Scope and files

The engine replaces only withdrawal execution. OxaPay deposit address generation, callback processing, confirmation logic, amount handling, polling, records, and deposit settings were not modified.

Created: `app/helpers/blockchain.php`, `app/services/direct_payout.php`, the `api/admin/` wallet endpoints, `admin/treasury_wallet.php`, the Node CLI and confirmation worker under `scripts/blockchain/`, migration `2026_07_11_000002`, rollback guard, and CLI validation tests.

Modified: `api/submit_withdrawal.php`, `admin/withdrawals.php`, `admin/_layout.php`, `user/withdraw.php`, `config.php`, and `package.json`.

## Configuration

Testnet is the default. Configure these outside source control in the PHP/Apache and CLI worker environment:

```text
BSC_NETWORK=testnet
BSC_TESTNET_RPC_URL=https://your-approved-testnet-rpc
VERTEX_WALLET_MASTER_KEY=<base64 of exactly 32 random bytes>
NODE_BINARY=C:\path\to\node.exe
```

Generate the master key once with a reputable secret-management tool or `openssl rand -base64 32`. Store it in the host secret manager/environment, never `admin_settings`, `.env`, the database, source files, backups beside the database, or logs. Losing this key makes the encrypted treasury key unrecoverable. Changing it requires a controlled wallet replacement.

For local Laragon development only, the bootstrap also supports the ignored
`storage/local.env.php` file when Apache does not inherit Windows user
environment variables. Real process environment values always take precedence,
and the local file is accepted only when it declares `APP_ENV=development`.
Never deploy this file or copy it into a production release.

For mainnet, set `BSC_NETWORK=mainnet` and `BSC_MAINNET_RPC_URL` only after the activation checklist below. The application never accepts network or RPC configuration from a user request.

## Encryption and service boundary

The import form validates the private key by deriving its address and requiring it to equal the approved public address. PHP encrypts it with AES-256-GCM using a random 96-bit nonce, a 128-bit authentication tag, and fixed application AAD. Only ciphertext, nonce, tag, public address, environment, timestamps, and enable state are stored.

PHP launches the ethers 6 worker directly, sends structured JSON over stdin, and receives structured JSON over stdout. Secrets are never process arguments. The worker emits allow-listed error codes and never returns a private key. Decrypted key variables are overwritten/unset after use as far as PHP permits.

## Assets and balances

Native BNB uses the configured RPC provider and 18 native decimals. BEP-20 USDT remains disabled until a contract is explicitly verified for the selected environment and stored in `blockchain_assets`. The worker reads `symbol()`, `decimals()`, and `balanceOf()` on-chain and never assumes USDT decimals. BscScan is used only for explorer links.

There is no universal canonical testnet USDT contract. Deploy or select an approved test token, verify its bytecode/symbol/decimals operationally, record its address, decimals, and verification time, then enable that testnet asset. Mainnet USDT must likewise be independently verified from an authoritative issuer source before enabling.

## State machine and accounting

1. User submission validates CSRF, asset, address, amount, limits, and balance under a user-row lock.
2. The existing platform fee is retained. The full requested amount is reserved from the existing balance and a `pending` record is created.
3. Admin `Approve & Send` is mandatory. It checks CSRF, direct-payout switch, enabled wallet/asset, and locks the withdrawal.
4. A unique payout attempt is created and the withdrawal becomes `broadcasting` before RPC activity.
5. A per-environment OS lock serializes wallet nonce allocation. Ethers estimates/signs/broadcasts through the trusted RPC.
6. The hash and nonce are stored and state becomes `processing`.
7. The CLI confirmation worker marks completion only after the configured confirmations. `total_withdrawn` is credited exactly at this transition.

The unique `(withdrawal_id, attempt_no)` and transaction-hash constraints, row locks, status predicates, treasury process lock, and pre-broadcast durable state prevent double send. A timeout from `broadcasting` is uncertain and must be reconciled; it is never blindly retried.

Rejection/refund is transactional and guarded by `refunded_at`. It is allowed only before broadcast states. A hash, delayed receipt, or reverted receipt never triggers an automatic refund. Reverted transactions retain gas/audit evidence for a manual retry-or-refund decision.

Run reconciliation from cron, not HTTP:

```text
php scripts/blockchain/confirm-withdrawals.php
```

## Test and rollout

Completed locally: PHP lint for 82 files, Node syntax, invalid-key/insecure-RPC rejection, runtime-generated key derivation, AES-256-GCM round trip, additive migration, default testnet assets, and default-disabled direct payout switch.

Live RPC balances and funded broadcasts were not run because no RPC URL, imported wallet, approved test token, or test funds were provided. They must be completed on testnet before mainnet.

Testnet rollout:

1. Back up the database and configure the master key/RPC in both web and cron environments.
2. Configure and verify a testnet USDT contract, then enable it.
3. Import the owner-held single private key in Treasury Wallet; never use the recovery phrase.
4. Fund only small testnet BNB and test USDT amounts.
5. Refresh balances and validate chain ID 97.
6. Enable direct payouts and execute the USDT/BNB, confirmation, concurrent approval, timeout, revert, and refund test matrix.
7. Verify emergency disable and leave a reconciliation cron running.

Mainnet activation additionally requires chain ID 56, an authoritative verified USDT contract, conservative limits, a fresh backup, reviewed audit logs, sufficient gas, a small manually approved transaction, and an explicit protected environment change. Direct payouts remain disabled by default after import.

Rollback: set `direct_payouts_enabled=0`, disable the treasury wallet, stop the confirmation cron only after reconciling processing hashes, and deploy the prior manual withdrawal executor if needed. Do not run destructive rollback SQL; new audit records and historical OxaPay payout fields remain intact. OxaPay deposits require no rollback because they were untouched.
