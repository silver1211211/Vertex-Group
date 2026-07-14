<?php
require_once __DIR__ . '/../../config.php';
require_admin();
global $pdo;
$page_title = 'Settings'; $active_nav = 'settings';
$msg=''; $error='';
$securityCsrf=csrf_token('admin_security_csrf');
$currentAdminIp=admin_client_ip();

// PHASE A5: settings keys that hold secrets. These get special handling
// on both save (never overwritten by a blank/placeholder submission) and
// display (masked, never shown in full — including in the "Stored
// Settings" debug viewer further down this page).
$SECRET_KEYS = ['oxapay_api_key', 'oxapay_payout_api_key'];
$SECRET_MASK_SENTINEL = '__unchanged__';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_validate('admin_security_csrf',$_POST['csrf_token']??null)){
    $error='Invalid security token. Refresh and try again.';
  } else {
    $action=$_POST['action']??'';
    if($action==='add_current_ip'){
      $stmt=$pdo->prepare("INSERT INTO admin_allowed_ips(ip_address,added_by_admin_id,added_at,status) VALUES(?,?,NOW(),'active') ON DUPLICATE KEY UPDATE status='active',added_by_admin_id=VALUES(added_by_admin_id),added_at=NOW()");
      $stmt->execute([$currentAdminIp,(int)$_SESSION['admin_id']]);
      log_activity($_SESSION['admin_id'],'admin_ip_added','Approved current admin IP '.$currentAdminIp);
      $msg='Current IP approved.';
    } elseif($action==='remove_ip'){
      $id=(int)($_POST['ip_id']??0);
      $stmt=$pdo->prepare('SELECT ip_address FROM admin_allowed_ips WHERE id=?');$stmt->execute([$id]);$removedIp=$stmt->fetchColumn();
      if($removedIp){
        if(admin_ip_restriction_enabled() && hash_equals((string)$removedIp,$currentAdminIp)){
          $active=(int)$pdo->query("SELECT COUNT(*) FROM admin_allowed_ips WHERE status='active'")->fetchColumn();
          if($active<=1){$error='Disable IP restriction or approve another current IP before removing the last accessible address.';}
        }
        if(!$error){$pdo->prepare('DELETE FROM admin_allowed_ips WHERE id=?')->execute([$id]);log_activity($_SESSION['admin_id'],'admin_ip_removed','Removed approved admin IP '.$removedIp);$msg='Approved IP removed.';}
      }
    } elseif($action==='toggle_ip_restriction'){
      $enabled=($_POST['enabled']??'0')==='1';
      $active=(int)$pdo->query("SELECT COUNT(*) FROM admin_allowed_ips WHERE status='active'")->fetchColumn();
      if($enabled&&$active===0){$error='You must approve at least one IP before enabling IP restriction.';}
      elseif($enabled&&!admin_ip_is_approved($currentAdminIp)){$error='Approve your current IP before enabling IP restriction.';}
      else{update_setting('admin_ip_restriction_enabled',$enabled?'1':'0');session_regenerate_id(true);admin_secure_session_cookie();log_activity($_SESSION['admin_id'],$enabled?'admin_ip_restriction_enabled':'admin_ip_restriction_disabled',$enabled?'Enabled admin IP restriction':'Disabled admin IP restriction');$msg='Admin IP restriction updated.';}
    } elseif($action==='change_admin_password'){
      $current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
      $stmt=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND is_admin=1');$stmt->execute([(int)$_SESSION['admin_id']]);$hash=$stmt->fetchColumn();
      if(!$hash||!verify_password($current,$hash)){$error='Current password is incorrect.';}
      elseif(strlen($new)<PASSWORD_MIN_LENGTH){$error='New admin password must contain at least '.PASSWORD_MIN_LENGTH.' characters.';}
      elseif(!preg_match('/[A-Z]/',$new)||!preg_match('/[a-z]/',$new)||!preg_match('/[0-9]/',$new)||!preg_match('/[^A-Za-z0-9]/',$new)){$error='Use uppercase, lowercase, a number, and a symbol in the new password.';}
      elseif(!hash_equals($new,$confirm)){$error='New password confirmation does not match.';}
      else{$pdo->prepare('UPDATE users SET password_hash=? WHERE id=? AND is_admin=1')->execute([hash_password($new),(int)$_SESSION['admin_id']]);session_regenerate_id(true);$_SESSION['admin_started_at']=time();$_SESSION['admin_last_activity']=time();admin_secure_session_cookie();log_activity($_SESSION['admin_id'],'admin_password_changed','Admin password changed');$msg='Admin password changed securely.';}
    }
  }
  $securityCsrf=csrf_token('admin_security_csrf');
}

