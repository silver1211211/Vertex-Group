<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
if (!$user || !is_array($user)) { session_destroy(); header('Location: login.php'); exit; }

$page_title = t('task', 'Investments');
$svip_tier  = get_svip_tier($user['svip_level']);

global $pdo;
$stmt = $pdo->prepare("SELECT id FROM telegram_channel_rewards WHERE user_id = ? LIMIT 1");
$stmt->execute([$user['id']]);
$tgRewardClaimed = (bool) $stmt->fetch();
unset($stmt);

$tgRewardAmount = round((float) get_setting('telegram_reward_amount', 0.50), 2);
$tgChannelUrl   = 'https://t.me/+qqFig0vWOAw0YTQ0';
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
<style>
/* ══════════════════════════════════════════════════════════
   VERTEX GROUP — INVESTMENTS PAGE
   Same token system as the redesigned user/dashboard.php, kept
   self-contained in this page's own <style> block per the project's
   one-stylesheet-per-page convention (no shared CSS file created).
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
  --amber:    #b45309;
  --amber-bg: #fffbeb;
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
  --sh-lg:    0 22px 50px rgba(15,23,42,.12);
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

@keyframes fadeIn  { from{opacity:0} to{opacity:1} }
@keyframes fadeUp  { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
@keyframes spin    { to{transform:rotate(360deg)} }
.anim { opacity:0; animation:fadeUp .45s var(--ease) forwards; }
@media(prefers-reduced-motion:reduce){ .anim{ animation:none!important; opacity:1; } }

.vx-shell { max-width:520px; margin:0 auto; }
@media (min-width:641px)  { .vx-shell { max-width:600px; } :root{ --pad:24px; } }
@media (min-width:1024px) { .vx-shell { max-width:900px; } }

/* ── TOPBAR ── */
.topbar { position:fixed; top:0; left:0; right:0; z-index:50; height:var(--top-h); background:var(--surface); border-bottom:1px solid var(--border); }
.vx-tb-inner { max-width:520px; margin:0 auto; height:100%; display:flex; flex-direction:column; justify-content:center; padding:0 var(--pad); }
@media (min-width:641px)  { .vx-tb-inner { max-width:600px; } }
@media (min-width:1024px) { .vx-tb-inner { max-width:900px; } }
.vx-tb-sub { font-size:11.5px; color:var(--muted); font-weight:600; }

/* ── PAGE HEADER ── */
.vx-header { padding:20px var(--pad) 0; }
.vx-header h1 { font-family:'Barlow',sans-serif; font-size:24px; font-weight:800; color:var(--ink); letter-spacing:-.02em; margin-bottom:4px; }
.vx-header p  { font-size:13px; color:var(--muted); line-height:1.5; }

