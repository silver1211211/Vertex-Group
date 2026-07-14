<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/config.php';
require_once BASE_PATH.'/app/services/production_security_readiness.php';
$adminId=0;foreach(array_slice($argv,1) as $arg){if(str_starts_with($arg,'--admin='))$adminId=(int)substr($arg,8);}
if($adminId<1){fwrite(STDERR,"Usage: php scripts/security/activate-passkeys.php --admin=ADMIN_ID\n");exit(2);}
$readiness=production_security_readiness();
if(!$readiness['ready']){fwrite(STDERR,"Activation blocked: production HTTPS, permanent domain, RP ID, and origin must all match.\n");foreach($readiness['checks'] as $name=>$ok)fwrite(STDERR,sprintf("  %-28s %s\n",$name,$ok?'OK':'FAILED'));exit(3);}
$stmt=$pdo->prepare("SELECT COUNT(*) FROM admin_passkeys p JOIN users u ON u.id=p.admin_id WHERE p.admin_id=? AND p.revoked_at IS NULL AND p.successful_test_at IS NOT NULL AND u.is_admin=1 AND u.account_status='active'");$stmt->execute([$adminId]);
if((int)$stmt->fetchColumn()<1){fwrite(STDERR,"Activation blocked: this Admin needs a registered passkey and a successful Face ID test.\n");exit(4);}
$pdo->beginTransaction();try{$save=$pdo->prepare("INSERT INTO admin_settings(setting_key,setting_value,setting_description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),setting_description=VALUES(setting_description)");foreach([['passkeys_enabled','1','Production passkeys enabled after readiness and tested credential'],['passkey_required_for_treasury','1','Fresh exact-batch passkey authorization required'],['admin_login_method','passkey_only','Admin web login method: passkey_only']] as $row)$save->execute($row);$pdo->commit();}catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Activation failed. No settings were changed.\n");exit(5);}
fwrite(STDOUT,"Passkey-only Admin login and exact-batch Face ID authorization are active.\n");
