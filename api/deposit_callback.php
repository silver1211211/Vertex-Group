<?php
error_reporting(E_ALL);ini_set('display_errors','0');ini_set('log_errors','1');
require_once __DIR__.'/../config.php';
header('Content-Type: text/plain; charset=utf-8');header('Cache-Control: no-store');

function oxapay_callback_ok(): never {http_response_code(200);echo 'OK';exit;}
function oxapay_callback_reject(PDO $pdo,string $reason,string $rawHash,string $reference,?int $eventId=null,array $context=[],bool $hmacValid=false): never {
 $alertId=oxapay_fraud_alert($pdo,$reason,$reference,$context+['source_ip'=>oxapay_callback_ip()]);
 if($eventId)$pdo->prepare("UPDATE oxapay_callback_events SET callback_status='rejected',verification_result=?,security_alert_id=?,processed_at=NOW() WHERE id=?")->execute([$reason,$alertId,$eventId]);
 else oxapay_audit_event($pdo,['event_reference'=>$reference,'callback_status'=>'rejected','verification_result'=>$reason,'raw_body_hash'=>$rawHash,'hmac_valid'=>$hmacValid,'source_ip'=>oxapay_callback_ip(),'user_agent'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),'security_alert_id'=>$alertId]);
 app_log("OxaPay callback blocked: $reason reference=$reference",'WARNING');http_response_code(400);echo 'Callback rejected';exit;
}

