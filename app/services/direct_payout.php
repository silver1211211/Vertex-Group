<?php
function approve_and_broadcast(PDO $pdo,int $withdrawalId,int $adminId): array {
 if(get_setting('direct_payouts_enabled','0')!=='1')throw new RuntimeException('Direct payouts are disabled.');
 $wallet=configured_treasury($pdo,true);if(!$wallet)throw new RuntimeException('Treasury wallet is not enabled.');
 try{
  $pdo->beginTransaction();$s=$pdo->prepare('SELECT * FROM withdrawals WHERE id=? FOR UPDATE');$s->execute([$withdrawalId]);$w=$s->fetch();
  if(!$w)throw new DomainException('Withdrawal not found.');if(!empty($w['transaction_hash']))throw new DomainException('Withdrawal already has a transaction hash.');
  if($w['status']!=='pending')throw new DomainException('Withdrawal is not pending.');
  $cfg=evm_config_for_withdrawal_network((string)$w['network']);
  $lock=fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'vertex-evm-'.$cfg['chain_id'].'.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Treasury lock unavailable.');
  $asset=$w['asset_symbol']?:$w['currency'];if(!in_array($asset,['BNB','USDT'],true))throw new DomainException('Unsupported withdrawal asset.');
  $a=$pdo->prepare('SELECT * FROM blockchain_assets WHERE symbol=? AND network=? AND enabled=1 LIMIT 1');$a->execute([$asset,$cfg['network']]);$assetRow=$a->fetch();if(!$assetRow)throw new DomainException('Asset is disabled.');
  $pdo->prepare("INSERT INTO blockchain_payout_attempts(withdrawal_id,state,asset,chain_id,treasury_address,destination_address,amount_decimal,broadcast_started_at) VALUES(?,'broadcasting',?,?,?,?,?,NOW())")->execute([$withdrawalId,$asset,$cfg['chain_id'],$wallet['public_address'],$w['destination_address'],$w['net_amount']]);
  $attempt=(int)$pdo->lastInsertId();$pdo->prepare("UPDATE withdrawals SET status='broadcasting',processed_by_admin_id=?,processed_at=NOW() WHERE id=? AND status='pending'")->execute([$adminId,$withdrawalId]);$pdo->commit();
  $key=wallet_decrypt($wallet);try{$result=blockchain_cli(['operation'=>'send','privateKey'=>$key,'expectedAddress'=>$wallet['public_address'],'to'=>$w['destination_address'],'amount'=>(string)$w['net_amount'],'asset'=>$asset,'tokenAddress'=>$assetRow['contract_address']],25,$cfg);}finally{$key=str_repeat("\0",strlen($key));unset($key);}
  $pdo->beginTransaction();$pdo->prepare("UPDATE blockchain_payout_attempts SET state='processing',nonce=?,transaction_hash=?,broadcast_at=NOW() WHERE id=? AND state='broadcasting'")->execute([$result['nonce'],$result['hash'],$attempt]);
  $pdo->prepare("UPDATE withdrawals SET status='processing',transaction_hash=? WHERE id=? AND status='broadcasting' AND transaction_hash IS NULL")->execute([$result['hash'],$withdrawalId]);$pdo->commit();
  log_activity($adminId,'direct_payout_broadcast',"Withdrawal #$withdrawalId broadcast tx=".$result['hash']);return $result;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log("Direct payout failure withdrawal #$withdrawalId: ".get_class($e),'ERROR');throw $e;}finally{if(isset($lock)&&is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
