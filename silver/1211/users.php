<?php
require_once __DIR__ . '/../../config.php';
require_admin();
global $pdo;
$page_title = 'Users'; $active_nav = 'users';

$msg = $err = '';$adjustCsrf=csrf_token('admin_adjustment_csrf');$accountSecurityCsrf=csrf_token('admin_user_security_csrf');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)$_POST['user_id'];
    $act = $_POST['action'] ?? '';

    if ($act === 'toggle_status') {
        $cur = $pdo->query("SELECT account_status FROM users WHERE id=$uid")->fetchColumn();
        $new = $cur === 'active' ? 'suspended' : 'active';
        $pdo->prepare("UPDATE users SET account_status=? WHERE id=?")->execute([$new, $uid]);
        log_activity($_SESSION['admin_id'], 'admin_action', "Set user $uid account_status=$new");
        $msg = "User status updated to $new";

    } elseif ($act === 'adjust_balance') {
        $type=$_POST['adj_type']??'';$bucket=$_POST['bucket']??'';$reason=trim($_POST['reason']??'');$password=(string)($_POST['admin_password']??'');
        try{$amount=money_normalize((string)($_POST['amount']??'0'));$a=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND is_admin=1');$a->execute([$_SESSION['admin_id']]);$hash=$a->fetchColumn();if(!csrf_validate('admin_adjustment_csrf',$_POST['csrf_token']??null))throw new DomainException('Security token expired.');if(!$hash||!verify_password($password,$hash))throw new DomainException('Admin password is incorrect.');if(strlen($reason)<10)throw new DomainException('A written reason of at least 10 characters is required.');if(!in_array($bucket,['available','deposit'],true)||!in_array($type,['add','subtract'],true)||money_cmp($amount,'0')<=0)throw new DomainException('Invalid adjustment.');
          $pdo->beginTransaction();$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$uid]);$entry=ledger_post($pdo,['idempotency_key'=>'admin_adjustment:'.bin2hex(random_bytes(16)),'user_id'=>$uid,'account_bucket'=>$bucket,'entry_type'=>'administrative_adjustment','direction'=>$type==='add'?'credit':'debit','amount'=>$amount,'related_type'=>'user','related_id'=>$uid,'description'=>$reason,'metadata'=>['reason'=>$reason],'created_by_type'=>'admin','created_by_id'=>(int)$_SESSION['admin_id']]);$legacy=$bucket==='available'?'balance':'total_deposited';$operator=$type==='add'?'+':'-';$pdo->prepare("UPDATE users SET `$legacy`=`$legacy` $operator ? WHERE id=?")->execute([$amount,$uid]);$pdo->commit();log_activity($_SESSION['admin_id'],'admin_balance_adjustment',"Ledger adjustment {$entry['entry_reference']} for user $uid bucket=$bucket direction=$type");$msg='Adjustment posted. Before '.$entry['balance_before'].'; after '.$entry['balance_after'].'.';session_regenerate_id(true);
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$err=$e instanceof DomainException?$e->getMessage():'Adjustment could not be posted.';}
        $adjustCsrf=csrf_token('admin_adjustment_csrf');

    } elseif (in_array($act,['allow_registration_ip','remove_registration_restriction','reset_withdrawal_family','reset_user_password'],true)) {
        try{if(!csrf_validate('admin_user_security_csrf',$_POST['csrf_token']??null))throw new DomainException('Security token expired.');$reason=trim($_POST['reason']??'');$adminPassword=(string)($_POST['admin_password']??'');$a=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND is_admin=1');$a->execute([$_SESSION['admin_id']]);if(!verify_password($adminPassword,(string)$a->fetchColumn()))throw new DomainException('Admin password is incorrect.');if(strlen($reason)<10)throw new DomainException('A written reason of at least 10 characters is required.');
          if(in_array($act,['allow_registration_ip','remove_registration_restriction'],true)){$s=$pdo->prepare('SELECT registration_ip FROM users WHERE id=? AND is_admin=0');$s->execute([$uid]);$ip=$s->fetchColumn();if(!$ip)throw new DomainException('This user has no recorded registration IP.');$c=$pdo->prepare('SELECT id FROM registration_ip_claims WHERE ip_hash=?');$c->execute([hash('sha256',$ip)]);$claim=(int)$c->fetchColumn();if(!$claim)throw new DomainException('Registration-IP claim is unavailable.');if($act==='allow_registration_ip'){$pdo->prepare('UPDATE registration_ip_claims SET extra_registrations_allowed=extra_registrations_allowed+1,updated_at=NOW() WHERE id=?')->execute([$claim]);$action='allow_one';}else{$pdo->prepare("UPDATE registration_ip_claims SET status='unrestricted',updated_at=NOW() WHERE id=?")->execute([$claim]);$action='remove_restriction';}$pdo->prepare('INSERT INTO registration_ip_overrides(ip_claim_id,admin_id,action,reason,ip_address,created_at) VALUES(?,?,?,?,?,NOW())')->execute([$claim,$_SESSION['admin_id'],$action,$reason,admin_client_ip()]);log_security_event((int)$_SESSION['admin_id'],'admin','registration_ip_override','success',['user_id'=>$uid,'action'=>$action,'reason'=>$reason]);account_security_alert($pdo,$uid,'registration_ip_override','info',['admin_id'=>(int)$_SESSION['admin_id'],'action'=>$action]);$msg='Registration-IP override recorded.';
          }elseif($act==='reset_withdrawal_family'){$family=strtoupper(trim($_POST['address_family']??''));$pdo->beginTransaction();try{$s=$pdo->prepare('SELECT display_address FROM withdrawal_address_ownership WHERE user_id=? AND address_family=? FOR UPDATE');$s->execute([$uid,$family]);$old=$s->fetchColumn();if(!$old)throw new DomainException('No locked address exists for that family.');$pdo->prepare('INSERT INTO withdrawal_address_reset_audit(user_id,address_family,old_address,new_address,admin_id,reason,admin_ip,created_at) VALUES(?,?,?,NULL,?,?,?,NOW())')->execute([$uid,$family,$old,$_SESSION['admin_id'],$reason,admin_client_ip()]);$pdo->prepare('DELETE FROM withdrawal_address_ownership WHERE user_id=? AND address_family=?')->execute([$uid,$family]);$networks=$family==='EVM'?['BEP20','BSC','BNB','ERC20','ETH','ETHEREUM','POLYGON','POL']:($family==='TRON'?['TRC20','TRX','TRON']:[$family]);$marks=implode(',',array_fill(0,count($networks),'?'));$pdo->prepare("UPDATE user_withdrawal_addresses SET reset_at=NOW() WHERE user_id=? AND UPPER(network) IN ($marks) AND reset_at IS NULL")->execute(array_merge([$uid],$networks));log_security_event((int)$_SESSION['admin_id'],'admin','withdrawal_address_reset','success',['user_id'=>$uid,'family'=>$family,'reason'=>$reason]);account_security_alert($pdo,$uid,'withdrawal_address_reset','warning',['admin_id'=>(int)$_SESSION['admin_id'],'family'=>$family]);$pdo->commit();$msg="$family withdrawal address reset. Other families were not changed.";}catch(Throwable $resetError){if($pdo->inTransaction())$pdo->rollBack();throw $resetError;}
          }else{$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');if($e=password_policy_error($new))throw new DomainException($e);if(!hash_equals($new,$confirm))throw new DomainException('Password confirmation does not match.');$pdo->prepare('UPDATE users SET password_hash=?,password_reset_at=NOW(),session_version=session_version+1,auth_token=NULL WHERE id=? AND is_admin=0')->execute([hash_password($new),$uid]);log_security_event((int)$_SESSION['admin_id'],'admin','user_password_reset','success',['user_id'=>$uid,'reason'=>$reason]);account_security_alert($pdo,$uid,'admin_password_reset','warning',['admin_id'=>(int)$_SESSION['admin_id']]);log_activity($_SESSION['admin_id'],'admin_user_password_reset',"Password reset for user #$uid; sessions invalidated");$msg='Password reset. All existing user sessions were invalidated.';}
        }catch(Throwable $e){$err=$e instanceof DomainException?$e->getMessage():'Security action could not be completed.';}$accountSecurityCsrf=csrf_token('admin_user_security_csrf');
    } elseif (in_array($act, ['reset_crawl', 'enable_crawl', 'disable_crawl'], true)) {
        // PHASE A9: the CRAW system is retired — its backing columns were
        // not restored (see database/migrations/2026_07_11_000001_phase_a_stabilization.sql),
        // so these actions no longer touch the database. Kept as a no-op
        // rather than removed outright so a stale bookmarked/cached form
        // post fails safely instead of throwing.
        $msg = "Crawl mode has been retired and no longer has any effect.";
    }
}

