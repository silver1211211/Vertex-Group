<?php
require_once __DIR__.'/_common.php';require_method('POST');require_admin();$input=passkey_input();
if(!csrf_validate('passkey_management_csrf',$input['csrf_token']??null))json_error('Security token expired.',419);
try{global $pdo;$adminId=(int)$_SESSION['admin_id'];$s=$pdo->prepare('SELECT credential_id,transports FROM admin_passkeys WHERE admin_id=? AND revoked_at IS NULL');$s->execute([$adminId]);$credentials=$s->fetchAll(PDO::FETCH_ASSOC);if(!$credentials)throw new DomainException('No passkey is registered.');$challenge=webauthn_create_challenge($pdo,$adminId,'authentication');json_success(['challenge_id'=>$challenge['challenge_id'],'publicKey'=>webauthn_public_key_options($challenge,$credentials)]);}catch(Throwable $e){passkey_safe_failure($e,'test_options',(int)$_SESSION['admin_id']);}

