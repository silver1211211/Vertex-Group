<?php
require_once __DIR__.'/_common.php';require_method('POST');
try{global $pdo;json_success(webauthn_create_login_challenge($pdo));}catch(Throwable $e){passkey_safe_failure($e,'login_options');}