$search        = trim($_GET['s'] ?? '');
$status_filter = $_GET['status'] ?? '';
$where  = "is_admin=0";
$params = [];
if ($search) {
    $where  .= " AND (username LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($status_filter) {
    $where  .= " AND account_status=?";
    $params[] = $status_filter;
}
$page=max(1,(int)($_GET['page']??1));$perPage=40;$offset=($page-1)*$perPage;
$countStmt=$pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");$countStmt->execute($params);$totalUsers=(int)$countStmt->fetchColumn();$totalPages=max(1,(int)ceil($totalUsers/$perPage));
$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$securityUser=null;$securityAddresses=[];$securityLogins=[];$linkedAccounts=[];
if(isset($_GET['security_user'])){$sid=(int)$_GET['security_user'];$q=$pdo->prepare('SELECT * FROM users WHERE id=? AND is_admin=0');$q->execute([$sid]);$securityUser=$q->fetch(PDO::FETCH_ASSOC);if($securityUser){$q=$pdo->prepare('SELECT * FROM withdrawal_address_ownership WHERE user_id=? ORDER BY address_family');$q->execute([$sid]);$securityAddresses=$q->fetchAll(PDO::FETCH_ASSOC);$q=$pdo->prepare('SELECT * FROM user_login_history WHERE user_id=? ORDER BY created_at DESC LIMIT 20');$q->execute([$sid]);$securityLogins=$q->fetchAll(PDO::FETCH_ASSOC);if($securityUser['registration_ip']){$q=$pdo->prepare('SELECT id,username,email,created_at FROM users WHERE registration_ip=? ORDER BY created_at');$q->execute([$securityUser['registration_ip']]);$linkedAccounts=$q->fetchAll(PDO::FETCH_ASSOC);}}}