if(!$error&&$_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='save_settings'){
  foreach($_POST as $k=>$v){
    if($k==='action'||$k==='csrf'||$k==='csrf_token') continue;

    // Secret fields: an empty submission or the mask sentinel means
    // "leave the stored secret alone" — never overwrite a real key
    // with a blank value just because the admin re-saved the form
    // without retyping it.
    if(in_array($k,$SECRET_KEYS,true) && ($v==='' || $v===$SECRET_MASK_SENTINEL)) continue;

    $exists=$pdo->prepare("SELECT COUNT(*) FROM admin_settings WHERE setting_key=?");
    $exists->execute([$k]);
    if($exists->fetchColumn()) $pdo->prepare("UPDATE admin_settings SET setting_value=?,updated_at=NOW() WHERE setting_key=?")->execute([$v,$k]);
    else $pdo->prepare("INSERT INTO admin_settings (setting_key,setting_value,created_at,updated_at) VALUES (?,?,NOW(),NOW())")->execute([$k,$v]);
  }
  log_activity($_SESSION['admin_id'],'settings_update','Updated platform settings');
  $msg="Settings saved successfully";
}
$rows=$pdo->query("SELECT * FROM admin_settings ORDER BY setting_key")->fetchAll(PDO::FETCH_ASSOC);
$settings=[]; foreach($rows as $r) $settings[$r['setting_key']]=$r['setting_value'];
$get=fn($k,$d='')=>$settings[$k]??$d;
// For a secret field: show the mask sentinel if a real value is already
// stored (so re-saving the form without touching it is a no-op), or an
// empty string if nothing has been set yet (so the admin can tell it
// still needs configuring).
$get_secret=fn($k)=>!empty($settings[$k]??'') ? $SECRET_MASK_SENTINEL : '';
$approvedIps=$pdo->query("SELECT * FROM admin_allowed_ips ORDER BY added_at DESC")->fetchAll(PDO::FETCH_ASSOC);
include '_layout.php';
?>

<style>
.settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.save-bar{margin-top:16px;display:flex;justify-content:flex-end;}
@media(max-width:640px){
  .settings-grid{grid-template-columns:1fr;}
  .save-bar{justify-content:stretch;}
  .save-bar .btn{width:100%;justify-content:center;}
}
.toggle-row{
  display:flex;align-items:center;justify-content:space-between;
  padding:14px 0;border-bottom:1px solid var(--border);gap:14px;
}
.toggle-row:last-child{border-bottom:none;}
.toggle-label{font-size:14px;font-weight:600;color:var(--tp);}
.toggle-desc{font-size:12px;color:var(--tl);margin-top:2px;}
.db-row{
  display:flex;justify-content:space-between;align-items:center;
  padding:9px 0;border-bottom:1px solid var(--border);font-size:12px;gap:10px;
}
.db-row:last-child{border-bottom:none;}
.db-key{font-family:'Barlow',monospace;color:var(--tl);font-size:11px;word-break:break-all;}
.db-val{color:var(--ts);text-align:right;word-break:break-all;max-width:55%;font-weight:600;}
</style>

<?php if($msg):?>
<div class="alert alert-green"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($msg);?></div>
<?php endif;?>
<?php if($error):?>
<div class="alert alert-red"><i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error);?></div>
<?php endif;?>

