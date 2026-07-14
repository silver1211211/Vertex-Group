<?php
// user/register.php
require_once __DIR__ . '/../config.php';
if (is_logged_in()) { header('Location: dashboard.php'); exit; }

// Referral code persistence: URL param > session > cookie
if (!empty($_GET['ref'])) {
    $invitation_code = trim($_GET['ref']);
    $_SESSION['ref_code'] = $invitation_code;
    setcookie('ref_code', $invitation_code, time() + (30 * 24 * 3600), '/', '', false, true);
} elseif (!empty($_SESSION['ref_code'])) {
    $invitation_code = $_SESSION['ref_code'];
} elseif (!empty($_COOKIE['ref_code'])) {
    $invitation_code = $_COOKIE['ref_code'];
} else {
    $invitation_code = '';
}

$page_title = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title>Create Account — Vertex Group</title>
<link rel="icon" type="image/jpeg" href="images/img.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
    --tp:  #111111;
    --ts:  #888888;
    --tl:  #BBBBBB;
    --bd:  #E5E5E5;
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { scroll-behavior: smooth; }

body {
    font-family: 'Urbane', 'Barlow', sans-serif;
    min-height: 100vh;
    color: var(--tp);
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px 60px;
    /* solid dark fallback while image loads */
    background-color: #1A1008;
    /* layers top→bottom: dot grid · dark overlay · city photo */
    background-image:

        url('https://images.unsplash.com/photo-1480714378408-67cf0d13bc1b?auto=format&fit=crop&w=1920&q=80');
    background-size cover;
    background-position:   0 0,       16px 16px,  0 0,       center center;
    background-repeat:  no-repeat;
    background-attachment: fixed,     fixed,       fixed,     fixed;
}

/* ══ SILVER LIGHT RAYS ══ */
.ray {
    position: fixed; top: -20%; height: 140%;
    pointer-events: none; will-change: transform, opacity;
    z-index: 0;
}
.ray-wide {
    width: 90px; left: -5%;
    background: linear-gradient(90deg,transparent,rgba(255,255,255,0.035) 30%,rgba(255,255,255,0.10) 50%,rgba(255,255,255,0.035) 70%,transparent);
    transform: skewX(-18deg);
    animation: raySweep 9s cubic-bezier(.4,0,.6,1) infinite;
}
.ray-thin {
    width: 36px; left: -5%;
    background: linear-gradient(90deg,transparent,rgba(255,255,255,0.13) 50%,transparent);
    transform: skewX(-18deg);
    animation: raySweep 9s cubic-bezier(.4,0,.6,1) 4.5s infinite;
}
@keyframes raySweep {
    0%   { transform: translateX(-200px) skewX(-18deg); opacity:0; }
    6%   { opacity:1; }
    92%  { opacity:1; }
    100% { transform: translateX(calc(100vw + 300px)) skewX(-18deg); opacity:0; }
}

/* ══ LAYOUT ══ */
.wrap {
    /* no z-index needed — just normal flow above the body background */
    width: 100%; max-width: 460px;
    display: flex; flex-direction: column;
    align-items: center; gap: 24px;
    position: relative;
}

/* ══ KEYFRAMES ══ */
@keyframes slideUp { from{transform:translateY(20px);opacity:0} to{transform:translateY(0);opacity:1} }
@keyframes fadeIn  { from{opacity:0} to{opacity:1} }
@keyframes paneIn  { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }
@keyframes spin    { to{transform:rotate(360deg)} }
@keyframes shimmer { 0%,100%{background-position:0% 50%} 50%{background-position:100% 50%} }
@keyframes pulse-dot { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.75)} }
@keyframes alertIn { from{opacity:0;transform:translateY(-6px) scale(.97)} to{opacity:1;transform:translateY(0) scale(1)} }
@keyframes ddIn    { from{opacity:0;transform:translateY(-5px) scale(.97)} to{opacity:1;transform:translateY(0) scale(1)} }
@keyframes cardShine { 0%{left:-60%} 100%{left:130%} }

/* Content is ALWAYS visible — animation only adds a subtle slide-in */
.rise-1 { animation: slideUp .55s ease .05s both; }
.rise-2 { animation: slideUp .60s ease .12s both; }
.rise-3 { animation: slideUp .60s ease .22s both; }
.rise-4 { animation: slideUp .55s ease .30s both; }

/* ══ BRAND ══ */
.brand-header { text-align: center; }
.brand-logo-wrap {
    display: flex; justify-content: center;
  );
}

.brand-name {
    font-family: 'Urbane', 'Barlow', sans-serif;
    font-size: 26px; font-weight: 800;
    color: #fff; letter-spacing: -.02em;
    display: block; text-shadow: 0 2px 20px rgba(212,184,150,0.3);
}
.brand-tagline { font-size: 13px; color: var(--ts); margin-top: 5px; font-weight: 500; }

