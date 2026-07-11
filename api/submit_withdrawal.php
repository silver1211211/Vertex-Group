<?php
// Creates a reserved pending request only. Blockchain broadcast always requires admin approval.
require_once __DIR__.'/../config.php'; require_login(); require_method('POST');
header('Content-Type: application/json; charset=utf-8');
if(get_setting('withdrawals_enabled','1')==='0') json_error('Withdrawals are temporarily disabled.',503);
$in=json_decode(file_get_contents('php://input'),true)?:[];
if(!csrf_validate('withdrawal_csrf',$in['csrf_token']??null)) json_error('Invalid request. Refresh and try again.',419);
$amount=(float)($in['amount']??0);$address=trim($in['wallet_address']??$in['destination_address']??'');
$network=strtoupper(trim($in['network']??''));$asset=strtoupper(trim($in['currency']??($network==='BNB'?'BNB':'USDT')));
if($network==='BSC')$network='BEP20'; if($network==='BNB')$asset='BNB';
if(!in_array($asset,['USDT','BNB'],true)||!in_array($network,['BEP20','ERC20','POLYGON','BNB'],true)||($asset==='USDT'&&!in_array($network,['BEP20','ERC20','POLYGON'],true))) json_error('Select a supported EVM withdrawal network.',422);
if(!preg_match('/^0x[0-9a-fA-F]{40}$/',$address)) json_error('Enter a valid EVM wallet address.',422);
if(!is_finite($amount)||$amount<=0) json_error('Enter a valid withdrawal amount.',422);
$user=get_logged_in_user();$uid=(int)$user['id'];$min=max(0.01,(float)get_setting('min_withdrawal_amount',0.01));
if($amount<$min) json_error('Amount is below the minimum withdrawal.',422);
$feePct=(float)get_setting('withdrawal_fee_percentage',16);$fee=round($amount*$feePct/100,8);$net=$amount-$fee;if($net<=0)json_error('Withdrawal amount does not cover the platform fee.',422);
global $pdo;
try{
 $pdo->beginTransaction();$s=$pdo->prepare('SELECT balance,daily_withdrawal_count,last_withdrawal_date FROM users WHERE id=? FOR UPDATE');$s->execute([$uid]);$u=$s->fetch();
 $today=date('Y-m-d');$count=($u['last_withdrawal_date']??null)===$today?(int)$u['daily_withdrawal_count']:0;
 if($count>=(int)get_setting('daily_withdrawal_limit',1))throw new DomainException('Daily withdrawal limit reached.');
 if((float)$u['balance']<$amount)throw new DomainException('Insufficient balance.');
 $pdo->prepare('UPDATE users SET balance=balance-?,daily_withdrawal_count=?,last_withdrawal_date=? WHERE id=?')->execute([$amount,$count+1,$today,$uid]);
 $s=$pdo->prepare("INSERT INTO withdrawals(user_id,amount,withdrawal_fee,net_amount,currency,network,destination_address,status,asset_symbol,payout_mode,requested_at) VALUES(?,?,?,?,?,?,?,'pending',?,'direct_evm',NOW())");
 $s->execute([$uid,$amount,$fee,$net,$asset,$network,$address,$asset]);$id=(int)$pdo->lastInsertId();$pdo->commit();
 log_activity($uid,'withdrawal_requested',"Withdrawal #$id requested for admin approval");json_success(['withdrawal_id'=>$id,'status'=>'pending','amount'=>$amount,'net_amount'=>$net,'currency'=>$asset,'network'=>$network],'Withdrawal request submitted for administrator approval.');
}catch(DomainException $e){if($pdo->inTransaction())$pdo->rollBack();json_error($e->getMessage(),422);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('Withdrawal request failed for user '.$uid,'ERROR');json_error('Withdrawal request could not be created.',500);}
