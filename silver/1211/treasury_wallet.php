<?php
require_once __DIR__.'/../../config.php';require_admin();require_once BASE_PATH.'/app/services/production_security_readiness.php';global $pdo;$page_title='Treasury Wallet';$active_nav='treasury';$csrf=csrf_token('treasury_csrf');$msg=$_SESSION['treasury_flash_success']??'';$err=$_SESSION['treasury_flash_error']??'';unset($_SESSION['treasury_flash_success'],$_SESSION['treasury_flash_error']);$cfg=bsc_config();$signerMode=get_setting('treasury_signing_mode','legacy');$kmsState=kms_configuration_readiness();$kmsProvider=$pdo->prepare("SELECT public_address,kms_alias,key_status,last_health_check_at,last_successful_sign_at FROM treasury_signing_providers WHERE provider_type='aws_kms' AND environment=? LIMIT 1");$kmsProvider->execute([APP_ENV]);$kmsProvider=$kmsProvider->fetch(PDO::FETCH_ASSOC);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_validate('treasury_csrf',$_POST['csrf_token']??null)){
  // A form opened before an Apache/session restart cannot be trusted.
  // Discard the entire stale POST and redirect to a freshly generated token.
  unset($_SESSION['treasury_csrf']);
  csrf_token('treasury_csrf');
  $_SESSION['treasury_flash_error']='Your session changed. The form was refreshed; please confirm the action again.';
  header('Location: treasury_wallet.php',true,303);exit;
 }
 try{$action=$_POST['action']??'';
  if(in_array($action,['import','replace'],true)){$private=trim($_POST['private_key']??'');$confirm=$_POST['confirm_address']??'';if($confirm!==$cfg['expected_address'])throw new RuntimeException('Expected address confirmation does not match.');if($action==='replace'&&($_POST['replace_confirmation']??'')!=='REPLACE WALLET')throw new RuntimeException('Type REPLACE WALLET to confirm replacement.');
   $derived=blockchain_cli(['operation'=>'derive','privateKey'=>$private]+['rpcUrl'=>'https://example.invalid','chainId'=>$cfg['chain_id']]);
   if(strtolower($derived['address'])!==strtolower($cfg['expected_address']))throw new RuntimeException('Private key does not derive to the approved treasury address.');$enc=wallet_encrypt($private);$private=str_repeat("\0",strlen($private));unset($private);
   $s=$pdo->prepare('INSERT INTO treasury_wallets(network,public_address,ciphertext,iv,auth_tag,enabled) VALUES(?,?,?,?,?,0) ON DUPLICATE KEY UPDATE public_address=VALUES(public_address),ciphertext=VALUES(ciphertext),iv=VALUES(iv),auth_tag=VALUES(auth_tag),enabled=0');$s->execute([$cfg['network'],$derived['address'],$enc['ciphertext'],$enc['iv'],$enc['tag']]);$pdo->prepare("UPDATE admin_settings SET setting_value='0' WHERE setting_key='direct_payouts_enabled'")->execute();log_activity($_SESSION['admin_id'],$action==='replace'?'treasury_wallet_replace':'treasury_wallet_import','Treasury wallet saved; payouts disabled');$msg='Wallet encrypted and saved. Direct payouts remain disabled.';
  }elseif($action==='toggle'){
   if(($_POST['enabled']??'0')==='1'&&!hash_equals('ENABLE DIRECT PAYOUTS',(string)($_POST['confirm']??'')))throw new RuntimeException('Type ENABLE DIRECT PAYOUTS exactly.');
   $enabled=($_POST['enabled']??'0')==='1'?1:0;
   try{
    $pdo->beginTransaction();
    $walletUpdate=$pdo->prepare('UPDATE treasury_wallets SET enabled=? WHERE network=?');
    $walletUpdate->execute([$enabled,$cfg['network']]);
    $walletExists=$pdo->prepare('SELECT COUNT(*) FROM treasury_wallets WHERE network=?');
    $walletExists->execute([$cfg['network']]);
    if((int)$walletExists->fetchColumn()!==1)throw new RuntimeException('Treasury wallet configuration was not found.');
    $settingUpdate=$pdo->prepare("UPDATE admin_settings SET setting_value=?,updated_at=NOW() WHERE setting_key='direct_payouts_enabled'");
    $settingUpdate->execute([(string)$enabled]);
    if($settingUpdate->rowCount()===0&&get_setting('direct_payouts_enabled',null)!==(string)$enabled)throw new RuntimeException('Direct payout setting could not be persisted.');
    $pdo->commit();
   }catch(Throwable $dbError){
    if($pdo->inTransaction())$pdo->rollBack();
    app_log('Treasury direct-payout state update failed for network '.$cfg['network'].': '.get_class($dbError),'ERROR');
    throw new RuntimeException('Direct payout setting could not be saved.');
   }
   log_activity($_SESSION['admin_id'],'direct_payout_toggle',$enabled?'Enabled direct payouts':'Disabled direct payouts');
   $_SESSION['treasury_flash_success']='Direct payout setting updated.';
   header('Location: treasury_wallet.php',true,303);exit;
  }
 }catch(Throwable $e){$err=$e->getMessage();}$csrf=csrf_token('treasury_csrf');
}
$wallet=configured_treasury($pdo);$asset=$pdo->prepare("SELECT * FROM blockchain_assets WHERE symbol='USDT' AND network=?");$asset->execute([$cfg['network']]);$usdt=$asset->fetch();$pending=(int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','broadcasting','processing')")->fetchColumn();include '_layout.php';
?><div class="card" style="margin-bottom:16px"><div class="card-title">Signing Architecture</div><p>Active signer mode: <strong><?php echo htmlspecialchars($signerMode);?></strong></p><p>Legacy treasury: <strong><?php echo htmlspecialchars($wallet['public_address']??'Unavailable');?></strong></p><p>KMS treasury: <strong><?php echo htmlspecialchars($kmsProvider['public_address']??'Not configured');?></strong></p><p>KMS alias: <strong><?php echo htmlspecialchars($kmsProvider['kms_alias']??'Not configured');?></strong></p><p>KMS connectivity: <strong><?php echo $kmsState['ready']?'Ready':'Disconnected / inactive';?></strong></p><p>Migration status: <strong><?php $ms=$pdo->query("SELECT status FROM treasury_migrations ORDER BY id DESC LIMIT 1")->fetchColumn();echo htmlspecialchars($ms?:'Not started');?></strong></p><p class="muted">Production KMS signing and migration remain blocked until final HTTPS-domain, passkey, CloudTrail, tiny-transfer and explicit cutover gates pass.</p></div><?php
?>
<?php if($msg):?><div class="alert alert-success"><?php echo htmlspecialchars($msg);?></div><?php endif;?><?php if($err):?><div class="alert alert-danger"><?php echo htmlspecialchars($err);?></div><?php endif;?>
<div class="grid-3">
 <?php foreach([["bsc","BNB Smart Chain",$cfg['chain_id'],'BNB'],["ethereum","Ethereum",1,'ETH'],["polygon","Polygon",137,'POL']] as [$key,$label,$chainId,$native]):?>
 <div class="card"><div class="card-title"><?php echo htmlspecialchars($label);?> <span class="badge b-gray">Chain <?php echo $chainId;?></span></div><p class="muted">Same EVM treasury address</p><h2 id="<?php echo $key;?>Native">— <?php echo $native;?></h2><p id="<?php echo $key;?>Gas" class="muted">Refresh to check gas readiness</p><h3 id="<?php echo $key;?>Usdt">— USDT</h3><p id="<?php echo $key;?>Rpc" class="muted">RPC not checked</p></div>
 <?php endforeach;?>
</div>
<div class="card" style="margin-top:16px"><div class="card-title">Configuration diagnostics</div><p>Master key configured: <strong><?php try{wallet_master_key();echo 'Yes';}catch(Throwable $e){echo 'No';}?></strong></p><p>Network: <strong><?php echo htmlspecialchars($cfg['network']);?></strong></p><p>RPC configured: <strong><?php echo $cfg['rpc_url']!==''?'Yes':'No';?></strong></p><p>Node binary configured: <strong><?php echo vertex_env('NODE_BINARY','')!==''?'Yes':'No';?></strong></p></div>
<div class="card" style="margin-top:16px"><div class="card-head"><div class="card-title">Treasury status</div><button class="btn btn-blue" onclick="refreshStatus()">Refresh balances</button></div>
 <?php if($wallet):?><div class="form-group"><label class="form-label">Public wallet address</label><div class="flex gap-8"><code id="walletAddress"><?php echo htmlspecialchars($wallet['public_address']);?></code><button class="btn btn-sm" onclick="copyAddress()">Copy</button></div></div>
 <p>Wallet configured: <strong>Yes</strong> · Direct payouts: <strong><?php echo $wallet['enabled']?'Enabled':'Disabled';?></strong> · Pending: <strong><?php echo $pending;?></strong></p>
 <form method="post" style="margin-top:16px"><input type="hidden" name="csrf_token" value="<?php echo $csrf;?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="enabled" value="<?php echo $wallet['enabled']?'0':'1';?>"><?php if(!$wallet['enabled']):?><label class="form-label">Type ENABLE DIRECT PAYOUTS</label><input name="confirm" class="form-control" autocomplete="off"><?php endif;?><button class="btn <?php echo $wallet['enabled']?'btn-red':'btn-green';?>" type="submit"><?php echo $wallet['enabled']?'Disable':'Enable';?> direct payouts</button></form>
 <details style="margin-top:20px"><summary>Replace wallet</summary><form method="post" autocomplete="off" style="margin-top:12px"><input type="hidden" name="csrf_token" value="<?php echo $csrf;?>"><input type="hidden" name="action" value="replace"><label class="form-label">New EVM private key</label><input type="password" name="private_key" class="form-control" required autocomplete="new-password"><label class="form-label">Confirm approved public address</label><input name="confirm_address" class="form-control" required autocomplete="off"><label class="form-label">Type REPLACE WALLET</label><input name="replace_confirmation" class="form-control" required autocomplete="off"><button class="btn btn-red" type="submit">Replace encrypted wallet</button></form></details>
 <?php else:?><p class="muted">No wallet has been imported for this environment.</p><form method="post" autocomplete="off"><input type="hidden" name="csrf_token" value="<?php echo $csrf;?>"><input type="hidden" name="action" value="import"><div class="form-group"><label class="form-label">EVM private key</label><input type="password" name="private_key" class="form-control" required autocomplete="new-password"></div><div class="form-group"><label class="form-label">Confirm approved public address</label><input name="confirm_address" class="form-control" required autocomplete="off"></div><button class="btn btn-blue" type="submit">Encrypt and import wallet</button></form><?php endif;?>
 <p id="rpcStatus" class="muted" style="margin-top:14px">RPC not checked</p>
</div>
<script>
async function refreshStatus(){try{const r=await fetch('../../api/admin/blockchain_wallet_status.php',{credentials:'same-origin'}),d=await r.json();if(!d.success){showToast(d.message||'Balance refresh failed.','red');return}d.data.chains.forEach(c=>{const key=c.chain_id===1?'ethereum':c.chain_id===137?'polygon':'bsc';document.getElementById(key+'Native').textContent=(c.native_status==='available'?c.native_balance:'Unavailable')+' '+c.native_symbol;document.getElementById(key+'Usdt').textContent=(c.usdt_status==='available'?c.usdt_balance:c.usdt_status==='not_configured'?'Not configured':'Unavailable')+' USDT';document.getElementById(key+'Gas').textContent=c.native_status!=='available'?'Gas status unavailable':c.gas_ready?'Gas status: Ready':'Warning: Low '+c.native_symbol+' gas balance';document.getElementById(key+'Rpc').textContent=c.error||('RPC connected · Block '+c.block_number);});document.getElementById('rpcStatus').textContent='Independent chain refresh completed · '+d.data.refreshed_at;showToast('Balances refreshed');}catch(e){showToast('Balance response could not be read.','red');}}
async function copyAddress(){await navigator.clipboard.writeText(document.getElementById('walletAddress').textContent);showToast('Copied');}
</script>
<?php include '_layout_end.php';?>
