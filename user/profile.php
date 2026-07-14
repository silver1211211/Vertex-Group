<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
if (!$user || !is_array($user)) { session_destroy(); header('Location: login.php'); exit; }

$page_title = t('me', 'Account');

global $pdo;
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdrawals WHERE user_id = ? AND status = 'completed'");
$stmt->execute([$user['id']]);
$totalWithdrawn = (float) $stmt->fetchColumn();

$referral_link = rtrim(PLATFORM_URL, '/') . '/user/register.php?ref=' . rawurlencode($user['referral_code']);

$registeredAt = $user['created_at'] ?? $user['registration_date'] ?? null;
?>

<!DOCTYPE html>
<html lang="<?php echo get_language(); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no,viewport-fit=cover">
<title><?php echo $page_title; ?> — Vertex Group</title>
<link rel="icon" type="image/jpeg" href="images/img.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../public/assets/css/user-navigation.css">
<link rel="stylesheet" href="../public/assets/css/vertex-app-shell.css?v=2">
<style>
/* ══════════════════════════════════════════════════════════
   VERTEX GROUP — ACCOUNT PAGE
   Same token system as the redesigned dashboard/Investments/Team/VIP pages.
   ══════════════════════════════════════════════════════════ */
:root {
  --ink:      #0f172a;
  --ink-2:    #475569;
  --muted:    #64748b;
  --border:   #e2e8f0;
  --border-2: #eef2f7;
  --bg:       #f5f7fb;
  --surface:  #ffffff;
  --blue:     #2563eb;
  --blue-dk:  #1d4ed8;
  --hero:     #0f2a63;
  --green:    #15803d;
  --green-bg: #ecfdf3;
  --red:      #b91c1c;
  --red-bg:   #fef2f2;
  --nav-h:    70px;
  --top-h:    68px;
  --pad:      16px;
  --r-sm:     10px;
  --r-md:     14px;
  --r-lg:     20px;
  --r-xl:     26px;
  --sh-sm:    0 1px 2px rgba(15,23,42,.06);
  --sh-md:    0 10px 28px rgba(15,23,42,.08);
  --ease:     cubic-bezier(.25,1,.5,1);
  --spring:   cubic-bezier(.34,1.56,.64,1);
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { -webkit-text-size-adjust:100%; scroll-behavior:smooth; }

body {
  background: var(--bg);
  color: var(--ink);
  min-height: 100vh;
  padding-top: var(--top-h);
  padding-bottom: calc(var(--nav-h) + env(safe-area-inset-bottom,0px) + 24px);
  overflow-x: hidden;
}

@keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
@keyframes popIn  { from{transform:scale(.92);opacity:0} to{transform:scale(1);opacity:1} }
@keyframes slideUp{ from{transform:translateY(40px);opacity:0} to{transform:translateY(0);opacity:1} }
.anim { opacity:0; animation:fadeUp .45s var(--ease) forwards; }
@media(prefers-reduced-motion:reduce){ .anim{ animation:none!important; opacity:1; } }

.vx-shell { max-width:520px; margin:0 auto; }
@media (min-width:641px)  { .vx-shell { max-width:600px; } :root{ --pad:24px; } }
@media (min-width:641px) { .vx-shell { width:100%; max-width:640px !important; } }

/* ── TOPBAR ── */
.topbar { position:fixed; top:0; left:0; right:0; z-index:50; height:var(--top-h); background:var(--surface); border-bottom:1px solid var(--border); }
.vx-tb-inner { max-width:520px; margin:0 auto; height:100%; display:flex; flex-direction:column; justify-content:center; padding:0 var(--pad); }
@media (min-width:641px)  { .vx-tb-inner { max-width:600px; } }
@media (min-width:1024px) { .vx-tb-inner { max-width:900px; } }
.vx-tb-sub { font-size:11.5px; color:var(--muted); font-weight:600; }

/* ── SECTION ── */
.vx-section { padding:16px var(--pad) 0; }
.vx-section-head { margin-bottom:10px; }
.vx-section-head h2 { font-family:'Barlow',sans-serif; font-size:15px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; }

/* ── IDENTITY CARD ── */
.identity-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); padding:20px; box-shadow:var(--sh-sm); }
.identity-top { display:flex; align-items:center; gap:14px; }
.avatar {
  width:56px; height:56px; border-radius:16px; flex-shrink:0;
  background:var(--hero); color:#fff;
  display:flex; align-items:center; justify-content:center;
  font-family:'Barlow',sans-serif; font-size:22px; font-weight:800;
}
.avatar{background:linear-gradient(145deg,#1d4ed8,#0f2a63);font-size:0;box-shadow:0 10px 24px rgba(37,99,235,.22)}.avatar::before{content:'V';font-size:23px;font-weight:900;color:#fff}.identity-name{font-size:15px}.identity-email{font-size:12px;color:var(--ink-2);margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.identity-meta{display:flex;gap:12px;flex-wrap:wrap;margin-top:9px;font-size:10px;color:var(--muted)}
.ov-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}.ov-stat{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:15px}.ov-stat .ov-lbl{display:block;font-size:10px;text-transform:uppercase;font-weight:750;letter-spacing:.04em;color:var(--muted);margin-bottom:5px}.ov-stat .ov-val{font-size:17px}.fr-timeline{position:relative;padding-left:13px}.fr-timeline:before{content:'';position:absolute;left:18px;top:20px;bottom:20px;width:1px;background:var(--border)}.fr-timeline .fr-item{position:relative;margin-left:13px}.fr-description{font-size:10.5px;color:var(--ink-2);margin-top:3px}
.identity-info { min-width:0; flex:1; }
.identity-name { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.identity-id { font-size:11.5px; color:var(--muted); margin-top:2px; }
.identity-badges { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
.id-badge { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; }
.id-badge.status-active { background:var(--green-bg); color:var(--green); border:1px solid #bbf7d0; }
.id-badge.status-other { background:var(--red-bg); color:var(--red); border:1px solid #fecaca; }
.id-badge.vip { background:#eff6ff; color:var(--blue-dk); border:1px solid #dbeafe; }
.id-badge.vip.none { background:var(--bg); color:var(--muted); border:1px solid var(--border); }

/* ── BALANCE GRID ── */
.balance-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
.bal-cell { background:var(--bg); border:1px solid var(--border-2); border-radius:var(--r-md); padding:12px; }
.bal-val { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); word-break:break-word; }
.bal-lbl { font-size:10px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-top:3px; }

/* ── QUICK ACTIONS ── */
.qa-row { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.qa-btn {
  display:flex; align-items:center; justify-content:center; gap:9px;
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-md);
  padding:14px; font-size:13.5px; font-weight:800; color:var(--ink); text-decoration:none;
  box-shadow:var(--sh-sm);
}
.qa-btn.primary { background:var(--blue); border-color:var(--blue); color:#fff; }
.qa-btn i { font-size:15px; }

/* ── ROW CARD (section groups) ── */
.sg-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); overflow:hidden; box-shadow:var(--sh-sm); }
.sg-row {
  display:flex; align-items:center; gap:13px; width:100%;
  padding:14px 16px; border-bottom:1px solid var(--border-2);
  background:transparent; border-left:none; border-right:none; border-top:none;
  cursor:pointer; text-decoration:none; text-align:left;
}
.sg-row:last-child { border-bottom:none; }
.sg-row:active { background:var(--bg); }
.sg-row-icon { width:38px; height:38px; border-radius:11px; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:15px; background:#eff6ff; color:var(--blue); }
.sg-row-icon.red { background:var(--red-bg); color:var(--red); }
.sg-row-body { flex:1; min-width:0; }
.sg-row-title { font-size:14px; font-weight:700; color:var(--ink); }
.sg-row-sub { font-size:11.5px; color:var(--muted); margin-top:1px; }
.sg-row-arrow { color:var(--muted); font-size:13px; flex-shrink:0; }

/* ── REFERRAL CARD ── */
.refer-card { background:var(--hero); color:#fff; border-radius:var(--r-lg); padding:20px; }
.refer-title { font-family:'Barlow',sans-serif; font-size:15.5px; font-weight:800; margin-bottom:6px; }
.refer-sub { font-size:12px; color:rgba(255,255,255,.65); line-height:1.55; margin-bottom:14px; }
.refer-code { background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.14); border-radius:10px; padding:11px 14px; font-size:11.5px; color:rgba(255,255,255,.85); word-break:break-all; line-height:1.5; margin-bottom:12px; }
.refer-copy { width:100%; background:#fff; color:var(--hero); border:none; border-radius:10px; padding:13px; font-weight:800; font-size:13.5px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; }

/* ── SIGN OUT ── */
.signout-btn {
  width:100%; padding:14px; background:var(--surface); border:1px solid #fecaca; border-radius:var(--r-md);
  font-size:14px; font-weight:800; color:var(--red); cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:9px;
}
.signout-btn:active { background:var(--red-bg); }

/* ── SLIDE PAGES (Account Overview / Financial Records) ── */
.slide-page { position:fixed; inset:0; z-index:600; background:var(--bg); transform:translateX(100%); transition:transform .3s cubic-bezier(.4,0,.2,1); display:flex; flex-direction:column; overflow:hidden; }
.slide-page.open { transform:translateX(0); }
.sp-topbar { height:var(--top-h); background:var(--surface); display:flex; align-items:center; gap:12px; padding:0 16px; border-bottom:1px solid var(--border); flex-shrink:0; }
.sp-back { width:38px; height:38px; border:none; background:var(--bg); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:15px; color:var(--ink-2); cursor:pointer; flex-shrink:0; }
.sp-title { font-family:'Barlow',sans-serif; font-size:16.5px; font-weight:800; color:var(--ink); flex:1; }
.sp-body { flex:1; overflow-y:auto; padding:16px; width:100%; max-width:640px; margin:0 auto; }

.ov-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); padding:18px; box-shadow:var(--sh-sm); margin-bottom:16px; }
.ov-row { display:flex; justify-content:space-between; align-items:center; padding:11px 0; border-bottom:1px solid var(--border-2); }
.ov-row:last-child { border-bottom:none; }
.ov-lbl { font-size:12.5px; color:var(--ink-2); }
.ov-val { font-family:'Barlow',sans-serif; font-size:15px; font-weight:800; color:var(--ink); }

.fr-tabbar { display:flex; background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:4px; gap:4px; margin-bottom:14px; }
.fr-tab { flex:1; padding:9px 4px; background:transparent; border:none; border-radius:9px; font-size:11.5px; font-weight:800; color:var(--muted); cursor:pointer; }
.fr-tab.active { background:var(--blue); color:#fff; }
.fr-pane[hidden] { display:none; }

.fr-item { display:flex; align-items:center; gap:12px; background:var(--surface); border:1px solid var(--border); border-radius:var(--r-md); padding:13px 15px; margin-bottom:9px; box-shadow:var(--sh-sm); }
.fr-ic { width:36px; height:36px; border-radius:11px; background:var(--green-bg); color:var(--green); display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
.fr-ic.out { background:var(--red-bg); color:var(--red); }
.fr-info { flex:1; min-width:0; }
.fr-type { font-size:13.5px; font-weight:700; color:var(--ink); }
.fr-date { font-size:11px; color:var(--muted); margin-top:1px; }
.fr-amt { font-family:'Barlow',sans-serif; font-size:14.5px; font-weight:800; color:var(--green); flex-shrink:0; }
.fr-amt.out { color:var(--red); }
.status-pill { display:inline-flex; align-items:center; padding:1px 7px; border-radius:999px; font-size:9.5px; font-weight:800; text-transform:capitalize; margin-left:6px; }
.sp-completed { background:#eff6ff; color:var(--blue-dk); }
.sp-pending { background:#fffbeb; color:#b45309; }
.sp-failed { background:var(--red-bg); color:var(--red); }
.sp-other { background:var(--bg); color:var(--muted); }

.fr-subhead { font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; margin:14px 0 8px; }
.fr-subhead:first-child { margin-top:0; }

.vx-empty { padding:28px 20px; text-align:center; background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); }
.vx-empty-title { font-weight:800; color:var(--ink); margin-bottom:4px; font-size:14px; }
.vx-empty-sub { font-size:12.5px; color:var(--muted); line-height:1.5; }
.vx-loading { padding:28px; text-align:center; color:var(--muted); }
.vx-loading i { font-size:20px; color:var(--blue); animation:spin 1s linear infinite; }
@keyframes spin { to{ transform:rotate(360deg); } }
.vx-error { padding:20px; text-align:center; color:var(--red); background:var(--red-bg); border:1px solid #fecaca; border-radius:var(--r-md); font-size:12.5px; font-weight:600; }

/* ── CHANGE PASSWORD SHEET ── */
.cpw-overlay { position:fixed; inset:0; z-index:700; background:rgba(15,23,42,.5); display:none; align-items:flex-end; justify-content:center; }
.cpw-overlay.open { display:flex; animation:fadeIn .18s ease; }
.cpw-sheet { background:var(--surface); border-radius:24px 24px 0 0; width:100%; max-width:480px; padding:22px 20px calc(22px + env(safe-area-inset-bottom,0px)); animation:slideUp .3s var(--spring); max-height:90vh; overflow-y:auto; }
.cpw-handle { width:36px; height:4px; background:var(--border); border-radius:2px; margin:0 auto 18px; }
.cpw-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; }
.cpw-title { font-family:'Barlow',sans-serif; font-size:17px; font-weight:800; color:var(--ink); }
.cpw-close { width:34px; height:34px; border-radius:9px; background:var(--bg); border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:14px; color:var(--ink-2); }
.cpw-field { margin-bottom:14px; }
.cpw-label { font-size:11px; font-weight:700; color:var(--ink-2); margin-bottom:6px; display:block; }
.cpw-input-wrap { position:relative; }
.cpw-input { width:100%; padding:13px 44px 13px 14px; background:var(--bg); border:1px solid var(--border); border-radius:10px; font-size:14px; color:var(--ink); outline:none; }
.cpw-input:focus { border-color:var(--blue); background:var(--surface); box-shadow:0 0 0 3px #dbeafe; }
.cpw-toggle { position:absolute; right:6px; top:50%; transform:translateY(-50%); width:32px; height:32px; border:none; background:transparent; color:var(--muted); cursor:pointer; display:flex; align-items:center; justify-content:center; }
.cpw-hint { font-size:11px; color:var(--muted); margin-top:5px; }
.cpw-error-text { font-size:11.5px; color:var(--red); margin-top:5px; font-weight:600; }
.cpw-btn { width:100%; padding:14px; margin-top:6px; background:var(--blue); color:#fff; border:none; border-radius:10px; font-size:14px; font-weight:800; cursor:pointer; }
.cpw-btn:disabled { opacity:.6; cursor:not-allowed; }

/* ── SIGN OUT CONFIRM ── */
.cf-overlay { position:fixed; inset:0; z-index:700; background:rgba(15,23,42,.5); display:none; align-items:center; justify-content:center; padding:24px; }
.cf-overlay.open { display:flex; animation:fadeIn .18s ease; }
.cf-modal { background:var(--surface); border-radius:20px; width:100%; max-width:320px; overflow:hidden; box-shadow:0 28px 60px rgba(15,23,42,.18); animation:popIn .3s var(--spring); }
.cf-head { padding:26px 22px 0; text-align:center; }
.cf-icon { width:52px; height:52px; background:var(--red-bg); border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:20px; color:var(--red); margin:0 auto 12px; }
.cf-title { font-family:'Barlow',sans-serif; font-size:17px; font-weight:800; color:var(--ink); margin-bottom:6px; }
.cf-sub { font-size:12.5px; color:var(--ink-2); line-height:1.55; padding:0 6px; }
.cf-foot { display:flex; gap:10px; padding:18px 22px 22px; }
.cf-cancel { flex:1; padding:12px; background:var(--bg); border:1px solid var(--border); border-radius:10px; font-size:13px; font-weight:700; color:var(--ink-2); cursor:pointer; }
.cf-confirm { flex:1; padding:12px; background:var(--red); border:none; border-radius:10px; font-size:13px; font-weight:800; color:#fff; cursor:pointer; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+18px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:var(--ink); color:#fff; padding:12px 22px; border-radius:10px;
  font-size:13px; font-weight:700; display:flex; align-items:center; gap:8px;
  box-shadow:0 10px 30px rgba(15,23,42,.25); z-index:800; opacity:0; pointer-events:none;
  transition:all .3s var(--spring); white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok  { background:var(--green); }
.toast.err { background:var(--red); }
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<?php require __DIR__ . '/../app/views/user/topbar.php'; ?>

<main>
  <div class="vx-shell">

    <!-- IDENTITY -->
    <section class="vx-section anim">
      <div class="identity-card">
        <div class="identity-top">
          <div class="avatar" role="img" aria-label="Vertex account avatar"></div>
          <div class="identity-info">
            <div class="identity-name"><?php echo htmlspecialchars($user['username']); ?></div><div class="identity-email"><?php echo htmlspecialchars($user['email']??''); ?></div>
            <div class="identity-meta"><span>Member ID: <?php echo (int)$user['id']; ?></span><span>Joined: <?php echo $registeredAt?date('M Y',strtotime($registeredAt)):'—';?></span></div>
          </div>
        </div>
        <div class="identity-badges">
          <?php $status = $user['account_status'] ?? 'active'; ?>
          <span class="id-badge <?php echo $status === 'active' ? 'status-active' : 'status-other'; ?>">
            <i class="fa-solid fa-circle" style="font-size:6px;"></i> <?php echo htmlspecialchars(ucfirst($status)); ?>
          </span>
          <span class="id-badge vip none" id="identityVipBadge">No active VIP</span>
        </div>
        <div class="balance-grid">
          <div class="bal-cell"><div class="bal-val">$<?php echo number_format($user['balance'], 2); ?></div><div class="bal-lbl">Withdrawable Balance</div></div>
          <div class="bal-cell"><div class="bal-val">$<?php echo number_format($user['commission_balance'] ?? 0, 2); ?></div><div class="bal-lbl">Commission Earned</div></div>
          <div class="bal-cell"><div class="bal-val">$<?php echo number_format($user['total_deposited'] ?? 0, 2); ?></div><div class="bal-lbl">Total Deposited</div></div>
          <div class="bal-cell"><div class="bal-val">$<?php echo number_format($totalWithdrawn, 2); ?></div><div class="bal-lbl">Total Withdrawn</div></div>
        </div>
      </div>
    </section>

    <!-- QUICK ACTIONS -->
    <section class="vx-section anim">
      <div class="qa-row">
        <a href="recharge.php" class="qa-btn primary"><i class="fa-solid fa-circle-plus"></i> Deposit</a>
        <a href="withdraw.php" class="qa-btn"><i class="fa-solid fa-arrow-up-from-bracket"></i> Withdraw</a>
      </div>
    </section>

    <!-- ACCOUNT SECTION -->
    <section class="vx-section anim">
      <div class="vx-section-head"><h2>Account</h2></div>
      <div class="sg-card">
        <button class="sg-row" onclick="openSlide('accountPage')">
          <div class="sg-row-icon"><i class="fa-solid fa-wallet"></i></div>
          <div class="sg-row-body"><div class="sg-row-title">Account Overview</div><div class="sg-row-sub">Balances at a glance</div></div>
          <i class="fa-solid fa-chevron-right sg-row-arrow"></i>
        </button>
        <button class="sg-row" onclick="openSlide('financialPage');loadAllRecords();">
          <div class="sg-row-icon"><i class="fa-solid fa-chart-bar"></i></div>
          <div class="sg-row-body"><div class="sg-row-title">Financial Records</div><div class="sg-row-sub">Deposits, withdrawals, activity, commissions</div></div>
          <i class="fa-solid fa-chevron-right sg-row-arrow"></i>
        </button>
        <a href="team.php" class="sg-row">
          <div class="sg-row-icon"><i class="fa-solid fa-users"></i></div>
          <div class="sg-row-body"><div class="sg-row-title">Team &amp; Referrals</div><div class="sg-row-sub">View referral activity and commission</div></div>
          <i class="fa-solid fa-chevron-right sg-row-arrow"></i>
        </a>
      </div>
    </section>

    <!-- SECURITY SECTION -->
    <section class="vx-section anim">
      <div class="vx-section-head"><h2>Security</h2></div>
      <div class="sg-card">
        <button class="sg-row" onclick="openCPW()">
          <div class="sg-row-icon"><i class="fa-solid fa-lock"></i></div>
          <div class="sg-row-body"><div class="sg-row-title">Change Password</div><div class="sg-row-sub">Update your account password</div></div>
          <i class="fa-solid fa-chevron-right sg-row-arrow"></i>
        </button>
      </div>
    </section>

    <!-- REFERRAL -->
    <section class="vx-section anim">
      <div class="refer-card">
        <div class="refer-title">Invite &amp; Earn</div>
        <div class="refer-sub">Share your referral link and earn commission from eligible team activity.</div>
        <div class="refer-code" id="refLink"><?php echo htmlspecialchars($referral_link); ?></div>
        <button class="refer-copy" id="refCopyBtn" onclick="copyRef()"><i class="fa-regular fa-copy"></i> Copy Referral Link</button>
      </div>
    </section>

    <!-- SIGN OUT -->
    <section class="vx-section anim" style="padding-bottom:8px;">
      <button class="signout-btn" onclick="openSignOut()"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</button>
    </section>

  </div>
</main>

<?php $currentNav = 'profile'; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<!-- ACCOUNT OVERVIEW SLIDE -->
<div class="slide-page" id="accountPage">
  <div class="sp-topbar">
    <button class="sp-back" onclick="closeSlide('accountPage')" aria-label="Back"><i class="fa-solid fa-chevron-left"></i></button>
    <span class="sp-title">Account Overview</span>
  </div>
  <div class="sp-body">
    <div class="ov-card">
      <div class="ov-row"><span class="ov-lbl">Withdrawable Balance</span><span class="ov-val">$<?php echo number_format($user['balance'], 2); ?></span></div>
      <div class="ov-row"><span class="ov-lbl">Commission Earned</span><span class="ov-val">$<?php echo number_format($user['commission_balance'] ?? 0, 2); ?></span></div>
      <div class="ov-row"><span class="ov-lbl">Total Deposited</span><span class="ov-val">$<?php echo number_format($user['total_deposited'] ?? 0, 2); ?></span></div>
      <div class="ov-row"><span class="ov-lbl">Total Withdrawn</span><span class="ov-val">$<?php echo number_format($totalWithdrawn, 2); ?></span></div>
      <div class="ov-row"><span class="ov-lbl">Account Status</span><span class="ov-val"><?php echo htmlspecialchars(ucfirst($user['account_status'] ?? 'active')); ?></span></div>
      <div class="ov-row"><span class="ov-lbl">Current VIP</span><span class="ov-val"><?php echo (int)($user['svip_level']??0) > 0 ? 'VIP '.(int)$user['svip_level'] : 'None';?></span></div>
      <div class="ov-row"><span class="ov-lbl">Registration Date</span><span class="ov-val"><?php echo $registeredAt?date('M d, Y',strtotime($registeredAt)):'—';?></span></div>
      <div class="ov-row"><span class="ov-lbl">Member ID</span><span class="ov-val">#<?php echo (int)$user['id'];?></span></div>
    </div>
    <div class="qa-row">
      <a href="recharge.php" class="qa-btn primary"><i class="fa-solid fa-circle-plus"></i> Deposit</a>
      <a href="withdraw.php" class="qa-btn"><i class="fa-solid fa-arrow-up-from-bracket"></i> Withdraw</a>
    </div>
  </div>
</div>

<!-- FINANCIAL RECORDS SLIDE -->
<div class="slide-page" id="financialPage">
  <div class="sp-topbar">
    <button class="sp-back" onclick="closeSlide('financialPage')" aria-label="Back"><i class="fa-solid fa-chevron-left"></i></button>
    <span class="sp-title">Financial Records</span>
  </div>
  <div class="sp-body">
    <div class="fr-timeline" id="financialTimeline"><div class="vx-loading"><i class="fa-solid fa-spinner"></i></div></div>
  </div>
</div>

<!-- CHANGE PASSWORD SHEET -->
<div class="cpw-overlay" id="cpwOverlay" onclick="if(event.target===this)closeCPW()">
  <div class="cpw-sheet">
    <div class="cpw-handle"></div>
    <div class="cpw-head">
      <span class="cpw-title">Change Password</span>
      <button class="cpw-close" onclick="closeCPW()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="cpw-field">
      <label class="cpw-label" for="cpwCurrent">Current Password</label>
      <div class="cpw-input-wrap">
        <input type="password" class="cpw-input" id="cpwCurrent" placeholder="Enter current password" autocomplete="current-password">
        <button type="button" class="cpw-toggle" onclick="toggleShow('cpwCurrent',this)" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
      </div>
    </div>
    <div class="cpw-field">
      <label class="cpw-label" for="cpwNew">New Password</label>
      <div class="cpw-input-wrap">
        <input type="password" class="cpw-input" id="cpwNew" placeholder="At least 6 characters" autocomplete="new-password">
        <button type="button" class="cpw-toggle" onclick="toggleShow('cpwNew',this)" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
      </div>
      <div class="cpw-hint">Use at least 6 characters.</div>
    </div>
    <div class="cpw-field">
      <label class="cpw-label" for="cpwConfirm">Confirm New Password</label>
      <div class="cpw-input-wrap">
        <input type="password" class="cpw-input" id="cpwConfirm" placeholder="Re-enter new password" autocomplete="new-password">
        <button type="button" class="cpw-toggle" onclick="toggleShow('cpwConfirm',this)" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
      </div>
      <div class="cpw-error-text" id="cpwError" style="display:none;" aria-live="polite"></div>
    </div>
    <button class="cpw-btn" id="cpwSubmitBtn" onclick="submitCPW()">Update Password</button>
  </div>
</div>

<!-- SIGN OUT CONFIRM -->
<div class="cf-overlay" id="cfOverlay" onclick="if(event.target===this)closeCF()">
  <div class="cf-modal">
    <div class="cf-head">
      <div class="cf-icon"><i class="fa-solid fa-right-from-bracket"></i></div>
      <div class="cf-title">Sign Out</div>
      <div class="cf-sub">Are you sure you want to sign out of your account?</div>
    </div>
    <div class="cf-foot">
      <button class="cf-cancel" onclick="closeCF()">Cancel</button>
      <button class="cf-confirm" onclick="doSignOut()">Sign Out</button>
    </div>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="../public/assets/js/toast.js"></script>
<script>
function money(v){ return '$' + parseFloat(v||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function pct(v){ var p=parseFloat(v||0)*100; return (Math.round(p*100)/100).toString().replace(/\.00$/,'') + '%'; }
function escHtml(s){ var d=document.createElement('div'); d.textContent=(s===null||s===undefined)?'':String(s); return d.innerHTML; }

/* ── Slide pages ── */
function openSlide(id){ document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeSlide(id){ document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
document.addEventListener('keydown', function(e){ if (e.key==='Escape'){ closeSlide('accountPage'); closeSlide('financialPage'); closeCPW(); closeCF(); } });

/* ── Current VIP (derived from the investments table, never users.svip_level) ── */
async function loadIdentityVip(){
  try{
    const r = await fetch('../api/get_investments.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) return;
    const inv = (d.data.claimable && d.data.claimable[0]) || (d.data.active && d.data.active[0]) || null;
    const badge = document.getElementById('identityVipBadge');
    if (inv){
      badge.textContent = 'VIP ' + inv.svip_level;
      badge.classList.remove('none');
    }
  }catch(e){ /* leave "No active VIP" as-is on failure */ }
}
document.addEventListener('DOMContentLoaded', loadIdentityVip);

/* ── Financial Records ── */
let frLoaded = { deposits:false, withdrawals:false, activity:false, commissions:false };

function switchFRTab(tab){
  ['deposits','withdrawals','activity','commissions'].forEach(function(t){
    document.getElementById('frPane-'+t).hidden = (t!==tab);
    document.getElementById('frTab-'+t).classList.toggle('active', t===tab);
  });
  loadFRTab(tab);
}

async function loadAllRecords(){
  const pane=document.getElementById('financialTimeline');
  pane.innerHTML='<div class="vx-loading"><i class="fa-solid fa-spinner"></i></div>';
  try{
    const response=await fetch('../api/get_ledger.php',{credentials:'same-origin',cache:'no-store'});
    const ledger=await response.json();let rows=[];
    (ledger.data||[]).forEach(x=>rows.push({type:(x.entry_type||'Financial activity').replaceAll('_',' '),amount:(x.direction==='debit'?-1:1)*parseFloat(x.amount||0),status:x.status||'posted',date:x.created_at||'',icon:x.direction==='debit'?'arrow-up':'receipt',out:x.direction==='debit',desc:(x.description||'')+' · '+(x.account_bucket||'')}));
    const data=[{data:[]},{data:[]},{data:{history:[]}},{data:[]},{data:[]}];
    (data[0].data||[]).forEach(x=>rows.push({type:'Deposit',amount:parseFloat(x.detected_amount||x.amount||0),status:x.status||'pending',date:x.completed_at||x.created_at||'',icon:'circle-arrow-down',out:false,desc:'USDT deposit'+(x.network?' · '+x.network:'')}));
    (data[1].data||[]).forEach(x=>rows.push({type:'Withdrawal',amount:-parseFloat(x.amount||0),status:x.status||'pending',date:((x.withdrawal_date||'')+' '+(x.withdrawal_time||'')).trim(),icon:'circle-arrow-up',out:true,desc:'Withdrawal request'+(x.network?' · '+x.network:'')}));
    ((data[2].data&&data[2].data.history)||[]).forEach(x=>rows.push({type:'Investment Profit',amount:parseFloat(x.total_claim_amount||0),status:'completed',date:x.claimed_at||'',icon:'chart-line',out:false,desc:'VIP '+x.svip_level+' investment claim'}));
    (data[3].data||[]).forEach(x=>rows.push({type:'Task Reward',amount:parseFloat(x.earnings||0),status:'completed',date:x.completed_at||'',icon:'list-check',out:false,desc:x.task_type||'Completed task'}));
    (data[4].data||[]).forEach(x=>rows.push({type:'Referral Commission',amount:parseFloat(x.commission_amount||0),status:'completed',date:x.created_at||'',icon:'users',out:false,desc:'Reward from '+(x.referee_username||'team activity')}));
    rows.sort((a,b)=>Date.parse((b.date||'').replace(' ','T'))-Date.parse((a.date||'').replace(' ','T')));
    pane.innerHTML=rows.length?rows.map(x=>'<div class="fr-item"><div class="fr-ic '+(x.out?'out':'')+'"><i class="fa-solid fa-'+x.icon+'"></i></div><div class="fr-info"><div class="fr-type">'+escHtml(x.type)+' '+statusPill(x.status)+'</div><div class="fr-date">'+escHtml(x.date)+'</div><div class="fr-description">'+escHtml(x.desc)+'</div></div><div class="fr-amt '+(x.out?'out':'')+'">'+(x.amount>=0?'+':'-')+money(Math.abs(x.amount))+'</div></div>').join(''):'<div class="vx-empty"><div class="vx-empty-title">No financial records</div><div class="vx-empty-sub">Your account activity will appear here.</div></div>';
  }catch(e){pane.innerHTML='<div class="vx-error">We couldn\'t load your financial history. Please try again.</div>';}
}

function loadFRTab(tab){
  if (frLoaded[tab]) return;
  frLoaded[tab] = true;
  if (tab === 'deposits') loadDeposits();
  else if (tab === 'withdrawals') loadWithdrawals();
  else if (tab === 'activity') loadActivity();
  else if (tab === 'commissions') loadCommissions();
}

function statusPill(status){
  const cls = { completed:'sp-completed', approved:'sp-completed', pending:'sp-pending', processing:'sp-pending', failed:'sp-failed', rejected:'sp-other', cancelled:'sp-other', expired:'sp-other' };
  return '<span class="status-pill ' + (cls[status] || 'sp-other') + '">' + escHtml(status) + '</span>';
}

async function loadDeposits(){
  const pane = document.getElementById('frPane-deposits');
  try{
    const r = await fetch('../api/get_deposits.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) throw new Error('failed');
    if (d.data && d.data.length){
      pane.innerHTML = d.data.map(function(item){
        const amt = parseFloat(item.detected_amount || item.amount || 0);
        return '<div class="fr-item"><div class="fr-ic"><i class="fa-solid fa-circle-arrow-down"></i></div>'
          + '<div class="fr-info"><div class="fr-type">Deposit ' + statusPill(item.status) + '</div><div class="fr-date">' + escHtml(item.completed_at || item.created_at || '') + '</div></div>'
          + '<div class="fr-amt">+' + money(amt) + '</div></div>';
      }).join('');
    } else {
      pane.innerHTML = '<div class="vx-empty"><div class="vx-empty-title">No deposit records</div><div class="vx-empty-sub">Your deposits will appear here.</div></div>';
    }
  }catch(e){
    frLoaded.deposits = false;
    pane.innerHTML = '<div class="vx-error">We couldn\'t load your deposits. Please try again.</div>';
  }
}

async function loadWithdrawals(){
  const pane = document.getElementById('frPane-withdrawals');
  try{
    const r = await fetch('../api/get_withdrawals.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) throw new Error('failed');
    if (d.data && d.data.length){
      pane.innerHTML = d.data.map(function(item){
        return '<div class="fr-item"><div class="fr-ic out"><i class="fa-solid fa-circle-arrow-up"></i></div>'
          + '<div class="fr-info"><div class="fr-type">Withdrawal ' + statusPill(item.status) + '</div><div class="fr-date">' + escHtml((item.withdrawal_date||'') + ' ' + (item.withdrawal_time||'')) + '</div></div>'
          + '<div class="fr-amt out">-' + money(item.amount) + '</div></div>';
      }).join('');
    } else {
      pane.innerHTML = '<div class="vx-empty"><div class="vx-empty-title">No withdrawal records</div><div class="vx-empty-sub">Completed withdrawals will appear here.</div></div>';
    }
  }catch(e){
    frLoaded.withdrawals = false;
    pane.innerHTML = '<div class="vx-error">We couldn\'t load your withdrawals. Please try again.</div>';
  }
}

/* Two separate, clearly-labeled real sources — investment claims and
   legacy task earnings — shown side by side rather than merged into
   a single fabricated "unified" history. */
async function loadActivity(){
  const pane = document.getElementById('frPane-activity');
  pane.innerHTML = '<div class="fr-subhead">Investment Claims</div><div id="frInvClaims"><div class="vx-loading"><i class="fa-solid fa-spinner"></i></div></div>'
    + '<div class="fr-subhead">Task Earnings</div><div id="frTaskEarnings"><div class="vx-loading"><i class="fa-solid fa-spinner"></i></div></div>';

  try{
    const r = await fetch('../api/get_investments.php?history_limit=25', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    const wrap = document.getElementById('frInvClaims');
    if (d.success && d.data.history && d.data.history.length){
      wrap.innerHTML = d.data.history.map(function(inv){
        return '<div class="fr-item"><div class="fr-ic"><i class="fa-solid fa-circle-check"></i></div>'
          + '<div class="fr-info"><div class="fr-type">VIP ' + inv.svip_level + ' investment claim</div><div class="fr-date">' + escHtml(inv.claimed_at || '') + '</div></div>'
          + '<div class="fr-amt">+' + money(inv.total_claim_amount) + '</div></div>';
      }).join('');
    } else {
      wrap.innerHTML = '<div class="vx-empty"><div class="vx-empty-title">No claims yet</div><div class="vx-empty-sub">Claimed investments will appear here.</div></div>';
    }
  }catch(e){
    document.getElementById('frInvClaims').innerHTML = '<div class="vx-error">We couldn\'t load your investment claims.</div>';
  }

  try{
    const r2 = await fetch('../api/get_completed_tasks.php', {credentials:'same-origin', cache:'no-store'});
    const d2 = await r2.json();
    const wrap2 = document.getElementById('frTaskEarnings');
    if (d2.success && d2.data && d2.data.length){
      wrap2.innerHTML = d2.data.map(function(item){
        return '<div class="fr-item"><div class="fr-ic"><i class="fa-solid fa-check"></i></div>'
          + '<div class="fr-info"><div class="fr-type">' + escHtml(item.task_type || 'Task earnings') + '</div><div class="fr-date">' + escHtml(item.completed_at || '') + '</div></div>'
          + '<div class="fr-amt">+' + money(item.earnings) + '</div></div>';
      }).join('');
    } else {
      wrap2.innerHTML = '<div class="vx-empty"><div class="vx-empty-title">No task earnings</div><div class="vx-empty-sub">Historical task earnings will appear here.</div></div>';
    }
  }catch(e){
    document.getElementById('frTaskEarnings').innerHTML = '<div class="vx-error">We couldn\'t load task earnings.</div>';
  }
}

async function loadCommissions(){
  const pane = document.getElementById('frPane-commissions');
  try{
    const r = await fetch('../api/get_commission_records.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) throw new Error('failed');
    const lvLabel = {1:'Level 1 · 5%', 2:'Level 2 · 2%', 3:'Level 3 · 1%'};
    const srcLabel = {deposit:'Deposit commission', task_earning:'Task commission', svip_unlock:'Investment commission'};
    if (d.data && d.data.length){
      pane.innerHTML = d.data.map(function(item){
        return '<div class="fr-item"><div class="fr-ic"><i class="fa-solid fa-hand-holding-dollar"></i></div>'
          + '<div class="fr-info"><div class="fr-type">' + escHtml(srcLabel[item.source_type] || 'Referral commission') + ' <span style="font-size:9.5px;color:var(--muted);font-weight:700;">' + escHtml(lvLabel[item.commission_level] || '') + '</span></div>'
          + '<div class="fr-date">From ' + escHtml(item.referee_username || 'a team member') + ' · ' + money(item.source_amount) + ' · ' + escHtml(item.created_at || '') + '</div></div>'
          + '<div class="fr-amt">+' + money(item.commission_amount) + '</div></div>';
      }).join('');
    } else {
      pane.innerHTML = '<div class="vx-empty"><div class="vx-empty-title">No commissions yet</div><div class="vx-empty-sub">Invite your team to start earning eligible commission.</div></div>';
    }
  }catch(e){
    frLoaded.commissions = false;
    pane.innerHTML = '<div class="vx-error">We couldn\'t load your commissions. Please try again.</div>';
  }
}

/* ── Change Password ── */
function toggleShow(id, btn){
  const el = document.getElementById(id);
  const isPwd = el.type === 'password';
  el.type = isPwd ? 'text' : 'password';
  btn.innerHTML = isPwd ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
  btn.setAttribute('aria-label', isPwd ? 'Hide password' : 'Show password');
}
function openCPW(){ document.getElementById('cpwOverlay').classList.add('open'); document.body.style.overflow='hidden'; }
function closeCPW(){ document.getElementById('cpwOverlay').classList.remove('open'); document.body.style.overflow=''; }
function cpwShowError(msg){ const el = document.getElementById('cpwError'); el.textContent = msg; el.style.display = 'block'; }
function cpwClearError(){ const el = document.getElementById('cpwError'); el.style.display = 'none'; el.textContent = ''; }

let cpwSubmitting = false;
async function submitCPW(){
  if (cpwSubmitting) return;
  cpwClearError();
  const cur = document.getElementById('cpwCurrent').value;
  const nw = document.getElementById('cpwNew').value;
  const cf = document.getElementById('cpwConfirm').value;

  if (!cur || !nw || !cf){ cpwShowError('Please fill in all fields.'); return; }
  if (nw.length < 6){ cpwShowError('New password must be at least 6 characters.'); return; }
  if (nw !== cf){ cpwShowError('New password and confirmation do not match.'); return; }

  cpwSubmitting = true;
  const btn = document.getElementById('cpwSubmitBtn');
  btn.disabled = true; btn.textContent = 'Updating…';

  try{
    const r = await fetch('../api/change_password.php', {
      method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({current_password:cur, new_password:nw})
    });
    const d = await r.json();
    if (d.success){
      showToast('Password updated successfully!', 'ok');
      ['cpwCurrent','cpwNew','cpwConfirm'].forEach(function(id){ document.getElementById(id).value = ''; });
      setTimeout(closeCPW, 900);
    } else {
      cpwShowError(d.message || 'Failed to update password.');
    }
  }catch(e){
    cpwShowError('Network error. Please try again.');
  }
  btn.disabled = false; btn.textContent = 'Update Password';
  cpwSubmitting = false;
}

/* ── Sign out ── */
function openSignOut(){ document.getElementById('cfOverlay').classList.add('open'); document.body.style.overflow='hidden'; }
function closeCF(){ document.getElementById('cfOverlay').classList.remove('open'); document.body.style.overflow=''; }
function doSignOut(){ window.location.href = 'logout.php'; }

/* ── Referral copy ── */
function copyRef(){
  const link = document.getElementById('refLink')?.textContent.trim();
  (navigator.clipboard ? navigator.clipboard.writeText(link) : Promise.reject()).catch(function(){
    const inp = document.createElement('input');
    inp.value = link; document.body.appendChild(inp); inp.select();
    try{ document.execCommand('copy'); }catch(e){}
    inp.remove();
  }).finally(function(){
    const btn = document.getElementById('refCopyBtn');
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
    showToast('Copied successfully.', 'ok');
    setTimeout(function(){ btn.innerHTML = orig; }, 1500);
  });
}

/* ── Deep link from dashboard.php's Records quick action ── */
document.addEventListener('DOMContentLoaded', function(){
  const params = new URLSearchParams(window.location.search);
  if (params.get('open') === 'financial'){
    setTimeout(function(){ openSlide('financialPage'); loadAllRecords(); }, 120);
    history.replaceState(null, '', window.location.pathname);
  }
});
</script>

<?php include 'support-widget.php'; ?>
</body>
</html>
