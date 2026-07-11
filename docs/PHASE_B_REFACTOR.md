# Phase B Refactor — Internal Notes

Full deliverables (dependency/route/API/UI compatibility reports,
testing results) were reported to the user at the end of the Phase B
session. This file is the durable, in-repo reference for future work.

## How to run things

**PHP syntax check a file:**
```
"C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" -l path\to\file.php
```

**Start the local dev environment:**
```
npm run dev
```
(Starts Laragon's Apache + MySQL if not already running, health-checks
`http://vertex-group.test/`. See the project root `scripts/dev.js`.)

**Run pending database migrations:**
```
php database\migrations_runner\migrate.php            # apply
php database\migrations_runner\migrate.php --status     # list only
php database\migrations_runner\migrate.php --dry-run     # preview
```
CLI-only — returns HTTP 403 if requested over the web, by design.

**Add a new migration:** create a new timestamped `.sql` file in
`database/migrations/` (e.g. `2026_08_01_000001_description.sql`). Make
every `ALTER TABLE`/`CREATE TABLE` idempotent (check
`information_schema` first, or use `CREATE TABLE IF NOT EXISTS`) — this
MySQL server does not support `ADD COLUMN IF NOT EXISTS` natively
(confirmed in Phase A), so column additions need the stored-procedure
guard pattern already used in the existing migration file. Run
`migrate.php` to apply and record it.

## How to add a new page/API (unchanged from before Phase B)

Same as always: create the `.php` file under `user/`, `admin/`, or
`api/`, start it with `require_once __DIR__.'/../config.php';`, and use
the existing helper functions (`require_login()`, `json_success()`,
etc. — see `HELPERS.md`). No routing config to update. For a new admin
page, `include '_layout.php';` at the top and `include '_layout_end.php';`
at the bottom, same as every existing admin page.

## Remaining duplication (identified, intentionally not extracted)

These were evaluated and left alone because the risk of forcing a
shared abstraction outweighed the cleanup value in this pass, per the
"do not extract if it has different behavior" rule:

- **Toast**: `user/team.php` (3000ms vs. the shared 3500ms) and
  `user/profile.php` (icon-based rendering vs. plain text) keep their
  own `showToast()`. `admin/_layout.php`'s toast is a separate,
  admin-only system by design (different container ID, different
  default type).
- **Modal open/close**: every `user/*.php` page hand-rolls its own
  overlay-specific open/close pair (`showRecharge`/`closeRecharge`,
  `openSlide`/`closeSlide`, etc.) targeting different element IDs.
  `public/assets/js/modal.js` exists for new code but nothing existing
  was rewired to it.
- **Clipboard**: `dashboard.php`, `profile.php`, `team.php`,
  `recharge.php` each have their own copy-to-clipboard function with
  different target IDs, different toast calls, different revert
  timings (2000-2500ms). `public/assets/js/clipboard.js` exists for
  new code.
- **`user-navigation.css`**: excludes `recharge.php` (different custom
  property names for the same visual result — see `ASSETS.md`).
- **Design tokens** (`--r`/`--r2`/`--r3`, `--spring`, `--ease`, shadow
  scale): confirmed in the original inspection to be identical or
  near-identical across most user pages, but not extracted in this
  pass — lower urgency than the items above since they're pure CSS
  custom-property declarations with no behavioral risk, but the
  extraction touches every page's `:root` block and was deprioritized
  in favor of the higher-value items actually completed.
- **VIP/SVIP tier "card"**: three structurally different
  implementations (`admin/svip_tiers.php`, `user/vip.php`,
  `user/dashboard.php`'s compact tile) — confirmed in the original
  inspection to be conceptually the same but structurally incompatible.
  Explicitly NOT unified, matching Phase B's "do not force different
  structures together" rule.
- **Topbar**: at least 3 structurally different patterns across admin
  vs. user "brand" vs. user "back-button sub-page" style — not a real
  shared component, not touched.

## Security finding fixed in this phase (B38)

A real, verified stored-XSS chain: PHP's `filter_var(..., FILTER_VALIDATE_EMAIL)`
accepts RFC-5321 quoted-string local parts (e.g.
`"<script>alert(1)</script>"@example.com`), and
`api/register_user.php` sets `username = email` verbatim for
email-registrations. This was confirmed live: such an account can be
registered, referred by another user, generate a real commission via a
deposit, and the raw payload flows unescaped into
`api/get_commission_records.php`'s JSON response. Before this fix,
`user/profile.php`'s client-side `loadCommissions()` concatenated that
value directly into an `innerHTML` assignment — full stored XSS in the
referring user's own session. Fixed by escaping at the render site
(new `_escHtml()` DOM-based helper) rather than at input time, since
input-time sanitization of what's meant to be an email address is the
wrong layer to fix this at. Three related, lower-severity gaps
(admin-authored content rendered unescaped; two `htmlspecialchars()`
omissions in `admin/messages.php`/`admin/users.php`/`admin/withdrawals.php`)
were fixed alongside it. Full findings list was reported to the user;
not duplicated here.

## Test data left in the database

Phase A and Phase B testing created 4 synthetic users
(`phasea.usera/b/c@test.local`, plus one with a literal
`"<script>alert(1)</script>"@example.com` username used to verify the
B38 fix), a test deposit address, and associated deposit/withdrawal/
commission/task rows. All clearly identifiable, none touch the
pre-existing `admin`/`silver@gmail.com` accounts. Not removed without
being asked — flagged to the user at the end of the session.
