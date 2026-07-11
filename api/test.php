<?php
// PHASE A12: this diagnostic script echoed the raw PHPSESSID cookie and
// full session/login state to anyone who requested it, unauthenticated —
// a session/auth-state disclosure risk. It is not called by any page in
// the app (confirmed: zero references anywhere). Gated behind admin
// authentication rather than deleted, and no longer forces
// display_errors on (that override was dead anyway — config.php always
// sets display_errors back to 0 after this file's ini_set() ran).
require_once __DIR__ . '/../config.php';
require_admin();

echo "=== SESSION TEST (admin-only) ===\n";
echo "PHP version: " . phpversion() . "\n";
echo "Session ID: " . session_id() . "\n";
echo "user_id in session: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "is_logged_in: " . (is_logged_in() ? 'YES' : 'NO') . "\n";