<?php
require_once __DIR__ . '/install/bootstrap.php';
vertex_install_bootstrap();
// config.php — Compatibility entry point.
//
// PHASE B: this file used to contain the entire application bootstrap
// (session, PDO, and every shared helper function) in one place. It has
// been split into app/bootstrap/ and app/helpers/ for maintainability —
// see docs/ARCHITECTURE.md and docs/HELPERS.md.
//
// Every file in the repo does `require_once __DIR__.'/config.php'`
// (or '/../config.php') and gets IDENTICAL behavior to before this
// split: the same constants, the same global $pdo, the same function
// names/parameters/return values/side effects, and the same session
// key names. Nothing outside this file needs to change, and nothing
// outside this file should need to know the split happened.
//
// Load order matters and mirrors the original file's execution order:
//   1. app.php      — constants must exist before database.php uses them
//   2. session.php  — session must be started before language.php reads it
//   3. database.php — $pdo must exist before language.php/activity.php use it
//   4. helpers/*     — pure function definitions, order-independent,
//                      except language.php's top-level $translations
//                      assignment, which is why it's still loaded after
//                      session + database.

require_once __DIR__ . '/app/bootstrap/app.php';
require_once __DIR__ . '/app/bootstrap/session.php';
require_once __DIR__ . '/app/bootstrap/database.php';

require_once __DIR__ . '/app/helpers/activity.php';
require_once __DIR__ . '/app/helpers/language.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/formatting.php';
require_once __DIR__ . '/app/helpers/svip.php';
require_once __DIR__ . '/app/helpers/settings.php';
require_once __DIR__ . '/app/helpers/admin_security.php';
require_once __DIR__ . '/app/helpers/referrals.php';
require_once __DIR__ . '/app/helpers/response.php';
require_once __DIR__ . '/app/helpers/security.php';
require_once __DIR__ . '/app/helpers/url.php';
require_once __DIR__ . '/app/helpers/blockchain.php';
require_once __DIR__ . '/app/helpers/payments.php';
require_once __DIR__ . '/app/services/ledger.php';
require_once __DIR__ . '/app/services/account_security.php';
require_once __DIR__ . '/app/services/oxapay_callback_security.php';

app_log("Config loaded successfully");
