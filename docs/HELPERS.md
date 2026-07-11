# Shared Helpers

All functions below are global (no namespaces, no classes) and become
available to any file that has `require_once __DIR__.'/config.php'`
(or `/../config.php'`) at the top — which is already every file in the
app. See `app/helpers/*.php` for the actual source; this is an index,
not a duplicate of the code.

## Authentication — `app/helpers/auth.php`
`is_logged_in()`, `is_admin()`, `require_login()`, `require_admin()`,
`get_logged_in_user()`, `hash_password()`, `verify_password()`.
**Security-sensitive — do not modify without a very good reason.**
`require_login()`/`require_admin()` are called from 30+ places.

## API responses — `app/helpers/response.php`
`json_success($data, $message)`, `json_error($message, $code, $data)`.
Envelope shape (`{success, ok, message, data}`) is the contract every
existing frontend `fetch()` call expects. **Do not change the shape.**
Most-called functions in the app (~90 call sites combined).

## Settings — `app/helpers/settings.php`
`get_setting($key, $default)`, `update_setting($key, $value)`. Reads/
writes the generic `admin_settings` key-value table.

## Referrals — `app/helpers/referrals.php`
`generate_referral_code()`, `get_user_upline($user_id)`,
`distribute_referral_commissions($referred_user_id, $amount, $source_type)`.
Contains the Phase A2 duplicate-fetchAll bugfix. Money-moving —
**re-audit before touching** (see `PHASE_B_REFACTOR.md` §6).

## Activity/logging — `app/helpers/activity.php`
`app_log($message, $level)` (file logger), `log_activity($user_id, $type, $description)`
(DB audit trail), `get_client_ip()`.

## Formatting/validation — `app/helpers/formatting.php`
`generate_random_string()`, `is_valid_email()`, `is_valid_phone()` (all
have real callers). `format_currency()`, `format_date()`,
`sanitize_input()` are dead code (zero callers, confirmed both in
Phase A and re-confirmed unchanged in Phase B) — kept for compatibility,
not removed.

## SVIP — `app/helpers/svip.php`
`calculate_svip_level($amount)`, `get_svip_tier($level)` (both
pre-existing). `get_active_svip_tiers(PDO $pdo): array` is **new** in
Phase B, extracted from a confirmed byte-identical query duplicated in
`user/vip.php` and `user/dashboard.php`.

## Language — `app/helpers/language.php`
`t($key, $default)`, `load_language($lang)`, `get_language()`, plus the
`$translations` global populated at bootstrap time.

## New in Phase B, opt-in (not wired into any existing call site)

- **`app/helpers/security.php`**: `csrf_token()`, `csrf_validate()`,
  `safe_redirect()`, `require_method()`, `mask_secret()`. The existing
  withdrawal CSRF flow (`$_SESSION['withdrawal_csrf']` in
  `user/withdraw.php` / `api/submit_withdrawal.php`) was **not**
  rewired to use these — it already works and Phase B explicitly
  preserves it. Use these for new code.
- **`app/helpers/url.php`**: `app_url()`, `user_url()`, `admin_url()`,
  `api_url()`, all built on the existing `PLATFORM_URL` constant. Not
  retrofitted onto existing hardcoded links (e.g. the two duplicated
  referral-link strings in `dashboard.php`/`profile.php`) — that's
  branding-adjacent work deferred to the Vertex Group phase.

## Client-side JS utilities — `public/assets/js/`

- **`toast.js`**: `window.showToast(msg, type)`. Wired into
  dashboard/vip/tasks/withdraw (confirmed identical before extraction).
  `team.php` (different timeout) and `profile.php` (different
  rendering) keep their own inline copies — genuinely different
  behavior, not merged.
- **`modal.js`**: `openModal(id)`, `closeModal(id)`. Wired into
  `admin/_layout.php` only (was already the admin-wide shared
  implementation; user pages each have page-specific overlay logic,
  not touched).
- **`clipboard.js`**: `copyToClipboard()`, `copyButtonFeedback()`. New,
  not wired into any existing page's copy buttons (each has its own
  working implementation with different target IDs/toast conventions)
  — available for new code.
