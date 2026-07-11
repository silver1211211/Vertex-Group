<?php
require_once __DIR__ . '/../config.php';
require_admin();
global $pdo;
$page_title = 'Settings'; $active_nav = 'settings';
$msg='';

// PHASE A5: settings keys that hold secrets. These get special handling
// on both save (never overwritten by a blank/placeholder submission) and
// display (masked, never shown in full — including in the "Stored
// Settings" debug viewer further down this page).
$SECRET_KEYS = ['oxapay_api_key', 'oxapay_payout_api_key'];
$SECRET_MASK_SENTINEL = '__unchanged__';

if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='save_settings'){
  foreach($_POST as $k=>$v){
    if($k==='action'||$k==='csrf') continue;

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

<form method="POST">
  <input type="hidden" name="action" value="save_settings">
  <div class="settings-grid">

    <!-- Platform -->
    <div class="card">
      <div class="card-head"><div class="card-title"><i class="fa-solid fa-building"></i> Platform</div></div>
      <div class="form-group">
        <label class="form-label">Platform Name</label>
        <input type="text" name="platform_name" value="<?php echo htmlspecialchars($get('platform_name', PLATFORM_NAME));?>" class="form-control">
        <div class="form-hint"><i class="fa-solid fa-circle-info"></i> Public platform name used by Vertex Group presentation.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Minimum Deposit (USDT)</label>
        <input type="number" name="min_deposit_amount" value="<?php echo htmlspecialchars($get('min_deposit_amount','2'));?>" step="0.01" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Minimum Withdrawal (USDT)</label>
        <input type="number" name="min_withdrawal_amount" value="<?php echo htmlspecialchars($get('min_withdrawal_amount','0.01'));?>" min="0.01" step="0.01" class="form-control">
        <div class="form-hint"><i class="fa-solid fa-circle-info"></i> A hard floor of $9 is always enforced server-side regardless of this value.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Withdrawal Fee (%)</label>
        <input type="number" name="withdrawal_fee_percentage" value="<?php echo htmlspecialchars($get('withdrawal_fee_percentage','16'));?>" step="0.1" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Daily Withdrawal Limit (requests/day)</label>
        <input type="number" name="daily_withdrawal_limit" value="<?php echo htmlspecialchars($get('daily_withdrawal_limit','1'));?>" step="1" min="1" class="form-control">
      </div>
    </div>

    <!-- Toggles -->
    <div class="card">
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

    <!-- OxaPay -->
    <div class="card">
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
    <div class="card">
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
    <div class="card">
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

  <div class="save-bar">
    <button type="submit" class="btn btn-green" style="padding:12px 28px;font-size:14px;">
      <i class="fa-solid fa-floppy-disk"></i> Save All Settings
    </button>
  </div>
</form>

<script>
document.querySelector('form').addEventListener('submit',function(){
  document.querySelectorAll('input[type=checkbox]').forEach(cb=>{
    if(!cb.checked){
      const h=document.createElement('input');h.type='hidden';h.name=cb.name;h.value='0';cb.parentNode.insertBefore(h,cb);
    }
  });
});
</script>
<?php include '_layout_end.php'; ?>
