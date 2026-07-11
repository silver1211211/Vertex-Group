<?php
require_once __DIR__ . '/../config.php';
require_admin();
global $pdo;
$page_title = 'VIP Plans'; $active_nav = 'svip';

// ── Vertex Group VIP 1-16 investment-plan rebuild ──
// This form now edits the new investment-plan fields (minimum
// investment, return percentage, duration in hours, display order,
// display name, status). The legacy task-oriented columns
// (daily_tasks_limit, task_profit_per_completion, max_daily_profit,
// contract_duration_days) are intentionally no longer shown here —
// user/dashboard.php (out of scope for this task) still reads them
// for its own VIP status card, so their stored values are left
// completely untouched on every edit. New tiers created from this
// form get a harmless 0.00/legacy placeholder for those NOT NULL
// columns since nothing new reads them.

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'save_tier') {
        $id = (int)($_POST['tier_id'] ?? 0);
        $data = [
            'svip_level'                   => (int)$_POST['svip_level'],
            'display_name'                 => trim($_POST['display_name'] ?? '') !== '' ? trim($_POST['display_name']) : null,
            'unlock_amount'                => (float)$_POST['unlock_amount'],
            'investment_return_percentage' => ((float)$_POST['return_percentage']) / 100,
            'duration_hours'                => max(1, (int)$_POST['duration_hours']),
            'display_order'                => (int)$_POST['display_order'],
            'status'                       => in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'inactive',
        ];

        // Reject duplicate VIP levels (excluding the row being edited).
        $dupCheck = $pdo->prepare("SELECT id FROM svip_tiers WHERE svip_level = ? AND id != ?");
        $dupCheck->execute([$data['svip_level'], $id]);
        if ($dupCheck->fetch()) {
            $err = "VIP level {$data['svip_level']} already exists. Choose a different level.";
        } elseif ($id > 0) {
            $pdo->prepare("
                UPDATE svip_tiers
                SET svip_level = ?, display_name = ?, unlock_amount = ?,
                    investment_return_percentage = ?, duration_hours = ?,
                    display_order = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ")->execute([
                $data['svip_level'], $data['display_name'], $data['unlock_amount'],
                $data['investment_return_percentage'], $data['duration_hours'],
                $data['display_order'], $data['status'], $id,
            ]);
            log_activity($_SESSION['admin_id'], 'svip_tier_update', "Updated VIP tier ID {$id} level {$data['svip_level']}");
            $msg = 'VIP plan updated successfully';
        } else {
            $pdo->prepare("
                INSERT INTO svip_tiers
                  (svip_level, display_name, unlock_amount, investment_return_percentage, duration_hours,
                   display_order, status, max_daily_profit, daily_tasks_limit, task_profit_per_completion,
                   contract_duration_days, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, 0, 0.00, 0, NOW(), NOW())
            ")->execute([
                $data['svip_level'], $data['display_name'], $data['unlock_amount'],
                $data['investment_return_percentage'], $data['duration_hours'],
                $data['display_order'], $data['status'],
            ]);
            log_activity($_SESSION['admin_id'], 'svip_tier_create', "Created VIP tier level {$data['svip_level']}");
            $msg = 'VIP plan created successfully';
        }
    } elseif ($act === 'delete_tier') {
        $id = (int)$_POST['tier_id'];
        $level = $pdo->prepare("SELECT svip_level FROM svip_tiers WHERE id = ?");
        $level->execute([$id]);
        $svipLevel = $level->fetchColumn();

        $refCheck = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE svip_level = ?");
        $refCheck->execute([$svipLevel]);
        $refCount = (int)$refCheck->fetchColumn();

        if ($refCount > 0) {
            // Referenced by real investment history — deactivate instead
            // of destructively deleting, per the approved safety rule.
            $pdo->prepare("UPDATE svip_tiers SET status = 'inactive', updated_at = NOW() WHERE id = ?")->execute([$id]);
            log_activity($_SESSION['admin_id'], 'svip_tier_deactivate', "Deactivated (not deleted) VIP tier ID {$id} level {$svipLevel} — referenced by {$refCount} investment(s)");
            $msg = "VIP {$svipLevel} is referenced by {$refCount} investment record(s), so it was deactivated instead of deleted.";
        } else {
            $pdo->prepare("DELETE FROM svip_tiers WHERE id = ?")->execute([$id]);
            log_activity($_SESSION['admin_id'], 'svip_tier_delete', "Deleted VIP tier ID {$id} level {$svipLevel}");
            $msg = 'VIP plan deleted';
        }
    } elseif ($act === 'toggle_status') {
        $id = (int)$_POST['tier_id'];
        $cur = $pdo->prepare("SELECT status FROM svip_tiers WHERE id = ?");
        $cur->execute([$id]);
        $new = $cur->fetchColumn() === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE svip_tiers SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$new, $id]);
        $msg = "VIP plan status set to {$new}";
    }
}

