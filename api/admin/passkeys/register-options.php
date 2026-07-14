<?php
require_once __DIR__.'/_common.php';require_method('POST');require_admin();$input=passkey_input();if(!csrf_validate('passkey_management_csrf',$input['csrf_token']??null))json_error('Security token expired.',419);
try{global $pdo;$name=substr(trim((string)($input['friendly_name']??'Face ID device')),0,100);json_success(webauthn_registration_options($pdo,(int)$_SESSION['admin_id'],$name)+['friendly_name'=>$name]);}catch(Throwable $e){passkey_safe_failure($e,'registration_options',(int)$_SESSION['admin_id']);}