$topbar_actions = '<a href="messages.php" class="tb-chip primary"><i class="fa-solid fa-envelope"></i> <span class="hide-xs">Message User</span></a>';
include '_layout.php';
function sb($s) {
    $m = ['active'=>['b-green','circle-check'],'suspended'=>['b-red','ban'],'pending'=>['b-amber','clock']];
    $d = $m[$s] ?? ['b-gray','circle'];
    return "<span class='badge {$d[0]}'><i class='fa-solid fa-{$d[1]}'></i> ".ucfirst($s)."</span>";
}
?>

<style>
.user-card-list{display:none;}
.user-card-item{
  background:#FFFFFF;border:1px solid var(--border);
  border-radius:var(--r2);padding:16px;margin-bottom:12px;
  box-shadow:var(--shadow-sm);
}
.user-card-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.user-card-name{font-weight:700;color:var(--tp);font-size:14px;}
.user-card-email{font-size:11px;color:var(--tl);margin-top:2px;}
.user-card-bal{font-family:'Urbane','Barlow',sans-serif;font-size:24px;font-weight:900;color:var(--gp);}
.user-card-meta{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;align-items:center;}
.user-card-actions{display:flex;gap:8px;flex-wrap:wrap;}
.user-card-actions .btn{flex:1;justify-content:center;min-width:80px;}
.search-form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;}
.search-form .form-control{flex:1;min-width:140px;}
@media(max-width:640px){
  .users-table-wrap{display:none;}
  .user-card-list{display:block;}
  .hide-xs{display:none;}
  .search-form .result-count{display:none;}
}
.btn-spider{background:#1565c0;color:#fff;}
.btn-spider:hover{background:#0d47a1;}
.btn-spider-off{background:#c62828;color:#fff;}
.btn-spider-off:hover{background:#b71c1c;}
#userModal.open {
  display: flex !important;
}

#userModal .modal {
  display: flex !important;
  flex-direction: column !important;
  opacity: 1 !important;
  visibility: visible !important;
  background: #fff !important;
  color: #111 !important;
  z-index: 10000 !important;
}

#userModal .modal-body,
#userModal .form-grid-2,
#userModal .form-group,
#userModal input,
#userModal select {
  display: block !important;
  visibility: visible !important;
  opacity: 1 !important;
}
</style>

<?php if ($msg): ?><div class="alert alert-green"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-red"><i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<!-- Search bar -->
<div class="card" style="margin-bottom:16px;padding:14px 16px;">
  <form method="GET" class="search-form">
    <div style="position:relative;flex:1;min-width:140px;">
      <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--tl);font-size:13px;pointer-events:none;"></i>
      <input type="text" name="s" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, phone…" class="form-control" style="padding-left:36px;">
    </div>
    <select name="status" class="form-control" style="max-width:150px;">
      <option value="">All Status</option>
      <option value="active"    <?php echo $status_filter === 'active'    ? 'selected' : ''; ?>>Active</option>
      <option value="suspended" <?php echo $status_filter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
    </select>
    <button class="btn btn-green btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    <a href="users.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-rotate-left"></i></a>
    <span class="muted result-count" style="font-size:13px;font-weight:600;"><?php echo count($users); ?> results</span>
  </form>
