<?php
if (!isset($page_title)) $page_title = 'Admin';
if (!isset($active_nav)) $active_nav = '';
if (!isset($topbar_actions)) $topbar_actions = '';
global $pdo;

$admin_shell = ['deposits' => 0, 'withdrawals' => 0, 'alerts' => 0, 'messages' => 0];
$admin_alert_items = [];
try {
    $admin_shell['deposits'] = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
    $admin_shell['withdrawals'] = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
    $admin_shell['alerts'] = (int)$pdo->query("SELECT COUNT(*) FROM ledger_security_alerts WHERE status='open'")->fetchColumn();
    $admin_shell['messages'] = (int)$pdo->query("SELECT COUNT(*) FROM user_messages WHERE is_read=0")->fetchColumn();
    $admin_alert_items = $pdo->query("SELECT alert_type,severity,created_at FROM ledger_security_alerts WHERE status='open' ORDER BY FIELD(severity,'critical','warning','info'),created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
$admin_notification_total = $admin_shell['deposits'] + $admin_shell['withdrawals'] + $admin_shell['alerts'] + $admin_shell['messages'];
$environment = defined('APP_ENV') ? APP_ENV : 'production';
$freeze_active = get_setting('emergency_treasury_freeze', '0') === '1';
$treasury_active = get_setting('direct_payouts_enabled', '0') === '1';

$nav_groups = [
  ['label'=>'Workspace','icon'=>'fa-grid-2','items'=>[
    ['dashboard.php','dashboard','fa-gauge-high','Dashboard',0],
    ['users.php','users','fa-users','Users',0],
  ]],
  ['label'=>'Money movement','icon'=>'fa-money-bill-transfer','items'=>[
    ['deposits.php','deposits','fa-arrow-down-to-line','Deposits',$admin_shell['deposits']],
    ['withdrawals.php','withdrawals','fa-arrow-up-from-line','Withdrawals',$admin_shell['withdrawals']],
    ['treasury_wallet.php','treasury','fa-vault','Treasury',0],
    ['commissions.php','commissions','fa-percent','Commissions',0],
  ]],
  ['label'=>'Products','icon'=>'fa-layer-group','items'=>[
    ['svip_tiers.php','svip','fa-crown','VIP catalogue',0],
  ]],
  ['label'=>'Communication','icon'=>'fa-message','items'=>[
    ['announcements.php','announcements','fa-bullhorn','Announcements',0],
    ['messages.php','messages','fa-envelope','User messages',$admin_shell['messages']],
  ]],
  ['label'=>'Operations','icon'=>'fa-shield-halved','items'=>[
    ['activity_logs.php','logs','fa-clock-rotate-left','Activity logs',0],
    ['security.php','security','fa-shield-halved','Security',$admin_shell['alerts']],
    ['settings.php','settings','fa-sliders','Settings',0],
  ]],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,viewport-fit=cover">
<title><?php echo htmlspecialchars($page_title); ?> - Vertex Group Admin</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(versioned_asset_url('vendor/fontawesome/css/all.min.css'),ENT_QUOTES);?>">
<link rel="stylesheet" href="<?php echo htmlspecialchars(versioned_asset_url('css/admin-base.css'),ENT_QUOTES);?>">
<link rel="stylesheet" href="<?php echo htmlspecialchars(versioned_asset_url('css/admin-pages.css'),ENT_QUOTES);?>">
<link rel="stylesheet" href="<?php echo htmlspecialchars(versioned_asset_url('css/admin-theme.css'),ENT_QUOTES);?>">
<link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars(asset_url('images/brand/favicon.svg'));?>">
</head>
<body class="admin-body"><div class="admin-app">
<div class="drawer-overlay" id="drawerOverlay" data-close-sidebar></div>

<aside class="admin-sidebar sidebar" id="sidebar" aria-label="Admin navigation">
  <div class="sb-brand">
    <a href="dashboard.php" class="sb-brand-link" aria-label="Vertex Group admin home">
      <span class="sb-mark"><i class="fa-solid fa-chart-simple"></i></span>
      <span class="sb-brand-copy"><strong>Vertex Group</strong><small>Administration</small></span>
    </a>
    <button type="button" class="icon-btn sb-collapse" id="sidebarCollapse" aria-label="Collapse sidebar" title="Collapse sidebar"><i class="fa-solid fa-angles-left"></i></button>
  </div>

  <nav class="sb-nav">
    <?php foreach($nav_groups as $group): $group_active=false; foreach($group['items'] as $item){if($active_nav===$item[1]){$group_active=true;break;}} ?>
    <section class="nav-group <?php echo $group_active?'open':'';?>" data-nav-group>
      <button type="button" class="nav-group-toggle" aria-expanded="<?php echo $group_active?'true':'false';?>">
        <span><i class="fa-solid <?php echo $group['icon'];?>"></i><?php echo htmlspecialchars($group['label']);?></span>
        <i class="fa-solid fa-chevron-down nav-chevron"></i>
      </button>
      <div class="nav-group-items">
        <?php foreach($group['items'] as $item): ?>
        <a href="<?php echo $item[0];?>" class="nav-link <?php echo $active_nav===$item[1]?'active':'';?>" <?php echo $active_nav===$item[1]?'aria-current="page"':'';?>>
          <i class="fa-solid <?php echo $item[2];?>"></i><span><?php echo htmlspecialchars($item[3]);?></span>
          <?php if($item[4]>0):?><span class="nav-badge"><?php echo $item[4]>99?'99+':$item[4];?></span><?php endif;?>
        </a>
        <?php endforeach;?>
      </div>
    </section>
    <?php endforeach;?>
  </nav>

  <div class="sb-footer">
    <div class="sb-admin">
      <span class="sb-avatar"><?php echo strtoupper(substr((string)($_SESSION['admin_username']??'A'),0,1));?></span>
      <span class="sb-admin-copy"><strong><?php echo htmlspecialchars($_SESSION['admin_username']??'Admin');?></strong><small>Super administrator</small></span>
      <a href="logout.php" class="icon-btn" title="Sign out" aria-label="Sign out"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </div>
  </div>
</aside>

<div class="admin-shell main" id="adminMain">
  <header class="admin-header topbar">
    <div class="tb-left">
      <button type="button" class="icon-btn tb-menu" id="sidebarOpen" aria-label="Open navigation"><i class="fa-solid fa-bars"></i></button>
      <div class="tb-heading"><span class="tb-kicker">Admin console</span><h1><?php echo htmlspecialchars($page_title);?></h1></div>
    </div>
    <div class="tb-search-wrap">
      <button type="button" class="global-search-trigger" id="globalSearchTrigger"><i class="fa-solid fa-magnifying-glass"></i><span>Search admin</span><kbd>Ctrl K</kbd></button>
    </div>
    <div class="tb-right">
      <span class="status-chip env-chip"><i class="fa-solid fa-code-branch"></i><?php echo htmlspecialchars(ucfirst($environment));?></span>
      <a href="security.php" class="status-chip <?php echo $freeze_active?'danger':'success';?>" title="Emergency freeze status"><i class="fa-solid fa-snowflake"></i><span><?php echo $freeze_active?'Frozen':'Live';?></span></a>
      <a href="treasury_wallet.php" class="status-chip <?php echo $treasury_active?'success':'warning';?>" title="Treasury payout status"><i class="fa-solid fa-vault"></i><span>Treasury</span></a>
      <span class="status-chip time-chip" id="adminClock" title="Current local time"><i class="fa-regular fa-clock"></i><span><?php echo date('H:i');?></span></span>
      <button type="button" class="icon-btn notification-trigger <?php echo $admin_shell['alerts']>0?'has-alerts':'';?>" id="notificationTrigger" aria-label="Open notifications" aria-expanded="false"><i class="fa-regular fa-bell"></i><?php if($admin_notification_total):?><span class="notification-count"><?php echo min(99,$admin_notification_total);?></span><?php endif;?></button>
      <button type="button" class="icon-btn" id="themeToggle" aria-label="Change color theme" title="Change theme"><i class="fa-solid fa-circle-half-stroke"></i></button>
      <div class="profile-menu-wrap"><button type="button" class="profile-trigger" id="profileTrigger" aria-expanded="false"><span><?php echo strtoupper(substr((string)($_SESSION['admin_username']??'A'),0,1));?></span><i class="fa-solid fa-chevron-down"></i></button><div class="profile-menu" id="profileMenu" hidden><div class="profile-menu-head"><strong><?php echo htmlspecialchars($_SESSION['admin_username']??'Admin');?></strong><small>Super administrator</small></div><a href="settings.php"><i class="fa-solid fa-gear"></i>Settings</a><a href="security.php"><i class="fa-solid fa-shield-halved"></i>Security</a><a href="logout.php" class="danger"><i class="fa-solid fa-arrow-right-from-bracket"></i>Sign out</a></div></div>
      <?php echo $topbar_actions;?>
    </div>
  </header>

  <main class="admin-main content" id="mainContent" tabindex="-1"><div class="admin-content">
    <?php if($admin_shell['alerts']>0):?><a class="security-strip <?php echo $admin_alert_items&&$admin_alert_items[0]['severity']==='critical'?'critical':'';?>" href="security.php"><span><i class="fa-solid fa-shield-halved"></i><strong><?php echo $admin_shell['alerts'];?> security alert<?php echo $admin_shell['alerts']===1?'':'s';?></strong> require review</span><i class="fa-solid fa-arrow-right"></i></a><?php endif;?>

<div class="toast" id="__toast" role="status" aria-live="polite"></div>

<aside class="notification-panel" id="notificationPanel" aria-label="Admin notifications" aria-hidden="true">
  <div class="panel-head"><div><span class="eyebrow">Operations</span><h2>Notifications</h2></div><button type="button" class="icon-btn" data-close-notifications aria-label="Close notifications"><i class="fa-solid fa-xmark"></i></button></div>
  <div class="notification-summary">
    <a href="security.php"><i class="fa-solid fa-shield-halved"></i><span><strong><?php echo $admin_shell['alerts'];?></strong> Security</span></a>
    <a href="deposits.php?status=pending"><i class="fa-solid fa-arrow-down"></i><span><strong><?php echo $admin_shell['deposits'];?></strong> Deposits</span></a>
    <a href="withdrawals.php?status=pending"><i class="fa-solid fa-arrow-up"></i><span><strong><?php echo $admin_shell['withdrawals'];?></strong> Withdrawals</span></a>
    <a href="messages.php"><i class="fa-solid fa-envelope"></i><span><strong><?php echo $admin_shell['messages'];?></strong> Messages</span></a>
  </div>
  <div class="panel-section-title">Recent security alerts</div>
  <div class="notification-list">
    <?php foreach($admin_alert_items as $alert):?><a href="security.php" class="notification-item"><span class="severity-dot <?php echo htmlspecialchars($alert['severity']);?>"></span><span><strong><?php echo htmlspecialchars(ucwords(str_replace('_',' ',$alert['alert_type'])));?></strong><small><?php echo htmlspecialchars(date('M d, H:i',strtotime($alert['created_at'])));?></small></span><i class="fa-solid fa-chevron-right"></i></a><?php endforeach;?>
    <?php if(!$admin_alert_items):?><div class="empty-state compact"><i class="fa-regular fa-circle-check"></i><strong>All clear</strong><span>No open security alerts.</span></div><?php endif;?>
  </div>
</aside>

<div class="command-overlay" id="commandOverlay" aria-hidden="true">
  <div class="command-dialog" role="dialog" aria-modal="true" aria-labelledby="commandTitle">
    <div class="command-input"><i class="fa-solid fa-magnifying-glass"></i><input id="commandSearch" type="search" placeholder="Search users, payments, messages, and pages" autocomplete="off" aria-label="Search admin"><kbd>Esc</kbd></div>
    <div class="command-body"><div class="command-label" id="commandTitle">Quick navigation</div><div id="commandResults" class="command-results"></div></div>
  </div>
</div>

<?php
$admin_nav_payload = array_merge(...array_map(fn($g)=>array_map(fn($i)=>['url'=>$i[0],'label'=>$i[3],'icon'=>$i[2]],$g['items']),$nav_groups));
?>
