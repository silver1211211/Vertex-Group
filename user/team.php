<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
if (!$user || !is_array($user)) { session_destroy(); header('Location: login.php'); exit; }

$page_title = t('team', 'Team');
$referral_link = rtrim(PLATFORM_URL, '/') . '/user/register.php?ref=' . rawurlencode($user['referral_code']);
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
   VERTEX GROUP — TEAM PAGE
   Same token system as the redesigned dashboard/Investments pages.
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

/* ── SECTION ── */
.vx-section { padding:20px var(--pad) 0; }
.vx-section-head { margin-bottom:12px; }
.vx-section-head h2 { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); }

/* ── COMPACT STAT ROW (Team Overview / Today's Activity) ── */
.vx-stat-row { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
.vx-stat-cell {
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-md);
  padding:14px 8px; text-align:center; box-shadow:var(--sh-sm);
}
.vx-stat-val { font-family:'Barlow',sans-serif; font-size:17px; font-weight:800; color:var(--ink); line-height:1.15; word-break:break-word; }
.vx-stat-val.green { color:var(--green); }
.vx-stat-lbl { font-size:9.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-top:5px; line-height:1.3; }

/* ── INVITATION CARD ── */
.invite-card {
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg);
  padding:20px; box-shadow:var(--sh-md);
}
.inv-label {
  font-size:10.5px; font-weight:700; color:var(--muted);
  text-transform:uppercase; letter-spacing:.07em;
  display:flex; align-items:center; gap:6px; margin-bottom:12px;
}
.inv-label i { color:var(--blue); }
.inv-code-row { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
.inv-code { font-family:'Barlow',sans-serif; font-size:26px; font-weight:800; color:var(--ink); letter-spacing:.06em; flex:1; min-width:0; overflow-wrap:break-word; }
.inv-copy-pill {
  background:var(--blue); color:#fff; border:none;
  padding:10px 18px; border-radius:9px;
  font-size:12px; font-weight:800; cursor:pointer;
  transition:opacity .15s; flex-shrink:0; min-width:96px;
}
.inv-copy-pill:hover { opacity:.9; }
.inv-copy-pill:active { transform:scale(.96); }

.inv-divider { height:1px; background:var(--border-2); margin-bottom:14px; }

.inv-link-row { display:flex; align-items:center; gap:10px; }
.inv-link-icon {
  width:32px; height:32px; border-radius:9px;
  background:var(--bg); border:1px solid var(--border);
  display:flex; align-items:center; justify-content:center;
  font-size:13px; color:var(--blue); flex-shrink:0;
}
.inv-link { font-size:11px; color:var(--ink-2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; flex:1; min-width:0; }
.inv-link-copy {
  background:var(--bg); color:var(--ink-2); border:1px solid var(--border);
  padding:8px 14px; border-radius:9px;
  font-size:10.5px; font-weight:800; cursor:pointer; flex-shrink:0;
  transition:all .18s;
}
.inv-link-copy:hover { background:var(--border-2); }
.inv-link-copy:active { transform:scale(.96); }

/* ── COMMISSION LEVEL CARDS ── */
.lvl-card {
  background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg);
  padding:18px; margin-bottom:10px; box-shadow:var(--sh-sm);
}
.lvl-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
.lvl-title { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); letter-spacing:-.01em; }
.lvl-rate { font-size:12px; font-weight:800; color:var(--blue); background:#eff6ff; border:1px solid #dbeafe; padding:4px 11px; border-radius:999px; }

.lvl-metrics { display:grid; grid-template-columns:repeat(3,1fr); gap:1px; background:var(--border-2); border-radius:12px; overflow:hidden; }
.lvl-cell { background:var(--surface); padding:12px 6px; text-align:center; }
.lvl-cell-lbl { font-size:9px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:5px; }
.lvl-cell-val { font-family:'Barlow',sans-serif; font-size:16px; font-weight:800; color:var(--ink); }
.lvl-cell-val.green { color:var(--green); }

/* ── CLOSING STATEMENT ── */
.vx-closing {
  background:var(--hero); color:#fff; border-radius:var(--r-lg);
  padding:20px; text-align:center;
}
.vx-closing-title { font-family:'Barlow',sans-serif; font-size:15.5px; font-weight:800; margin-bottom:6px; }
.vx-closing-sub { font-size:12.5px; color:rgba(255,255,255,.65); line-height:1.6; }

/* ── EMPTY / LOADING ── */
.vx-empty { padding:28px 20px; text-align:center; background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); }
.vx-empty-title { font-weight:800; color:var(--ink); margin-bottom:4px; font-size:14px; }
.vx-empty-sub { font-size:12.5px; color:var(--muted); line-height:1.5; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+18px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:rgba(15,23,42,.92); color:#fff; padding:10px 20px; border-radius:10px;
  font-size:13px; font-weight:700; display:flex; align-items:center; gap:8px;
  box-shadow:0 10px 30px rgba(15,23,42,.25); z-index:500; opacity:0; pointer-events:none;
  transition:all .3s var(--spring); white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok  { background:rgba(21,128,61,.95); }
.toast.err { background:rgba(185,28,28,.95); }
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<div class="topbar anim">
  <div class="vx-tb-inner">
    <span class="vg-wordmark">Vertex Group</span>
    <span class="vx-tb-sub">Team</span>
  </div>
</div>

<main>
  <div class="vx-shell">

    <section class="vx-header anim">
      <h1>Team</h1>
      <p>Track referrals, commissions and team activity.</p>
    </section>

    <!-- TEAM OVERVIEW -->
    <section class="vx-section anim">
      <div class="vx-stat-row">
        <div class="vx-stat-cell"><div class="vx-stat-val" id="teamSize">—</div><div class="vx-stat-lbl">Total Team</div></div>
        <div class="vx-stat-cell"><div class="vx-stat-val green" id="teamRecharge">—</div><div class="vx-stat-lbl">Team Recharge</div></div>
        <div class="vx-stat-cell"><div class="vx-stat-val green" id="teamWithdrawal">—</div><div class="vx-stat-lbl">Team Withdrawn</div></div>
      </div>
    </section>

    <!-- INVITATION CARD -->
    <section class="vx-section anim">
      <div class="invite-card">
        <div class="inv-label"><i class="fa-solid fa-id-badge"></i> Your Invitation Code</div>
        <div class="inv-code-row">
          <span class="inv-code" id="invCode"><?php echo htmlspecialchars($user['referral_code']); ?></span>
          <button class="inv-copy-pill" id="codeBtn" onclick="copyCode()">Copy Code</button>
        </div>
        <div class="inv-divider"></div>
        <div class="inv-link-row">
          <div class="inv-link-icon"><i class="fa-solid fa-link"></i></div>
          <span class="inv-link" id="refLink"><?php echo htmlspecialchars($referral_link); ?></span>
          <button class="inv-link-copy" id="linkBtn" onclick="copyLink()">Copy Link</button>
        </div>
      </div>
    </section>

    <!-- TODAY'S ACTIVITY -->
    <section class="vx-section anim">
      <div class="vx-section-head"><h2>Today's Activity</h2></div>
      <div class="vx-stat-row">
        <div class="vx-stat-cell"><div class="vx-stat-val" id="newTeam">—</div><div class="vx-stat-lbl">New Members</div></div>
        <div class="vx-stat-cell"><div class="vx-stat-val" id="firstRecharge">—</div><div class="vx-stat-lbl">First Recharge</div></div>
        <div class="vx-stat-cell"><div class="vx-stat-val" id="firstWithdrawal">—</div><div class="vx-stat-lbl">First Withdrawal</div></div>
      </div>
    </section>

    <!-- COMMISSION LEVELS -->
    <section class="vx-section anim">
      <div class="vx-section-head"><h2>Commission Levels</h2></div>

      <div class="lvl-card">
        <div class="lvl-top"><span class="lvl-title">Level 1 Team</span><span class="lvl-rate" id="l1-rate">—</span></div>
        <div class="lvl-metrics">
          <div class="lvl-cell"><div class="lvl-cell-lbl">Registered</div><div class="lvl-cell-val" id="l1-reg">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Valid</div><div class="lvl-cell-val" id="l1-valid">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Income</div><div class="lvl-cell-val green" id="l1-inc">—</div></div>
        </div>
      </div>

      <div class="lvl-card">
        <div class="lvl-top"><span class="lvl-title">Level 2 Team</span><span class="lvl-rate" id="l2-rate">—</span></div>
        <div class="lvl-metrics">
          <div class="lvl-cell"><div class="lvl-cell-lbl">Registered</div><div class="lvl-cell-val" id="l2-reg">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Valid</div><div class="lvl-cell-val" id="l2-valid">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Income</div><div class="lvl-cell-val green" id="l2-inc">—</div></div>
        </div>
      </div>

      <div class="lvl-card">
        <div class="lvl-top"><span class="lvl-title">Level 3 Team</span><span class="lvl-rate" id="l3-rate">—</span></div>
        <div class="lvl-metrics">
          <div class="lvl-cell"><div class="lvl-cell-lbl">Registered</div><div class="lvl-cell-val" id="l3-reg">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Valid</div><div class="lvl-cell-val" id="l3-valid">—</div></div>
          <div class="lvl-cell"><div class="lvl-cell-lbl">Income</div><div class="lvl-cell-val green" id="l3-inc">—</div></div>
        </div>
      </div>
    </section>

    <!-- CLOSING STATEMENT -->
    <section class="vx-section anim" style="padding-bottom:8px;">
      <div class="vx-closing">
        <div class="vx-closing-title">Invite and earn</div>
        <div class="vx-closing-sub">Earn referral commission from eligible activity across your three-level team.</div>
      </div>
    </section>

  </div>
</main>

<?php $currentNav = 'team'; $bottomNavSpacer = true; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="../public/assets/js/toast.js"></script>
<script>
function money(v){ return '$' + parseFloat(v||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function pct(v){ var p=parseFloat(v||0)*100; return (Math.round(p*100)/100).toString().replace(/\.00$/,'') + '%'; }

function setVal(id, val){
  var el = document.getElementById(id);
  if (!el) return;
  el.textContent = val;
}

async function loadTeam(){
  try{
    const r = await fetch('../api/get_team_info.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) throw new Error(d.message || 'Failed');
    const td = d.data;

    setVal('teamSize',       td.team_size ?? 0);
    setVal('teamRecharge',   money(td.team_recharge));
    setVal('teamWithdrawal', money(td.team_withdrawal));
    setVal('newTeam',        td.new_team ?? 0);
    setVal('firstRecharge',  td.first_recharge ?? 0);
    setVal('firstWithdrawal',td.first_withdrawal ?? 0);

    ['1','2','3'].forEach(function(n){
      var lv = td['level'+n] ?? {};
      setVal('l'+n+'-reg',   lv.registered ?? 0);
      setVal('l'+n+'-valid', lv.valid ?? 0);
      setVal('l'+n+'-inc',   money(lv.income));
      setVal('l'+n+'-rate',  pct(lv.rate));
    });
  }catch(e){
    ['teamSize','teamRecharge','teamWithdrawal','newTeam','firstRecharge','firstWithdrawal'].forEach(function(id){ setVal(id, '—'); });
    showToast('We couldn\'t load your team data. Please try again.', 'err');
  }
}

/* ── Copy code / link — small transparent toast feedback, temporary
   button-label swap, clipboard API with execCommand fallback ── */
function copyCode(){ copyText(document.getElementById('invCode').textContent.trim(), 'codeBtn', 'Copy Code'); }
function copyLink(){ copyText(document.getElementById('refLink').textContent.trim(), 'linkBtn', 'Copy Link'); }

function copyText(text, btnId, restoreLabel){
  var done = function(){ afterCopy(btnId, restoreLabel); };
  var fail = function(){ showToast('Could not copy — please copy manually.', 'err'); };
  try{
    if (navigator.clipboard && navigator.clipboard.writeText){
      navigator.clipboard.writeText(text).then(done).catch(function(){ fallbackCopy(text, done, fail); });
    } else {
      fallbackCopy(text, done, fail);
    }
  }catch(e){ fail(); }
}

function fallbackCopy(text, done, fail){
  var inp = document.createElement('input');
  inp.value = text;
  inp.style.cssText = 'position:fixed;opacity:0;top:0;left:0;';
  document.body.appendChild(inp);
  inp.focus(); inp.select();
  try{
    document.execCommand('copy');
    done();
  }catch(e){
    fail();
  }
  inp.remove();
}

function afterCopy(btnId, restoreLabel){
  if (btnId){
    var b = document.getElementById(btnId);
    b.textContent = 'Copied';
    b.classList.add('copied');
    setTimeout(function(){ b.textContent = restoreLabel; b.classList.remove('copied'); }, 1500);
  }
  showToast('Copied', 'ok');
}

document.addEventListener('DOMContentLoaded', loadTeam);
</script>

<?php include 'support-widget.php'; ?>
</body>
</html>