</div>

<!-- Desktop table -->
<div class="card users-table-wrap">
  <div class="card-head">
    <div class="card-title"><i class="fa-solid fa-users"></i> User Management</div>
    <span class="info-pill"><i class="fa-solid fa-list"></i> <?php echo count($users); ?> users</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>User</th><th>Balance</th><th>SVIP</th>
          <th>Deposited</th><th>Crawl</th><th>Status</th><th>Joined</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td class="mono">#<?php echo $u['id']; ?></td>
          <td>
            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
            <div style="font-size:11px;color:var(--tl);"><?php echo htmlspecialchars($u['email']); ?></div>
          </td>
          <td style="color:var(--gp);font-weight:700;">$<?php echo number_format($u['balance'], 2); ?></td>
          <td><span class="badge b-amber"><i class="fa-solid fa-crown"></i> <?php echo $u['svip_level']; ?></span></td>
          <td class="mono">$<?php echo number_format($u['total_deposited'], 2); ?></td>
          <td>
            <?php if ($u['craw_mode']): ?>
              <span class="badge b-blue"><i class="fa-solid fa-spider"></i> Active</span>
            <?php else: ?>
              <span class="badge b-gray">Off</span>
            <?php endif; ?>
          </td>
          <td><?php echo sb($u['account_status']); ?></td>
          <td class="muted" style="font-size:11px;"><?php echo date('M d Y', strtotime($u['created_at'])); ?></td>
          <td>
            <div class="flex gap-8" style="flex-wrap:nowrap;">
             <button class="btn btn-ghost btn-xs"
  onclick='openUserModal(
    <?php echo (int)$u["id"]; ?>,
    <?php echo htmlspecialchars(json_encode($u["username"]), ENT_QUOTES); ?>,
    <?php echo json_encode((float)$u["balance"]); ?>,
    <?php echo json_encode($u["account_status"]); ?>
  )'
  title="Adjust Balance">
  <i class="fa-solid fa-pen"></i>
</button>

              <a class="btn btn-ghost btn-xs" href="user_ledger.php?user_id=<?php echo (int)$u['id'];?>" title="View immutable ledger"><i class="fa-solid fa-book"></i></a>
              <a class="btn btn-ghost btn-xs" href="users.php?security_user=<?php echo (int)$u['id'];?>" title="Account security"><i class="fa-solid fa-shield-halved"></i></a>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Toggle status?')">
                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                <input type="hidden" name="action" value="toggle_status">
                <button type="submit" class="btn btn-xs <?php echo $u['account_status'] === 'active' ? 'btn-red' : 'btn-green'; ?>"
                  title="<?php echo $u['account_status'] === 'active' ? 'Suspend' : 'Activate'; ?>">
                  <i class="fa-solid fa-<?php echo $u['account_status'] === 'active' ? 'ban' : 'circle-check'; ?>"></i>
                </button>
              </form>
              <!-- PHASE A9: crawl controls removed — feature retired, see admin/crawl_control.php -->
            </div>
          </td>
        </tr>
        <?php endforeach;
        if (empty($users)): ?>
        <tr class="empty-row"><td colspan="9"><i class="fa-solid fa-users-slash"></i>No users found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Mobile card list -->