$raw='';$rawHash=hash('sha256','');$reference=bin2hex(random_bytes(16));$eventId=null;
try {
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');echo 'Method not allowed';exit;}
 $raw=(string)file_get_contents('php://input');$rawHash=hash('sha256',$raw);
 if(strlen($raw)>262144)oxapay_callback_reject($pdo,'oversized_callback',$rawHash,$reference);
 if(!oxapay_callback_rate_allowed($pdo,oxapay_callback_ip()))oxapay_callback_reject($pdo,'callback_rate_limit',$rawHash,$reference);
 $merchantKey=(string)get_setting('oxapay_api_key','');
 if($merchantKey===''){app_log('OxaPay callback rejected because merchant key is not configured.','ERROR');http_response_code(503);echo 'Temporarily unavailable';exit;}
 $hmac=oxapay_hmac_header();
 if(!oxapay_valid_callback_hmac($raw,$merchantKey,$hmac))oxapay_callback_reject($pdo,'invalid_callback_signature',$rawHash,$reference);
 $payload=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
 if(!is_array($payload))throw new UnexpectedValueException('Malformed callback.');
 $trackId=trim((string)($payload['track_id']??''));$status=strtolower(trim((string)($payload['status']??'')));$type=strtolower(trim((string)($payload['type']??'')));
 $tx=oxapay_callback_transaction($payload);
 if($trackId===''||!preg_match('/^[A-Za-z0-9_-]{3,100}$/',$trackId)||$type!=='static_address'||!$tx||$tx['tx_hash']===''||$tx['address']===''||$tx['network']===''||$tx['currency']==='')oxapay_callback_reject($pdo,'malformed_callback',$rawHash,$reference,null,[],true);
 if(isset($payload['date'])&&(!is_numeric($payload['date'])||(int)$payload['date']>time()+300||(int)$payload['date']<1577836800))oxapay_callback_reject($pdo,'invalid_callback_timestamp',$rawHash,$reference,null,['track_id'=>$trackId],true);
 $merchantReference=hash('sha256',$merchantKey);
 $eventId=oxapay_audit_event($pdo,['event_reference'=>$reference,'track_id'=>$trackId,'transaction_id'=>$tx['tx_hash'],'merchant_reference'=>$merchantReference,'currency'=>$tx['currency'],'network'=>$tx['network'],'amount'=>$tx['amount'],'address'=>$tx['address'],'provider_status'=>$status,'callback_status'=>'received','raw_body_hash'=>$rawHash,'hmac_valid'=>true,'source_ip'=>oxapay_callback_ip(),'user_agent'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]);
 if($status==='paying'||in_array($tx['status'],['confirming','pending'],true)){$pdo->prepare("UPDATE oxapay_callback_events SET verification_result='awaiting_confirmation',processed_at=NOW() WHERE id=?")->execute([$eventId]);oxapay_callback_ok();}
 if($status!=='paid'||$tx['status']!=='confirmed')oxapay_callback_reject($pdo,'unconfirmed_provider_status',$rawHash,$reference,$eventId,['track_id'=>$trackId]);

 $addressStmt=$pdo->prepare("SELECT * FROM user_deposit_addresses WHERE track_id=? AND status='active' LIMIT 1");$addressStmt->execute([$trackId]);$depositAddress=$addressStmt->fetch(PDO::FETCH_ASSOC);
 if(!$depositAddress)oxapay_callback_reject($pdo,'unknown_oxapay_transaction',$rawHash,$reference,$eventId,['track_id'=>$trackId]);

 try{$inquiry=oxapay_server_inquiry($trackId,$merchantKey);}catch(Throwable $providerError){app_log('OxaPay inquiry failed reference='.$reference.' error='.$providerError->getMessage(),'ERROR');oxapay_callback_reject($pdo,'server_verification_failed',$rawHash,$reference,$eventId,['track_id'=>$trackId]);}$verified=oxapay_provider_transaction($inquiry['payload'],$tx['tx_hash']);
 if(!$verified)oxapay_callback_reject($pdo,'unknown_oxapay_transaction',$rawHash,$reference,$eventId,['track_id'=>$trackId]);
 if($mismatch=oxapay_verification_mismatch($trackId,$tx,$verified,$depositAddress))oxapay_callback_reject($pdo,$mismatch,$rawHash,$reference,$eventId,['track_id'=>$trackId]);
 $creditAmount=oxapay_gross_deposit($verified['amount'],(string)get_setting('oxapay_fee_percentage','2'),8);
 if(money_cmp($creditAmount,'0')<=0)oxapay_callback_reject($pdo,'wrong_deposit_amount',$rawHash,$reference,$eventId,['track_id'=>$trackId]);

 $pdo->prepare("UPDATE oxapay_callback_events SET callback_status='verified',verification_result='verified',verification_reference=?,verified_at=NOW() WHERE id=?")->execute([$inquiry['reference'],$eventId]);
 $pdo->beginTransaction();
 try {
  $duplicate=$pdo->prepare('SELECT id,status FROM pending_deposits WHERE tx_hash=? FOR UPDATE');$duplicate->execute([$tx['tx_hash']]);$existing=$duplicate->fetch(PDO::FETCH_ASSOC);
  if($existing){$pdo->commit();$pdo->prepare("UPDATE oxapay_callback_events SET callback_status='duplicate',verification_result='duplicate_callback',deposit_id=?,processed_at=NOW() WHERE id=?")->execute([$existing['id'],$eventId]);oxapay_fraud_alert($pdo,$existing['status']==='completed'?'callback_after_completion':'callback_replay',$reference,['track_id'=>$trackId,'deposit_id'=>(int)$existing['id']]);oxapay_callback_ok();}
  $insert=$pdo->prepare("INSERT INTO pending_deposits(user_id,deposit_address_id,track_id,amount,detected_amount,currency,tx_hash,status,created_at,completed_at,verification_status,callback_verified_at,verification_reference,callback_event_id) VALUES(?,?,?,?,?,?,?,'pending',NOW(),NULL,'verified',NOW(),?,?)");
  $insert->execute([(int)$depositAddress['user_id'],(int)$depositAddress['id'],$trackId,$creditAmount,$creditAmount,$verified['currency'],$tx['tx_hash'],$inquiry['reference'],$eventId]);$depositId=(int)$pdo->lastInsertId();
  $minDeposit=(string)get_setting('min_deposit_amount','10');
  if(money_cmp($creditAmount,$minDeposit)<0){$pdo->prepare("UPDATE pending_deposits SET status='failed' WHERE id=?")->execute([$depositId]);$pdo->commit();$pdo->prepare("UPDATE oxapay_callback_events SET callback_status='verified',verification_result='below_minimum',deposit_id=?,processed_at=NOW() WHERE id=?")->execute([$depositId,$eventId]);oxapay_callback_ok();}
  $pdo->prepare('UPDATE users SET total_deposited=total_deposited+? WHERE id=?')->execute([$creditAmount,$depositAddress['user_id']]);
  $pdo->prepare("UPDATE pending_deposits SET status='completed',completed_at=NOW() WHERE id=?")->execute([$depositId]);
  $ledger=ledger_credit_deposit($pdo,(int)$depositAddress['user_id'],$depositId,$creditAmount);$pdo->prepare('UPDATE pending_deposits SET ledger_entry_id=? WHERE id=?')->execute([(int)$ledger['id'],$depositId]);
  distribute_referral_commissions((int)$depositAddress['user_id'],$creditAmount,'deposit',$depositId);
  log_activity((int)$depositAddress['user_id'],'deposit_completed',"Deposit completed: $creditAmount {$verified['currency']} via {$verified['network']}");
  $pdo->commit();
  $pdo->prepare("UPDATE oxapay_callback_events SET callback_status='credited',verification_result='credited',deposit_id=?,processed_at=NOW(),credited_at=NOW() WHERE id=?")->execute([$depositId,$eventId]);
  app_log("OxaPay verified deposit credited reference=$reference deposit_id=$depositId",'INFO');oxapay_callback_ok();
 }catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();if((string)$e->getCode()==='23000'){$pdo->prepare("UPDATE oxapay_callback_events SET callback_status='duplicate',verification_result='concurrent_replay',processed_at=NOW() WHERE id=?")->execute([$eventId]);oxapay_fraud_alert($pdo,'callback_replay',$reference,['track_id'=>$trackId]);oxapay_callback_ok();}throw $e;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}catch(JsonException|UnexpectedValueException $e){oxapay_callback_reject($pdo,'malformed_callback',$rawHash,$reference,$eventId,[],true);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('OxaPay callback internal failure reference='.$reference.' error='.$e->getMessage(),'ERROR');if($eventId)$pdo->prepare("UPDATE oxapay_callback_events SET callback_status='rejected',verification_result='server_verification_failed',processed_at=NOW() WHERE id=?")->execute([$eventId]);http_response_code(503);echo 'Temporarily unavailable';}
