<?php

const WITHDRAWAL_AUTH_PASSWORD = 'password_reauth';
const WITHDRAWAL_AUTH_PASSKEY = 'passkey';

function withdrawal_session_fingerprint(): string { return hash('sha256', session_id()); }
function withdrawal_decimal(string|float|int|null $v): string { return number_format((float)$v, 8, '.', ''); }
function withdrawal_amounts_valid(array $w): bool {
    $requested=(float)$w['amount'];$fee=(float)$w['withdrawal_fee'];$net=(float)$w['net_amount'];
    return is_finite($requested)&&is_finite($fee)&&is_finite($net)&&$requested>0&&$fee>=0&&$net>0&&abs(($fee+$net)-$requested)<0.00000001;
}
function withdrawal_address_valid(string $address, int $chainId): bool {
    return in_array($chainId,[1,56,97,137],true)&&preg_match('/^0x[0-9a-fA-F]{40}$/',$address)===1;
}
function withdrawal_asset_for(array $w): string { return strtoupper((string)($w['asset_symbol'] ?: $w['currency'])); }

function withdrawal_eligibility(PDO $pdo,array $w,bool $checkSwitches=true): array {
    if($checkSwitches&&get_setting('withdrawals_enabled','1')!=='1')return [false,'WITHDRAWALS_FROZEN',null,null];
    if($checkSwitches&&get_setting('direct_payouts_enabled','0')!=='1')return [false,'DIRECT_PAYOUTS_DISABLED',null,null];
    if(($w['status']??'')!=='pending')return [false,'NOT_PENDING',null,null];
    if(!empty($w['transaction_hash']))return [false,'HASH_EXISTS',null,null];
    if(!empty($w['refunded_at']))return [false,'ALREADY_REFUNDED',null,null];
    if(!withdrawal_amounts_valid($w))return [false,'INVALID_STORED_AMOUNTS',null,null];
    try{$cfg=evm_config_for_withdrawal_network((string)$w['network']);}catch(Throwable){return [false,'UNSUPPORTED_NETWORK',null,null];}
    if(!withdrawal_address_valid((string)$w['destination_address'],(int)$cfg['chain_id']))return [false,'INVALID_DESTINATION',null,null];
    $asset=withdrawal_asset_for($w);
    if(!in_array($asset,['BNB','USDT'],true))return [false,'UNSUPPORTED_ASSET',$cfg,null];
    $a=$pdo->prepare('SELECT * FROM blockchain_assets WHERE symbol=? AND chain_id=? AND enabled=1 LIMIT 1');$a->execute([$asset,$cfg['chain_id']]);$assetRow=$a->fetch(PDO::FETCH_ASSOC);
    if(!$assetRow)return [false,'ASSET_DISABLED',$cfg,null];
    $p=$pdo->prepare('SELECT COUNT(*) FROM blockchain_payout_attempts WHERE withdrawal_id=?');$p->execute([(int)$w['id']]);
    if((int)$p->fetchColumn()>0)return [false,'PAYOUT_ATTEMPT_EXISTS',$cfg,$assetRow];
    if($checkSwitches&&!configured_treasury($pdo,true))return [false,'TREASURY_DISABLED',$cfg,$assetRow];
    $maxSingle=(float)get_setting('payout_max_single','0');if($maxSingle>0&&(float)$w['net_amount']>$maxSingle)return [false,'SINGLE_LIMIT_EXCEEDED',$cfg,$assetRow];
    return [true,'ELIGIBLE',$cfg,$assetRow];
}

