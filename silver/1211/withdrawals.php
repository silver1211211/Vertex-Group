<?php
require_once __DIR__ . '/../../config.php';
require_admin();
require_once BASE_PATH.'/app/services/withdrawal_approval.php';
global $pdo;
$page_title = 'Withdrawals'; $active_nav = 'withdrawals';

$msg=''; $error=''; $payoutCsrf=csrf_token('admin_payout_csrf');
if($_SERVER['REQUEST_METHOD']==='POST'){
  $wid=(int)($_POST['withdrawal_id']??0); $act=$_POST['action']??'';
  if(!csrf_validate('admin_payout_csrf',$_POST['csrf_token']??null)){$error='Invalid request. Refresh and try again.';
  }elseif($act==='create_batch'){
    try{$ref=create_withdrawal_batch($pdo,(int)$_SESSION['admin_id'],(array)($_POST['withdrawal_ids']??[]),($_POST['selection_scope']??'')==='all_eligible');header('Location: withdrawal_review.php?batch='.rawurlencode($ref));exit;}catch(Throwable $e){$error=$e instanceof DomainException?$e->getMessage():'The review batch could not be created safely.';}
  }elseif($act==='reject'){
    $reason=$_POST['reason']??'Rejected by admin';
    if(refund_withdrawal_once($pdo,$wid,$reason)){
      $restriction=$pdo->prepare("UPDATE users u JOIN withdrawals w ON w.user_id=u.id SET u.withdrawal_denial_count=u.withdrawal_denial_count+1,u.withdrawal_min_vip_level=GREATEST(u.withdrawal_min_vip_level,2),u.withdrawal_last_denied_at=NOW() WHERE w.id=?");
      $restriction->execute([$wid]);
      log_activity($_SESSION['admin_id'],'withdrawal_reject',"Rejected withdrawal $wid; funds returned and minimum VIP 2 eligibility applied");
      $msg="Withdrawal #$wid rejected, funds returned, and VIP 2 eligibility applied";
    }else{$error='Withdrawal can no longer be rejected or was already refunded.';}
  }
  $payoutCsrf=csrf_token('admin_payout_csrf');
}

$status_f = $_GET['status'] ?? '';
$search   = trim($_GET['q'] ?? '');

// Build WHERE — fixed: was hardcoded to 'completed', now respects filter + search
$where_parts = [];
if ($status_f) $where_parts[] = "w.status = " . $pdo->quote($status_f);
if ($search)   $where_parts[] = "(u.username LIKE " . $pdo->quote("%$search%") . " OR u.email LIKE " . $pdo->quote("%$search%") . ")";
$where = $where_parts ? "WHERE " . implode(" AND ", $where_parts) : '';

