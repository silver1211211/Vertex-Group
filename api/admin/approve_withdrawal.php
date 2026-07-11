<?php
require_once __DIR__.'/../../config.php';require_admin();require_method('POST');header('Content-Type: application/json');
if(!csrf_validate('admin_payout_csrf',$_POST['csrf_token']??null))json_error('Invalid request. Refresh and try again.',419);
$id=(int)($_POST['withdrawal_id']??0);if($id<1)json_error('Invalid withdrawal.',422);
require_once BASE_PATH.'/app/services/direct_payout.php';global $pdo;
try{$r=approve_and_broadcast($pdo,$id,(int)$_SESSION['admin_id']);json_success(['transaction_hash'=>$r['hash']],'Transaction broadcast. Confirmation is pending.');}
catch(DomainException $e){json_error($e->getMessage(),409);}catch(Throwable $e){json_error('Payout could not be broadcast safely. Review its status before retrying.',500);}