function withdrawal_canonical(array $batch,array $items): string {
    usort($items,fn($a,$b)=>(int)$a['withdrawal_id']<=>(int)$b['withdrawal_id']);
    $rows=array_map(fn($i)=>[
      'withdrawal_id'=>(int)$i['withdrawal_id'],'user_id'=>(int)$i['user_id'],
      'requested_amount'=>withdrawal_decimal($i['requested_amount']),'fee_amount'=>withdrawal_decimal($i['fee_amount']),'net_amount'=>withdrawal_decimal($i['net_amount']),
      'asset_symbol'=>(string)$i['asset_symbol'],'network'=>(string)$i['network'],'chain_id'=>(int)$i['chain_id'],
      'destination_address'=>strtolower((string)$i['destination_address']),'request_timestamp'=>(string)$i['request_timestamp']
    ],$items);
    return json_encode(['batch_reference'=>(string)$batch['batch_reference'],'admin_id'=>(int)$batch['admin_id'],'created_at'=>(string)$batch['created_at'],'expires_at'=>(string)$batch['expires_at'],'challenge_nonce'=>(string)$batch['challenge_nonce'],'items'=>$rows],JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
}
function withdrawal_batch_hash(array $batch,array $items): string { return hash('sha256',withdrawal_canonical($batch,$items)); }

function create_withdrawal_batch(PDO $pdo,int $adminId,array $ids,bool $selectAll=false): string {
    $max=max(1,min(100,(int)get_setting('withdrawal_approval_batch_max','20')));
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0)));
    if(!$selectAll&&(!$ids||count($ids)>$max))throw new DomainException("Select between 1 and $max withdrawals.");
    if(get_setting('emergency_treasury_freeze','0')==='1'||get_setting('withdrawals_enabled','1')!=='1'||get_setting('direct_payouts_enabled','0')!=='1'||!configured_treasury($pdo,true))throw new DomainException('Payout processing is currently frozen or unavailable.');
    $pdo->beginTransaction();
    try{
      if($selectAll){$sql="SELECT w.* FROM withdrawals w WHERE w.status='pending' AND w.transaction_hash IS NULL AND w.refunded_at IS NULL ORDER BY w.id ASC"; $rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);}
      else{$marks=implode(',',array_fill(0,count($ids),'?'));$s=$pdo->prepare("SELECT w.* FROM withdrawals w WHERE w.id IN ($marks) ORDER BY w.id ASC");$s->execute($ids);$rows=$s->fetchAll(PDO::FETCH_ASSOC);if(count($rows)!==count($ids))throw new DomainException('One or more selected withdrawals no longer exist.');}
      $eligible=[];$failures=[];
      foreach($rows as $w){[$ok,$code,$cfg]=withdrawal_eligibility($pdo,$w,true);if($ok&&count($eligible)<$max){$eligible[]=[$w,$cfg];}elseif(!$selectAll&&!$ok){$failures[]='#'.$w['id'].' '.$code;}}
      if($failures){foreach($failures as $failure)log_activity($adminId,'withdrawal_skipped_validation','Batch creation skipped '.$failure);throw new DomainException('Batch validation failed: '.implode(', ',$failures));}
      if(!$eligible)throw new DomainException('No eligible pending withdrawals were found.');
      if(count($eligible)>$max)throw new DomainException('Batch exceeds the configured maximum.');
      $total=array_sum(array_map(fn($x)=>(float)$x[0]['net_amount'],$eligible));$maxBatch=(float)get_setting('payout_max_batch_total','0');if($maxBatch>0&&$total>$maxBatch)throw new DomainException('Batch total exceeds the configured payout limit.');
      $maxDaily=(float)get_setting('payout_max_daily_total','0');if($maxDaily>0){$paidToday=(float)$pdo->query("SELECT COALESCE(SUM(i.net_amount),0) FROM withdrawal_approval_batch_items i JOIN withdrawal_approval_batches b ON b.id=i.batch_id WHERE DATE(b.consumed_at)=CURDATE() AND i.execution_status IN ('claimed','processing','uncertain','held')")->fetchColumn();if($paidToday+$total>$maxDaily)throw new DomainException('Daily payout total would exceed the configured limit.');}
      $ref=bin2hex(random_bytes(16));$nonce=bin2hex(random_bytes(32));$idempotency=hash('sha256',$ref.'|'.$adminId.'|'.$nonce);$expiry=max(60,min(900,(int)get_setting('withdrawal_approval_expiry_seconds','300')));
      $pdo->prepare("INSERT INTO withdrawal_approval_batches(batch_reference,admin_id,session_fingerprint,batch_hash,challenge_nonce,authorization_method,status,idempotency_key,expires_at,created_at) VALUES(?,?,?,?,?,'password_reauth','review',?,DATE_ADD(NOW(),INTERVAL ? SECOND),NOW())")
        ->execute([$ref,$adminId,withdrawal_session_fingerprint(),hash('sha256','pending|'.$ref),$nonce,$idempotency,$expiry]);$batchId=(int)$pdo->lastInsertId();
      $ins=$pdo->prepare('INSERT INTO withdrawal_approval_batch_items(batch_id,withdrawal_id,user_id,requested_amount,fee_amount,net_amount,asset_symbol,network,chain_id,destination_address,request_timestamp) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
      foreach($eligible as [$w,$cfg])$ins->execute([$batchId,$w['id'],$w['user_id'],$w['amount'],$w['withdrawal_fee'],$w['net_amount'],withdrawal_asset_for($w),$w['network'],$cfg['chain_id'],$w['destination_address'],$w['requested_at']]);
      $b=$pdo->query('SELECT * FROM withdrawal_approval_batches WHERE id='.$batchId)->fetch(PDO::FETCH_ASSOC);$items=$pdo->query('SELECT * FROM withdrawal_approval_batch_items WHERE batch_id='.$batchId)->fetchAll(PDO::FETCH_ASSOC);$hash=withdrawal_batch_hash($b,$items);$pdo->prepare('UPDATE withdrawal_approval_batches SET batch_hash=? WHERE id=?')->execute([$hash,$batchId]);
      $pdo->commit();log_activity($adminId,'withdrawal_batch_created',"Batch $ref hash=$hash withdrawals=".implode(',',array_column($items,'withdrawal_id')));return $ref;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function load_withdrawal_batch(PDO $pdo,string $reference,int $adminId,bool $lock=false): array {
    $sql='SELECT *, (expires_at<=NOW()) AS is_expired FROM withdrawal_approval_batches WHERE batch_reference=?'.($lock?' FOR UPDATE':'');$s=$pdo->prepare($sql);$s->execute([$reference]);$batch=$s->fetch(PDO::FETCH_ASSOC);
    if(!$batch||(int)$batch['admin_id']!==$adminId||!hash_equals((string)$batch['session_fingerprint'],withdrawal_session_fingerprint()))throw new DomainException('Approval batch is unavailable.');
    $i=$pdo->prepare('SELECT bi.*,u.username,u.email FROM withdrawal_approval_batch_items bi JOIN users u ON u.id=bi.user_id WHERE bi.batch_id=? ORDER BY bi.chain_id,bi.withdrawal_id');$i->execute([$batch['id']]);$items=$i->fetchAll(PDO::FETCH_ASSOC);
    return [$batch,$items];
}
function assert_batch_fresh(PDO $pdo,array $batch,array $items,array $allowed=['review','authorized']): void {
    if(!in_array($batch['status'],$allowed,true))throw new DomainException('Approval batch has already been used or cancelled.');
    if(!empty($batch['is_expired'])){$pdo->prepare("UPDATE withdrawal_approval_batches SET status='expired' WHERE id=? AND status IN ('review','authorized')")->execute([$batch['id']]);log_activity($batch['admin_id'],'withdrawal_batch_expired','Batch '.$batch['batch_reference'].' expired');throw new DomainException('Approval batch expired. Create a fresh review.');}
    if(!$items||!hash_equals((string)$batch['batch_hash'],withdrawal_batch_hash($batch,$items)))throw new DomainException('Approval batch integrity check failed.');
}
function remove_withdrawal_batch_item(PDO $pdo,string $reference,int $adminId,int $itemId): void {
    $pdo->beginTransaction();try{[$b,$items]=load_withdrawal_batch($pdo,$reference,$adminId,true);assert_batch_fresh($pdo,$b,$items,['review']);if(count($items)<=1)throw new DomainException('A batch must contain at least one withdrawal.');$pdo->prepare('DELETE FROM withdrawal_approval_batch_items WHERE id=? AND batch_id=?')->execute([$itemId,$b['id']]);$s=$pdo->prepare('SELECT * FROM withdrawal_approval_batch_items WHERE batch_id=?');$s->execute([$b['id']]);$new=$s->fetchAll(PDO::FETCH_ASSOC);$hash=withdrawal_batch_hash($b,$new);$pdo->prepare("UPDATE withdrawal_approval_batches SET batch_hash=?,authorized_at=NULL,status='review' WHERE id=?")->execute([$hash,$b['id']]);$pdo->commit();log_activity($adminId,'withdrawal_batch_reviewed','Removed item from batch '.$reference.' new_hash='.$hash);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function authorize_withdrawal_batch(PDO $pdo,string $reference,int $adminId,string $password,string $method=WITHDRAWAL_AUTH_PASSWORD): void {
    if(get_setting('passkey_required_for_treasury','0')==='1')throw new DomainException('Face ID authorization is required for withdrawals.');
    if($method!==WITHDRAWAL_AUTH_PASSWORD)throw new DomainException('Passkey authorization is not enabled.');
    $pdo->beginTransaction();try{[$b,$items]=load_withdrawal_batch($pdo,$reference,$adminId,true);assert_batch_fresh($pdo,$b,$items,['review']);$s=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND is_admin=1');$s->execute([$adminId]);$hash=$s->fetchColumn();
    if(!$hash||!verify_password($password,$hash)){$pdo->rollBack();log_activity($adminId,'withdrawal_reauth_failed','Reauthentication failed for batch '.$reference);throw new DomainException('Reauthentication failed.');}
    $u=$pdo->prepare("UPDATE withdrawal_approval_batches SET status='authorized',authorization_method='password_reauth',authorized_at=NOW() WHERE id=? AND status='review'");$u->execute([$b['id']]);if($u->rowCount()!==1)throw new DomainException('Approval batch authorization was already consumed.');$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}session_regenerate_id(true);$_SESSION['admin_started_at']=time();$_SESSION['admin_last_activity']=time();admin_secure_session_cookie();
    // Rebind after the intentional privilege-boundary session rotation.
    $fp=withdrawal_session_fingerprint();$pdo->prepare('UPDATE withdrawal_approval_batches SET session_fingerprint=? WHERE id=?')->execute([$fp,$b['id']]);log_activity($adminId,'withdrawal_reauth_succeeded','Reauthentication succeeded for batch '.$reference.' hash='.$b['batch_hash']);
}

function authorize_withdrawal_batch_passkey(PDO $pdo,string $reference,int $adminId,int $passkeyId,string $challengeId,string $expectedHash): void {
    $pdo->beginTransaction();
    try{
        [$batch,$items]=load_withdrawal_batch($pdo,$reference,$adminId,true);
        assert_batch_fresh($pdo,$batch,$items,['review']);
        if(!hash_equals((string)$batch['batch_hash'],$expectedHash))throw new DomainException('Withdrawal batch changed after Face ID confirmation.');
        $u=$pdo->prepare("UPDATE withdrawal_approval_batches SET status='authorized',authorization_method='passkey',passkey_id=?,authorization_challenge_id=?,authorized_at=NOW() WHERE id=? AND status='review' AND batch_hash=?");
        $u->execute([$passkeyId,$challengeId,$batch['id'],$expectedHash]);
        if($u->rowCount()!==1)throw new DomainException('Approval batch authorization was already consumed.');
        $pdo->commit();
        log_activity($adminId,'withdrawal_passkey_authorized','Face ID authorized batch '.$reference.' hash='.$expectedHash.' passkey='.$passkeyId);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function treasury_readiness_for_items(PDO $pdo,array $items): array {
    $wallet=configured_treasury($pdo,true);if(!$wallet)return ['ready'=>false,'error'=>'Treasury wallet is disabled.','chains'=>[]];$groups=[];
    foreach($items as $i){$key=$i['chain_id'].'|'.$i['asset_symbol'];$groups[$key]['chain_id']=(int)$i['chain_id'];$groups[$key]['asset']=$i['asset_symbol'];$groups[$key]['required']=($groups[$key]['required']??0)+(float)$i['net_amount'];}
    $out=[];$ready=true;$error='';
    foreach($groups as $g){try{$cfg=evm_config_for_chain($g['chain_id']);$a=$pdo->prepare('SELECT * FROM blockchain_assets WHERE symbol=? AND chain_id=? AND enabled=1');$a->execute([$g['asset'],$g['chain_id']]);$asset=$a->fetch(PDO::FETCH_ASSOC);if(!$asset)throw new RuntimeException('Asset disabled');$payload=['operation'=>'status','address'=>$wallet['public_address']];if(!$asset['is_native'])$payload['tokenAddress']=$asset['contract_address'];$st=blockchain_cli($payload,25,$cfg);$native=(float)$st['bnbBalance'];$balance=$asset['is_native']?$native:(float)($st['token']['balance']??0);$minGas=(float)get_setting($g['chain_id']==1?'ethereum_min_gas_eth':($g['chain_id']==137?'polygon_min_gas_pol':'bsc_min_gas_bnb'),'0.005');$gasReady=$native>=$minGas;$requiredBalance=$g['required']+($asset['is_native']?$minGas:0);$tokenReady=$balance+0.00000001>=$requiredBalance;if(!$gasReady||!$tokenReady)$ready=false;$out[]=$g+['network'=>$cfg['label'],'balance'=>$balance,'native_balance'=>$native,'native_symbol'=>$cfg['native'],'minimum_gas'=>$minGas,'gas_ready'=>$gasReady,'token_ready'=>$tokenReady];}catch(Throwable $e){$ready=false;$error='Treasury readiness could not be verified for one or more networks.';$out[]=$g+['network'=>'Chain '.$g['chain_id'],'gas_ready'=>false,'token_ready'=>false,'error'=>'Readiness unavailable'];}}
    return ['ready'=>$ready,'error'=>$error,'address'=>$wallet['public_address'],'chains'=>$out];
}

function execute_withdrawal_batch(PDO $pdo,string $reference,int $adminId): array {
    require_once BASE_PATH.'/app/services/direct_payout.php';
    $pdo->beginTransaction();
    try{[$b,$items]=load_withdrawal_batch($pdo,$reference,$adminId,true);assert_batch_fresh($pdo,$b,$items,['authorized']);if(get_setting('passkey_required_for_treasury','0')==='1'&&($b['authorization_method']!=='passkey'||empty($b['passkey_id'])||empty($b['authorization_challenge_id'])))throw new DomainException('A fresh Face ID authorization is required for this exact batch.');if(get_setting('emergency_treasury_freeze','0')==='1'||get_setting('withdrawals_enabled','1')!=='1'||get_setting('direct_payouts_enabled','0')!=='1'||!configured_treasury($pdo,true))throw new DomainException('Payout freeze is active.');$maxDaily=(float)get_setting('payout_max_daily_total','0');if($maxDaily>0){$batchNet=array_sum(array_map(fn($i)=>(float)$i['net_amount'],$items));$paidToday=(float)$pdo->query("SELECT COALESCE(SUM(i.net_amount),0) FROM withdrawal_approval_batch_items i JOIN withdrawal_approval_batches b ON b.id=i.batch_id WHERE DATE(b.consumed_at)=CURDATE() AND i.execution_status IN ('claimed','processing','uncertain','held')")->fetchColumn();if($paidToday+$batchNet>$maxDaily)throw new DomainException('Daily payout limit is now insufficient for this batch.');}
      $ready=treasury_readiness_for_items($pdo,$items);if(!$ready['ready'])throw new DomainException($ready['error']?:'Treasury balance or gas is insufficient.');
      $locked=[];$fail=[];
      foreach($items as $i){$s=$pdo->prepare('SELECT * FROM withdrawals WHERE id=? FOR UPDATE');$s->execute([$i['withdrawal_id']]);$w=$s->fetch(PDO::FETCH_ASSOC);if(!$w){$fail[]='#'.$i['withdrawal_id'].' missing';continue;}[$ok,$code,$cfg]=withdrawal_eligibility($pdo,$w,true);$snapshot=$ok&&withdrawal_decimal($w['amount'])===withdrawal_decimal($i['requested_amount'])&&withdrawal_decimal($w['withdrawal_fee'])===withdrawal_decimal($i['fee_amount'])&&withdrawal_decimal($w['net_amount'])===withdrawal_decimal($i['net_amount'])&&(int)$cfg['chain_id']===(int)$i['chain_id']&&hash_equals(strtolower($w['destination_address']),strtolower($i['destination_address']))&&withdrawal_asset_for($w)===$i['asset_symbol'];if(!$snapshot)$fail[]='#'.$i['withdrawal_id'].' '.($ok?'SNAPSHOT_CHANGED':$code);else$locked[]=[$i,$w,$cfg];}
      if($fail){foreach($fail as $failure)log_activity($adminId,'withdrawal_skipped_validation',"Batch $reference validation $failure");throw new DomainException('Batch validation failed: '.implode(', ',$fail));}
      foreach($locked as [$i,$w,$cfg]){$asset=withdrawal_asset_for($w);$pdo->prepare("INSERT INTO blockchain_payout_attempts(withdrawal_id,state,asset,chain_id,treasury_address,destination_address,amount_decimal,broadcast_started_at) VALUES(?,'broadcasting',?,?,?,?,?,NOW())")->execute([$w['id'],$asset,$cfg['chain_id'],$ready['address'],$w['destination_address'],$w['net_amount']]);$attempt=(int)$pdo->lastInsertId();$u=$pdo->prepare("UPDATE withdrawals SET status='broadcasting',processed_by_admin_id=?,processed_at=NOW() WHERE id=? AND status='pending' AND transaction_hash IS NULL");$u->execute([$adminId,$w['id']]);if($u->rowCount()!==1)throw new DomainException('Atomic payout claim failed.');$pdo->prepare("UPDATE withdrawal_approval_batch_items SET execution_status='claimed',payout_attempt_id=? WHERE id=?")->execute([$attempt,$i['id']]);log_activity($adminId,'withdrawal_claimed_for_broadcast',"Batch $reference hash={$b['batch_hash']} withdrawal #{$w['id']} user={$w['user_id']} network={$w['network']} chain={$cfg['chain_id']} asset=$asset requested={$w['amount']} fee={$w['withdrawal_fee']} net={$w['net_amount']} destination={$w['destination_address']}");}
      $pdo->prepare("UPDATE withdrawal_approval_batches SET status='executing',consumed_at=NOW() WHERE id=? AND status='authorized'")->execute([$b['id']]);$pdo->commit();log_activity($adminId,'withdrawal_final_approval_confirmed','Final approval confirmed batch '.$reference.' hash='.$b['batch_hash']);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

    $results=[];$stoppedChains=[];
    foreach($items as $i){$chain=(int)$i['chain_id'];$s=$pdo->prepare('SELECT payout_attempt_id FROM withdrawal_approval_batch_items WHERE id=?');$s->execute([$i['id']]);$attempt=(int)$s->fetchColumn();if(isset($stoppedChains[$chain])){$pdo->prepare("UPDATE blockchain_payout_attempts SET state='held_after_uncertain',error_code='CHAIN_STOPPED_AFTER_UNCERTAIN' WHERE id=? AND state='broadcasting'")->execute([$attempt]);$pdo->prepare("UPDATE withdrawal_approval_batch_items SET execution_status='held',safe_result_code='CHAIN_STOPPED_AFTER_UNCERTAIN' WHERE id=?")->execute([$i['id']]);$results[]=['withdrawal_id'=>$i['withdrawal_id'],'status'=>'not_sent','code'=>'CHAIN_STOPPED_AFTER_UNCERTAIN'];continue;}try{$result=approve_and_broadcast($pdo,(int)$i['withdrawal_id'],$adminId,$attempt);$pdo->prepare("UPDATE withdrawal_approval_batch_items SET execution_status='processing',safe_result_code='BROADCAST_SUCCEEDED',transaction_hash=? WHERE id=?")->execute([$result['hash'],$i['id']]);$results[]=['withdrawal_id'=>$i['withdrawal_id'],'status'=>'processing','code'=>'BROADCAST_SUCCEEDED','transaction_hash'=>$result['hash'],'chain_id'=>$chain];log_activity($adminId,'withdrawal_broadcast_succeeded',"Batch $reference withdrawal #{$i['withdrawal_id']} tx={$result['hash']}");}catch(Throwable $e){$q=$pdo->prepare('SELECT state,error_code FROM blockchain_payout_attempts WHERE id=?');$q->execute([$attempt]);$attemptState=$q->fetch(PDO::FETCH_ASSOC)?:[];$uncertain=($attemptState['state']??'')==='uncertain';$code=(string)($attemptState['error_code']??($e instanceof BlockchainWorkerException?$e->safeCode:'PAYOUT_EXECUTION_FAILED'));$itemStatus=$uncertain?'uncertain':'not_sent';$pdo->prepare('UPDATE withdrawal_approval_batch_items SET execution_status=?,safe_result_code=? WHERE id=?')->execute([$itemStatus,$code,$i['id']]);$results[]=['withdrawal_id'=>$i['withdrawal_id'],'status'=>$itemStatus,'code'=>$code,'chain_id'=>$chain];if($uncertain){$stoppedChains[$chain]=true;log_activity($adminId,'withdrawal_broadcast_uncertain',"Batch $reference withdrawal #{$i['withdrawal_id']} code=$code");}else log_activity($adminId,'withdrawal_broadcast_failed',"Batch $reference withdrawal #{$i['withdrawal_id']} code=$code");}}
    $success=count(array_filter($results,fn($r)=>$r['status']==='processing'));$status=$success===count($items)?'completed':($success>0?'partial':'failed');$pdo->prepare('UPDATE withdrawal_approval_batches SET status=? WHERE id=?')->execute([$status,$b['id']]);log_activity($adminId,$status==='partial'?'withdrawal_batch_partially_completed':'withdrawal_batch_completed',"Batch $reference result=$status");return $results;
}

function withdrawal_explorer_for_chain(int $chainId,string $hash): ?string {try{$cfg=evm_config_for_chain($chainId);return rtrim($cfg['explorer'],'/').'/tx/'.rawurlencode($hash);}catch(Throwable){return null;}}