/* ══ GLASS CARD ══ */
.card {
    width: 100%;
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(28px) saturate(180%);
    -webkit-backdrop-filter: blur(28px) saturate(180%);
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 28px;
    padding: 36px 30px 32px;
    box-shadow:
        0 0 0 0.5px rgba(255,255,255,0.08) inset,
        0 24px 60px rgba(0,0,0,0.35),
        0 4px 16px rgba(232,84,27,0.2);
    position: relative; overflow: hidden;
}
/* shimmer top border */

/* ── Urgency Banner ── */
.urgency-banner {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 14px;
    background: rgba(212,184,150,0.10);
    border: 1px solid rgba(212,184,150,0.2);
    border-radius: 12px; margin-bottom: 22px;
}
.urgency-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: var(--ap); flex-shrink:0;
    animation: pulse-dot 2s ease-in-out infinite;
}
.urgency-text { font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.8); line-height:1.4; }

/* ── Card Head ── */
.card-head { margin-bottom: 20px; }
.card-head h2 {
    font-family: 'Urbane', 'Barlow', sans-serif;
    font-size: 28px; font-weight: 700;
    color: #000; letter-spacing: -.02em;
    line-height: 1.15; margin-bottom: 6px;
}
.card-head p { font-size: 14px; color: var(--ts); line-height: 1.55; }