<div class="user-card-list">
  <div style="font-size:13px;color:var(--tl);font-weight:600;margin-bottom:12px;"><?php echo count($users); ?> results</div>
  <?php if (empty($users)): ?>
  <div class="card" style="text-align:center;padding:32px;color:var(--tl);">
    <i class="fa-solid fa-users-slash" style="font-size:28px;margin-bottom:10px;display:block;opacity:.4;"></i>No users found
  </div>
  <?php endif; ?>
  <?php foreach ($users as $u): ?>
  <div class="user-card-item">
    <div class="user-card-top">
      <div>
        <div class="user-card-name"><?php echo htmlspecialchars($u['username']); ?></div>
        <div class="user-card-email"><?php echo htmlspecialchars($u['email']); ?></div>
      </div>
      <div class="user-card-bal">$<?php echo number_format($u['balance'], 2); ?></div>
    </div>
    <div class="user-card-meta">
      <?php echo sb($u['account_status']); ?>
      <span class="badge b-amber"><i class="fa-solid fa-crown"></i> SVIP <?php echo $u['svip_level']; ?></span>
      <?php echo $u['craw_mode'] ? "<span class='badge b-blue'><i class='fa-solid fa-spider'></i> Crawl Active</span>" : ''; ?>
      <span class="mono" style="font-size:11px;">#<?php echo $u['id']; ?></span>
    </div>
    <div style="font-size:12.5px;color:var(--tl);margin-bottom:12px;">
      Deposited: <strong style="color:var(--ts);">$<?php echo number_format($u['total_deposited'], 2); ?></strong>
      &nbsp;·&nbsp; Joined: <?php echo date('M d Y', strtotime($u['created_at'])); ?>
    </div>
    <div class="user-card-actions">
     <button class="btn btn-ghost btn-sm"
  onclick='openUserModal(
    <?php echo (int)$u["id"]; ?>,
    <?php echo htmlspecialchars(json_encode($u["username"]), ENT_QUOTES); ?>,
    <?php echo json_encode((float)$u["balance"]); ?>,
    <?php echo json_encode($u["account_status"]); ?>
  )'>
  <i class="fa-solid fa-pen"></i> Balance
</button>

      <form method="POST" onsubmit="return confirm('Toggle status?')" style="flex:1;">
        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
        <input type="hidden" name="action" value="toggle_status">
        <button type="submit" class="btn btn-sm w-full <?php echo $u['account_status'] === 'active' ? 'btn-red' : 'btn-green'; ?>">
          <i class="fa-solid fa-<?php echo $u['account_status'] === 'active' ? 'ban' : 'circle-check'; ?>"></i>
          <?php echo $u['account_status'] === 'active' ? 'Suspend' : 'Activate'; ?>
        </button>
      </form>
      <!-- PHASE A9: crawl controls removed — feature retired, see admin/crawl_control.php -->
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if($securityUser):?>
<div class="card" style="margin-top:18px"><div class="card-head"><div class="card-title"><i class="fa-solid fa-shield-halved"></i> Account Security — <?=htmlspecialchars($securityUser['username'])?></div><a class="btn btn-ghost btn-sm" href="users.php">Close</a></div>
<div class="stats-grid"><div class="stat-card"><div class="sc-lbl">Registration IP</div><div class="sc-val" style="font-size:16px"><?=htmlspecialchars($securityUser['registration_ip']??'Not recorded')?></div><div class="sc-sub"><?=htmlspecialchars($securityUser['registration_recorded_at']??$securityUser['created_at'])?></div></div><div class="stat-card"><div class="sc-lbl">Country</div><div class="sc-val"><?=htmlspecialchars($securityUser['registration_country']??'—')?></div></div><div class="stat-card"><div class="sc-lbl">Risk</div><div class="sc-val"><?=htmlspecialchars(risk_label((int)$securityUser['risk_score']))?></div><div class="sc-sub">Score <?= (int)$securityUser['risk_score']?>/100</div></div><div class="stat-card"><div class="sc-lbl">Linked accounts</div><div class="sc-val"><?=count($linkedAccounts)?></div></div></div>
<?php if($securityUser['registration_ip']):?><div class="form-grid-2" style="margin-top:16px"><?php foreach(['allow_registration_ip'=>'Allow One More Registration','remove_registration_restriction'=>'Remove IP Restriction'] as $action=>$label):?><form method="post" class="card"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($accountSecurityCsrf)?>"><input type="hidden" name="user_id" value="<?=$securityUser['id']?>"><input type="hidden" name="action" value="<?=$action?>"><strong><?=$label?></strong><textarea class="form-control" name="reason" minlength="10" required placeholder="Written reason"></textarea><input class="form-control" type="password" name="admin_password" required placeholder="Admin password"><button class="btn btn-blue btn-sm">Confirm</button></form><?php endforeach;?></div><?php endif;?>
<h3 style="margin-top:20px">Withdrawal Address</h3><?php foreach($securityAddresses as $address):?><form method="post" class="card" style="margin-top:8px"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($accountSecurityCsrf)?>"><input type="hidden" name="user_id" value="<?=$securityUser['id']?>"><input type="hidden" name="action" value="reset_withdrawal_family"><input type="hidden" name="address_family" value="<?=htmlspecialchars($address['address_family'])?>"><p><strong><?=htmlspecialchars($address['address_family'])?></strong> · <?=htmlspecialchars($address['display_address'])?></p><p class="muted">Locked <?=htmlspecialchars($address['locked_at'])?> · Last successful <?=htmlspecialchars($address['last_successful_withdrawal_at']??'—')?></p><textarea class="form-control" name="reason" minlength="10" required placeholder="Reset reason"></textarea><input class="form-control" type="password" name="admin_password" required placeholder="Admin password"><button class="btn btn-red btn-sm">Reset <?=htmlspecialchars($address['address_family'])?> Only</button></form><?php endforeach;if(!$securityAddresses):?><p class="muted">No successfully locked withdrawal address.</p><?php endif;?>
<h3 style="margin-top:20px">Reset Password</h3><form method="post" class="card"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($accountSecurityCsrf)?>"><input type="hidden" name="user_id" value="<?=$securityUser['id']?>"><input type="hidden" name="action" value="reset_user_password"><div class="form-grid-2"><input class="form-control" type="password" name="new_password" required minlength="8" placeholder="New strong password"><input class="form-control" type="password" name="confirm_password" required minlength="8" placeholder="Confirm new password"><input class="form-control" type="password" name="admin_password" required placeholder="Admin password"><textarea class="form-control" name="reason" minlength="10" required placeholder="Reset reason"></textarea></div><button class="btn btn-red">Reset Password and Sign Out Sessions</button></form>
<h3 style="margin-top:20px">Recent Login History</h3><div class="table-wrap"><table><thead><tr><th>Time</th><th>IP</th><th>Browser</th><th>OS</th><th>Country</th><th>Outcome</th></tr></thead><tbody><?php foreach($securityLogins as $l):?><tr><td><?=htmlspecialchars($l['created_at'])?></td><td><?=htmlspecialchars($l['login_ip'])?></td><td><?=htmlspecialchars($l['browser'])?></td><td><?=htmlspecialchars($l['operating_system'])?></td><td><?=htmlspecialchars($l['country']??'—')?></td><td><?=htmlspecialchars($l['outcome'])?></td></tr><?php endforeach;?></tbody></table></div></div>
<?php endif;?>

