# Routes

Every route below is a direct `.php` file path — no rewriting, no
front controller, no clean URLs. All routes present before Phase B
are still present and unchanged after it.

## Public

| Route | Purpose |
|---|---|
| `/index.php` | Landing page, persists `?ref=` code to session/cookie |
| `/user/register.php` | Registration form (GET) + inline POST handler |
| `/user/login.php` | Login form (GET) + inline POST handler, sets session |
| `/admin/login.php` | Admin login form + POST handler (standalone, no shared layout) |

## User (session-gated via `require_login()`)

| Route | Purpose |
|---|---|
| `/user/dashboard.php` | Home — balances, VIP tiles, quick actions |
| `/user/vip.php` | SVIP tier list + purchase flow |
| `/user/tasks.php` | Daily task + CRAW (retired, Phase A) UI |
| `/user/team.php` | Referral stats |
| `/user/recharge.php` | Deposit address / QR code |
| `/user/withdraw.php` | Withdrawal form |
| `/user/profile.php` | Account hub, password change, financial records |
| `/user/logout.php` | `session_destroy()` + redirect |
| `/user/spin_wheel.php` | Included partial (not a standalone route) |
| `/user/ajax_spin_claim.php` | Spin-claim POST endpoint |
| `/user/live-feed.php`, `/user/support-widget.php` | Included partials |
| `/user/submit_review.php`, `/user/reviews_component.php` | Reviews feature — tables absent, effectively unreachable |

## Admin (session-gated via `require_admin()`)

| Route | Purpose |
|---|---|
| `/admin/dashboard.php` | KPI stats |
| `/admin/users.php` | User management, manual balance adjust |
| `/admin/deposits.php` | Deposit approval |
| `/admin/withdrawals.php` | Withdrawal approval/completion/rejection |
| `/admin/svip_tiers.php` | VIP tier CRUD |
| `/admin/commissions.php` | Referral rate config + payout log |
| `/admin/announcements.php` | Announcement CRUD |
| `/admin/messages.php` | User messaging |
| `/admin/activity_logs.php` | Audit log viewer |
| `/admin/settings.php` | Platform settings |
| `/admin/logout.php` | Admin session destroy |
| `/admin/crawl_control.php` | Retired (Phase A) — shows a static notice |
| `/admin/admin_reviews.php` | Reviews feature — shows "unavailable" (table absent) |
| `/admin/_layout.php`, `/admin/_layout_end.php` | Shared chrome, included by the pages above (not a route) |

## API (JSON, various auth mechanisms — see `api/README` inline comments per file)

All 24 endpoints under `/api/` are unchanged in name, request shape,
and response shape by Phase B. See the Phase A inspection report for
the full endpoint-by-endpoint breakdown; the two notable additions
from Phase A (not B) were `api/get_withdrawal_limits.php` (previously
missing) and the deprecation comment on `api/login_user.php` (kept,
zero callers).

## Protected — do not restructure

`api/get_deposit_address.php`, `api/deposit_callback.php`,
`api/submit_withdrawal.php` — OxaPay integration. Untouched by Phase B.