<div class="card" style="margin-bottom:16px;">
  <div class="card-head"><div class="card-title"><i class="fa-solid fa-shield-halved"></i> Security</div></div>
  <div class="settings-grid">
    <div>
      <div class="form-group"><label class="form-label">Hidden Admin Route</label><input class="form-control" value="/<?php echo htmlspecialchars(ADMIN_ROUTE); ?>/" readonly></div>
      <div class="form-group"><label class="form-label">Current Public IP</label><input class="form-control" value="<?php echo htmlspecialchars($currentAdminIp); ?>" readonly></div>
      <form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($securityCsrf); ?>"><input type="hidden" name="action" value="add_current_ip"><button class="btn btn-blue" type="submit"><i class="fa-solid fa-plus"></i> Add Current IP</button></form>
    </div>
    <div>
      <div class="toggle-row">
        <div><div class="toggle-label">Allow only approved IPs</div><div class="toggle-desc">Unapproved addresses receive HTTP 404 before any admin content.</div></div>
        <form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($securityCsrf); ?>"><input type="hidden" name="action" value="toggle_ip_restriction"><input type="hidden" name="enabled" value="<?php echo admin_ip_restriction_enabled()?'0':'1'; ?>"><button class="btn <?php echo admin_ip_restriction_enabled()?'btn-red':'btn-green'; ?>" type="submit"><?php echo admin_ip_restriction_enabled()?'Turn Off':'Turn On'; ?></button></form>
      </div>
      <div class="form-hint"><i class="fa-solid fa-circle-info"></i> Approve this connected IP before enabling restriction.</div>
    </div>
  </div>
  <div style="border-top:1px solid var(--border);margin-top:20px;padding-top:20px;">
    <div class="card-title" style="margin-bottom:12px;"><i class="fa-solid fa-key"></i> Change Admin Password</div>
    <form method="post" autocomplete="off"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($securityCsrf); ?>"><input type="hidden" name="action" value="change_admin_password"><div class="settings-grid"><div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div><div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password"></div><div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password"></div></div><button class="btn btn-blue" type="submit">Update Password</button></form>
  </div>
  <div style="overflow-x:auto;margin-top:20px;">
    <table class="table"><thead><tr><th>IP Address</th><th>Date Added</th><th>Last Used</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach($approvedIps as $ip): ?><tr><td><strong><?php echo htmlspecialchars($ip['ip_address']); ?></strong></td><td><?php echo htmlspecialchars($ip['added_at']); ?></td><td><?php echo htmlspecialchars($ip['last_used_at']??'Never'); ?></td><td><span class="badge b-green"><?php echo htmlspecialchars($ip['status']); ?></span></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($securityCsrf); ?>"><input type="hidden" name="action" value="remove_ip"><input type="hidden" name="ip_id" value="<?php echo (int)$ip['id']; ?>"><button class="btn btn-red btn-sm" type="submit">Remove</button></form></td></tr><?php endforeach; ?>
    <?php if(!$approvedIps): ?><tr><td colspan="5" class="muted" style="text-align:center;">No approved IPs yet.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</div>