$tiers = $pdo->query("SELECT * FROM svip_tiers ORDER BY display_order ASC, svip_level ASC")->fetchAll(PDO::FETCH_ASSOC);
$topbar_actions = '<button class="tb-chip primary" onclick="openTierModal(0)"><i class="fa-solid fa-plus"></i> <span class="hide-xs">Add Plan</span></button>';
include '_layout.php';
?>

<style>
.hide-xs{}
.svip-card-list{display:none;}
.svip-card-item{
  background:var(--card-bg);border:1px solid var(--border);border-radius:var(--r2);
  padding:14px;margin-bottom:10px;
}
.svip-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;}
.svip-level-badge{display:flex;align-items:center;gap:10px;}
.svip-level-num{
  width:40px;height:40px;border-radius:10px;background:var(--gg);
  border:1px solid var(--border2);display:flex;align-items:center;justify-content:center;
  font-family:'Urbane','Barlow',sans-serif;font-size:20px;font-weight:900;color:var(--gp);
}
.svip-card-name{font-size:16px;font-weight:800;color:var(--tp);}
.svip-stat-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;}
.svip-stat{background:#F8F9FA;border:1px solid var(--border);border-radius:var(--r);padding:8px 10px;}
.svip-stat-label{font-size:9px;font-weight:800;color:var(--tl);text-transform:uppercase;letter-spacing:.1em;margin-bottom:3px;}
.svip-stat-val{font-size:14px;font-weight:700;color:var(--tp);}
.svip-card-actions{display:flex;gap:8px;}
.svip-card-actions .btn{flex:1;justify-content:center;}
.legacy-note{font-size:11px;color:var(--tl);margin-top:10px;padding:10px 12px;background:var(--gg);border-radius:var(--r);border:1px dashed var(--border2);}

@media(max-width:640px){
  .svip-table-wrap{display:none;}
  .svip-card-list{display:block;}
  .hide-xs{display:none;}
}
</style>

<?php if ($msg): ?><div class="alert alert-green"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-red"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<!-- Desktop table -->
<div class="card svip-table-wrap">
  <div class="card-head">
    <div class="card-title"><i class="fa-solid fa-layer-group"></i> VIP Plan Configuration</div>
    <button class="btn btn-green btn-sm" onclick="openTierModal(0)"><i class="fa-solid fa-plus"></i> Add New Plan</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Order</th><th>Level</th><th>Name</th><th>Min. Investment</th><th>Return</th><th>Profit / 18h</th><th>Duration</th><th>Status</th><th>Investments</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($tiers as $t):
        $rate = (float)$t['investment_return_percentage'];
        $profit = round((float)$t['unlock_amount'] * $rate, 2);
        $invCount = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE svip_level = ?");
        $invCount->execute([$t['svip_level']]);
        $invCount = (int)$invCount->fetchColumn();
    ?>
    <tr>
      <td><?php echo (int)$t['display_order']; ?></td>
      <td><div style="display:flex;align-items:center;gap:8px;"><div style="width:32px;height:32px;border-radius:8px;background:var(--gg);border:1px solid var(--border2);display:flex;align-items:center;justify-content:center;font-family:'Urbane','Barlow',sans-serif;font-size:15px;font-weight:900;color:var(--gp);"><?php echo (int)$t['svip_level']; ?></div><strong>VIP <?php echo (int)$t['svip_level']; ?></strong><?php echo (int)$t['svip_level'] === 0 ? ' <span class="badge b-red" style="margin-left:4px;">not a plan</span>' : ''; ?></div></td>
      <td><?php echo htmlspecialchars($t['display_name'] ?: '—'); ?></td>
      <td class="text-amber"><strong>$<?php echo number_format($t['unlock_amount'], 2); ?></strong></td>
      <td class="text-green"><strong><?php echo rtrim(rtrim(number_format($rate * 100, 2), '0'), '.'); ?>%</strong></td>
      <td class="text-green">$<?php echo number_format($profit, 2); ?></td>
      <td><?php echo (int)$t['duration_hours']; ?>h</td>
      <td>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="tier_id" value="<?php echo $t['id']; ?>">
          <input type="hidden" name="action" value="toggle_status">
          <button type="submit" class="badge <?php echo $t['status'] === 'active' ? 'b-green' : 'b-red'; ?>" style="cursor:pointer;border:none;font-family:'Urbane','Barlow',sans-serif;">
            <i class="fa-solid fa-<?php echo $t['status'] === 'active' ? 'circle-check' : 'circle-xmark'; ?>"></i> <?php echo ucfirst($t['status']); ?>
          </button>
        </form>
      </td>
      <td><?php echo number_format($invCount); ?></td>
      <td>
        <div class="flex gap-8">
          <button class="btn btn-ghost btn-xs" onclick='openTierModal(<?php echo $t["id"]; ?>,<?php echo htmlspecialchars(json_encode($t), ENT_QUOTES); ?>)'><i class="fa-solid fa-pen"></i> Edit</button>
          <form method="POST" style="display:inline;" onsubmit="return confirm(<?php echo $invCount > 0 ? "'This plan has {$invCount} investment record(s) — it will be deactivated, not deleted. Continue?'" : "'Delete VIP {$t['svip_level']}?'"; ?>)">
            <input type="hidden" name="tier_id" value="<?php echo $t['id']; ?>">
            <input type="hidden" name="action" value="delete_tier">
            <button class="btn btn-red btn-xs"><i class="fa-solid fa-trash"></i></button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; if (empty($tiers)): ?><tr class="empty-row"><td colspan="10"><i class="fa-solid fa-layer-group"></i> No VIP plans configured yet</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <div class="legacy-note"><i class="fa-solid fa-circle-info"></i> VIP 0 is the default "no active investment" state, not a purchasable plan — it never appears on the user Investment Plans page regardless of its status here.</div>
</div>

<!-- Mobile card list -->
<div class="svip-card-list">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <span style="font-size:13px;font-weight:700;color:var(--ts);"><?php echo count($tiers); ?> plans configured</span>
    <button class="btn btn-green btn-sm" onclick="openTierModal(0)"><i class="fa-solid fa-plus"></i> Add Plan</button>
  </div>
  <?php if (empty($tiers)): ?>
  <div class="card" style="text-align:center;padding:30px;color:var(--tl);">
    <i class="fa-solid fa-layer-group" style="font-size:24px;margin-bottom:8px;display:block;"></i>No plans configured yet
  </div>
  <?php endif; ?>
  <?php foreach ($tiers as $t):
      $rate = (float)$t['investment_return_percentage'];
      $profit = round((float)$t['unlock_amount'] * $rate, 2);
      $invCount = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE svip_level = ?");
      $invCount->execute([$t['svip_level']]);
      $invCount = (int)$invCount->fetchColumn();
  ?>
  <div class="svip-card-item">
    <div class="svip-card-header">
      <div class="svip-level-badge">
        <div class="svip-level-num"><?php echo (int)$t['svip_level']; ?></div>
        <div>
          <div class="svip-card-name">VIP <?php echo (int)$t['svip_level']; ?><?php echo $t['display_name'] ? ' · ' . htmlspecialchars($t['display_name']) : ''; ?></div>
          <div style="font-size:11px;color:var(--tl);"><?php echo number_format($invCount); ?> investments</div>
        </div>
      </div>
      <form method="POST">
        <input type="hidden" name="tier_id" value="<?php echo $t['id']; ?>">
        <input type="hidden" name="action" value="toggle_status">
        <button type="submit" class="badge <?php echo $t['status'] === 'active' ? 'b-green' : 'b-red'; ?>" style="cursor:pointer;border:none;font-family:'Urbane','Barlow',sans-serif;min-height:30px;padding:4px 10px;">
          <i class="fa-solid fa-<?php echo $t['status'] === 'active' ? 'circle-check' : 'circle-xmark'; ?>"></i> <?php echo ucfirst($t['status']); ?>
        </button>
      </form>
    </div>
    <div class="svip-stat-grid">
      <div class="svip-stat"><div class="svip-stat-label">Min. Investment</div><div class="svip-stat-val text-amber">$<?php echo number_format($t['unlock_amount'], 2); ?></div></div>
      <div class="svip-stat"><div class="svip-stat-label">Return</div><div class="svip-stat-val text-green"><?php echo rtrim(rtrim(number_format($rate * 100, 2), '0'), '.'); ?>%</div></div>
      <div class="svip-stat"><div class="svip-stat-label">Profit / 18h</div><div class="svip-stat-val text-green">$<?php echo number_format($profit, 2); ?></div></div>
      <div class="svip-stat"><div class="svip-stat-label">Duration</div><div class="svip-stat-val"><?php echo (int)$t['duration_hours']; ?>h</div></div>
    </div>
    <div class="svip-card-actions">
      <button class="btn btn-ghost btn-sm" onclick='openTierModal(<?php echo $t["id"]; ?>,<?php echo htmlspecialchars(json_encode($t), ENT_QUOTES); ?>)'>
        <i class="fa-solid fa-pen"></i> Edit
      </button>
      <form method="POST" onsubmit="return confirm(<?php echo $invCount > 0 ? "'This plan has {$invCount} investment record(s) — it will be deactivated, not deleted. Continue?'" : "'Delete this plan?'"; ?>)" style="flex:1;">
        <input type="hidden" name="tier_id" value="<?php echo $t['id']; ?>">
        <input type="hidden" name="action" value="delete_tier">
        <button class="btn btn-red btn-sm w-full"><i class="fa-solid fa-trash"></i> Delete</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Tier Modal -->
<div class="modal-overlay" id="tierModal" onclick="if(event.target===this)closeModal('tierModal')">
  <div class="modal modal-lg">
    <div class="modal-head">
      <div class="modal-title"><i class="fa-solid fa-layer-group"></i> <span id="tm-title">Add VIP Plan</span></div>
      <button class="modal-close" onclick="closeModal('tierModal')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="save_tier">
        <input type="hidden" name="tier_id" id="tm-id" value="0">
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label"><i class="fa-solid fa-layer-group"></i> VIP Level</label><input type="number" name="svip_level" id="tm-level" class="form-control" min="1" placeholder="1" required></div>
          <div class="form-group"><label class="form-label"><i class="fa-solid fa-tag"></i> Display Name (optional)</label><input type="text" name="display_name" id="tm-name" class="form-control" placeholder="e.g. Starter"></div>
          <div class="form-group"><label class="form-label"><i class="fa-solid fa-sack-dollar"></i> Minimum Investment (USDT)</label><input type="number" name="unlock_amount" id="tm-unlock" class="form-control" step="0.01" placeholder="10.00" required></div>
          <div class="form-group"><label class="form-label"><i class="fa-solid fa-percent"></i> Return Percentage (%)</label><input type="number" name="return_percentage" id="tm-rate" class="form-control" step="0.01" placeholder="4" required></div>
          <div class="form-group"><label class="form-label"><i class="fa-regular fa-clock"></i> Duration (hours)</label><input type="number" name="duration_hours" id="tm-hours" class="form-control" min="1" placeholder="18" required></div>
          <div class="form-group"><label class="form-label"><i class="fa-solid fa-arrow-down-1-9"></i> Display Order</label><input type="number" name="display_order" id="tm-order" class="form-control" placeholder="1" required></div>
        </div>
        <div class="form-group"><label class="form-label">Status</label>
          <select name="status" id="tm-status" class="form-control">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div id="tm-calc" style="background:var(--gg);border:1px solid var(--border2);border-radius:var(--r);padding:12px;font-size:12px;color:var(--ts);display:none;">
          <strong style="color:var(--tp);">Profit after 18 hours:</strong>
          <span id="tm-total-profit" style="color:var(--gp);font-weight:800;font-size:15px;margin-left:8px;"></span>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('tierModal')">Cancel</button>
        <button type="submit" class="btn btn-green"><i class="fa-solid fa-check"></i> Save Plan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openTierModal(id, data){
  document.getElementById('tm-title').textContent = id > 0 ? 'Edit VIP Plan' : 'Add New VIP Plan';
  document.getElementById('tm-id').value = id || 0;
  document.getElementById('tm-level').value = data ? data.svip_level : '';
  document.getElementById('tm-name').value = data ? (data.display_name || '') : '';
  document.getElementById('tm-unlock').value = data ? data.unlock_amount : '';
  document.getElementById('tm-rate').value = data ? (parseFloat(data.investment_return_percentage) * 100) : '';
  document.getElementById('tm-hours').value = data ? data.duration_hours : 18;
  document.getElementById('tm-order').value = data ? data.display_order : '';
  document.getElementById('tm-status').value = data ? data.status : 'active';
  calcProfit();
  openModal('tierModal');
}
function calcProfit(){
  const principal = parseFloat(document.getElementById('tm-unlock').value) || 0;
  const rate = (parseFloat(document.getElementById('tm-rate').value) || 0) / 100;
  const total = principal * rate;
  const el = document.getElementById('tm-calc');
  const tp = document.getElementById('tm-total-profit');
  if (total > 0){ el.style.display = 'block'; tp.textContent = '$' + total.toFixed(2) + ' USDT'; }
  else { el.style.display = 'none'; }
}
['tm-unlock', 'tm-rate'].forEach(function(id){ const el = document.getElementById(id); if (el) el.addEventListener('input', calcProfit); });
</script>
<?php include '_layout_end.php'; ?>
