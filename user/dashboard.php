<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
if (!$user || !is_array($user)) { session_destroy(); header('Location: login.php'); exit; }
$page_title = t('home','Home');
$svip_tier = get_svip_tier($user['svip_level']);

global $pdo;
$stmt = $pdo->query("SELECT * FROM svip_tiers WHERE status='active' AND svip_level > 0 ORDER BY svip_level ASC");
$tiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today_earned = 0.0;
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(earnings), 0) FROM task_completions WHERE user_id = ? AND DATE(completed_at) = ?");
    $stmt->execute([$user['id'], $today]);
    $today_earned = (float) $stmt->fetchColumn();
} catch (Exception $e) { $today_earned = 0.0; }

$group_names = ['Starter Tier','Growth Tier','Elite Tier','Pro Tier','Apex Tier'];
$next_tier = null;
foreach($tiers as $t) {
    if($t['svip_level'] > $user['svip_level']) { $next_tier = $t; break; }
}
?>

<!DOCTYPE html>
<html lang="<?php echo get_language();?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no,viewport-fit=cover">
<title><?php echo $page_title;?> — Vertex Group</title>
<link rel="icon" type="image/jpeg" href="images/img.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../public/assets/css/user-navigation.css">
<link rel="stylesheet" href="../public/assets/css/vertex-app-shell.css?v=1">
<style>
/* ══════════════════════════════════════════════════════════
   VERTEX GROUP — HOME (DASHBOARD)
   Global Layout Consistency pass: tokens, header, and shell width
   come from the shared vertex-app-shell.css. Only page-specific
   components remain below, using the blue brand system so every
   page reads as one app.
   ══════════════════════════════════════════════════════════ */
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { -webkit-text-size-adjust:100%; scroll-behavior:smooth; }