$page=max(1,(int)($_GET['page']??1));$perPage=max(1,min(100,(int)get_setting('withdrawal_approval_batch_max','20')));$offset=($page-1)*$perPage;
$withdrawals = $pdo->query("
    SELECT w.*, u.username, u.email, u.svip_level, u.withdrawal_denial_count,
           u.withdrawal_min_vip_level, u.withdrawal_last_denied_at,
           pa.chain_id AS payout_chain_id
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    LEFT JOIN blockchain_payout_attempts pa ON pa.id = (
      SELECT MAX(pa2.id) FROM blockchain_payout_attempts pa2 WHERE pa2.withdrawal_id = w.id
    )
    $where
    ORDER BY w.requested_at DESC
    LIMIT $perPage OFFSET $offset
")->fetchAll(PDO::FETCH_ASSOC);
foreach($withdrawals as &$row){[$row['_eligible'],$row['_eligibility_code']]=withdrawal_eligibility($pdo,$row,true);}unset($row);
$totalFiltered=(int)$pdo->query("SELECT COUNT(*) FROM withdrawals w JOIN users u ON w.user_id=u.id $where")->fetchColumn();$totalPages=max(1,(int)ceil($totalFiltered/$perPage));

function withdrawal_explorer_url(array $w): ?string {
  $chainId = isset($w['payout_chain_id']) ? (int)$w['payout_chain_id'] : 0;
  $network = strtolower(trim((string)($w['network'] ?? '')));
  $base = $chainId === 56 ? 'https://bscscan.com/tx/' : ($chainId === 97 ? 'https://testnet.bscscan.com/tx/' : ($chainId === 1 ? 'https://etherscan.io/tx/' : ($chainId === 137 ? 'https://polygonscan.com/tx/' : null)));
  if ($base === null && $chainId === 0) $base = $network === 'mainnet' ? 'https://bscscan.com/tx/' : ($network === 'testnet' ? 'https://testnet.bscscan.com/tx/' : null);
  $hash = trim((string)($w['transaction_hash'] ?? ''));
  return $base !== null && $hash !== '' ? $base . rawurlencode($hash) : null;
}

$counts=[
  'pending'   => $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn(),
  'approved'  => $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='approved'")->fetchColumn(),
  'completed' => $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='completed'")->fetchColumn(),
  'rejected'  => $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='rejected'")->fetchColumn(),
];
include '_layout.php';
?>

<style>
/* ── Search bar ── */
.wd-search { display:flex; gap:8px; margin-bottom:12px; }
.wd-search-wrap { position:relative; flex:1; }
.wd-search-wrap .s-ico {
  position:absolute; left:12px; top:50%; transform:translateY(-50%);
  color:var(--tl); font-size:13px; pointer-events:none; z-index:2;
}
.wd-search-wrap input {
  width:100%; padding:11px 36px 11px 36px;
  background:#FFFFFF; border:1.5px solid var(--border2); border-radius:var(--r);
  font-family:'Urbane','Barlow',sans-serif; font-size:16px; color:var(--tp);
  outline:none; min-height:44px; position:relative; z-index:1;
}
.wd-search-wrap input:focus { border-color:var(--gp); box-shadow:0 0 0 3px rgba(232,84,27,.1); }
.wd-search-wrap input::placeholder { color:var(--tl); }
.wd-search-clear {
  position:absolute; right:10px; top:50%; transform:translateY(-50%);
  background:none; border:none; color:var(--tl); cursor:pointer;
  font-size:14px; z-index:2; padding:4px;
  min-width:28px; min-height:28px; display:flex; align-items:center; justify-content:center;
}
.wd-search-clear:hover { color:var(--tp); }

/* ── result count ── */
.result-info { font-size:12px; color:var(--tl); margin-bottom:10px; display:flex; align-items:center; gap:6px; }
.result-info strong { color:var(--ts); }

/* ── Filter pills ── */
.filter-pills{display:flex;gap:8px;flex-wrap:nowrap;margin-bottom:14px;overflow-x:auto;padding-bottom:4px;}
.filter-pills::-webkit-scrollbar{display:none;}
.filter-pill{
  display:inline-flex;align-items:center;gap:5px;
  padding:8px 14px;border-radius:100px;border:1px solid var(--border2);
  font-size:12px;font-weight:700;color:var(--tm);text-decoration:none;
  background:var(--card-bg);white-space:nowrap;min-height:36px;
  transition:all .15s;-webkit-tap-highlight-color:transparent;
  position:relative; z-index:1;
}
.filter-pill:hover,.filter-pill:active{border-color:var(--gp);color:var(--gp);}
.filter-pill.active{background:var(--gp);color:#fff;border-color:var(--gp);}

/* ── Desktop table: no horizontal scroll
   Key: fixed column widths, truncate long text, icon-only action buttons ── */
.wd-table-wrap table { table-layout:fixed; width:100%; }
.wd-col-user   { width:22%; }
.wd-col-amt    { width:9%; }
.wd-col-net    { width:9%; }
.wd-col-net    { width:9%; }
.wd-col-net2   { width:8%; }  /* fee */
.wd-col-net    { width:9%; }
.wd-col-status { width:11%; }
.wd-col-date   { width:10%; }
.wd-col-addr   { width:16%; }
.wd-col-act    { width:15%; }

.wd-table-wrap td, .wd-table-wrap th {
  overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
/* user cell: allow email to wrap/truncate */
.wd-table-wrap .user-cell { max-width:0; } /* forces truncation within fixed layout */
.wd-table-wrap .user-cell strong { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.wd-table-wrap .user-cell small  { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:10px; color:var(--tl); }

/* ── Mobile card list ── */
.wd-card-list{display:none;}
.wd-card-item{
  background:var(--card-bg);border:1px solid var(--border);border-radius:var(--r2);
  padding:14px;margin-bottom:10px;
}
.wd-card-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.wd-card-user{font-weight:700;color:var(--tp);font-size:14px;}
.wd-card-email{font-size:11px;color:var(--tl);margin-top:2px;}
.wd-card-amount{font-family:'Urbane','Barlow',sans-serif;font-size:22px;font-weight:900;color:var(--red);flex-shrink:0;margin-left:10px;}
.wd-card-meta{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;align-items:center;}
.wd-card-addr{font-family:'Barlow',monospace;font-size:11px;color:var(--tm);margin-bottom:10px;overflow-wrap:anywhere;word-break:break-word;}
.wd-card-actions{display:flex;gap:8px;}
.wd-card-actions .btn{flex:1;justify-content:center;}
.wd-chain-data{white-space:normal!important;overflow:visible!important;overflow-wrap:anywhere;word-break:break-word;}
.wd-chain-label{display:block;color:var(--tl);font-family:'Urbane','Barlow',sans-serif;font-size:9px;font-weight:700;text-transform:uppercase;margin:7px 0 3px;}
.wd-chain-value{display:block;margin-bottom:5px;}
.wd-inline-actions{display:flex;gap:5px;flex-wrap:wrap;margin-bottom:6px;}
.wd-detail-row[hidden]{display:none;}
.wd-detail-row td{white-space:normal;overflow:visible;padding:16px 18px;background:#fafbfc;border-top:0;}
.wd-detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 24px;}
.wd-detail-block{min-width:0;}
.wd-detail-block .wd-chain-value{overflow-wrap:anywhere;word-break:break-word;font-size:11px;}
.selection-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 15px;margin-bottom:12px;background:#fff;border:1px solid var(--border);border-radius:12px;position:sticky;top:8px;z-index:5}.selection-totals{display:flex;gap:14px;flex-wrap:wrap;font-size:12px}.selection-actions{display:flex;gap:8px;flex-wrap:wrap}.wd-select{width:18px;height:18px;accent-color:var(--gp);cursor:pointer}.pagination{display:flex;justify-content:center;gap:8px;margin:14px 0;flex-wrap:wrap}.pagination a{padding:8px 12px;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--tp)}.pagination a.active{background:var(--gp);color:#fff}
@media(max-width:1050px){.wd-detail-grid{grid-template-columns:1fr;}}

@media(max-width:768px){
  .wd-table-wrap{display:none;}
  .wd-card-list{display:block;}
}
</style>

<?php if($msg):?>
<div class="alert alert-green"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($msg);?></div>
<?php endif;?>
<?php if($error):?><div class="alert alert-red"><i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error);?></div><?php endif;?>

<!-- ── SEARCH BAR ── -->
<form method="GET" action="withdrawals.php" class="wd-search">
  <?php if($status_f): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($status_f); ?>"><?php endif; ?>
  <div class="wd-search-wrap">
    <i class="fa-solid fa-magnifying-glass s-ico"></i>
    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
           placeholder="Search by username or email…" autocomplete="off">
    <?php if($search): ?>
    <button type="button" class="wd-search-clear"
            onclick="window.location='withdrawals.php<?php echo $status_f?'?status='.urlencode($status_f):''; ?>'">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <?php endif; ?>
  </div>
  <button type="submit" class="btn btn-green" style="flex-shrink:0;">
    <i class="fa-solid fa-magnifying-glass"></i>
  </button>
</form>

<!-- ── FILTER PILLS ── -->
<div class="filter-pills">
  <a href="withdrawals.php<?php echo $search?'?q='.urlencode($search):''; ?>"
     class="filter-pill <?php echo!$status_f?'active':'';?>">All (<?php echo array_sum($counts);?>)</a>
  <a href="withdrawals.php?status=pending<?php echo $search?'&q='.urlencode($search):''; ?>"
     class="filter-pill <?php echo $status_f==='pending'?'active':'';?>"><i class="fa-solid fa-clock"></i> Pending (<?php echo $counts['pending'];?>)</a>
  <a href="withdrawals.php?status=approved<?php echo $search?'&q='.urlencode($search):''; ?>"
     class="filter-pill <?php echo $status_f==='approved'?'active':'';?>"><i class="fa-solid fa-thumbs-up"></i> Approved (<?php echo $counts['approved'];?>)</a>
  <a href="withdrawals.php?status=completed<?php echo $search?'&q='.urlencode($search):''; ?>"
     class="filter-pill <?php echo $status_f==='completed'?'active':'';?>"><i class="fa-solid fa-circle-check"></i> Completed (<?php echo $counts['completed'];?>)</a>
  <a href="withdrawals.php?status=rejected<?php echo $search?'&q='.urlencode($search):''; ?>"
     class="filter-pill <?php echo $status_f==='rejected'?'active':'';?>"><i class="fa-solid fa-ban"></i> Rejected (<?php echo $counts['rejected'];?>)</a>
</div>

<?php if($search): ?>
<div class="result-info">
  <i class="fa-solid fa-filter"></i>
  <strong><?php echo count($withdrawals); ?></strong> result<?php echo count($withdrawals)!=1?'s':''; ?>
  for "<strong><?php echo htmlspecialchars($search); ?></strong>"
</div>
<?php endif; ?>

<!-- ── DESKTOP TABLE (fixed-layout, no horizontal scroll) ── -->
<form method="post" id="batchSelectionForm">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($payoutCsrf);?>"><input type="hidden" name="action" value="create_batch"><input type="hidden" name="selection_scope" id="selectionScope" value="selected">
<div class="selection-bar" aria-live="polite"><div class="selection-totals"><strong id="selectedCount">0 withdrawals selected</strong><span>Requested: <strong id="selectedRequested">$0.00</strong></span><span>Fees: <strong id="selectedFees">$0.00</strong></span><span>Net: <strong id="selectedNet">$0.00</strong></span><span id="selectedNetworks">Networks: —</span><span id="selectedAssets">Assets: —</span></div><div class="selection-actions"><button type="button" class="btn btn-ghost btn-sm" onclick="selectCurrentPage()">Select all eligible on this page</button><button type="submit" class="btn btn-ghost btn-sm" onclick="document.getElementById('selectionScope').value='all_eligible'">Select up to <?php echo (int)get_setting('withdrawal_approval_batch_max','20');?> eligible pending</button><button type="submit" class="btn btn-green btn-sm review-selected" disabled>Review Selected</button></div></div>
<div class="card wd-table-wrap">
  <table>
    <colgroup>
      <col style="width:4%"><!-- selection -->
      <col style="width:12%"><!-- user -->
      <col style="width:9%"> <!-- amount -->
      <col style="width:8%"> <!-- fee -->
      <col style="width:9%"> <!-- net -->
      <col style="width:9%"> <!-- network -->
      <col style="width:14%"><!-- address -->
      <col style="width:10%"><!-- status -->
      <col style="width:10%"><!-- date -->
      <col style="width:15%"><!-- actions -->
    </colgroup>
    <thead>
      <tr>
        <th><span class="sr-only">Select</span></th>
        <th>User</th>
        <th>Amount</th>
        <th>Fee</th>
        <th>Net</th>
        <th>Network</th>
        <th>Details</th>
        <th>Status</th>
        <th>Date</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($withdrawals as $w):
      $sm=['pending'=>'b-amber','approved'=>'b-blue','completed'=>'b-green','rejected'=>'b-red'];
      $sc=$sm[$w['status']]??'b-gray';
    ?>
    <tr>
      <td><?php if($w['_eligible']):?><input class="wd-select withdrawal-select" type="checkbox" name="withdrawal_ids[]" value="<?php echo (int)$w['id'];?>" aria-label="Select withdrawal <?php echo (int)$w['id'];?>" data-requested="<?php echo htmlspecialchars($w['amount']);?>" data-fee="<?php echo htmlspecialchars($w['withdrawal_fee']);?>" data-net="<?php echo htmlspecialchars($w['net_amount']);?>" data-network="<?php echo htmlspecialchars($w['network']);?>" data-asset="<?php echo htmlspecialchars(withdrawal_asset_for($w));?>"><?php else:?><span title="<?php echo htmlspecialchars($w['_eligibility_code']);?>">—</span><?php endif;?></td>
      <td class="user-cell">
        <strong><?php echo htmlspecialchars($w['username']);?></strong>
        <small><?php echo htmlspecialchars($w['email']);?></small>
        <?php if((int)$w['withdrawal_denial_count']>0):?>
        <small style="color:var(--red);font-weight:700;">Denied before: <?php echo (int)$w['withdrawal_denial_count'];?></small>
        <?php if((int)$w['svip_level']>=(int)$w['withdrawal_min_vip_level']):?><small style="color:#15803d;font-weight:700;">VIP eligibility restored</small><?php endif;?>
        <?php endif;?>
      </td>
      <td style="color:#e74c3c;font-weight:700;">$<?php echo number_format($w['amount'],2);?></td>
      <td class="mono" style="font-size:11px;">$<?php echo number_format($w['withdrawal_fee']??0,2);?></td>
      <td class="mono" style="font-size:11px;">$<?php echo number_format($w['net_amount']??$w['amount'],2);?></td>
      <td style="font-size:11px;"><?php echo htmlspecialchars($w['network']??'—');?></td>
      <?php $address=(string)($w['destination_address']??''); $txHash=trim((string)($w['transaction_hash']??'')); $explorerUrl=withdrawal_explorer_url($w); ?>
      <td><button type="button" class="btn btn-ghost btn-xs" aria-expanded="false" aria-controls="wd-detail-<?php echo (int)$w['id'];?>" onclick="toggleWithdrawalDetails(this,<?php echo (int)$w['id'];?>)"><i class="fa-solid fa-eye"></i> View details</button></td>
      <td><span class="badge <?php echo $sc;?>"><i class="fa-solid fa-circle"></i> <?php echo ucfirst($w['status']);?></span></td>
      <td style="font-size:10px;color:var(--tl);"><?php echo date('M d H:i',strtotime($w['requested_at']));?></td>
      <td>
        <?php if($w['_eligible']):?>
        <div class="flex gap-8">
          <button type="button" class="btn btn-green btn-xs" onclick="reviewOne(<?php echo $w['id'];?>)"><i class="fa-solid fa-eye"></i> Review</button>
          <button type="button" class="btn btn-red btn-xs" onclick="openWModal(<?php echo $w['id'];?>,'reject')"><i class="fa-solid fa-ban"></i></button>
        </div>
        <?php elseif($w['status']==='pending'):?><button type="button" class="btn btn-red btn-xs" onclick="openWModal(<?php echo $w['id'];?>,'reject')"><i class="fa-solid fa-ban"></i> Reject</button>
        <?php elseif(in_array($w['status'],['broadcasting','processing'],true)):?>
          <span class="badge b-blue">Awaiting confirmations</span>
        <?php else:?><span style="font-size:11px;color:var(--tl);">—</span><?php endif;?>
      </td>
    </tr>
    <tr class="wd-detail-row" id="wd-detail-<?php echo (int)$w['id'];?>" hidden>
      <td colspan="10"><div class="wd-detail-grid">
        <div class="wd-detail-block"><span class="wd-chain-label">Full destination address</span><span class="mono wd-chain-value"><?php echo $address!==''?htmlspecialchars($address):'—';?></span><?php if($address!==''):?><div class="wd-inline-actions"><button type="button" class="btn btn-ghost btn-xs" data-copy="<?php echo htmlspecialchars($address,ENT_QUOTES);?>" data-copy-message="Address copied" onclick="copyWithdrawalValue(this)"><i class="fa-regular fa-copy"></i> Copy address</button></div><?php endif;?></div>
        <div class="wd-detail-block"><span class="wd-chain-label">Transaction hash</span><span class="mono wd-chain-value"><?php echo $txHash!==''?htmlspecialchars($txHash):'No transaction hash';?></span><?php if($txHash!==''):?><div class="wd-inline-actions"><button type="button" class="btn btn-ghost btn-xs" data-copy="<?php echo htmlspecialchars($txHash,ENT_QUOTES);?>" data-copy-message="Transaction hash copied" onclick="copyWithdrawalValue(this)"><i class="fa-regular fa-copy"></i> Copy hash</button><?php if($explorerUrl):?><a class="btn btn-ghost btn-xs" href="<?php echo htmlspecialchars($explorerUrl,ENT_QUOTES);?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> View on explorer</a><?php endif;?></div><?php endif;?></div>
      </div></td>
    </tr>
    <?php endforeach; if(empty($withdrawals)):?>
    <tr class="empty-row">
      <td colspan="10" style="text-align:center;padding:30px;color:var(--tl);">
        <i class="fa-solid fa-inbox"></i>
        <?php echo $search ? 'No results for "'.htmlspecialchars($search).'"' : 'No withdrawals found'; ?>
      </td>
    </tr>
    <?php endif;?>
    </tbody>
  </table>
</div>

<!-- ── MOBILE CARD LIST ── -->
<div class="wd-card-list">
  <?php if(empty($withdrawals)):?>
  <div class="card" style="text-align:center;padding:30px;color:var(--tl);">
    <i class="fa-solid fa-inbox" style="font-size:24px;margin-bottom:8px;display:block;"></i>
    <?php echo $search ? 'No results for "'.htmlspecialchars($search).'"' : 'No withdrawals found'; ?>
  </div>
  <?php endif;?>
  <?php foreach($withdrawals as $w):
    $sm=['pending'=>'b-amber','approved'=>'b-blue','completed'=>'b-green','rejected'=>'b-red'];
    $sc=$sm[$w['status']]??'b-gray';
  ?>
  <div class="wd-card-item">
    <?php if($w['_eligible']):?><label style="display:flex;gap:8px;align-items:center;margin-bottom:10px;font-weight:700;"><input class="wd-select withdrawal-select" type="checkbox" name="withdrawal_ids[]" value="<?php echo (int)$w['id'];?>" data-requested="<?php echo htmlspecialchars($w['amount']);?>" data-fee="<?php echo htmlspecialchars($w['withdrawal_fee']);?>" data-net="<?php echo htmlspecialchars($w['net_amount']);?>" data-network="<?php echo htmlspecialchars($w['network']);?>" data-asset="<?php echo htmlspecialchars(withdrawal_asset_for($w));?>"> Select withdrawal #<?php echo (int)$w['id'];?></label><?php endif;?>
    <div class="wd-card-top">
      <div style="min-width:0;">
        <div class="wd-card-user"><?php echo htmlspecialchars($w['username']);?></div>
        <div class="wd-card-email"><?php echo htmlspecialchars($w['email']);?></div>
        <?php if((int)$w['withdrawal_denial_count']>0):?><div style="font-size:11px;color:var(--red);font-weight:700;margin-top:3px;">Denied before: <?php echo (int)$w['withdrawal_denial_count'];?><?php if((int)$w['svip_level']>=(int)$w['withdrawal_min_vip_level']):?> · VIP eligibility restored<?php endif;?></div><?php endif;?>
      </div>
      <div class="wd-card-amount">$<?php echo number_format($w['amount'],2);?></div>
    </div>
    <div class="wd-card-meta">
      <span class="badge <?php echo $sc;?>"><i class="fa-solid fa-circle"></i> <?php echo ucfirst($w['status']);?></span>
      <span class="mono" style="font-size:11px;">#<?php echo $w['id'];?></span>
      <?php if($w['network']??''):?><span class="badge b-gray"><?php echo htmlspecialchars($w['network']);?></span><?php endif;?>
      <span class="muted" style="font-size:11px;"><?php echo date('M d, H:i',strtotime($w['requested_at']));?></span>
    </div>
    <?php $address=(string)($w['destination_address']??''); $txHash=trim((string)($w['transaction_hash']??'')); $explorerUrl=withdrawal_explorer_url($w); ?>
    <div class="wd-card-addr"><strong>To:</strong> <?php echo $address!==''?htmlspecialchars($address):'—';?></div>
    <?php if($address!==''):?><div class="wd-inline-actions"><button type="button" class="btn btn-ghost btn-xs" data-copy="<?php echo htmlspecialchars($address,ENT_QUOTES);?>" data-copy-message="Address copied" onclick="copyWithdrawalValue(this)"><i class="fa-regular fa-copy"></i> Copy address</button></div><?php endif;?>
    <div class="wd-card-addr"><strong>Transaction hash:</strong> <?php echo $txHash!==''?htmlspecialchars($txHash):'No transaction hash';?></div>
    <?php if($txHash!==''):?><div class="wd-inline-actions"><button type="button" class="btn btn-ghost btn-xs" data-copy="<?php echo htmlspecialchars($txHash,ENT_QUOTES);?>" data-copy-message="Transaction hash copied" onclick="copyWithdrawalValue(this)"><i class="fa-regular fa-copy"></i> Copy hash</button><?php if($explorerUrl):?><a class="btn btn-ghost btn-xs" href="<?php echo htmlspecialchars($explorerUrl,ENT_QUOTES);?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> View on explorer</a><?php endif;?></div><?php endif;?>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:var(--tl);margin-bottom:10px;">
      <span>Fee: <strong style="color:var(--ts);">$<?php echo number_format($w['withdrawal_fee']??0,2);?></strong></span>
      <span>Net: <strong style="color:var(--ts);">$<?php echo number_format($w['net_amount']??$w['amount'],2);?></strong></span>
    </div>
    <?php if($w['_eligible']):?>
    <div class="wd-card-actions">
      <button type="button" class="btn btn-green btn-sm" onclick="reviewOne(<?php echo $w['id'];?>)"><i class="fa-solid fa-eye"></i> Review</button>
      <button type="button" class="btn btn-red btn-sm" onclick="openWModal(<?php echo $w['id'];?>,'reject')"><i class="fa-solid fa-ban"></i> Reject</button>
    </div>
    <?php elseif($w['status']==='pending'):?><div class="wd-card-actions"><button type="button" class="btn btn-red btn-sm" onclick="openWModal(<?php echo $w['id'];?>,'reject')"><i class="fa-solid fa-ban"></i> Reject</button></div>
    <?php elseif(in_array($w['status'],['broadcasting','processing'],true)):?><div class="wd-card-actions"><span class="badge b-blue">Awaiting confirmations</span></div>
    <?php endif;?>
  </div>
  <?php endforeach;?>
</div>

<!-- ── PROCESS MODAL ── -->
<div class="selection-bar"><strong>Review the exact selected payouts before authorization.</strong><button type="submit" class="btn btn-green review-selected" disabled>Review Selected</button></div>
</form>
<?php if($totalPages>1):?><nav class="pagination" aria-label="Withdrawal pages"><?php for($p=1;$p<=$totalPages;$p++):?><a class="<?php echo $p===$page?'active':'';?>" href="?<?php echo http_build_query(array_filter(['status'=>$status_f,'q'=>$search,'page'=>$p]));?>"><?php echo $p;?></a><?php endfor;?></nav><?php endif;?>

<div class="modal-overlay" id="wModal" onclick="if(event.target===this)closeModal('wModal')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title"><i class="fa-solid fa-arrow-up-from-line"></i> <span id="w-modal-title">Process Withdrawal</span></div>
      <button class="modal-close" onclick="closeModal('wModal')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="withdrawal_id" id="w-id">
        <input type="hidden" name="action" id="w-action">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($payoutCsrf);?>">
        <div id="w-tx-row" class="form-group" style="display:none;">
          <label class="form-label">Transaction Hash</label>
          <input type="text" name="tx_hash" class="form-control" placeholder="0x…">
        </div>
        <div id="w-reason-row" class="form-group" style="display:none;">
          <label class="form-label">Rejection Reason</label>
          <textarea name="reason" class="form-control" placeholder="Reason for rejection…"></textarea>
        </div>
        <div id="w-notes-row" class="form-group">
          <label class="form-label">Admin Notes</label>
          <textarea name="notes" class="form-control" placeholder="Internal notes…"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('wModal')">Cancel</button>
        <button type="submit" class="btn btn-green" id="w-submit-btn">Confirm</button>
      </div>
    </form>
  </div>
</div>

<script>
function selectionRows(){
  const map=new Map();document.querySelectorAll('.withdrawal-select').forEach(c=>{if(c.checked&&!map.has(c.value))map.set(c.value,c);});return [...map.values()];
}
function updateSelectionSummary(){
  const rows=selectionRows(),sum=k=>rows.reduce((n,c)=>n+Number(c.dataset[k]||0),0),networks=[...new Set(rows.map(c=>c.dataset.network))],assets=[...new Set(rows.map(c=>c.dataset.asset))];
  document.getElementById('selectedCount').textContent=rows.length+' withdrawal'+(rows.length===1?'':'s')+' selected';document.getElementById('selectedRequested').textContent='$'+sum('requested').toFixed(2);document.getElementById('selectedFees').textContent='$'+sum('fee').toFixed(2);document.getElementById('selectedNet').textContent='$'+sum('net').toFixed(2);document.getElementById('selectedNetworks').textContent='Networks: '+(networks.join(', ')||'—');document.getElementById('selectedAssets').textContent='Assets: '+(assets.join(', ')||'—');document.querySelectorAll('.review-selected').forEach(b=>b.disabled=!rows.length);document.getElementById('selectionScope').value='selected';
}
document.querySelectorAll('.withdrawal-select').forEach(c=>c.addEventListener('change',()=>{document.querySelectorAll('.withdrawal-select[value="'+CSS.escape(c.value)+'"]').forEach(peer=>peer.checked=c.checked);updateSelectionSummary();}));
function selectCurrentPage(){document.querySelectorAll('.withdrawal-select').forEach(c=>c.checked=true);updateSelectionSummary();}
function reviewOne(id){document.querySelectorAll('.withdrawal-select').forEach(c=>c.checked=c.value===String(id));updateSelectionSummary();document.getElementById('batchSelectionForm').requestSubmit();}
function openWModal(id,action){
  document.getElementById('w-id').value=id;
  document.getElementById('w-action').value=action;
  document.getElementById('w-tx-row').style.display=action==='complete'?'block':'none';
  document.getElementById('w-reason-row').style.display=action==='reject'?'block':'none';
  document.getElementById('w-notes-row').style.display=action==='reject'?'none':'block';
  const btn=document.getElementById('w-submit-btn');
  const titles={approve:'Approve Withdrawal #',complete:'Complete Withdrawal #',reject:'Reject Withdrawal #'};
  const classes={approve:'btn btn-green',complete:'btn btn-blue',reject:'btn btn-red'};
  const icons={approve:'thumbs-up',complete:'check-double',reject:'ban'};
  document.getElementById('w-modal-title').textContent=titles[action]+id;
  btn.className=classes[action];
  btn.innerHTML=`<i class="fa-solid fa-${icons[action]}"></i> ${action.charAt(0).toUpperCase()+action.slice(1)}`;
  openModal('wModal');
}
function fallbackWithdrawalCopy(text){
  const area=document.createElement('textarea');area.value=text;area.setAttribute('readonly','');
  area.style.position='fixed';area.style.opacity='0';document.body.appendChild(area);
  area.select();area.setSelectionRange(0,area.value.length);
  const copied=document.execCommand('copy');document.body.removeChild(area);
  if(!copied)throw new Error('Copy failed');
}
function toggleWithdrawalDetails(button,id){
  const row=document.getElementById('wd-detail-'+id);const open=row.hidden;
  row.hidden=!open;button.setAttribute('aria-expanded',String(open));
  button.innerHTML=open?'<i class="fa-solid fa-eye-slash"></i> Hide details':'<i class="fa-solid fa-eye"></i> View details';
}
function copyWithdrawalValue(button){
  const text=button.dataset.copy||'';
  const request=navigator.clipboard&&window.isSecureContext?navigator.clipboard.writeText(text):Promise.resolve().then(()=>fallbackWithdrawalCopy(text));
  request.then(()=>showToast(button.dataset.copyMessage||'Copied','green')).catch(()=>showToast('Could not copy. Please copy manually.','red'));
}
</script>
<?php include '_layout_end.php'; ?>
