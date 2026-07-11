<?php
if (!isset($page_title))  $page_title  = 'Admin';
if (!isset($active_nav))  $active_nav  = '';
if (!isset($topbar_actions)) $topbar_actions = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title><?php echo htmlspecialchars($page_title); ?> — Vertex Group Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<!-- PHASE B10: shared admin CSS, extracted verbatim from the <style> block that used to be inline here -->
<link rel="stylesheet" href="../public/assets/css/admin-base.css">
<!-- Page-specific overrides for pages that need them continue to be
     declared inline in each admin/*.php file's own <style> block,
     further down the document — they still load after admin-base.css,
     preserving the exact cascade order/specificity they had before. -->
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<div class="drawer-overlay" id="drawerOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-icon"><i class="fa-solid fa-chart-line"></i></div>
    <div><div class="sb-logo-text">Vertex Group</div><div class="sb-logo-sub">Operations</div></div>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Overview</div>
    <a href="dashboard.php" class="nav-link <?php echo $active_nav==='dashboard'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    <div class="sb-section">Users</div>
    <a href="users.php" class="nav-link <?php echo $active_nav==='users'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-users"></i> All Users</a>
    <!-- PHASE A9: Crawl Control nav link hidden — feature retired, page kept at crawl_control.php for stale bookmarks -->
    <div class="sb-section">Finance</div>
    <a href="deposits.php" class="nav-link <?php echo $active_nav==='deposits'?'active':''; ?>" onclick="closeSidebar()">
      <i class="fa-solid fa-arrow-down-to-line"></i> Deposits
      <?php global $pdo; try{$pd=(int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();if($pd>0)echo "<span class='nav-badge'>{$pd}</span>";}catch(Exception $e){} ?>
    </a>
    <a href="withdrawals.php" class="nav-link <?php echo $active_nav==='withdrawals'?'active':''; ?>" onclick="closeSidebar()">
      <i class="fa-solid fa-arrow-up-from-line"></i> Withdrawals
      <?php try{$pw=(int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();if($pw>0)echo "<span class='nav-badge'>{$pw}</span>";}catch(Exception $e){} ?>
    </a>
    <a href="treasury_wallet.php" class="nav-link <?php echo $active_nav==='treasury'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-wallet"></i> Treasury Wallet</a>
    <a href="commissions.php" class="nav-link <?php echo $active_nav==='commissions'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-percent"></i> Commissions</a>
    <div class="sb-section">VIP System</div>
    <a href="svip_tiers.php" class="nav-link <?php echo $active_nav==='svip'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-crown"></i> SVIP Tiers</a>
    <div class="sb-section">Communication</div>
    <a href="announcements.php" class="nav-link <?php echo $active_nav==='announcements'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
    <!-- PHASE A9: Reviews nav link hidden — feature unavailable (no backing tables), page kept at admin_reviews.php for stale bookmarks -->
    <a href="messages.php" class="nav-link <?php echo $active_nav==='messages'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-envelope"></i> User Messages</a>
    <div class="sb-section">System</div>
    <a href="activity_logs.php" class="nav-link <?php echo $active_nav==='logs'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-clock-rotate-left"></i> Activity Logs</a>
    <a href="settings.php" class="nav-link <?php echo $active_nav==='settings'?'active':''; ?>" onclick="closeSidebar()"><i class="fa-solid fa-gear"></i> Settings</a>
  </nav>
  <div class="sb-footer">
    <div class="sb-admin">
      <div class="sb-avatar"><i class="fa-solid fa-shield-halved"></i></div>
      <div><div class="sb-name"><?php echo htmlspecialchars($_SESSION['admin_username']??'Admin'); ?></div><div class="sb-role">Super Admin</div></div>
      <a href="logout.php" class="sb-logout" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
  </div>
</aside>

<nav class="bottom-nav">
  <div class="bn-inner">
    <a href="dashboard.php" class="bn-item <?php echo $active_nav==='dashboard'?'active':''; ?>"><i class="fa-solid fa-gauge-high"></i><span>Home</span></a>
    <a href="deposits.php" class="bn-item <?php echo $active_nav==='deposits'?'active':''; ?>">
      <i class="fa-solid fa-arrow-down-to-line"></i><span>Deposits</span>
      <?php try{$pd=(int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();if($pd>0)echo "<span class='bn-badge'>{$pd}</span>";}catch(Exception $e){} ?>
    </a>
    <a href="withdrawals.php" class="bn-item <?php echo $active_nav==='withdrawals'?'active':''; ?>">
      <i class="fa-solid fa-arrow-up-from-line"></i><span>Withdraw</span>
      <?php try{$pw=(int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();if($pw>0)echo "<span class='bn-badge'>{$pw}</span>";}catch(Exception $e){} ?>
    </a>
    <a href="users.php" class="bn-item <?php echo $active_nav==='users'?'active':''; ?>"><i class="fa-solid fa-users"></i><span>Users</span></a>
  </div>
</nav>

<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <button class="tb-hamburger" onclick="openSidebar()" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
      <div class="tb-title"><?php echo htmlspecialchars($page_title); ?></div>
    </div>
    <div class="tb-right">
      <?php echo $topbar_actions; ?>
      <span class="tb-chip tb-clock"><i class="fa-regular fa-clock"></i> <?php echo date('M d, H:i'); ?></span>
    </div>
  </header>
  <div class="content">

<div class="toast" id="__toast"></div>
<!-- PHASE B7: shared openModal()/closeModal(), identical behavior to what used to be defined inline here -->
<script src="../public/assets/js/modal.js"></script>
<script>
function showToast(msg,type='green'){
  const t=document.getElementById('__toast');
  t.className='toast toast-'+type+' show';
  const ic=type==='green'?'circle-check':type==='red'?'circle-xmark':'triangle-exclamation';
  t.innerHTML=`<i class="fa-solid fa-${ic}"></i> ${msg}`;
  clearTimeout(t._t);t._t=setTimeout(()=>t.classList.remove('show'),3400);
}
function openSidebar(){document.getElementById('sidebar').classList.add('open');document.getElementById('drawerOverlay').classList.add('open');document.body.style.overflow='hidden';}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('drawerOverlay').classList.remove('open');document.body.style.overflow='';}
(function(){
  let sx=0,sy=0;const sb=document.getElementById('sidebar');
  sb.addEventListener('touchstart',e=>{sx=e.touches[0].clientX;sy=e.touches[0].clientY;},{passive:true});
  sb.addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-sx;const dy=Math.abs(e.changedTouches[0].clientY-sy);if(dx<-40&&dy<30)closeSidebar();},{passive:true});
})();
document.addEventListener('keydown',e=>{
  if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.open').forEach(m=>{m.classList.remove('open');document.body.style.overflow='';});closeSidebar();}
});
</script>
