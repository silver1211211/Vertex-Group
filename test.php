<?php
// PHASE A12: this diagnostic script echoed raw cookies and full session
// contents to anyone who requested it, unauthenticated. It also had a
// wrong include path (__DIR__.'/../config.php', one directory too high
// for a repo-root file) that made it fatal-error on every request
// regardless. Not called by any page in the app. Gated behind admin
// authentication and given the correct include path rather than
// deleted, in case it's still useful for local development. No longer
// forces display_errors on (dead override — config.php always resets
// it to 0).
require_once __DIR__ . '/config.php';
require_admin();

echo "Session status: " . session_status() . "\n";
echo "Session ID active: " . session_id() . "\n";
echo "Session data: " . json_encode($_SESSION) . "\n";
echo "is_logged_in(): " . (is_logged_in() ? 'YES' : 'NO') . "\n";