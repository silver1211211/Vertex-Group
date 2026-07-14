<?php
require_once __DIR__ . '/../../config.php';
admin_security_headers();
enforce_admin_ip_allowlist();
if(isset($_SESSION['admin_id'])) admin_end_session('admin_logout');
header('Location: login.php');
exit;
