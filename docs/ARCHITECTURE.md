# Architecture

Procedural PHP 8.3 / MySQL application. No framework, no Composer, no
frontend build step. Server-rendered HTML, inline CSS/JS on most pages
(with shared pieces now extracted — see below), vanilla `fetch()`.

## Bootstrap flow

Every entry point (`index.php`, every `user/*.php`, `admin/*.php`,
`api/*.php`) starts with:

```php
require_once __DIR__ . '/config.php';        // or '/../config.php'
```

`config.php` is a thin **compatibility shim** — it does not itself
define anything, it just requires the real bootstrap/helper files in
the correct dependency order and then calls `app_log(...)` once:

```
config.php
 ├─ app/bootstrap/app.php        constants, error reporting, paths, APP_ENV
 ├─ app/bootstrap/session.php    session_start()
 ├─ app/bootstrap/database.php   $pdo (PDO, global)
 ├─ app/helpers/activity.php     app_log(), log_activity(), get_client_ip()
 ├─ app/helpers/language.php     t(), load_language(), get_language(), $translations
 ├─ app/helpers/auth.php         is_logged_in(), is_admin(), require_login(),
 │                                require_admin(), get_logged_in_user(),
 │                                hash_password(), verify_password()
 ├─ app/helpers/formatting.php   generate_random_string(), format_currency(),
 │                                format_date(), sanitize_input(),
 │                                is_valid_email(), is_valid_phone()
 ├─ app/helpers/svip.php         calculate_svip_level(), get_svip_tier(),
 │                                get_active_svip_tiers() [new in Phase B]
 ├─ app/helpers/settings.php     get_setting(), update_setting()
 ├─ app/helpers/referrals.php    generate_referral_code(), get_user_upline(),
 │                                distribute_referral_commissions()
 ├─ app/helpers/response.php     json_success(), json_error()
 ├─ app/helpers/security.php     csrf_token(), csrf_validate(), safe_redirect(),
 │                                require_method(), mask_secret() [all new, opt-in]
 └─ app/helpers/url.php          app_url(), user_url(), admin_url(), api_url() [new, opt-in]
```

**Why the order matters:** `app.php` must run first (defines the
constants everything else needs). `session.php` and `database.php`
must both run before `language.php`, because that file's top-level
`$translations = load_language();` call reads `$_SESSION` and `$pdo`.
Every other helper file is pure function definitions and is
order-independent.

This split preserves 100% of the original `config.php`'s behavior:
same global `$pdo`, same constants, same function names/signatures/
return values, same session keys. Every existing file continues to
work with zero changes — this was verified live (see
`PHASE_B_REFACTOR.md`).

## Directory map

```
Vertex Group/
├── config.php              Compatibility shim (see above)
├── index.php                Public landing page
├── app/
│   ├── bootstrap/            Environment/session/DB bootstrap (3 files)
│   ├── helpers/               Shared function libraries, by responsibility (11 files)
│   └── views/
│       └── user/
│           └── bottom_nav.php  Shared bottom-nav partial (Phase B5)
├── public/assets/
│   ├── css/
│   │   ├── admin-base.css      Shared admin styles (Phase B10)
│   │   └── user-navigation.css Shared user bottom-nav styles (Phase B11)
│   └── js/
│       ├── toast.js             Shared user toast (Phase B6)
│       ├── modal.js             Shared admin modal open/close (Phase B7)
│       └── clipboard.js         New, opt-in copy-to-clipboard utility (Phase B7)
├── admin/                   Admin panel (14 pages + _layout.php/_layout_end.php)
├── api/                     24 JSON endpoints
├── user/                    16 user-facing pages
├── database/
│   ├── schema.sql             Baseline reference schema (untouched)
│   ├── migrations/            Timestamped, idempotent .sql migrations
│   └── migrations_runner/     migrate.php — CLI-only migration runner (Phase B26)
└── docs/                    This directory
```

## What did NOT change architecturally

- No front controller, no routing table, no `.htaccess`. Every `.php`
  file is still hit directly by its own URL path.
- No classes/namespaces/OOP framework introduced. `app/services/` and
  `app/views/admin/partials/` directories exist per the target layout
  but were not populated in this phase — see `PHASE_B_REFACTOR.md`
  "remaining duplication" for what's deliberately still inline.
- Authentication, session keys, password hashing, and all money-moving
  logic (deposits, withdrawals, referral commissions, VIP purchase) are
  functionally unchanged — see `PHASE_B_REFACTOR.md` §6 for the
  protected-logic confirmation.