/* ── Social Proof ── */
.social-proof {
    display: flex; align-items: center; gap: 10px; margin-bottom: 20px;
}
.sp-avatars { display: flex; }
.sp-avatar {
    width: 30px; height: 30px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.2);
    margin-left: -8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700; color: #fff;
}
.sp-avatar:first-child { margin-left: 0; }
.sp-avatar:nth-child(1) { background: linear-gradient(135deg,#D4691E,#2B2B2B); }
.sp-avatar:nth-child(2) { background: linear-gradient(135deg,#E8541B,#D4691E); }
.sp-avatar:nth-child(3) { background: linear-gradient(135deg,#C04A18,#E8541B); }
.sp-text { font-size: 12.5px; color: var(--ts); line-height:1.4; }
.sp-text strong { color: #fff; font-weight: 700; }

/* ── Alert ── */
.alert {
    display: none; align-items: flex-start; gap: 10px;
    padding: 13px 15px; border-radius: 12px;
    font-size: 13px; font-weight: 600; margin-bottom: 18px; line-height:1.5;
}
.alert.error   { background: rgba(220,38,38,0.15); border: 1px solid rgba(252,165,165,0.25); color: #FCA5A5; }
.alert.success { background: rgba(22,163,74,0.15); border: 1px solid rgba(134,239,172,0.25); color: #86EFAC; }
.alert.show    { display: flex; animation: alertIn .3s var(--ease); }
.alert i       { flex-shrink:0; font-size:14px; margin-top:1px; }

/* ── Tabs ── */
.tabs {
    display: flex; gap: 4px;
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 13px; padding: 4px; margin-bottom: 22px;
}
.tab-btn {
    flex:1; border:none; background:transparent;
    padding: 10px 8px; border-radius: 10px;
    font-family: 'Urbane', 'Barlow', sans-serif;
    font-size: 13px; font-weight: 700; color: var(--ts);
    cursor: pointer; transition: all .2s var(--ease);
    display: flex; align-items: center; justify-content: center; gap: 7px;
}
.tab-btn:hover { color: #fff; }
.tab-btn.active {
    background: rgba(212,184,150,0.22);
    color: #fff;
    box-shadow: 0 2px 10px rgba(232,84,27,0.25);
    border: 1px solid rgba(212,184,150,0.25);
}
.tab-btn i { font-size: 12px; }

/* ── Panes ── */
.tp-pane { display:none; }
.tp-pane.active { display:block; animation: paneIn .3s var(--ease); }

/* ── Spinner ── */
.spinner-wrap { display:none; flex-direction:column; align-items:center; justify-content:center; padding:44px 0; }
.spinner-wrap.show { display:flex; animation: paneIn .3s var(--ease); } 
.spinner-ring {
    width:36px; height:36px;
    border: 2.5px solid rgba(255,255,255,0.15);
    border-top-color: var(--ap);
    border-radius:50%; animation:spin .75s linear infinite; margin-bottom:14px;
}
.spinner-wrap p { font-size:14px; color:var(--ts); font-weight:500; }

/* ── Form Groups ── */
.fg { margin-bottom: 16px; }
.fl {
    display:block; font-size:11px; font-weight:700;
    letter-spacing:.07em; text-transform:uppercase;
    color: rgba(255,255,255,0.5); margin-bottom:7px;
}
.fw { position:relative; }
.fi {
    position:absolute; left:16px; top:50%; transform:translateY(-50%);
    color: rgba(255,255,255,0.3); font-size:14px;
    pointer-events:none; transition:color .25s; z-index:1;
}
.fw:focus-within .fi { color: var(--ap); }

.fw input {
    width:100%; height:52px;
    padding: 0 48px 0 46px;
    border: 1.5px solid rgba(255,255,255,0.15);
    border-radius: 13px;
    font-family: 'Urbane', 'Barlow', sans-serif;
    font-size:15px; font-weight:400; color:#fff;
    background: rgba(255,255,255,0.08);
    outline:none; transition:all .22s var(--ease);
    -webkit-appearance:none;
}
.fw input::placeholder { color: rgba(255,255,255,0.25); font-weight:300; }
.fw input:hover  { border-color: rgba(212,184,150,0.35); }
.fw input:focus  { border-color: rgba(212,184,150,0.6); background:rgba(255,255,255,0.13); box-shadow:0 0 0 4px rgba(232,84,27,0.2); }

/* autofill */
.fw input:-webkit-autofill,
.fw input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px rgba(43,27,10,0.55) inset !important;
    -webkit-text-fill-color: #fff !important; caret-color:#fff;
}

.tv {
    position:absolute; right:14px; top:50%; transform:translateY(-50%);
    background:none; border:none; cursor:pointer;
    color:rgba(255,255,255,0.3); font-size:14px; padding:4px;
    transition:color .2s; z-index:1;
}
.tv:hover { color: var(--ap); }

/* ── Phone Row ── */
.phone-row { display:flex; gap:8px; }
.country-wrap { position:relative; flex-shrink:0; }

.country-trigger {
    height:52px; padding:0 10px 0 14px;
    border:1.5px solid rgba(255,255,255,0.15);
    border-radius:13px;
    background: rgba(255,255,255,0.08);
    font-family:'Urbane','Barlow',sans-serif;
    font-size:13px; font-weight:600; color:#fff;
    cursor:pointer; transition:all .22s;
    display:flex; align-items:center; gap:5px;
    white-space:nowrap; min-width:96px; max-width:96px;
    outline:none; user-select:none;
}
.country-trigger:hover { border-color:rgba(212,184,150,0.35); }
.country-trigger.open  { border-color:rgba(212,184,150,0.6); box-shadow:0 0 0 4px rgba(232,84,27,0.2); }
.ct-chevron { font-size:9px; color:var(--ts); margin-left:auto; transition:transform .25s; }
.country-trigger.open .ct-chevron { transform:rotate(180deg); }

.country-dropdown {
    position:absolute; top:calc(100% + 6px); left:0;
    width:300px; background:rgba(20,5,35,0.96);
    backdrop-filter:blur(20px); -webkit-backdrop-filter:blur(20px);
    border-radius:18px;
    box-shadow:0 0 0 1px rgba(212,184,150,0.15), 0 20px 50px rgba(0,0,0,0.5);
    border:1px solid rgba(212,184,150,0.12);
    z-index:2000; display:none; overflow:hidden;
}
.country-dropdown.open { display:block; animation: ddIn .25s var(--ease); }

.cd-search {
    padding:10px 14px;
    border-bottom:1px solid rgba(255,255,255,0.08);
    display:flex; align-items:center; gap:8px;
}
.cd-search i { color:var(--ts); font-size:12px; }
.cd-search input {
    width:100%; border:none; outline:none;
    font-family:'Urbane','Barlow',sans-serif;
    font-size:13px; color:#fff; background:transparent;
}
.cd-search input::placeholder { color:rgba(255,255,255,0.25); }

.cd-list { max-height:220px; overflow-y:auto; }
.cd-list::-webkit-scrollbar { width:4px; }
.cd-list::-webkit-scrollbar-track { background:transparent; }
.cd-list::-webkit-scrollbar-thumb { background:rgba(212,184,150,0.2); border-radius:2px; }

.cd-item {
    display:flex; align-items:center; gap:10px;
    padding:9px 14px; cursor:pointer;
    font-size:13px; font-weight:500; color:rgba(255,255,255,0.8);
    transition:background .15s;
}
.cd-item:hover { background:rgba(212,184,150,0.12); }
.cd-item.sel   { background:rgba(212,184,150,0.15); color:#fff; font-weight:700; }
.cd-item-name  { flex:1; }
.cd-item-dial  { font-size:12px; color:var(--ts); }

.phone-input-wrap { flex:1; position:relative; min-width:0; }
.phone-input-wrap .fi { left:14px; }

.phone-field {
    width:100%; height:52px; padding:0 14px 0 40px;
    border:1.5px solid rgba(255,255,255,0.15); border-radius:13px;
    font-family:'Urbane','Barlow',sans-serif;
    font-size:15px; font-weight:400; color:#fff;
    background:rgba(255,255,255,0.08);
    transition:all .22s; outline:none; -webkit-appearance:none;
}
.phone-field::placeholder { color:rgba(255,255,255,0.25); font-weight:300; }
.phone-field:hover { border-color:rgba(212,184,150,0.35); }
.phone-field:focus { border-color:rgba(212,184,150,0.6); background:rgba(255,255,255,0.13); box-shadow:0 0 0 4px rgba(232,84,27,0.2); }
.phone-input-wrap:focus-within .fi { color:var(--ap); }
.phone-field:-webkit-autofill { -webkit-box-shadow:0 0 0 1000px rgba(43,27,10,0.55) inset !important; -webkit-text-fill-color:#fff !important; }

.detect-hint { font-size:11px; color:var(--ap); font-weight:600; margin-top:6px; display:none; align-items:center; gap:5px; }
.detect-hint.show { display:flex; animation:paneIn .25s var(--ease); }

/* ── Invite Box ── */
.invite-box {
    background: rgba(212,184,150,0.08);
    border: 1.5px solid rgba(212,184,150,0.18);
    border-radius: 13px; padding: 0 16px;
    margin-bottom: 16px;
    display: flex; align-items: center; gap: 12px;
    height: 52px; transition: all .22s;
}
.invite-box:hover { border-color:rgba(212,184,150,0.35); }
.invite-box:focus-within { border-color:rgba(212,184,150,0.6); background:rgba(255,255,255,0.10); box-shadow:0 0 0 4px rgba(232,84,27,0.2); }
.invite-box i { color:var(--ap); font-size:13px; flex-shrink:0; }
.invite-box input {
    flex:1; border:none; background:transparent;
    font-family:'Urbane','Barlow',sans-serif;
    font-size:14.5px; font-weight:400; color:#fff; outline:none;
}
.invite-box input::placeholder { color:rgba(255,255,255,0.25); font-weight:300; }

/* ── Submit Button ── */
.btn-sub {

    width: 100%;
    padding: 16px;
    background: #E8541B;
    color: #fff;
    border: none;
    border-radius: 14px;
    font-family: 'Urbane', 'Barlow', sans-serif;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all .25s var(--ease);
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
    box-shadow: 0 8px 28px rgba(232, 84, 27, 0.45), 0 0 0 1px rgba(212, 184, 150, 0.2);
    letter-spacing: .01em;
    position: relative;
    overflow: hidden;

}
.btn-sub::after { display: none; }   /* remove shimmer sweep */
.btn-sub:hover  { background: #C94310; transform: translateY(-1px); box-shadow: none; }
.btn-sub:hover::after { left:100%; }
.btn-sub:hover { transform:translateY(-2px); box-shadow:0 14px 34px rgba(232,84,27,0.55); }
.btn-sub:active { transform:scale(.98); }
.btn-sub:disabled { opacity:.4; cursor:not-allowed; transform:none!important; box-shadow:none!important; }
.btn-sub i { font-size:13px; }

/* ── Secure Badge ── */
.secure-badge {
    display:flex; align-items:center; justify-content:center; gap:6px; padding:10px 0 0;
}
.secure-badge i    { font-size:11px; color:var(--green); }
.secure-badge span { font-size:11px; font-weight:600; color:var(--ts); }

/* ── Divider ── */
.divider {
    display:flex; align-items:center; gap:12px;
    margin:22px 0 18px;
    font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
    color:rgba(255,255,255,0.2);
}
.divider::before, .divider::after { content:''; flex:1; height:1px; background:rgba(255,255,255,0.1); }

/* ── Footer link ── */
.ff { text-align:center; font-size:14px; color:var(--ts); font-weight:500; }
.ff a { color:var(--ap); font-weight:700; text-decoration:none; transition:color .2s; }
.ff a:hover { color:#fff; text-decoration:underline; }

/* ── Trust Row ── */
.trust-row {
    display:flex; align-items:center; justify-content:center;
    gap:20px; flex-wrap:wrap;
}
.trust-item {
    display:flex; align-items:center; gap:7px;
    font-size:11.5px; font-weight:600;
    color:rgba(255,255,255,0.45); transition:color .2s;
}
.trust-item:hover { color:rgba(255,255,255,0.75); }
.trust-icon {
    width:30px; height:30px; border-radius:9px;
    background:rgba(212,184,150,0.12);
    border:1px solid rgba(212,184,150,0.15);
    display:flex; align-items:center; justify-content:center;
    font-size:11px; color:var(--ap);
    transition:all .25s;
}
.trust-item:hover .trust-icon { background:rgba(212,184,150,0.22); transform:scale(1.1); }

/* ── Page Footer ── */
.page-footer { text-align:center; }
.page-footer p { font-size:11px; color:rgba(255,255,255,0.25); line-height:1.8; }
.page-footer a { color:rgba(255,255,255,0.35); text-decoration:none; transition:color .2s; }
.page-footer a:hover { color:rgba(255,255,255,0.7); }

/* ── Responsive ── */
@media (max-width:480px) {
    .card { padding:28px 20px 24px; border-radius:22px; }
    .card-head h2 { font-size:24px; }
    .country-dropdown { width:calc(100vw - 72px); }
}
@media (max-width:400px) {
    body { padding:28px 14px 48px; }
    .card { padding:24px 16px 22px; }
    .phone-row { flex-direction:column; }
    .country-wrap { width:100%; }
    .country-trigger { width:100%; max-width:none; min-width:0; }
    .country-dropdown { width:100%; left:0; }
    .trust-row { gap:14px; }
}

@media (prefers-reduced-motion:reduce) {
    *, .ray { animation:none!important; transition:none!important; }
    .rise-1,.rise-2,.rise-3,.rise-4 { opacity:1!important; transform:none!important; }
}
.logo {
  height: 80px;  /* adjust this number — this is what actually works */
  width: auto;   /* preserves aspect ratio */
  display: block;
}
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@25.12.5/build/css/intlTelInput.css">
<link rel="stylesheet" href="../public/assets/css/auth-lite.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<!-- SILVER LIGHT RAYS -->
<div class="ray ray-wide"></div>
<div class="ray ray-thin"></div>

<div class="wrap">

    <!-- Brand -->
    <div class="brand-header rise-1">
        <a href="login.php" style="text-decoration:none;display:inline-block;">
            <div class="brand-logo-wrap">
                <span class="vg-wordmark">Vertex Group</span>
            </div>
        </a>
        <p class="brand-tagline">Invest. Complete. Earn. Repeat.</p>
    </div>

    <!-- Card -->
    <div class="card rise-2">

        <!-- Urgency Banner -->
        <div class="urgency-banner">
            <div class="urgency-dot"></div>
            <span class="urgency-text">Limited VIP slots available — Join now to lock in your tier</span>
        </div>

        <div class="card-head">
            <h2>Create your account</h2>
            <p>Start earning daily returns in minutes</p>
        </div>

        <!-- Social Proof -->
        <div class="social-proof">
            <div class="sp-avatars">
                <div class="sp-avatar">A</div>
                <div class="sp-avatar">K</div>
                <div class="sp-avatar">M</div>
            </div>
            <span class="sp-text"><strong>50,000+</strong> investors already earning</span>
        </div>

        <div id="alert-box" class="alert"></div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('email',this)">
                <i class="fa-regular fa-envelope"></i> Email
            </button>
            <button class="tab-btn" onclick="switchTab('phone',this)">
                <i class="fa-solid fa-mobile-screen-button"></i> Phone
            </button>
        </div>

        <!-- EMAIL PANE -->
        <div id="pane-email" class="tp-pane active">
            <div id="spin-email" class="spinner-wrap">
                <div class="spinner-ring"></div>
                <p>Creating your account…</p>
            </div>
            <form id="form-email" onsubmit="handleReg(event,'email')">
                <div class="fg">
                    <label class="fl">Email address</label>
                    <div class="fw">
                        <i class="fa-regular fa-envelope fi"></i>
                        <input type="email" name="email" required placeholder="you@example.com" autocomplete="email">
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Password</label>
                    <div class="fw">
                        <i class="fa-solid fa-lock fi"></i>
                        <input type="password" name="password" id="pw-e1" required placeholder="Minimum 8 characters" minlength="8" autocomplete="new-password">
                        <button type="button" class="tv" onclick="togglePw('pw-e1',this)"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Confirm password</label>
                    <div class="fw">
                        <i class="fa-solid fa-shield-halved fi"></i>
                        <input type="password" name="confirm_password" id="pw-e2" required placeholder="Re-enter your password" minlength="8" autocomplete="new-password">
                        <button type="button" class="tv" onclick="togglePw('pw-e2',this)"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="invite-box">
                    <i class="fa-solid fa-ticket"></i>
                    <input type="text" name="invitation_code" value="<?php echo htmlspecialchars($invitation_code); ?>" placeholder="Referral code (optional)">
                </div>
                <button type="submit" class="btn-sub" id="sub-email">
                    <i class="fa-solid fa-arrow-right"></i> Create Account
                </button>
            </form>
        </div>

        <!-- PHONE PANE -->
        <div id="pane-phone" class="tp-pane">
            <div id="spin-phone" class="spinner-wrap">
                <div class="spinner-ring"></div>
                <p>Creating your account…</p>
            </div>
            <form id="form-phone" onsubmit="handleReg(event,'phone')">
                <div class="fg">
                    <label class="fl">Phone number</label>
                    <div class="phone-row">
                        <div class="country-wrap">
                            <div class="country-trigger" id="ct" onclick="toggleDD()" tabindex="0" onkeydown="ctKey(event)" role="combobox" aria-label="Select country code">
                                <span id="sel-flag">🇺🇸</span>
                                <span id="sel-dial" style="font-size:12px;color:var(--ts)">+1</span>
                                <i class="fa-solid fa-chevron-down ct-chevron"></i>
                            </div>
                            <div class="country-dropdown" id="cd" role="listbox">
                                <div class="cd-search">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="text" id="cd-search-inp" placeholder="Search country…" oninput="filterC(this.value)">
                                </div>
                                <div class="cd-list" id="cd-list"></div>
                            </div>
                            <input type="hidden" name="country_code" id="cc-val" value="+1">
                            <input type="hidden" name="country_iso"  id="iso-val" value="US">
                        </div>
                        <div class="phone-input-wrap">
                            <i class="fa-solid fa-mobile-screen-button fi"></i>
                            <input class="phone-field" type="tel" name="phone_number" id="ph-num" required placeholder="234 567 8900" oninput="autoDetect(this.value)" autocomplete="tel">
                        </div>
                    </div>
                    <div class="detect-hint" id="det"><i class="fa-solid fa-location-dot"></i><span id="det-txt"></span></div>
                </div>
                <div class="fg">
                    <label class="fl">Password</label>
                    <div class="fw">
                        <i class="fa-solid fa-lock fi"></i>
                        <input type="password" name="password" id="pw-p1" required placeholder="Minimum 8 characters" minlength="8" autocomplete="new-password">
                        <button type="button" class="tv" onclick="togglePw('pw-p1',this)"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Confirm password</label>
                    <div class="fw">
                        <i class="fa-solid fa-shield-halved fi"></i>
                        <input type="password" name="confirm_password" id="pw-p2" required placeholder="Re-enter your password" minlength="8" autocomplete="new-password">
                        <button type="button" class="tv" onclick="togglePw('pw-p2',this)"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="invite-box">
                    <i class="fa-solid fa-ticket"></i>
                    <input type="text" name="invitation_code" value="<?php echo htmlspecialchars($invitation_code); ?>" placeholder="Referral code (optional)">
                </div>
                <button type="submit" class="btn-sub" id="sub-phone">
                    <i class="fa-solid fa-arrow-right"></i> Create Account
                </button>
            </form>
        </div>

        <div class="secure-badge">
            <i class="fa-solid fa-lock"></i>
            <span>256-bit SSL encrypted</span>
        </div>

        <div class="divider">or</div>
        <div class="ff">Already have an account? <a href="login.php">Sign in</a></div>
    </div>

    <!-- Trust Badges -->
    <div class="trust-row rise-3">
        <div class="trust-item">
            <div class="trust-icon"><i class="fa-solid fa-chart-line"></i></div>
            <span>Daily Returns</span>
        </div>
        <div class="trust-item">
            <div class="trust-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <span>Bank-grade Security</span>
        </div>
        <div class="trust-item">
            <div class="trust-icon"><i class="fa-solid fa-bolt"></i></div>
            <span>Instant Withdrawals</span>
        </div>
    </div>

    <!-- Page Footer -->
    <div class="page-footer rise-4">
        <p>
            &copy; <?php echo date('Y'); ?> Vertex Group<br>
            <a href="#">Privacy Policy</a> &nbsp;&middot;&nbsp;
            <a href="#">Terms of Service</a> &nbsp;&middot;&nbsp;
            <a href="#">Support</a>
        </p>
    </div>

</div>
<div style="height:60px;width:100%;display:block;pointer-events:none;flex-shrink:0;"></div>

<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.12.5/build/js/intlTelInput.min.js"></script>
<script>
const phoneInput=document.getElementById('ph-num');
const phonePicker=window.intlTelInput(phoneInput,{
  initialCountry:'us',
  separateDialCode:true,
  countrySearch:true,
  strictMode:true,
  useFullscreenPopup:false
});

/* ===== COUNTRY DATA (preserved exactly) ===== */
const COUNTRIES=[
  {i:'AF',f:'🇦🇫',n:'Afghanistan',d:'+93'},{i:'AL',f:'🇦🇱',n:'Albania',d:'+355'},{i:'DZ',f:'🇩🇿',n:'Algeria',d:'+213'},
  {i:'AR',f:'🇦🇷',n:'Argentina',d:'+54'},{i:'AU',f:'🇦🇺',n:'Australia',d:'+61'},{i:'AT',f:'🇦🇹',n:'Austria',d:'+43'},
  {i:'AZ',f:'🇦🇿',n:'Azerbaijan',d:'+994'},{i:'BH',f:'🇧🇭',n:'Bahrain',d:'+973'},{i:'BD',f:'🇧🇩',n:'Bangladesh',d:'+880'},
  {i:'BE',f:'🇧🇪',n:'Belgium',d:'+32'},{i:'BR',f:'🇧🇷',n:'Brazil',d:'+55'},{i:'CA',f:'🇨🇦',n:'Canada',d:'+1'},
  {i:'CL',f:'🇨🇱',n:'Chile',d:'+56'},{i:'CN',f:'🇨🇳',n:'China',d:'+86'},{i:'CO',f:'🇨🇴',n:'Colombia',d:'+57'},
  {i:'EG',f:'🇪🇬',n:'Egypt',d:'+20'},{i:'ET',f:'🇪🇹',n:'Ethiopia',d:'+251'},{i:'FR',f:'🇫🇷',n:'France',d:'+33'},
  {i:'DE',f:'🇩🇪',n:'Germany',d:'+49'},{i:'GH',f:'🇬🇭',n:'Ghana',d:'+233'},{i:'GR',f:'🇬🇷',n:'Greece',d:'+30'},
  {i:'HK',f:'🇭🇰',n:'Hong Kong',d:'+852'},{i:'IN',f:'🇮🇳',n:'India',d:'+91'},{i:'ID',f:'🇮🇩',n:'Indonesia',d:'+62'},
  {i:'IR',f:'🇮🇷',n:'Iran',d:'+98'},{i:'IQ',f:'🇮🇶',n:'Iraq',d:'+964'},{i:'IE',f:'🇮🇪',n:'Ireland',d:'+353'},
  {i:'IL',f:'🇮🇱',n:'Israel',d:'+972'},{i:'IT',f:'🇮🇹',n:'Italy',d:'+39'},{i:'JP',f:'🇯🇵',n:'Japan',d:'+81'},
  {i:'JO',f:'🇯🇴',n:'Jordan',d:'+962'},{i:'KE',f:'🇰🇪',n:'Kenya',d:'+254'},{i:'KW',f:'🇰🇼',n:'Kuwait',d:'+965'},
  {i:'LB',f:'🇱🇧',n:'Lebanon',d:'+961'},{i:'MY',f:'🇲🇾',n:'Malaysia',d:'+60'},{i:'MX',f:'🇲🇽',n:'Mexico',d:'+52'},
  {i:'MA',f:'🇲🇦',n:'Morocco',d:'+212'},{i:'NP',f:'🇳🇵',n:'Nepal',d:'+977'},{i:'NL',f:'🇳🇱',n:'Netherlands',d:'+31'},
  {i:'NZ',f:'🇳🇿',n:'New Zealand',d:'+64'},{i:'NG',f:'🇳🇬',n:'Nigeria',d:'+234'},{i:'NO',f:'🇳🇴',n:'Norway',d:'+47'},
  {i:'PK',f:'🇵🇰',n:'Pakistan',d:'+92'},{i:'PE',f:'🇵🇪',n:'Peru',d:'+51'},{i:'PH',f:'🇵🇭',n:'Philippines',d:'+63'},
  {i:'PL',f:'🇵🇱',n:'Poland',d:'+48'},{i:'PT',f:'🇵🇹',n:'Portugal',d:'+351'},{i:'QA',f:'🇶🇦',n:'Qatar',d:'+974'},
  {i:'RO',f:'🇷🇴',n:'Romania',d:'+40'},{i:'RU',f:'🇷🇺',n:'Russia',d:'+7'},{i:'SA',f:'🇸🇦',n:'Saudi Arabia',d:'+966'},
  {i:'SN',f:'🇸🇳',n:'Senegal',d:'+221'},{i:'SG',f:'🇸🇬',n:'Singapore',d:'+65'},{i:'ZA',f:'🇿🇦',n:'South Africa',d:'+27'},
  {i:'KR',f:'🇰🇷',n:'South Korea',d:'+82'},{i:'ES',f:'🇪🇸',n:'Spain',d:'+34'},{i:'LK',f:'🇱🇰',n:'Sri Lanka',d:'+94'},
  {i:'SE',f:'🇸🇪',n:'Sweden',d:'+46'},{i:'CH',f:'🇨🇭',n:'Switzerland',d:'+41'},{i:'TW',f:'🇹🇼',n:'Taiwan',d:'+886'},
  {i:'TZ',f:'🇹🇿',n:'Tanzania',d:'+255'},{i:'TH',f:'🇹🇭',n:'Thailand',d:'+66'},{i:'TN',f:'🇹🇳',n:'Tunisia',d:'+216'},
  {i:'TR',f:'🇹🇷',n:'Turkey',d:'+90'},{i:'UG',f:'🇺🇬',n:'Uganda',d:'+256'},{i:'UA',f:'🇺🇦',n:'Ukraine',d:'+380'},
  {i:'AE',f:'🇦🇪',n:'United Arab Emirates',d:'+971'},{i:'GB',f:'🇬🇧',n:'United Kingdom',d:'+44'},
  {i:'US',f:'🇺🇸',n:'United States',d:'+1'},{i:'UY',f:'🇺🇾',n:'Uruguay',d:'+598'},{i:'VE',f:'🇻🇪',n:'Venezuela',d:'+58'},
  {i:'VN',f:'🇻🇳',n:'Vietnam',d:'+84'},{i:'YE',f:'🇾🇪',n:'Yemen',d:'+967'},{i:'ZM',f:'🇿🇲',n:'Zambia',d:'+260'},
  {i:'ZW',f:'🇿🇼',n:'Zimbabwe',d:'+263'}
];

const DM={};
COUNTRIES.forEach(c=>{const k=c.d.replace(/-\d+$/,'');if(!DM[k])DM[k]=c;});
let SC=COUNTRIES.find(c=>c.i==='US');

function renderList(list){
  document.getElementById('cd-list').innerHTML=list.map(c=>`
    <div class="cd-item${c.i===SC.i?' sel':''}" onclick="selC('${c.i}')" role="option">
      <span>${c.f}</span><span class="cd-item-name">${c.n}</span><span class="cd-item-dial">${c.d}</span>
    </div>`).join('');
}
function filterC(q){
  const lq=q.toLowerCase();
  renderList(q?COUNTRIES.filter(c=>c.n.toLowerCase().includes(lq)||c.d.includes(q)||c.i.toLowerCase().includes(lq)):COUNTRIES);
}
function selC(iso){
  SC=COUNTRIES.find(c=>c.i===iso);
  document.getElementById('sel-flag').textContent=SC.f;
  document.getElementById('sel-dial').textContent=SC.d.replace(/-\d+$/,'');
  document.getElementById('cc-val').value=SC.d;
  document.getElementById('iso-val').value=SC.i;
  closeDD();
}
function toggleDD(){
  const dd=document.getElementById('cd'),tr=document.getElementById('ct');
  if(dd.classList.contains('open')){closeDD();}
  else{
    dd.classList.add('open');tr.classList.add('open');
    renderList(COUNTRIES);
    document.getElementById('cd-search-inp').value='';
    setTimeout(()=>document.getElementById('cd-search-inp').focus(),50);
  }
}
function closeDD(){
  document.getElementById('cd').classList.remove('open');
  document.getElementById('ct').classList.remove('open');
}
function ctKey(e){
  if(e.key==='Enter'||e.key===' '){e.preventDefault();toggleDD();}
  if(e.key==='Escape')closeDD();
}
document.addEventListener('click',e=>{
  const w=document.querySelector('.country-wrap');
  if(w&&!w.contains(e.target))closeDD();
});
function autoDetect(v){
  const c=v.replace(/[^\d+]/g,'');
  if(!c.startsWith('+')){document.getElementById('det').classList.remove('show');return;}
  let found=null;
  for(let l=5;l>=1;l--){const p=c.substring(0,l+1);if(DM[p]){found=DM[p];break;}}
  if(found&&found.i!==SC.i){
    selC(found.i);
    document.getElementById('det-txt').textContent='Detected: '+found.f+' '+found.n;
    document.getElementById('det').classList.add('show');
  }else{document.getElementById('det').classList.remove('show');}
}

function switchTab(id,btn){
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.querySelectorAll('.tp-pane').forEach(p=>p.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('pane-'+id).classList.add('active');
}

function togglePw(id,btn){
  const inp=document.getElementById(id);
  const icon=btn.querySelector('i');
  inp.type=inp.type==='password'?'text':'password';
  icon.className=inp.type==='password'?'fa-regular fa-eye':'fa-regular fa-eye-slash';
}

function showAlert(msg,type){
  const b=document.getElementById('alert-box');
  b.innerHTML='<i class="fa-solid fa-'+(type==='error'?'circle-exclamation':'circle-check')+'"></i> '+msg;
  b.className='alert '+type+' show';
  b.scrollIntoView({behavior:'smooth',block:'nearest'});
  if(type==='success')return;
  setTimeout(()=>b.classList.remove('show'),5000);
}

async function handleReg(e,m){
  e.preventDefault();
  const form=document.getElementById('form-'+m);
  const spin=document.getElementById('spin-'+m);
  const sub=document.getElementById('sub-'+m);
  const pw=form.querySelector('[name="password"]').value;
  const cpw=form.querySelector('[name="confirm_password"]').value;
  if(pw!==cpw){showAlert('Passwords do not match.','error');return;}
  if(pw.length<6){showAlert('Password must be at least 6 characters.','error');return;}
  let payload={registration_method:m};
  if(m==='email'){
    payload.email=form.querySelector('[name="email"]').value.trim();
    payload.password=pw;payload.confirm_password=cpw;
    payload.invitation_code=form.querySelector('[name="invitation_code"]').value.trim();
  }else{
    const selectedCountry=phonePicker.getSelectedCountry();
    const dc='+'+(selectedCountry?.dialCode||'1');
    const num=document.getElementById('ph-num').value.trim().replace(/^0+/,'').replace(/[^\d]/g,'');
    payload.phone=dc+num;payload.password=pw;payload.confirm_password=cpw;
    payload.invitation_code=form.querySelector('[name="invitation_code"]').value.trim();
    payload.country_iso=(selectedCountry?.iso2||'us').toUpperCase();
  }
  form.style.display='none';spin.classList.add('show');sub.disabled=true;
  try{
    const r=await fetch('../api/register_user.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
    const d=await r.json();
    if(d.success){showAlert(d.message||'Account created! Redirecting…','success');setTimeout(()=>{window.location.href='login.php';},2200);}
    else throw new Error(d.message||'Registration failed.');
  }catch(err){
    showAlert(err.message,'error');
    form.style.display='block';spin.classList.remove('show');sub.disabled=false;
  }
}

renderList(COUNTRIES);
</script>
</body>
</html>