<form method="POST" id="platformSettingsForm">
  <input type="hidden" name="action" value="save_settings">
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($securityCsrf); ?>">
  <div class="settings-tabs" role="tablist" aria-label="Settings sections">
    <?php foreach(['General','Platform','Deposits','Withdrawals','Treasury','VIP','Referrals','Security','Communication'] as $i=>$tab): ?>
    <button type="button" class="settings-tab<?php echo $i===0?' active':'';?>" role="tab" aria-selected="<?php echo $i===0?'true':'false';?>" data-settings-tab="<?php echo strtolower($tab);?>"><?php echo $tab;?></button>
    <?php endforeach;?>
  </div>
  <div class="settings-grid settings-tab-panels">

    <!-- Platform -->
    <div class="card" data-settings-panel="general">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-building"></i> Platform</div></div>
      <div class="form-group">
        <label class="form-label">Platform Name</label>
        <input type="text" name="platform_name" value="<?php echo htmlspecialchars($get('platform_name', PLATFORM_NAME));?>" class="form-control">
        <div class="form-hint"><i class="fa-solid fa-circle-info"></i> Public platform name used by Vertex Group presentation.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Minimum Deposit (USDT)</label>
        <input type="number" name="min_deposit_amount" value="<?php echo htmlspecialchars($get('min_deposit_amount','10'));?>" step="0.01" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Minimum Withdrawal (USDT)</label>
        <input type="number" name="min_withdrawal_amount" value="<?php echo htmlspecialchars($get('min_withdrawal_amount','0.01'));?>" min="0.01" step="0.01" class="form-control">
        <div class="form-hint"><i class="fa-solid fa-circle-info"></i> A hard floor of $9 is always enforced server-side regardless of this value.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Withdrawal Fee (%)</label>
        <input type="number" name="withdrawal_fee_percentage" value="<?php echo htmlspecialchars($get('withdrawal_fee_percentage','2'));?>" step="0.1" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">OxaPay Merchant Fee (%)</label>
        <input type="number" name="oxapay_fee_percentage" value="<?php echo htmlspecialchars($get('oxapay_fee_percentage','2'));?>" min="0" max="99" step="0.01" class="form-control">
        <div class="form-hint"><i class="fa-solid fa-circle-info"></i> Used to reconstruct the original deposit before minimum-deposit validation.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Daily Withdrawal Limit (requests/day)</label>
        <input type="number" name="daily_withdrawal_limit" value="<?php echo htmlspecialchars($get('daily_withdrawal_limit','1'));?>" step="1" min="1" class="form-control">
      </div>
    </div>

    <!-- Toggles -->
    <div class="card" data-settings-panel="platform">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-toggle-on"></i> Feature Toggles</div></div>
      <?php
      $toggles=[
        ['registration_enabled','User Registration','Enable new user signups'],
        ['deposits_enabled','Deposit Addresses','Allow issuing new deposit addresses'],
        ['withdrawals_enabled','Withdrawals','Allow withdrawal submissions'],
        ['oxapay_enabled','OxaPay Deposits','Master switch for cryptocurrency deposits'],
      ];
      foreach($toggles as [$key,$label,$desc]):
        $on=$get($key,'1')==='1';
      ?>
      <div class="toggle-row">
        <div>
          <div class="toggle-label"><?php echo $label;?></div>
          <div class="toggle-desc"><?php echo $desc;?></div>
        </div>
        <label class="toggle">
          <input type="checkbox" name="<?php echo $key;?>" value="1" <?php echo $on?'checked':'';?>>
          <span class="toggle-track"></span>
        </label>
      </div>
      <?php endforeach;?>
      <div class="form-hint" style="margin-top:6px;"><i class="fa-solid fa-triangle-exclamation"></i> "Maintenance Mode" and "Crawl Mode" toggles were removed from this form in Phase A — neither had a runtime check reading them, and adding a site-wide maintenance gate is out of scope for this stabilization pass. Crawl mode has been retired (see Crawl Control page).</div>
    </div>

    <!-- Withdrawal approval -->
    <div class="card" data-settings-panel="withdrawals security">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-shield-halved"></i> Withdrawal Approval Security</div></div>
      <div class="form-group"><label class="form-label">Maximum Withdrawals Per Batch</label><input type="number" min="1" max="100" name="withdrawal_approval_batch_max" value="<?php echo htmlspecialchars($get('withdrawal_approval_batch_max','20'));?>" class="form-control"></div>
      <div class="form-group"><label class="form-label">Batch Expiration (seconds)</label><input type="number" min="60" max="900" name="withdrawal_approval_expiry_seconds" value="<?php echo htmlspecialchars($get('withdrawal_approval_expiry_seconds','300'));?>" class="form-control"></div>
      <div class="form-group"><label class="form-label">Maximum Single Payout</label><input type="number" min="0" step="0.01" name="payout_max_single" value="<?php echo htmlspecialchars($get('payout_max_single','0'));?>" class="form-control"><div class="form-hint">0 disables this limit.</div></div>
      <div class="form-group"><label class="form-label">Maximum Batch Net Total</label><input type="number" min="0" step="0.01" name="payout_max_batch_total" value="<?php echo htmlspecialchars($get('payout_max_batch_total','0'));?>" class="form-control"><div class="form-hint">0 disables this limit.</div></div>
      <div class="form-group"><label class="form-label">Maximum Daily Payout Total</label><input type="number" min="0" step="0.01" name="payout_max_daily_total" value="<?php echo htmlspecialchars($get('payout_max_daily_total','0'));?>" class="form-control"><div class="form-hint">Reserved hook; 0 disables it.</div></div>
      <div class="form-group"><label class="form-label">Large-Batch Reauthorization Threshold</label><input type="number" min="0" step="0.01" name="payout_large_batch_reauth_threshold" value="<?php echo htmlspecialchars($get('payout_large_batch_reauth_threshold','0'));?>" class="form-control"><div class="form-hint">Reserved for real passkey authorization after HTTPS launch. 0 disables it.</div></div>
    </div>

    <!-- OxaPay -->
    <div class="card" data-settings-panel="deposits treasury">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-key"></i> OxaPay API Keys</div></div>
      <div class="form-group">
        <label class="form-label">OxaPay Deposit API Key <?php echo !empty($settings['oxapay_api_key']??'') ? '<span class="badge b-green" style="font-size:9px;">Configured</span>' : '<span class="badge b-red" style="font-size:9px;">Not set</span>'; ?></label>
        <input type="password" name="oxapay_api_key" value="<?php echo htmlspecialchars($get_secret('oxapay_api_key'));?>" class="form-control" placeholder="Enter to set or replace…" autocomplete="off">
        <div class="form-hint"><i class="fa-solid fa-shield-halved"></i> Never displayed once saved. Leave blank to keep the current key.</div>
      </div>
      <div class="form-group">
        <label class="form-label">OxaPay Payout API Key <?php echo !empty($settings['oxapay_payout_api_key']??'') ? '<span class="badge b-green" style="font-size:9px;">Configured</span>' : '<span class="badge b-red" style="font-size:9px;">Not set</span>'; ?></label>
        <input type="password" name="oxapay_payout_api_key" value="<?php echo htmlspecialchars($get_secret('oxapay_payout_api_key'));?>" class="form-control" placeholder="Enter to set or replace…" autocomplete="off">
        <div class="form-hint"><i class="fa-solid fa-triangle-exclamation"></i> Required for withdrawals to process at all — until this is set, every withdrawal request fails immediately.</div>
      </div>
    </div>

    <!-- Support -->
    <div class="card" data-settings-panel="communication">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-headset"></i> Support</div></div>
      <div class="form-group">
        <label class="form-label">Support Email</label>
        <input type="email" name="support_email" value="<?php echo htmlspecialchars($get('support_email','support@vertexgroup.local'));?>" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Telegram Support URL</label>
        <input type="text" name="telegram_url" value="<?php echo htmlspecialchars($get('telegram_url',''));?>" class="form-control" placeholder="https://t.me/…">
      </div>
      <div class="form-group">
        <label class="form-label">Deposit Wallet Address</label>
        <input type="text" name="deposit_address" value="<?php echo htmlspecialchars($get('deposit_address',''));?>" class="form-control" placeholder="TRC20 address…">
      </div>
      <div class="form-hint"><i class="fa-solid fa-circle-info"></i> These three are stored but not yet read by any user-facing page (support-widget.php and the deposit flow currently use their own hardcoded values). Wiring them up is a display/branding change, deferred out of Phase A scope.</div>
    </div>

    <!-- Stored Settings Viewer -->
    <div class="card" data-settings-panel="treasury">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-database"></i> Stored Settings</div></div>
      <div style="max-height:280px;overflow-y:auto;">
        <?php foreach($rows as $r):
          $is_secret = in_array($r['setting_key'], $SECRET_KEYS, true);
          $display_val = $is_secret
            ? (empty($r['setting_value']) ? '(not set)' : '••••••••  (saved)')
            : substr($r['setting_value'],0,30);
        ?>
        <div class="db-row">
          <span class="db-key"><?php echo htmlspecialchars($r['setting_key']);?></span>
          <span class="db-val"><?php echo htmlspecialchars($display_val);?></span>
        </div>
        <?php endforeach; if(empty($rows))echo '<p class="muted" style="padding:14px;font-size:13px;text-align:center;">No settings stored yet</p>';?>
      </div>
    </div>

  </div>
  <div class="settings-empty card" id="settingsEmpty" hidden><i class="fa-solid fa-sliders"></i><strong>No configurable values in this section</strong><span>This area is intentionally read-only until a supported setting is available.</span></div>

  <div class="save-bar">
    <button type="submit" class="btn btn-green" style="padding:12px 28px;font-size:14px;">
      <i class="fa-solid fa-floppy-disk"></i> Save All Settings
    </button>
  </div>
</form>

<script>
document.getElementById('platformSettingsForm').addEventListener('submit',function(){
  document.querySelectorAll('input[type=checkbox]').forEach(cb=>{
    if(!cb.checked){
      const h=document.createElement('input');h.type='hidden';h.name=cb.name;h.value='0';cb.parentNode.insertBefore(h,cb);
    }
  });
});
document.querySelectorAll('[data-settings-tab]').forEach(function(tab){tab.addEventListener('click',function(){
  var key=tab.dataset.settingsTab,shown=0;
  document.querySelectorAll('[data-settings-tab]').forEach(function(item){var on=item===tab;item.classList.toggle('active',on);item.setAttribute('aria-selected',on?'true':'false');});
  document.querySelectorAll('[data-settings-panel]').forEach(function(panel){var on=panel.dataset.settingsPanel.split(' ').includes(key);panel.hidden=!on;if(on)shown++;});
  document.getElementById('settingsEmpty').hidden=shown>0;
});});
document.querySelector('[data-settings-tab="general"]').click();
</script>
<?php include '_layout_end.php'; ?>