/* ── SEGMENTED CONTROL ── */
.vx-tabs { padding:16px var(--pad) 0; }
.vx-tabbar { display:flex; background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:4px; gap:4px; }
.vx-tab {
  flex:1; padding:10px 6px; background:transparent; border:none; border-radius:9px;
  font-size:12.5px; font-weight:700; color:var(--muted); cursor:pointer;
  transition:all .18s var(--ease); display:flex; align-items:center; justify-content:center; gap:6px;
}
.vx-tab .vx-tab-count { font-size:10px; font-weight:800; background:var(--border-2); color:var(--ink-2); border-radius:999px; padding:1px 6px; }
.vx-tab.active { background:var(--blue); color:#fff; box-shadow:var(--sh-sm); }
.vx-tab.active .vx-tab-count { background:rgba(255,255,255,.22); color:#fff; }
@media (max-width:359px) { .vx-tab { font-size:11px; padding:9px 3px; gap:4px; } }

/* ── SUMMARY STRIP ── */
.vx-summary {
  display:grid; grid-template-columns:repeat(4,1fr); gap:8px;
  padding:14px var(--pad) 0;
}
.vx-sum-item {
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-sm);
  padding:10px 6px; text-align:center;
}
.vx-sum-val { font-family:'Barlow',sans-serif; font-size:15px; font-weight:800; color:var(--ink); line-height:1.2; }
.vx-sum-lbl { font-size:8.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-top:3px; }

/* ── PANES ── */
.vx-pane { padding:16px var(--pad) 0; }
.vx-pane[hidden] { display:none; }

/* ── INVESTMENT CARD ── */
.inv-card {
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg);
  padding:18px; margin-bottom:12px; box-shadow:var(--sh-sm);
}
.inv-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
.inv-badge { display:inline-flex; align-items:center; gap:6px; background:var(--blue); color:#fff; padding:5px 12px; border-radius:999px; font-size:11px; font-weight:800; }
.inv-badge.ready { background:var(--green); }
.inv-countdown { font-size:12px; font-weight:700; color:var(--blue-dk); background:#eff6ff; border:1px solid #dbeafe; padding:5px 10px; border-radius:8px; }
.inv-countdown.ready { color:var(--green); background:var(--green-bg); border-color:#bbf7d0; }

.inv-rows { background:var(--bg); border:1px solid var(--border-2); border-radius:12px; overflow:hidden; margin-bottom:14px; }
.inv-row { display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-bottom:1px solid var(--border-2); }
.inv-row:last-child { border-bottom:none; }
.inv-row-lbl { font-size:12px; color:var(--ink-2); font-weight:500; }
.inv-row-val { font-size:14px; font-weight:800; color:var(--ink); }
.inv-row-val.total { color:var(--blue-dk); }
.inv-row-val.green { color:var(--green); }

.inv-meta { font-size:11px; color:var(--muted); margin-bottom:4px; }

.vx-btn {
  width:100%; border:none; border-radius:10px; padding:13px;
  font-size:13.5px; font-weight:800; cursor:pointer; transition:opacity .15s;
  display:flex; align-items:center; justify-content:center; gap:8px;
}
.vx-btn-primary { background:var(--blue); color:#fff; }
.vx-btn-primary:hover { opacity:.9; }
.vx-btn-primary:disabled { background:var(--border); color:var(--muted); cursor:not-allowed; opacity:1; }
.vx-btn-outline { background:var(--surface); border:1px solid var(--border); color:var(--ink-2); }

/* ── HISTORY ROWS ── */
.hist-list { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); box-shadow:var(--sh-sm); padding:4px 16px; }
.hist-row { display:flex; align-items:center; gap:12px; padding:13px 0; border-bottom:1px solid var(--border-2); }
.hist-row:last-child { border-bottom:none; }
.hist-ic { width:38px; height:38px; border-radius:11px; background:var(--green-bg); color:var(--green); display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
.hist-info { flex:1; min-width:0; }
.hist-title { font-size:13.5px; font-weight:700; color:var(--ink); }
.hist-sub   { font-size:11px; color:var(--muted); margin-top:1px; }
.hist-amt   { font-family:'Barlow',sans-serif; font-size:14px; font-weight:800; color:var(--green); flex-shrink:0; }

.vx-loadmore { margin-top:12px; }

/* ── EMPTY / LOADING STATES ── */
.vx-empty { padding:40px 20px; text-align:center; background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); }
.vx-empty-ic { font-size:28px; color:var(--muted); margin-bottom:12px; }
.vx-empty-title { font-weight:800; color:var(--ink); margin-bottom:4px; font-size:15px; }
.vx-empty-sub { font-size:13px; color:var(--muted); line-height:1.55; margin-bottom:16px; max-width:280px; margin-left:auto; margin-right:auto; }
.vx-loading { padding:40px 20px; text-align:center; color:var(--muted); }
.vx-loading i { font-size:22px; color:var(--blue); animation:spin 1s linear infinite; display:inline-block; }
.vx-error { padding:24px 20px; text-align:center; color:var(--red); background:var(--red-bg); border:1px solid #fecaca; border-radius:var(--r-lg); font-size:13px; font-weight:600; }

/* ── ONE-TIME BONUS ── */
.vx-bonus-section { padding:22px var(--pad) 0; }
.vx-section-head { margin-bottom:12px; }
.vx-section-head h2 { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); }
.tg-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); padding:18px; box-shadow:var(--sh-sm); display:flex; gap:14px; align-items:flex-start; }
.tg-ic { width:46px; height:46px; border-radius:14px; background:#2AABEE; display:flex; align-items:center; justify-content:center; font-size:20px; color:#fff; flex-shrink:0; }
.tg-body { flex:1; min-width:0; }
.tg-title { font-size:14px; font-weight:800; color:var(--ink); margin-bottom:4px; }
.tg-desc { font-size:12px; color:var(--ink-2); line-height:1.55; margin-bottom:12px; }
.tg-reward { font-size:13px; font-weight:800; color:#2AABEE; margin-bottom:12px; }
.tg-btn { background:#2AABEE; color:#fff; border:none; border-radius:9px; padding:11px 18px; font-size:12.5px; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:opacity .15s; }
.tg-btn:hover { opacity:.9; }
.tg-btn:disabled { opacity:.6; cursor:not-allowed; }
.tg-done { display:flex; align-items:center; gap:8px; color:var(--green); font-weight:800; font-size:13px; background:var(--green-bg); border:1px solid #bbf7d0; border-radius:9px; padding:10px 14px; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+18px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:var(--ink); color:#fff; padding:12px 22px; border-radius:10px;
  font-size:13px; font-weight:700; display:flex; align-items:center; gap:8px;
  box-shadow:0 10px 30px rgba(15,23,42,.25); z-index:500; opacity:0; pointer-events:none;
  transition:all .3s var(--spring); white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok  { background:var(--green); }
.toast.err { background:var(--red); }

/* ── DESKTOP: two-column layout ── */
@media (min-width:1024px) {
  .vx-desktop-grid { display:grid; grid-template-columns:1.4fr 1fr; gap:24px; align-items:start; }
}
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<div class="topbar anim">
  <div class="vx-tb-inner">
    <span class="vg-wordmark">Vertex Group</span>
    <span class="vx-tb-sub">Investments</span>
  </div>
</div>

<main>
  <div class="vx-shell">

    <section class="vx-header anim">
      <h1>Investments</h1>
      <p>Track active cycles and claim matured returns.</p>
    </section>

    <section class="vx-summary anim" id="summaryStrip">
      <div class="vx-sum-item"><div class="vx-sum-val" id="sumActive">—</div><div class="vx-sum-lbl">Active</div></div>
      <div class="vx-sum-item"><div class="vx-sum-val" id="sumClaimable">—</div><div class="vx-sum-lbl">Claimable</div></div>
      <div class="vx-sum-item"><div class="vx-sum-val" id="sumCompleted">—</div><div class="vx-sum-lbl">Completed</div></div>
      <div class="vx-sum-item"><div class="vx-sum-val" id="sumReturns">—</div><div class="vx-sum-lbl">Returns</div></div>
    </section>

    <nav class="vx-tabs anim" aria-label="Investment status">
      <div class="vx-tabbar" role="tablist">
        <button class="vx-tab active" role="tab" aria-selected="true" aria-controls="panePending" id="tabPending" onclick="switchInvTab('pending')">
          Pending <span class="vx-tab-count" id="countPending">0</span>
        </button>
        <button class="vx-tab" role="tab" aria-selected="false" aria-controls="paneClaimable" id="tabClaimable" onclick="switchInvTab('claimable')">
          Claimable <span class="vx-tab-count" id="countClaimable">0</span>
        </button>
        <button class="vx-tab" role="tab" aria-selected="false" aria-controls="paneHistory" id="tabHistory" onclick="switchInvTab('history')">
          History <span class="vx-tab-count" id="countHistory">0</span>
        </button>
      </div>
    </nav>

    <div class="vx-desktop-grid">
      <div>
        <section class="vx-pane anim" id="panePending" role="tabpanel" aria-labelledby="tabPending">
          <div class="vx-loading" id="pendingLoading"><i class="fa-solid fa-spinner"></i></div>
        </section>

        <section class="vx-pane anim" id="paneClaimable" role="tabpanel" aria-labelledby="tabClaimable" hidden>
          <div class="vx-loading"><i class="fa-solid fa-spinner"></i></div>
        </section>

        <section class="vx-pane anim" id="paneHistory" role="tabpanel" aria-labelledby="tabHistory" hidden>
          <div class="vx-loading"><i class="fa-solid fa-spinner"></i></div>
        </section>
      </div>

      <div>
        <!-- ONE-TIME BONUS -->
        <section class="vx-bonus-section anim">
          <div class="vx-section-head"><h2>One-time bonus</h2></div>
          <?php if (!$tgRewardClaimed): ?>
          <div class="tg-card" id="tgCard">
            <div class="tg-ic"><i class="fa-brands fa-telegram"></i></div>
            <div class="tg-body">
              <div class="tg-title">Join our Telegram community</div>
              <div class="tg-desc">Follow Vertex Group on Telegram for platform updates. This one-time bonus is credited once, for the life of your account.</div>
              <div class="tg-reward">$<?php echo number_format($tgRewardAmount, 2); ?> reward</div>
              <button class="tg-btn" id="tgBtn" onclick="claimTelegramBonus()">
                <i class="fa-brands fa-telegram"></i> Join Channel
              </button>
            </div>
          </div>
          <?php else: ?>
          <div class="tg-card" id="tgCard">
            <div class="tg-ic"><i class="fa-brands fa-telegram"></i></div>
            <div class="tg-body">
              <div class="tg-title">Join our Telegram community</div>
              <div class="tg-done"><i class="fa-solid fa-circle-check"></i> Completed — $<?php echo number_format($tgRewardAmount, 2); ?> credited</div>
            </div>
          </div>
          <?php endif; ?>
        </section>
      </div>
    </div>

  </div>
</main>

<?php $currentNav = 'tasks'; $bottomNavSpacer = true; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="../public/assets/js/toast.js"></script>
<script>
const TG_CHANNEL_URL = <?php echo json_encode($tgChannelUrl); ?>;

function escHtml(s){ var d=document.createElement('div'); d.textContent = (s===null||s===undefined) ? '' : String(s); return d.innerHTML; }
function money(v){ return parseFloat(v||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function pct(v){ var p=parseFloat(v||0)*100; return (Math.round(p*100)/100).toString().replace(/\.00$/,'') + '%'; }

/* ── Tabs ── */
function switchInvTab(name){
  ['pending','claimable','history'].forEach(function(n){
    document.getElementById('pane'+cap(n)).hidden = (n!==name);
    var tab=document.getElementById('tab'+cap(n));
    tab.classList.toggle('active', n===name);
    tab.setAttribute('aria-selected', n===name ? 'true':'false');
  });
}
function cap(s){ return s.charAt(0).toUpperCase()+s.slice(1); }

/* ── Countdown (server-time derived, display only) ── */
var _countdownTimers = [];
function clearCountdowns(){ _countdownTimers.forEach(clearInterval); _countdownTimers = []; }

function formatRemaining(ms){
  if (ms <= 0) return 'Ready to claim';
  var totalMin = Math.floor(ms/60000);
  var h = Math.floor(totalMin/60), m = totalMin%60;
  return h+'h '+m+'m remaining';
}

function startCountdown(el, maturesIso, serverNowIso){
  var deltaToMaturity = new Date(maturesIso.replace(' ','T')) - new Date(serverNowIso.replace(' ','T'));
  var fetchedAt = Date.now();
  function tick(){
    var remaining = deltaToMaturity - (Date.now() - fetchedAt);
    if (remaining <= 0){
      el.textContent = 'Ready to claim';
      el.classList.add('ready');
      clearInterval(timer);
      setTimeout(loadInvestments, 1200); // recheck with the server, not just the local clock
      return;
    }
    el.textContent = formatRemaining(remaining);
  }
  tick();
  var timer = setInterval(tick, 30000);
  _countdownTimers.push(timer);
}

/* ── Render helpers ── */
function renderPending(list, serverNow){
  var wrap = document.getElementById('panePending');
  if (!list.length){
    wrap.innerHTML = '<div class="vx-empty"><div class="vx-empty-ic"><i class="fa-solid fa-hourglass-half"></i></div>'
      + '<div class="vx-empty-title">No active investment</div>'
      + '<div class="vx-empty-sub">Choose a VIP plan to begin a new investment cycle.</div>'
      + '<a href="vip.php" class="vx-btn vx-btn-primary" style="text-decoration:none;display:inline-flex;width:auto;padding:11px 22px;">Start New Investment</a></div>';
    return;
  }
  wrap.innerHTML = list.map(function(inv, i){
    return '<div class="inv-card">'
      + '<div class="inv-top"><span class="inv-badge">VIP '+escHtml(inv.svip_level)+'</span><span class="inv-countdown" id="cd-'+inv.id+'">Loading…</span></div>'
      + '<div class="inv-rows">'
      +   '<div class="inv-row"><span class="inv-row-lbl">Principal</span><span class="inv-row-val">$'+money(inv.principal_amount)+'</span></div>'
      +   '<div class="inv-row"><span class="inv-row-lbl">Return</span><span class="inv-row-val">'+pct(inv.return_percentage)+'</span></div>'
      +   '<div class="inv-row"><span class="inv-row-lbl">Profit</span><span class="inv-row-val green">$'+money(inv.profit_amount)+'</span></div>'
      +   '<div class="inv-row"><span class="inv-row-lbl">Total claim</span><span class="inv-row-val total">$'+money(inv.total_claim_amount)+'</span></div>'
      + '</div>'
      + '<div class="inv-meta">Started '+escHtml(inv.started_at)+'</div>'
      + '<div class="inv-meta">Matures '+escHtml(inv.matures_at)+'</div>'
      + '</div>';
  }).join('');
  list.forEach(function(inv){
    var el = document.getElementById('cd-'+inv.id);
    if (el) startCountdown(el, inv.matures_at, serverNow);
  });
}

function renderClaimable(list){
  var wrap = document.getElementById('paneClaimable');
  if (!list.length){
    wrap.innerHTML = '<div class="vx-empty"><div class="vx-empty-ic"><i class="fa-solid fa-circle-check"></i></div>'
      + '<div class="vx-empty-title">Nothing to claim yet</div>'
      + '<div class="vx-empty-sub">Your matured investments will appear here.</div></div>';
    return;
  }
  wrap.innerHTML = list.map(function(inv){
    return '<div class="inv-card">'
      + '<div class="inv-top"><span class="inv-badge ready">VIP '+escHtml(inv.svip_level)+'</span><span class="inv-countdown ready">Matured</span></div>'
      + '<div class="inv-rows">'
      +   '<div class="inv-row"><span class="inv-row-lbl">Principal</span><span class="inv-row-val">$'+money(inv.principal_amount)+'</span></div>'
      +   '<div class="inv-row"><span class="inv-row-lbl">Profit</span><span class="inv-row-val green">$'+money(inv.profit_amount)+'</span></div>'
      +   '<div class="inv-row"><span class="inv-row-lbl">Total to claim</span><span class="inv-row-val total">$'+money(inv.total_claim_amount)+'</span></div>'
      + '</div>'
      + '<button class="vx-btn vx-btn-primary" onclick="claimInvestment('+inv.id+',this)"><i class="fa-solid fa-circle-check"></i> Claim Return</button>'
      + '</div>';
  }).join('');
}

var _historyOffset = 0, _historyLoading = false;
function renderHistory(list, hasMore, append){
  var wrap = document.getElementById('paneHistory');
  if (!append && !list.length){
    wrap.innerHTML = '<div class="vx-empty"><div class="vx-empty-ic"><i class="fa-solid fa-clock-rotate-left"></i></div>'
      + '<div class="vx-empty-title">No completed investments yet</div>'
      + '<div class="vx-empty-sub">Completed and claimed cycles will appear here.</div></div>';
    return;
  }
  var rowsHtml = list.map(function(inv){
    return '<div class="hist-row">'
      + '<div class="hist-ic"><i class="fa-solid fa-check"></i></div>'
      + '<div class="hist-info"><div class="hist-title">VIP '+escHtml(inv.svip_level)+' investment</div>'
      + '<div class="hist-sub">Claimed '+escHtml(inv.claimed_at||'')+'</div></div>'
      + '<div class="hist-amt">+$'+money(inv.total_claim_amount)+'</div>'
      + '</div>';
  }).join('');
  if (append){
    var list_el = wrap.querySelector('.hist-list');
    if (list_el) list_el.insertAdjacentHTML('beforeend', rowsHtml);
  } else {
    wrap.innerHTML = '<div class="hist-list">'+rowsHtml+'</div>';
  }
  var existingBtn = document.getElementById('histLoadMoreBtn');
  if (existingBtn) existingBtn.parentElement.remove();
  if (hasMore){
    wrap.insertAdjacentHTML('beforeend', '<div class="vx-loadmore"><button class="vx-btn vx-btn-outline" id="histLoadMoreBtn" onclick="loadMoreHistory()">Load more</button></div>');
  }
}

/* ── Load ── */
async function loadInvestments(){
  clearCountdowns();
  _historyOffset = 0;
  try{
    const r = await fetch('../api/get_investments.php?history_limit=10&history_offset=0', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success){ throw new Error(d.message||'Failed'); }

    document.getElementById('sumActive').textContent     = d.data.summary.active_count;
    document.getElementById('sumClaimable').textContent  = '$'+money(d.data.summary.claimable_amount);
    document.getElementById('sumCompleted').textContent  = d.data.summary.completed_count;
    document.getElementById('sumReturns').textContent    = '$'+money(d.data.summary.total_returns);

    document.getElementById('countPending').textContent    = d.data.active.length;
    document.getElementById('countClaimable').textContent  = d.data.claimable.length;
    document.getElementById('countHistory').textContent    = d.data.summary.completed_count;

    renderPending(d.data.active, d.data.server_now);
    renderClaimable(d.data.claimable);
    renderHistory(d.data.history, d.data.history_has_more, false);
  }catch(e){
    var msg = '<div class="vx-error">We couldn\'t load your investments. Please try again.</div>';
    document.getElementById('panePending').innerHTML = msg;
    document.getElementById('paneClaimable').innerHTML = msg;
    document.getElementById('paneHistory').innerHTML = msg;
  }
}

async function loadMoreHistory(){
  if (_historyLoading) return;
  _historyLoading = true;
  var btn = document.getElementById('histLoadMoreBtn');
  if (btn){ btn.disabled = true; btn.textContent = 'Loading…'; }
  _historyOffset += 10;
  try{
    const r = await fetch('../api/get_investments.php?history_limit=10&history_offset='+_historyOffset, {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (d.success){ renderHistory(d.data.history, d.data.history_has_more, true); }
  }catch(e){ showToast('Could not load more history.','err'); }
  _historyLoading = false;
}

/* ── Claim investment ── */
var _claiming = false;
async function claimInvestment(id, btn){
  if (_claiming) return;
  _claiming = true;
  var orig = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Claiming…';
  try{
    const r = await fetch('../api/claim_investment.php', {
      method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({investment_id:id})
    });
    const d = await r.json();
    if (d.success){
      showToast('Claimed $'+money(d.data.total_claimed)+' USDT!','ok');
      loadInvestments();
    } else {
      showToast(d.message||'This investment is not ready to claim yet.','err');
      btn.disabled = false; btn.innerHTML = orig;
      if (r.status === 409) loadInvestments();
    }
  }catch(e){
    showToast('Network error. Please try again.','err');
    btn.disabled = false; btn.innerHTML = orig;
  }
  _claiming = false;
}

/* ── Telegram one-time bonus ── */
async function claimTelegramBonus(){
  var btn = document.getElementById('tgBtn');
  if (!btn || btn.disabled) return;
  window.open(TG_CHANNEL_URL, '_blank', 'noopener,noreferrer');
  btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Claiming…';
  try{
    const r = await fetch('../api/claim_telegram_reward.php', {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}});
    const d = await r.json();
    if (d.success || r.status === 409){
      var card = document.getElementById('tgCard');
      var amt = d.data && d.data.reward ? money(d.data.reward) : '';
      card.querySelector('.tg-body').innerHTML = '<div class="tg-title">Join our Telegram community</div>'
        + '<div class="tg-done"><i class="fa-solid fa-circle-check"></i> Completed'+(amt?' — $'+amt+' credited':'')+'</div>';
      if (d.success) showToast('Reward claimed!','ok');
    } else {
      showToast(d.message||'Failed to claim reward.','err');
      btn.disabled = false; btn.innerHTML = '<i class="fa-brands fa-telegram"></i> Join Channel';
    }
  }catch(e){
    showToast('Network error. Try again.','err');
    btn.disabled = false; btn.innerHTML = '<i class="fa-brands fa-telegram"></i> Join Channel';
  }
}

document.addEventListener('DOMContentLoaded', loadInvestments);
</script>

<?php include 'live-feed.php'; ?>
<?php include 'support-widget.php'; ?>
</body>
</html>