<!-- Balance Adjust Modal -->
<div class="modal-overlay" id="userModal" onclick="if(event.target===this)closeModal('userModal')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title"><i class="fa-solid fa-pen-to-square"></i> Edit — <span id="mu-name"></span></div>
      <button class="modal-close" onclick="closeModal('userModal')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="user_id" id="mu-id">
        <input type="hidden" name="action" value="adjust_balance">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($adjustCsrf)?>">
        <div class="form-group">
          <div class="form-label">Current Balance</div>
          <div style="font-family:'Urbane','Barlow',sans-serif;font-size:32px;font-weight:900;color:var(--gp);" id="mu-bal"></div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Adjustment Type</label>
            <select name="adj_type" class="form-control">
              <option value="add">Add Balance</option>
              <option value="subtract">Subtract Balance</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Amount (USDT)</label>
            <input type="number" name="amount" step="0.01" min="0.01" class="form-control" placeholder="0.00" required>
          </div>
        </div>
        <div class="form-grid-2"><div class="form-group"><label class="form-label">Balance bucket</label><select name="bucket" class="form-control"><option value="available">Available balance</option><option value="deposit">Deposit balance</option></select></div><div class="form-group"><label class="form-label">Admin password</label><input type="password" name="admin_password" class="form-control" required autocomplete="current-password"></div></div>
        <div class="form-group"><label class="form-label">Required written reason</label><textarea name="reason" class="form-control" minlength="10" maxlength="500" required></textarea></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('userModal')">Cancel</button>
        <button type="submit" class="btn btn-green"><i class="fa-solid fa-check"></i> Apply</button>
      </div>
    </form>
  </div>
</div>

<?php if($totalPages>1):?><nav class="pagination" aria-label="User pages"><?php for($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++):?><a class="<?php echo $p===$page?'active':'';?>" href="?<?php echo http_build_query(array_filter(['s'=>$search,'status'=>$status_filter,'page'=>$p]));?>"><?php echo $p;?></a><?php endfor;?></nav><?php endif;?>

<script>

function openUserModal(id, name, bal, status) {
  document.getElementById('mu-id').value = id;
  document.getElementById('mu-name').textContent = name;
  document.getElementById('mu-bal').textContent = '$' + Number(bal).toFixed(2) + ' USDT';

  const amountInput = document.querySelector('#userModal input[name="amount"]');
  if (amountInput) {
    amountInput.value = '';
  }

  openModal('userModal');
}

</script>

<?php include '_layout_end.php'; ?>
