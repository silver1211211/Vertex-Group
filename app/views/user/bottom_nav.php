<?php
// app/views/user/bottom_nav.php
//
// PHASE B5 — shared bottom navigation, extracted from 7 near-identical
// copies (dashboard.php, vip.php, tasks.php, team.php, recharge.php,
// withdraw.php, profile.php). Confirmed byte-identical apart from two
// things, both preserved exactly rather than "corrected":
//   1. which link carries the `active` class
//   2. a trailing 90px spacer div that vip/tasks/team/recharge/withdraw
//      all had and dashboard/profile never had
//
// Usage:
//   $currentNav = 'dashboard'; // dashboard|tasks|team|vip|profile, or unset for none active
//   $bottomNavSpacer = true;   // optional, default false — set true to match pages that had the spacer before extraction
//   require __DIR__ . '/../app/views/user/bottom_nav.php';
//
// Routes and active-state behavior remain compatible with the Phase B extraction.
$currentNav = $currentNav ?? '';
?>
<!-- BOTTOM NAV -->
<div class="bnav">
  <a href="dashboard.php" class="nav-item<?php echo $currentNav === 'dashboard' ? ' active' : ''; ?>"><i class="fa-solid fa-house ni"></i><span>Home</span></a>
  <a href="tasks.php"     class="nav-item<?php echo $currentNav === 'tasks' ? ' active' : ''; ?>"><i class="fa-solid fa-chart-line ni"></i><span>Activity</span></a>
  <a href="team.php"      class="nav-item<?php echo $currentNav === 'team' ? ' active' : ''; ?>"><i class="fa-solid fa-users ni"></i><span>Team</span></a>
  <a href="vip.php"       class="nav-item<?php echo $currentNav === 'vip' ? ' active' : ''; ?>"><i class="fa-solid fa-crown ni"></i><span>VIP</span></a>
  <a href="profile.php"   class="nav-item<?php echo $currentNav === 'profile' ? ' active' : ''; ?>"><i class="fa-regular fa-circle-user ni"></i><span>Account</span></a>
</div>
<?php if (!empty($bottomNavSpacer)): ?>
<div style="height:90px;width:100%;display:block;pointer-events:none;flex-shrink:0;"></div>
<?php endif; ?>
