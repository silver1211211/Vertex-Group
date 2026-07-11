<?php
// app/bootstrap/session.php
//
// PHASE B: split out of the former monolithic config.php. Session key
// names ($_SESSION['user_id'], ['is_admin'], ['admin_id'], etc.) are
// untouched anywhere in the app — this file only starts the session.

// ============================================
// SESSION CONFIGURATION
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