body {
  font-family:'Urbane','Barlow',sans-serif;
  background: var(--bg);
  color: var(--ink);
  min-height: 100vh;
  padding-top: var(--top-h);
  padding-bottom: calc(var(--nav-h) + env(safe-area-inset-bottom,0px) + 20px);
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

@keyframes fadeIn  { from{opacity:0} to{opacity:1} }
@keyframes slideUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
@keyframes pulseDot{ 0%,100%{box-shadow:0 0 0 0 rgba(30,122,70,.35)} 70%{box-shadow:0 0 0 8px rgba(30,122,70,0)} }
@keyframes popIn   { from{transform:scale(.92);opacity:0} to{transform:scale(1);opacity:1} }

.animate-fade { animation:fadeIn  .5s var(--ease) forwards; opacity:0; }
.animate-up   { animation:slideUp .5s var(--ease) forwards; opacity:0; }
.delay-1 { animation-delay:.08s; }
.delay-2 { animation-delay:.16s; }
.delay-3 { animation-delay:.24s; }

/* ── HEADER RIGHT SLOT: notification bell ── */
.vx-bell {
  flex-shrink:0; width:40px; height:40px; border-radius:12px;
  background: var(--bg); border: 1px solid var(--border);
  display:flex; align-items:center; justify-content:center;
  color: var(--blue); font-size:16px; position:relative;
  transition: transform .18s var(--ease); cursor:pointer;
}
.vx-bell:active { transform:scale(.94); }
.badge {
  position:absolute; top:2px; right:2px;
  width:8px; height:8px;
  background: var(--red); border-radius:50%; border:2px solid var(--surface);
}

/* ── MAIN ── */
main { display:block; }
.vx-section { padding: 20px var(--pad) 0; }
.vx-section-head {
  display:flex; align-items:center; justify-content:space-between;
  margin-bottom: 14px;
}
.vx-section-head h2 {
  font-size:18px; font-weight:800;
  color: var(--ink); letter-spacing:-.02em;
}
.vx-link { font-size:13px; color:var(--blue); font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:5px; }
.vx-link i { font-size:11px; }

/* ── HERO BALANCE CARD ── */
.vx-hero { padding: 18px var(--pad) 0; }
.vx-hero-card {
  background: var(--hero);
  border-radius: 26px;
  padding: 26px 22px;
  box-shadow: var(--sh-lg);
}
.vx-eyebrow {
  display:inline-flex; align-items:center; gap:7px;
  font-size: 11px; font-weight:700; color: rgba(255,255,255,.6);
  text-transform:uppercase; letter-spacing:.07em;
  margin-bottom: 12px;
}
.vx-balance {
  font-weight:800 !important;
  font-size: 36px;
  color:#fff !important; letter-spacing:-.02em; line-height:1;
  display:flex; align-items:baseline; gap:2px; flex-wrap:wrap;
  max-width:100%; overflow-wrap:break-word;
  margin-bottom: 16px;
}
@media (max-width:359px)  { .vx-balance{ font-size:30px; } }
@media (min-width:641px)  { .vx-balance{ font-size:44px; } }
.vx-cur { font-size:.55em; font-weight:700 !important; color:rgba(255,255,255,.6) !important; margin-right:2px; }
.vx-dec { font-size:.55em; color:rgba(255,255,255,.6) !important; }
.vx-hero-today {
  display:inline-flex; align-items:center; gap:7px;
  font-size:12px; color:#8FE3B0; font-weight:700;
  background: rgba(143,227,176,.14);
  padding:6px 12px; border-radius:8px;
  border:1px solid rgba(143,227,176,.2);
  margin-bottom:20px;
}
.vx-today-dot { width:6px; height:6px; background:#4ADE80; border-radius:50%; animation:pulseDot 2s infinite; flex-shrink:0; }
.vx-hero-stats {
  display:flex; align-items:center;
  background: rgba(255,255,255,.07);
  border: 1px solid rgba(255,255,255,.12);
  border-radius: 14px;
  padding: 14px 16px;
}
.vx-hstat { flex:1; text-align:center; }
.vx-hstat-lbl { display:block; font-size:10px; font-weight:700; color:rgba(255,255,255,.5); text-transform:uppercase; letter-spacing:.06em; margin-bottom:5px; }
.vx-hstat-val { font-size:16px; font-weight:800 !important; color:#fff !important; }
.vx-hstat-val::before { content:'$'; opacity:.6; font-weight:700; }
.vx-hstat-div { width:1px; align-self:stretch; background:rgba(255,255,255,.14); margin:0 14px; }

/* ── QUICK ACTIONS ── */
.vx-actions {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:10px; padding: 18px var(--pad) 0;
}
.vx-action {
  display:flex; flex-direction:column; align-items:center; gap:8px;
  text-decoration:none; color:var(--ink-2);
  padding: 4px 0;
}
.vx-action-ic {
  width:52px; height:52px; border-radius:16px;
  display:flex; align-items:center; justify-content:center;
  font-size:19px;
  background: var(--surface); color:var(--blue);
  border:1px solid var(--border);
  transition: transform .18s var(--ease);
}
.vx-action:active .vx-action-ic { transform:scale(.92); }
.vx-action-primary .vx-action-ic { background:var(--blue); color:#fff; border-color:var(--blue); }
.vx-action span:last-child { font-size:11px; font-weight:700; text-align:center; }

/* ── VIP STATUS CARD ── */
.vx-vip-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 20px;
  box-shadow: var(--sh-sm);
  margin-bottom: 14px;
}
.vx-vip-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; gap:12px; }
.vx-vip-badge {
  display:inline-flex; align-items:center; gap:6px;
  background: var(--blue); color:#fff;
  padding:5px 12px; border-radius:999px;
  font-size:11px; font-weight:800;
  margin-bottom: 8px;
}
.vx-vip-name { font-size:18px; font-weight:800; color:var(--ink); margin-bottom:2px; letter-spacing:-.01em; }
.vx-vip-group { font-size:11px; color:var(--muted); font-weight:600; }
.vx-vip-right { text-align:right; flex-shrink:0; }
.vx-vip-earn-lbl { font-size:10px; color:var(--muted); font-weight:700; text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
.vx-vip-earn { font-size:22px; font-weight:800; color:var(--green); letter-spacing:-.01em; }

.vx-progress { margin-bottom:16px; }
.vx-prog-labels { display:flex; justify-content:space-between; font-size:12px; font-weight:700; color:var(--ink-2); margin-bottom:8px; }
.vx-prog-labels span:last-child { color:var(--blue); }
.vx-prog-track { height:8px; background:var(--border); border-radius:4px; overflow:hidden; }
.vx-prog-fill { height:100%; background:var(--blue); border-radius:4px; transition:width 1.2s var(--ease); }
.vx-prog-note { font-size:11.5px; color:var(--muted); margin-top:7px; font-weight:500; }
.vx-prog-max { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--green); font-weight:800; padding:6px 0; }

.vx-vip-stats { display:flex; gap:8px; padding-top:14px; border-top:1px solid var(--border); }
.vx-vstat {
  flex:1; display:flex; flex-direction:column; align-items:center; gap:5px;
  padding:10px 4px; background:var(--bg); border-radius:10px;
  border:1px solid var(--border); text-align:center;
}
.vx-vstat i { font-size:13px; color:var(--blue); }
.vx-vstat-val { font-size:12px; font-weight:800; color:var(--ink); line-height:1.2; }
.vx-vstat-lbl { font-size:9.5px; color:var(--muted); font-weight:600; }

/* ── VIP TIER GRID ── */
.vx-tier-label {
  font-size:11px; font-weight:800; color:var(--muted);
  text-transform:uppercase; letter-spacing:.07em;
  display:flex; align-items:center; gap:6px; margin-bottom:12px;
}
.vx-tier-label i { color:var(--blue); }
.vx-tier-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; }
@media (min-width:641px) { .vx-tier-grid { grid-template-columns:repeat(3,1fr); } }
.vx-tier {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px; padding:16px;
  transition:transform .18s var(--ease);
}
.vx-tier:active { transform:scale(.97); }
.vx-tier-current { background: #eff6ff; border-color:var(--blue); }
.vx-tier-done { background: var(--green-bg); border-color:#bbf7d0; }

.vx-t-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
.vx-t-lvl { font-size:26px; font-weight:800; color:var(--blue); line-height:1; }
.vx-tier-done .vx-t-lvl { color:var(--green); }

.vx-t-status { font-size:9px; font-weight:800; padding:4px 8px; border-radius:999px; text-transform:uppercase; letter-spacing:.04em; display:inline-flex; align-items:center; gap:4px; }
.vx-ts-current { background:var(--blue); color:#fff; }
.vx-ts-done { background:#bbf7d0; color:var(--green); }
.vx-ts-locked { background:var(--bg); color:var(--muted); border:1px solid var(--border); }

.vx-t-name { font-size:12px; font-weight:700; color:var(--ink); margin-bottom:4px; line-height:1.3; }
.vx-t-income { font-size:13.5px; font-weight:800; color:var(--green); margin-bottom:10px; }

.vx-t-group { font-size:9.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:10px; }

.vx-t-btn {
  width:100%; background:var(--blue); color:#fff; border:none;
  padding:9px; border-radius:8px;
  font-size:10px; font-weight:800; cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:5px;
  transition:opacity .15s;
}
.vx-t-btn:hover { opacity:.9; }
.vx-t-tasks {
  display:flex; align-items:center; justify-content:center; gap:5px;
  background:var(--green-bg); color:var(--green); border-radius:8px;
  padding:9px; font-size:10px; font-weight:800; text-decoration:none;
}

/* ── REFERRAL CARD ── */
.vx-refer-card {
  background: var(--hero);
  color:#fff; border-radius:20px; padding:22px;
  box-shadow: var(--sh);
}
.vx-refer-head { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
.vx-refer-ic {
  width:36px; height:36px; border-radius:10px; flex-shrink:0;
  background:rgba(255,255,255,.14); display:flex; align-items:center; justify-content:center;
  font-size:16px; color:#fff;
}
.vx-refer-title { font-size:17px; font-weight:800; }
.vx-refer-sub { font-size:13px; color:rgba(255,255,255,.65); line-height:1.6; margin-bottom:14px; }
.vx-refer-code {
  background:rgba(255,255,255,.08);
  border:1px solid rgba(255,255,255,.14);
  padding:12px; border-radius:10px;
  font-size:12px; text-align:center;
  word-break:break-all; line-height:1.5;
  color:rgba(255,255,255,.85);
  margin-bottom:14px;
}
.btn-copy {
  background:#fff; color:var(--hero); border:none;
  width:100%; padding:14px; border-radius:10px;
  font-weight:800; cursor:pointer; font-size:14px;
  transition:opacity .15s;
}
.btn-copy:hover { opacity:.9; }

/* ── NOTIFICATION MODAL ── */
.n-overlay { position:fixed; inset:0; z-index:200; background:transparent; display:none; }
.n-overlay.open { display:block; }
.n-modal { position:fixed;top:calc(var(--top-h) + 8px);right:16px;z-index:201;width:100%;max-width:360px;max-height:min(480px,70vh);background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--sh-lg);display:flex;flex-direction:column;overflow:hidden;transform-origin:top right;animation:nDropIn .18s var(--spring); }
@media(max-width:480px){.n-modal{right:12px;left:12px;max-width:none;width:auto}}
.n-head { padding:16px 20px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; position:sticky; top:0; background:var(--surface); z-index:2; }
.n-title { font-size:18px; font-weight:800; color:var(--ink); }
.n-close { background:var(--bg); border:1px solid var(--border); border-radius:10px; width:32px; height:32px; font-size:14px; color:var(--ink-2); cursor:pointer; }
.n-body { overflow-y:auto; padding:6px 0; }
.nm-item { padding:16px 20px; border-bottom:1px solid var(--border); display:flex; gap:12px; transition:background .18s; }
.nm-item:active { background:var(--bg); }
.nm-ico { width:36px; height:36px; border-radius:50%; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:14px; }
.nm-ico.g { background:var(--green-bg); color:var(--green); }
.nm-ico.o { background:var(--amber-bg); color:var(--amber); }
.nm-ico.r { background:var(--red-bg); color:var(--red); }
.nm-ico.teal { background:#ecfeff; color:#0891b2; }
.nm-ico.b { background:rgba(37,99,235,.08); color:var(--blue); }
.nm-content { min-width:0; }
.nm-title { font-size:14px; font-weight:600; margin-bottom:4px; line-height:1.4; color:var(--ink); }
.nm-meta { font-size:11px; color:var(--muted); display:flex; align-items:center; gap:8px; }
.nm-status { font-size:10px; font-weight:800; padding:2px 8px; border-radius:999px; text-transform:capitalize; }
.nm-status.pending { background:var(--amber-bg); color:var(--amber); }
.nm-status.completed, .nm-status.approved { background:var(--green-bg); color:var(--green); }
.nm-status.failed, .nm-status.rejected { background:var(--red-bg); color:var(--red); }

.modal-overlay { position:fixed; inset:0; z-index:110; background:rgba(26,26,26,.5); display:none; align-items:center; justify-content:center; padding:20px; }
.modal-overlay.open { display:flex; animation:fadeIn .2s; }
.modal-sheet { background:var(--surface); width:100%; max-width:380px; border-radius:24px; padding:28px; box-shadow:var(--sh-lg); animation:slideUp .3s cubic-bezier(.16,1,.3,1); text-align:center; }
.modal-icon-wrap { width:60px; height:60px; background:rgba(37,99,235,.09); color:var(--blue); border-radius:16px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:24px; }

/* ── BUTTONS ── */
.btn { border:none; padding:12px 20px; border-radius:10px; font-weight:800; font-size:14px; cursor:pointer; transition:opacity .15s; display:inline-flex; align-items:center; justify-content:center; gap:8px; text-decoration:none; }
.btn:active { transform:scale(.97); }
.btn-primary { background:var(--blue); color:#fff; }
.btn-primary:hover { opacity:.9; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+18px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:var(--ink); color:#fff;
  padding:12px 22px; border-radius:10px;
  font-size:13px; font-weight:700;
  display:flex; align-items:center; gap:8px;
  box-shadow:0 10px 30px rgba(0,0,0,.25);
  z-index:500; opacity:0; pointer-events:none;
  transition:all .3s var(--spring);
  white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok  { background:var(--green); }
.toast.err { background:var(--red); }

/* ── RECHARGE SHEET ── */
.recharge-overlay { position:fixed; inset:0; z-index:700; background:rgba(26,26,26,.5); display:none; align-items:flex-end; justify-content:center; }
.recharge-overlay.open { display:flex; animation:fadeIn .2s; }
.recharge-sheet { background:var(--surface); border-radius:28px 28px 0 0; width:100%; max-width:560px; box-shadow:0 -8px 40px rgba(0,0,0,.18); animation:slideUp .3s var(--spring); overflow:hidden; }
.rs-handle { width:36px; height:4px; background:var(--border); border-radius:2px; margin:16px auto 0; }
.rs-head { padding:24px 24px 0; text-align:center; }
.rs-icon-wrap { width:60px; height:60px; background:rgba(37,99,235,.09); border:1px solid var(--border); border-radius:16px; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; font-size:24px; color:var(--blue); }
.rs-title { font-size:20px; font-weight:800; color:var(--ink); margin-bottom:6px; }
.rs-body { padding:10px 24px 0; font-size:13px; color:var(--ink-2); text-align:center; line-height:1.65; }
.rs-amounts { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin:18px 24px 0; padding:16px; background:var(--bg); border-radius:14px; border:1px solid var(--border); }
.rs-amt-lbl { font-size:9px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.07em; margin-bottom:4px; }
.rs-amt-val { font-size:19px; font-weight:800; color:var(--ink); }
.rs-amt-val.green { color:var(--green); }
.rs-need { margin:12px 24px 0; background:rgba(37,99,235,.06); border:1px solid rgba(37,99,235,.15); border-radius:10px; padding:11px 16px; font-size:12px; color:var(--blue); font-weight:700; text-align:center; }
.rs-foot { display:flex; gap:10px; padding:18px 24px 40px; }
.rs-cancel { flex:1; padding:14px; background:var(--bg); border:1px solid var(--border); border-radius:12px; font-size:13px; font-weight:700; color:var(--ink-2); cursor:pointer; }
.rs-recharge { flex:2; padding:14px; background:var(--blue); border:none; border-radius:12px; font-size:13px; font-weight:800; color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; text-decoration:none; transition:opacity .15s; }
.rs-recharge:hover { opacity:.9; }
.rs-recharge:active { transform:scale(.97); }

/* ── CONFIRM MODAL ── */
.confirm-overlay { position:fixed; inset:0; z-index:700; background:rgba(26,26,26,.5); display:none; align-items:center; justify-content:center; padding:24px; }
.balance-notice { position:fixed; top:50%; left:50%; z-index:800; transform:translate(-50%,-50%) scale(.96); width:max-content; max-width:calc(100vw - 40px); padding:10px 14px; border:1px solid rgba(255,255,255,.18); border-radius:10px; background:rgba(15,23,42,.86); backdrop-filter:blur(8px); color:#fff; box-shadow:0 8px 24px rgba(0,0,0,.18); font-size:12px; font-weight:700; text-align:center; opacity:0; pointer-events:none; transition:opacity .16s,transform .16s; }
.balance-notice.show { opacity:1; transform:translate(-50%,-50%) scale(1); }
.confirm-overlay.open { display:flex; animation:fadeIn .2s; }
.confirm-modal { background:var(--surface); border-radius:20px; width:100%; max-width:360px; box-shadow:var(--sh-lg); animation:popIn .3s var(--spring); overflow:hidden; }
.cm-head { padding:28px 24px 0; text-align:center; }
.cm-icon { width:58px; height:58px; background:var(--blue); border-radius:16px; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; font-size:22px; color:#fff; }
.cm-title { font-size:19px; font-weight:800; color:var(--ink); margin-bottom:6px; }
.cm-body { padding:12px 24px 0; font-size:13px; color:var(--ink-2); text-align:center; line-height:1.65; }
.cm-amount { font-size:26px; font-weight:800; color:var(--blue); display:block; margin:10px 0 4px; }
.cm-foot { display:flex; gap:10px; padding:20px 24px 24px; }
.cm-cancel { flex:1; padding:13px; background:var(--bg); border:1px solid var(--border); border-radius:10px; font-size:13px; font-weight:700; color:var(--ink-2); cursor:pointer; }
.cm-confirm { flex:1; padding:13px; background:var(--blue); border:none; border-radius:10px; font-size:13px; font-weight:800; color:#fff; cursor:pointer; transition:opacity .15s; }
.cm-confirm:hover { opacity:.9; }
.cm-confirm:active { transform:scale(.97); }

@media(prefers-reduced-motion:reduce){
  .animate-fade,.animate-up { animation:none; opacity:1; }
  .vx-prog-fill { transition:none; }
}

</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<?php
$topbarTag = '';
$topbarOwnNotifications = false;
$topbarRight = '<button class="vx-bell" onclick="openNotif()" aria-label="Notifications">'
  . '<i class="fa-regular fa-bell"></i>'
  . '<span class="badge" id="bell-badge" style="display:none;"></span>'
  . '</button>';
require __DIR__ . '/../app/views/user/topbar.php';
?>

<!-- MAIN -->
<main>
  <div class="vx-shell">

  <!-- BALANCE OVERVIEW -->
  <section class="vx-hero">
    <div class="vx-hero-card animate-up">
      <div class="vx-eyebrow"><i class="fa-solid fa-wallet"></i> Withdrawable Balance</div>
      <div class="vx-balance"><span class="vx-cur">$</span><span id="bi">0</span><span class="vx-dec">.<span id="bd">00</span></span></div>
      <div class="vx-hero-today">
        <span class="vx-today-dot"></span>
        +$<span id="todayEarned">0.00</span> earned today
      </div>
      <div class="vx-hero-stats">
        <div class="vx-hstat">
          <span class="vx-hstat-lbl">Commission</span>
          <span class="vx-hstat-val" id="cv">0.00</span>
        </div>
        <div class="vx-hstat-div"></div>
        <div class="vx-hstat">
          <span class="vx-hstat-lbl">Deposited</span>
          <span class="vx-hstat-val" id="dv">0.00</span>
        </div>
      </div>
    </div>
  </section>

  <!-- QUICK ACTIONS -->
  <section class="vx-actions animate-up delay-1">
    <a href="recharge.php" class="vx-action vx-action-primary">
      <span class="vx-action-ic"><i class="fa-solid fa-circle-plus"></i></span>
      <span>Deposit</span>
    </a>
    <a href="withdraw.php" class="vx-action">
      <span class="vx-action-ic"><i class="fa-solid fa-money-bill-transfer"></i></span>
      <span>Withdraw</span>
    </a>
    <a href="tasks.php" class="vx-action">
      <span class="vx-action-ic"><i class="fa-solid fa-list-check"></i></span>
      <span>Tasks</span>
    </a>
    <a href="profile.php?open=financial" class="vx-action">
      <span class="vx-action-ic"><i class="fa-solid fa-chart-pie"></i></span>
      <span>Records</span>
    </a>
  </section>

  <!-- VIP SECTION -->
  <section class="vx-section animate-up delay-2">
    <div class="vx-section-head">
      <h2>VIP Status</h2>
      <a href="vip.php" class="vx-link">View all <i class="fa-solid fa-chevron-right"></i></a>
    </div>

    <!-- CURRENT VIP STATUS CARD -->
    <div class="vx-vip-card">
      <div class="vx-vip-top">
        <div>
          <div class="vx-vip-badge"><i class="fa-solid fa-crown"></i> <?php echo (int)$user['svip_level'] > 0 ? 'VIP '.(int)$user['svip_level'] : 'No active VIP'; ?></div>
          <div class="vx-vip-name"><?php echo (int)$user['svip_level'] > 0 ? htmlspecialchars($svip_tier['name'] ?? ('VIP '.(int)$user['svip_level'])) : 'Choose a VIP plan'; ?></div>
          <?php
            $cur_group_idx = floor(($user['svip_level']) / 5);
            $cur_group = (int)$user['svip_level'] > 0 ? (isset($group_names[$cur_group_idx]) ? $group_names[$cur_group_idx] : 'Master Tier') : 'No plan purchased';
          ?>
          <div class="vx-vip-group"><?php echo $cur_group; ?></div>
        </div>
        <div class="vx-vip-right">
          <div class="vx-vip-earn-lbl">Daily Earnings</div>
          <div class="vx-vip-earn">+$<?php echo number_format($svip_tier['max_daily_profit'] ?? 0, 2); ?></div>
        </div>
      </div>

      <!-- PROGRESS TO NEXT TIER -->
      <?php if($next_tier):
        $raw_progress = ($user['total_deposited'] / max(1, $next_tier['unlock_amount'])) * 100;
        $progress = min(100, $raw_progress);
        $shortfall = max(0, $next_tier['unlock_amount'] - $user['total_deposited']);
      ?>
      <div class="vx-progress">
        <div class="vx-prog-labels">
          <span>Progress to VIP <?php echo $next_tier['svip_level']; ?></span>
          <span><?php echo number_format($progress, 0); ?>%</span>
        </div>
        <div class="vx-prog-track">
          <div class="vx-prog-fill" id="vscProgFill" style="width:0%;"></div>
        </div>
        <div class="vx-prog-note">
          <i class="fa-solid fa-bolt" style="color:var(--blue);font-size:10px;"></i>
          $<?php echo number_format($shortfall, 2); ?> more to unlock VIP <?php echo $next_tier['svip_level']; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="vx-progress">
        <div class="vx-prog-max"><i class="fa-solid fa-trophy"></i> Maximum VIP Level Reached — Top Performer!</div>
      </div>
      <?php endif; ?>

      <!-- QUICK STATS -->
      <div class="vx-vip-stats">
        <div class="vx-vstat">
          <i class="fa-solid fa-list-check"></i>
          <div class="vx-vstat-val"><?php echo $svip_tier['daily_tasks_limit'] ?? 0; ?></div>
          <div class="vx-vstat-lbl">Tasks/Day</div>
        </div>
        <div class="vx-vstat">
          <i class="fa-solid fa-coins"></i>
          <div class="vx-vstat-val">$<?php echo number_format($svip_tier['task_profit_per_completion'] ?? 0, 2); ?></div>
          <div class="vx-vstat-lbl">Per Task</div>
        </div>
        <div class="vx-vstat">
          <i class="fa-solid fa-calendar-days"></i>
          <div class="vx-vstat-val"><?php echo $svip_tier['contract_duration_days'] ?? 0; ?></div>
          <div class="vx-vstat-lbl">Days</div>
        </div>
      </div>
    </div>

    <!-- ALL TIERS GRID -->
    <div class="vx-tier-label"><i class="fa-solid fa-layer-group"></i> All Tiers</div>
    <div class="vx-tier-grid" id="vipScroll">
      <?php foreach($tiers as $index => $tier):
        $is_current    = $tier['svip_level'] == $user['svip_level'];
        $is_unlocked   = $tier['svip_level'] <  $user['svip_level'];
        $is_locked     = $tier['svip_level'] >  $user['svip_level'];
        $t_group_idx   = floor(($tier['svip_level']) / 5);
        $t_group       = isset($group_names[$t_group_idx]) ? $group_names[$t_group_idx] : 'Master Tier';
        $t_shortfall   = max(0, $tier['unlock_amount'] - $user['total_deposited']);
        $t_has_balance = $user['total_deposited'] >= $tier['unlock_amount'];
        $tile_class    = $is_current ? 'vx-tier-current' : ($is_unlocked ? 'vx-tier-done' : '');
      ?>
      <div class="vx-tier <?php echo $tile_class; ?>">
        <div class="vx-t-top">
          <div class="vx-t-lvl"><?php echo $tier['svip_level']; ?></div>
          <?php if($is_current): ?>
            <span class="vx-t-status vx-ts-current"><i class="fa-solid fa-circle-dot"></i> Active</span>
          <?php elseif($is_unlocked): ?>
            <span class="vx-t-status vx-ts-done"><i class="fa-solid fa-check"></i> Done</span>
          <?php else: ?>
            <span class="vx-t-status vx-ts-locked"><i class="fa-solid fa-lock"></i> Locked</span>
          <?php endif; ?>
        </div>
        <div class="vx-t-name"><?php echo htmlspecialchars($tier['name'] ?? 'VIP '.$tier['svip_level']); ?></div>
        <div class="vx-t-group"><?php echo $t_group; ?></div>
        <div class="vx-t-income">+$<?php echo number_format($tier['max_daily_profit'], 2); ?>/day</div>
        <?php if($is_locked): ?>
          <?php if($t_has_balance): ?>
          <button class="vx-t-btn" onclick="confirmUnlock(<?php echo $tier['svip_level'];?>,<?php echo $tier['unlock_amount'];?>)">
            <i class="fa-solid fa-lock-open"></i> Unlock
          </button>
          <?php else: ?>
          <button class="vx-t-btn" onclick="showRecharge(<?php echo $tier['svip_level'];?>,<?php echo $tier['unlock_amount'];?>,<?php echo $t_shortfall;?>)">
            <i class="fa-solid fa-arrow-up"></i> $<?php echo number_format($t_shortfall, 0); ?> needed
          </button>
          <?php endif; ?>
        <?php elseif($is_current): ?>
        <a href="tasks.php" class="vx-t-tasks"><i class="fa-solid fa-play"></i> Do Tasks</a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- REFERRAL LINK -->
  <section class="vx-section animate-up delay-3" style="padding-bottom:8px;">
    <div class="vx-refer-card">
      <div class="vx-refer-head">
        <span class="vx-refer-ic"><i class="fa-solid fa-gift"></i></span>
        <h3 class="vx-refer-title">Invite &amp; Earn</h3>
      </div>
      <p class="vx-refer-sub">Earn generous commissions on every deposit made by your direct referrals.</p>
      <?php $referral_link = rtrim(PLATFORM_URL, '/') . '/user/register.php?ref=' . rawurlencode($user['referral_code']); ?>
      <div class="vx-refer-code" id="referralLink"><?php echo htmlspecialchars($referral_link); ?></div>
      <button class="btn-copy" id="copyBtn" onclick="copyRef()">
        <i class="fa-regular fa-copy"></i> Copy Referral Link
      </button>
    </div>
  </section>

  </div>
</main>

<?php $currentNav = 'dashboard'; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<!-- TOAST -->
<div class="toast" id="toast"></div>
<div class="balance-notice" id="balanceNotice" role="status" aria-live="polite"></div>

<!-- RECHARGE SHEET -->
<div class="recharge-overlay" id="rechargeOverlay" onclick="if(event.target===this)closeRecharge()">
  <div class="recharge-sheet">
    <div class="rs-handle"></div>
    <div class="rs-head">
      <div class="rs-icon-wrap"><i class="fas fa-credit-card"></i></div>
      <div class="rs-title">Top Up Required</div>
    </div>
    <div class="rs-body">
      Your balance is too low to unlock <strong>VIP <span id="rs-level"></span></strong>. Recharge your account to continue earning more.
    </div>
    <div class="rs-amounts">
      <div>
        <div class="rs-amt-lbl">Your Balance</div>
        <div class="rs-amt-val green"><?php echo number_format($user['total_deposited'],2); ?> <small style="font-size:11px;font-weight:500;color:var(--muted)">USDT</small></div>
      </div>
      <div>
        <div class="rs-amt-lbl">Required</div>
        <div class="rs-amt-val" id="rs-required"></div>
      </div>
    </div>
    <div class="rs-need">Need <strong id="rs-shortfall"></strong> more USDT to unlock</div>
    <div class="rs-foot">
      <button class="rs-cancel" onclick="closeRecharge()">Cancel</button>
      <a href="recharge.php" class="rs-recharge"><i class="fa-solid fa-plus"></i> Recharge Now</a>
    </div>
  </div>
</div>

<!-- CONFIRM UNLOCK MODAL -->
<div class="confirm-overlay" id="cOverlay" onclick="if(event.target===this)closeConfirm()">
  <div class="confirm-modal">
    <div class="cm-head">
      <div class="cm-icon"><i class="fa-solid fa-crown"></i></div>
      <div class="cm-title">Unlock VIP <span id="cm-level"></span></div>
    </div>
    <div class="cm-body">
      This will deduct<span class="cm-amount" id="cm-amount"></span>from your balance.
      <br><small style="font-size:11px;color:var(--muted);"><i class="fa fa-lock"></i> Secure transaction — encrypted &amp; verified</small>
    </div>
    <div class="cm-foot">
      <button class="cm-cancel" onclick="closeConfirm()">Cancel</button>
      <button class="cm-confirm" id="cm-confirm-btn" onclick="doUnlock()">Confirm</button>
    </div>
  </div>
</div>

<!-- DAILY ANNOUNCEMENT MODAL -->
<div class="modal-overlay" id="daOverlay">
  <div class="modal-sheet">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:16px;">
      <div style="display:flex;gap:10px;align-items:center;">
        <div class="modal-icon-wrap" style="width:40px;height:40px;margin:0;border-radius:12px;font-size:16px;">
          <i class="fa-solid fa-bullhorn"></i>
        </div>
        <span style="font-size:11px;font-weight:800;color:var(--blue);text-transform:uppercase;letter-spacing:.05em;">News</span>
      </div>
      <button onclick="closeDailyModal()" aria-label="Close announcement" style="background:none;border:none;font-size:18px;color:var(--muted);cursor:pointer;">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <h3 style="font-size:18px;font-weight:800;margin-bottom:12px;color:var(--ink);text-align:left;" id="da-title">Title</h3>
    <div style="font-size:14px;color:var(--ink-2);line-height:1.6;margin-bottom:20px;max-height:200px;overflow-y:auto;text-align:left;" id="da-body"></div>
    <button onclick="closeDailyModal()" class="btn btn-primary" style="width:100%">Got it</button>
  </div>
</div>

<!-- PHASE B6: shared showToast(), was previously defined inline in this file's <script> block below -->
<script src="../public/assets/js/toast.js"></script>
<script>
/* ── BALANCE ANIMATION ── */
function animBal(i,d,t,dur){
  var e1=document.getElementById(i),e2=document.getElementById(d),t0=Date.now();
  (function tick(){
    var p=Math.min((Date.now()-t0)/dur,1),ease=1-Math.pow(1-p,3),v=t*ease;
    e1.textContent=Math.floor(v).toLocaleString();
    e2.textContent=(v%1).toFixed(2).substring(2);
    if(p<1)requestAnimationFrame(tick);
  })();
}
function animNum(id,t,dur){
  var el=document.getElementById(id);if(!el)return;
  var t0=Date.now();
  (function tick(){
    var p=Math.min((Date.now()-t0)/dur,1),ease=1-Math.pow(1-p,3);
    el.textContent=(t*ease).toFixed(2);
    if(p<1)requestAnimationFrame(tick);
  })();
}
document.addEventListener('DOMContentLoaded',function(){
  setTimeout(function(){
    animBal('bi','bd',<?php echo floatval($user['balance']);?>,2000);
    animNum('cv',<?php echo floatval($user['commission_balance']);?>,1700);
    animNum('dv',<?php echo floatval($user['total_deposited']);?>,1600);
    animNum('todayEarned',<?php echo $today_earned; ?>,1800);
  },200);

  setTimeout(function(){
    var fill=document.getElementById('vscProgFill');
    if(fill){fill.style.width='<?php echo isset($progress) ? number_format($progress,2) : "100"; ?>%';}
  },1000);
});

/* ── NOTIFICATIONS ── */
var _notifData=null,_notifLoaded=false;
function applyBadges(total){
  var bell=document.getElementById('bell-badge');
  if(bell)bell.hidden=!(total>0);
}
function timeAgo(ds){
  if(!ds)return'Just now';
  var d=new Date(ds.replace(' ','T')),now=new Date(),s=Math.floor((now-d)/1000);
  if(s<60)return'Just now';
  if(s<3600)return Math.floor(s/60)+'m ago';
  if(s<86400)return Math.floor(s/3600)+'h ago';
  return Math.floor(s/86400)+'d ago';
}
/* PHASE B38: escapes admin-authored title text before it's concatenated into
   an innerHTML template below (announcement/message titles previously went in
   unescaped — closes a stored-XSS gap reachable if an admin account is ever
   compromised or a malicious admin abuses the compose forms). */
function _escHtml(s){var d=document.createElement('div');d.textContent=String(s==null?'':s);return d.innerHTML;}
function renderNotifHTML(d){
  var html='';
  if(d.announcements&&d.announcements.length){d.announcements.forEach(a=>{html+=`<div class="nm-item"><div class="nm-ico o"><i class="fa-solid fa-bullhorn"></i></div><div class="nm-content"><div class="nm-title">${_escHtml(a.title)}</div><div class="nm-meta">${timeAgo(a.created_at)}</div></div></div>`;});}
  if(d.messages&&d.messages.length){d.messages.forEach(m=>{html+=`<div class="nm-item"><div class="nm-ico b"><i class="fa-solid fa-envelope"></i></div><div class="nm-content"><div class="nm-title">${_escHtml(m.title)}</div><div class="nm-meta">${timeAgo(m.created_at)}</div></div></div>`;});}
  if(d.deposits&&d.deposits.length){d.deposits.forEach(dep=>{html+=`<div class="nm-item"><div class="nm-ico g"><i class="fa-solid fa-circle-arrow-down"></i></div><div class="nm-content"><div class="nm-title">Deposit $${parseFloat(dep.amount).toFixed(2)} <span class="nm-status ${dep.status}">${dep.status}</span></div><div class="nm-meta">${timeAgo(dep.created_at)}</div></div></div>`;});}
  if(d.withdrawals&&d.withdrawals.length){d.withdrawals.forEach(w=>{html+=`<div class="nm-item"><div class="nm-ico r"><i class="fa-solid fa-circle-arrow-up"></i></div><div class="nm-content"><div class="nm-title">Withdrawal $${parseFloat(w.amount).toFixed(2)} <span class="nm-status ${w.status}">${w.status}</span></div><div class="nm-meta">${timeAgo(w.requested_at)}</div></div></div>`;});}
  if(!html)html='<div style="padding:40px;text-align:center;color:var(--muted);">No new notifications</div>';
  return html;
}
function loadNotif(){
  document.getElementById('nm-loading').style.display='block';
  fetch('../api/notifications.php',{credentials:'same-origin'}).then(r=>r.json()).then(d=>{
    document.getElementById('nm-loading').style.display='none';
    if(d.success){
      _notifData=d;_notifLoaded=true;
      document.getElementById('nm-body-content').innerHTML=renderNotifHTML(d);
      var total=(d.announcements.length||0)+(d.messages.length||0)+(d.deposits.length||0)+(d.withdrawals.length||0);
      var seen='';try{seen=localStorage.getItem('vertex_notifications_seen')||'';}catch(e){}
      if(_notifOpen)markNotificationsSeen();else applyBadges(total>0&&notifSignature(d)!==seen?1:0);
    }
  }).catch(()=>{
    document.getElementById('nm-loading').style.display='none';
    document.getElementById('nm-body-content').innerHTML='<div style="padding:20px;text-align:center;">Connection Error</div>';
  });
}
function openNotif(){_notifOpen=true;var el=document.getElementById('nOverlay');el.hidden=false;el.style.display='';el.classList.add('open');applyBadges(0);if(!_notifLoaded)loadNotif();else markNotificationsSeen();}
function closeNotif(){_notifOpen=false;document.getElementById('nOverlay').classList.remove('open');}
loadNotif();

/* ── REFERRAL COPY ── */
function copyRef(){
  var referralLink=document.getElementById('referralLink')?.textContent.trim();
  (navigator.clipboard?navigator.clipboard.writeText(referralLink):Promise.reject()).catch(function(){
    var inp=document.createElement('input');inp.value=referralLink;
    document.body.appendChild(inp);inp.select();document.execCommand('copy');inp.remove();
  }).finally(function(){
    var btn=document.getElementById('copyBtn'),original=btn.innerHTML;
    btn.innerHTML='<i class="fa-solid fa-check"></i> Copied';
    showToast('Referral link copied!');
    setTimeout(function(){btn.innerHTML=original;},2000);
  });
}

/* ── VIP UNLOCK ── */
var pendingLevel=null,pendingAmount=null;

function showRecharge(level,required,shortfall){
  var el=document.getElementById('balanceNotice');
  el.textContent='Balance not enough. Need '+shortfall.toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2})+' more USDT.';
  el.classList.add('show');
  clearTimeout(window._balanceNoticeTimer);
  window._balanceNoticeTimer=setTimeout(function(){el.classList.remove('show');},2400);
}
function closeRecharge(){document.getElementById('balanceNotice').classList.remove('show');}

function confirmUnlock(level,amount){
  pendingLevel=level;pendingAmount=amount;
  document.getElementById('cm-level').textContent=level;
  document.getElementById('cm-amount').textContent=amount.toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2})+' USDT';
  document.getElementById('cOverlay').classList.add('open');
  document.body.style.overflow='hidden';
}
function closeConfirm(){document.getElementById('cOverlay').classList.remove('open');document.body.style.overflow='';pendingLevel=null;pendingAmount=null;}

async function doUnlock(){
  if(!pendingLevel)return;
  var btn=document.getElementById('cm-confirm-btn');
  btn.disabled=true;btn.textContent='Processing…';
  try{
    var r=await fetch('../api/unlock_svip.php',{
      method:'POST',credentials:'same-origin',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({svip_level:pendingLevel})
    });
    var d=await r.json();
    closeConfirm();
    if(d.success){
      showToast('VIP '+pendingLevel+' unlocked!','ok');
      setTimeout(function(){location.reload();},1800);
    }else{
      showToast(d.message||'Failed to unlock.','err');
    }
  }catch(e){
    closeConfirm();showToast('Network error. Try again.','err');
  }
  btn.disabled=false;btn.textContent='Confirm';
}

document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeConfirm();closeRecharge();}});

/* ── DAILY MODAL ── */
(function(){
  var _daId=null;
  window.closeDailyModal=function(){
    document.getElementById('daOverlay').classList.remove('open');
    if(_daId){fetch('../api/daily_modal.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({ann_id:_daId})}).catch(()=>{});_daId=null;}
  };
  document.addEventListener('DOMContentLoaded',function(){
    setTimeout(function(){
      fetch('../api/daily_modal.php',{credentials:'same-origin'}).then(r=>r.json()).then(d=>{
        if(d.success&&d.show&&d.ann){
          _daId=d.ann.id;
          document.getElementById('da-title').textContent=d.ann.title;
          document.getElementById('da-body').innerHTML=_escHtml(d.ann.content||'').replace(/\n/g,'<br>');
          document.getElementById('daOverlay').classList.add('open');
        }
      }).catch(()=>{});
    },1000);
  });
})();

/* PHASE B8: removed a second, dead "live activity feed" implementation
   that used to live here. It called document.getElementById('lfFeed'),
   but no element with id="lfFeed" exists anywhere in this file's HTML
   (confirmed by direct search before removal) — its own `if(!feed)return;`
   guard made the entire block a no-op on every single page load.

   PHASE D1: the remaining floating "live activity" popup (live-feed.php,
   previously included below and hidden here via #lf-container CSS) has
   been removed from every page — it's superseded by the Homepage's own
   Recent Platform Activity section. Floating third-party activity toasts
   no longer appear on any authenticated page. */
</script>

<?php include 'support-widget.php'; ?>
<?php include 'spin_wheel.php'; ?>
</body>
</html>
