<?php
// index.php — Vertex Group landing page
require_once __DIR__ . '/config.php';

// Persist referral code to session + cookie
if (!empty($_GET['ref'])) {
    $ref = trim($_GET['ref']);
    $_SESSION['ref_code'] = $ref;
    setcookie('ref_code', $ref, time() + (30 * 24 * 3600), '/', '', false, true);
}

$homepage_logged_in = is_logged_in();

$register_url = 'user/register.php';
if (!empty($_SESSION['ref_code'])) {
    $register_url .= '?ref=' . urlencode($_SESSION['ref_code']);
} elseif (!empty($_COOKIE['ref_code'])) {
    $register_url .= '?ref=' . urlencode($_COOKIE['ref_code']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title>Vertex Group — Grow Your Wealth, Smarter</title>
<meta name="description" content="Vertex Group brings deposits, VIP investment tiers, daily tasks and referral rewards into one secure, transparent account.">
<link rel="icon" type="image/jpeg" href="user/images/img.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="public/assets/css/vertex-app-shell.css?v=1">
<style>
/* Design tokens (--ink/--blue/--hero/--surface/--border/etc.) come from
   public/assets/css/vertex-app-shell.css, shared with every app page.
   Everything below is unique to this public landing page. New
   component classes use an "lp-" prefix or multi-word hyphenated names
   so nothing collides with the generic .card/.btn/.badge/input rules
   in vertex-design-system.css (loaded after this block). */

*,*::before,*::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { scroll-behavior:smooth; }
section[id] { scroll-margin-top: 84px; }

body {
  font-family: 'Urbane','Barlow',sans-serif;
  background: var(--bg);
  color: var(--ink);
  min-height: 100vh;
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}

section { position:relative; }
a { color:inherit; }
.lp-wrap { max-width:1160px; margin:0 auto; padding-left:24px; padding-right:24px; }

/* ── SCROLL REVEAL ── */
.lp-reveal { opacity:0; transform:translateY(26px); transition:opacity .7s var(--ease), transform .7s var(--ease); }
.lp-reveal.lp-in { opacity:1; transform:translateY(0); }
.lp-reveal.d1.lp-in { transition-delay:.08s; }
.lp-reveal.d2.lp-in { transition-delay:.16s; }
.lp-reveal.d3.lp-in { transition-delay:.24s; }
.lp-reveal.d4.lp-in { transition-delay:.32s; }
.lp-reveal.d5.lp-in { transition-delay:.4s; }
.lp-reveal.d6.lp-in { transition-delay:.48s; }

/* ── SHIMMER (loading placeholder) ── */
.lp-shimmer { position:relative; overflow:hidden; background:var(--border-2); }
.lp-shimmer::after {
  content:''; position:absolute; inset:0;
  background:linear-gradient(90deg, transparent, rgba(255,255,255,.7), transparent);
  transform:translateX(-100%);
  animation: lpShimmer 1.4s infinite;
}
@keyframes lpShimmer { to { transform:translateX(100%); } }

/* ── NAVBAR ── */
.navbar {
  position: fixed; top:0; left:0; right:0; z-index:200;
  background: rgba(247,249,252,0.85);
  backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border);
  height: 68px;
  display: flex; align-items: center; justify-content: space-between;
  padding: 0 24px;
}
.nav-inner { max-width:1160px; margin:0 auto; width:100%; display:flex; align-items:center; justify-content:space-between; }
.nav-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; }
.nav-links { display:flex; align-items:center; gap:28px; }
.nav-links a { text-decoration:none; font-size:14px; font-weight:700; color:var(--ink-2); transition:color .18s; }
.nav-links a:hover { color:var(--blue); }
.nav-cta { display: flex; align-items: center; gap: 12px; }
.nav-menu-btn { display:none; width:40px; height:40px; border:1px solid var(--border); border-radius:9px; background:var(--surface); color:var(--ink); cursor:pointer; font-size:17px; }
.mobile-menu { display:none; position:fixed; top:68px; left:0; right:0; z-index:190; padding:12px 16px 16px; background:var(--surface); border-bottom:1px solid var(--border); box-shadow:0 12px 28px rgba(15,23,42,.09); }
.mobile-menu.open { display:block; }
.mobile-menu a { display:flex; align-items:center; min-height:44px; padding:0 12px; border-radius:8px; color:var(--ink-2); font-size:14px; font-weight:700; text-decoration:none; }
.mobile-menu a:hover { background:var(--bg); color:var(--blue); }
.mobile-menu .mobile-menu-primary { margin-top:6px; justify-content:center; background:var(--blue); color:#fff; }
.mobile-menu .mobile-menu-primary:hover { background:var(--blue-dk); color:#fff; }
.btn-nav-signin {
  text-decoration: none; color: var(--ink-2);
  font-size: 14px; font-weight: 700;
  padding: 8px 16px; border-radius: 8px;
  transition: color .2s;
}
.btn-nav-signin:hover { color: var(--blue); }
.btn-nav-start {
  position:relative; overflow:hidden;
  text-decoration: none;
  background: var(--blue); color: #fff;
  font-size: 14px; font-weight: 700;
  padding: 9px 20px; border-radius: 10px;
  transition: all .2s var(--ease);
  box-shadow: 0 4px 16px rgba(37,99,235,.35);
}
.btn-nav-start:hover { transform: translateY(-1px); box-shadow: 0 6px 22px rgba(37,99,235,.45); }

/* ── HERO ── */
.hero {
  padding: 148px 24px 100px;
  overflow: hidden;
}
.hero-grid {
  max-width:1160px; margin:0 auto;
  display:grid; grid-template-columns: 1.05fr .95fr; gap:50px; align-items:center;
}
.lp-blob { position:absolute; border-radius:50%; filter:blur(60px); pointer-events:none; z-index:0; will-change:transform; }
.lp-blob-1 { width:420px; height:420px; top:-140px; left:-120px; background:radial-gradient(circle, rgba(37,99,235,.20), transparent 70%); animation: lpFloat1 16s ease-in-out infinite; }
.lp-blob-2 { width:360px; height:360px; top:60px; right:-140px; background:radial-gradient(circle, rgba(15,42,99,.16), transparent 70%); animation: lpFloat2 20s ease-in-out infinite; }
.lp-blob-3 { width:280px; height:280px; bottom:-120px; left:38%; background:radial-gradient(circle, rgba(37,99,235,.12), transparent 70%); animation: lpFloat1 18s ease-in-out infinite reverse; }
@keyframes lpFloat1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(24px,30px)} }
@keyframes lpFloat2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-28px,22px)} }

.hero-copy { position:relative; z-index:1; }
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 8px;
  background: rgba(37,99,235,.10); border: 1px solid rgba(37,99,235,.20);
  color: var(--blue); border-radius: 100px;
  padding: 7px 16px; font-size: 12px; font-weight: 800;
  letter-spacing: .06em; text-transform: uppercase;
  margin-bottom: 24px;
}
.hero-eyebrow .lp-dot { width:6px; height:6px; border-radius:50%; background:var(--green); animation:lpPulseDot 2s infinite; }
@keyframes lpPulseDot { 0%,100%{box-shadow:0 0 0 0 rgba(21,128,61,.35)} 70%{box-shadow:0 0 0 7px rgba(21,128,61,0)} }
.hero-headline {
  font-size: clamp(38px, 5.4vw, 62px);
  font-weight: 900; color: var(--ink);
  letter-spacing: -.03em; line-height: 1.06;
  margin-bottom: 22px;
}
.hero-headline .hl-blue { color: var(--blue); }
.hero-sub {
  max-width: 480px;
  font-size: 17px; font-weight: 400;
  color: var(--ink-2); line-height: 1.68;
  margin-bottom: 34px;
}
.hero-actions { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom:40px; }
.btn-hero-primary {
  position:relative; overflow:hidden;
  display: inline-flex; align-items: center; gap: 10px;
  text-decoration: none;
  background: var(--blue); color: #fff;
  font-size: 15.5px; font-weight: 800;
  padding: 16px 32px; border-radius: 14px;
  box-shadow: 0 8px 30px rgba(37,99,235,.38);
  transition: all .25s var(--ease);
}
.btn-hero-primary:hover { transform: translateY(-3px); box-shadow: 0 14px 40px rgba(37,99,235,.48); }
.btn-hero-primary:active { transform: scale(.98); }
.btn-hero-secondary {
  display: inline-flex; align-items: center; gap: 8px;
  text-decoration: none;
  color: var(--ink); font-size: 15px; font-weight: 700;
  padding: 16px 26px; border-radius: 14px;
  border: 1.5px solid var(--border);
  background: var(--surface);
  transition: all .2s;
}
.btn-hero-secondary:hover { border-color: var(--ink); }
.hero-trust { display:flex; align-items:center; gap:10px; font-size:13px; color:var(--muted); font-weight:600; }
.hero-trust i { color:var(--green); }

/* Hero illustration — pure CSS mock UI card, no image assets */
.hero-art { position:relative; z-index:1; display:flex; align-items:center; justify-content:center; min-height:380px; }
.hero-art-card {
  width:290px; background:var(--surface); border:1px solid var(--border);
  border-radius:24px; padding:24px; box-shadow:var(--sh-lg);
  animation: lpFloatCard 6s ease-in-out infinite;
}
@keyframes lpFloatCard { 0%,100%{transform:translateY(0) rotate(-1.2deg)} 50%{transform:translateY(-14px) rotate(0deg)} }
.hero-art-eyebrow { font-size:11px; font-weight:800; color:rgba(255,255,255,.65); text-transform:uppercase; letter-spacing:.06em; margin-bottom:10px; }
.hero-art-top { background:var(--hero); border-radius:16px; padding:18px; margin-bottom:16px; color:#fff; }
.hero-art-balance { font-size:28px; font-weight:900; letter-spacing:-.02em; margin-bottom:6px; }
.hero-art-pill { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#8FE3B0; background:rgba(143,227,176,.16); padding:5px 10px; border-radius:8px; }
.hero-art-rows { display:flex; flex-direction:column; gap:10px; }
.hero-art-row { display:flex; align-items:center; gap:10px; padding:10px; border:1px solid var(--border); border-radius:12px; }
.hero-art-ic { width:34px; height:34px; border-radius:10px; background:#eff6ff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
.hero-art-row-txt { flex:1; min-width:0; }
.hero-art-row-title { font-size:12.5px; font-weight:700; color:var(--ink); }
.hero-art-row-sub { font-size:10.5px; color:var(--muted); }
.hero-art-row-val { font-size:12.5px; font-weight:800; color:var(--green); flex-shrink:0; }
.hero-art-chip {
  position:absolute; display:flex; align-items:center; justify-content:center;
  width:56px; height:56px; border-radius:16px; background:var(--surface);
  border:1px solid var(--border); box-shadow:var(--sh);
  font-size:20px; color:var(--blue);
}
.hero-art-chip.c1 { top:6%; right:2%; animation: lpFloatChip 5s ease-in-out infinite; }
.hero-art-chip.c2 { bottom:10%; left:0%; color:var(--green); animation: lpFloatChip 6.5s ease-in-out infinite .4s; }
@keyframes lpFloatChip { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }

/* ── SECTION HEADINGS ── */
.lp-section { padding:88px 24px; }
.lp-tag {
  text-align: center;
  font-size: 12px; font-weight: 800;
  color: var(--blue); text-transform: uppercase;
  letter-spacing: .10em; margin-bottom: 14px;
}
.lp-title {
  text-align: center;
  font-size: clamp(28px, 3.6vw, 40px);
  font-weight: 900; color: var(--ink);
  letter-spacing: -.03em; line-height: 1.15;
  margin-bottom: 14px;
}
.lp-sub {
  text-align: center;
  max-width: 540px; margin: 0 auto 52px;
  font-size: 16px; color: var(--ink-2); line-height: 1.65;
}
.lp-title.on-dark, .lp-tag.on-dark { color:#fff; }
.lp-tag.on-dark { color:#93c5fd; }
.lp-sub.on-dark { color:rgba(255,255,255,.6); }

/* ── STATS ── */
.stats-section { padding:0 24px 88px; }
.stats-grid {
  max-width:1160px; margin:0 auto;
  display:grid; grid-template-columns:repeat(6,1fr); gap:14px;
}
.stat-card {
  background:var(--surface); border:1px solid var(--border); border-radius:20px;
  padding:24px 14px; text-align:center; box-shadow:var(--sh-sm);
  transition: transform .25s var(--ease), box-shadow .25s var(--ease);
}
.stat-card:hover { transform:translateY(-4px); box-shadow:var(--sh); }
.stat-card-ic { width:38px; height:38px; margin:0 auto 12px; border-radius:11px; background:#eff6ff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:15px; }
.stat-num2 { font-size:25px; font-weight:900; color:var(--ink); letter-spacing:-.02em; font-family:'Barlow',sans-serif; }
.stat-lbl2 { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-top:6px; line-height:1.4; }

/* ── FEATURE GRID (reused for Why Choose + Referral) ── */
.feature-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(270px, 1fr)); gap:18px; max-width:1160px; margin:0 auto; }
.feature-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: 20px;
  padding: 30px 26px; transition: all .25s var(--ease); box-shadow: var(--sh-sm);
}
.feature-card:hover { transform: translateY(-5px); box-shadow: var(--sh); border-color: rgba(37,99,235,.25); }
.feat-icon { width: 50px; height: 50px; border-radius: 14px; background: rgba(37,99,235,.10); color: var(--blue); display: flex; align-items: center; justify-content: center; font-size: 19px; margin-bottom: 20px; transition:transform .25s var(--ease); }
.feature-card:hover .feat-icon { transform:scale(1.08) rotate(-4deg); }
.feat-title { font-size: 18px; font-weight: 800; color: var(--ink); letter-spacing: -.01em; margin-bottom: 9px; }
.feat-desc { font-size: 14px; color: var(--ink-2); line-height: 1.62; }

/* ── HOW IT WORKS (vertical timeline) ── */
.timeline-section { background:var(--hero); color:#fff; }
.timeline { max-width:760px; margin:0 auto; position:relative; }
.timeline::before { content:''; position:absolute; left:23px; top:8px; bottom:8px; width:2px; background:rgba(255,255,255,.16); }
.tl-item { position:relative; padding-left:70px; margin-bottom:38px; }
.tl-item:last-child { margin-bottom:0; }
.tl-num {
  position:absolute; left:0; top:0; width:48px; height:48px; border-radius:14px;
  background:var(--blue); display:flex; align-items:center; justify-content:center;
  font-size:19px; font-weight:900; color:#fff; box-shadow:0 8px 24px rgba(37,99,235,.5);
  z-index:1;
}
.tl-title { font-size:18px; font-weight:800; color:#fff; margin-bottom:6px; }
.tl-desc { font-size:14px; color:rgba(255,255,255,.6); line-height:1.6; max-width:480px; }

/* ── VIP SHOWCASE ── */
.vip-section { background:var(--bg); }
.vip-points { display:flex; flex-wrap:wrap; gap:12px; justify-content:center; max-width:760px; margin:0 auto 46px; }
.vip-point { display:inline-flex; align-items:center; gap:8px; background:var(--surface); border:1px solid var(--border); border-radius:100px; padding:9px 16px; font-size:13px; font-weight:700; color:var(--ink-2); }
.vip-point i { color:var(--blue); }
.vip-strip-wrap { max-width:1160px; margin:0 auto; }
.vip-strip { display:flex; gap:14px; overflow-x:auto; padding:6px 6px 18px; scroll-snap-type:x proximity; -webkit-overflow-scrolling:touch; }
.vip-strip::-webkit-scrollbar { height:6px; }
.vip-strip::-webkit-scrollbar-thumb { background:var(--border); border-radius:3px; }
.vip-card {
  flex-shrink:0; scroll-snap-align:start; width:168px;
  background:var(--surface); border:1px solid var(--border); border-radius:18px;
  padding:18px; box-shadow:var(--sh-sm); transition:transform .2s var(--ease), box-shadow .2s var(--ease);
}
.vip-card:hover { transform:translateY(-4px); box-shadow:var(--sh); }
.vip-card.featured { background:var(--hero); border-color:var(--hero); }
.vip-card-lvl { font-size:12px; font-weight:800; color:var(--blue); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
.vip-card.featured .vip-card-lvl { color:#93c5fd; }
.vip-card-name { font-size:20px; font-weight:900; color:var(--ink); margin-bottom:14px; }
.vip-card.featured .vip-card-name { color:#fff; }
.vip-card-row { display:flex; justify-content:space-between; font-size:11.5px; padding:7px 0; border-top:1px solid var(--border); color:var(--ink-2); }
.vip-card.featured .vip-card-row { border-top-color:rgba(255,255,255,.14); color:rgba(255,255,255,.65); }
.vip-card-row:first-of-type { border-top:none; }
.vip-card-row b { color:var(--ink); font-weight:800; }
.vip-card.featured .vip-card-row b { color:#fff; }
.vip-disclaimer { text-align:center; font-size:12.5px; color:var(--muted); margin-top:10px; }

/* ── EARNINGS PROCESS (horizontal flow) ── */
.flow-wrap { max-width:1160px; margin:0 auto; overflow-x:auto; padding-bottom:6px; }
.flow-track { display:flex; align-items:stretch; gap:0; min-width:640px; }
.flow-step { flex:1; text-align:center; padding:0 8px; }
.flow-ic { width:60px; height:60px; margin:0 auto 14px; border-radius:18px; background:var(--surface); border:1px solid var(--border); box-shadow:var(--sh-sm); display:flex; align-items:center; justify-content:center; font-size:22px; color:var(--blue); }
.flow-title { font-size:14.5px; font-weight:800; color:var(--ink); margin-bottom:5px; }
.flow-desc { font-size:12px; color:var(--muted); line-height:1.5; }
.flow-arrow { flex-shrink:0; display:flex; align-items:center; justify-content:center; width:44px; color:var(--border); font-size:16px; padding-top:24px; }

/* ── AUTOMATIC WITHDRAWALS (phone mockup) ── */
.withdraw-section { background:var(--surface); border-top:1px solid var(--border); border-bottom:1px solid var(--border); }
.withdraw-grid { max-width:1160px; margin:0 auto; display:grid; grid-template-columns:1fr .85fr; gap:60px; align-items:center; }
.withdraw-copy .lp-tag, .withdraw-copy .lp-title { text-align:left; }
.withdraw-copy .lp-title { margin-bottom:20px; }
.wd-list { display:flex; flex-direction:column; gap:16px; }
.wd-item { display:flex; align-items:flex-start; gap:14px; }
.wd-ic { width:40px; height:40px; border-radius:12px; background:#eff6ff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:15px; flex-shrink:0; }
.wd-txt-title { font-size:15px; font-weight:800; color:var(--ink); margin-bottom:2px; }
.wd-txt-sub { font-size:13px; color:var(--ink-2); line-height:1.5; }

.phone-wrap { display:flex; align-items:center; justify-content:center; position:relative; min-height:420px; }
.phone {
  width:230px; height:400px; background:var(--ink); border-radius:36px; padding:10px;
  box-shadow:var(--sh-lg); position:relative;
}
.phone-screen { width:100%; height:100%; background:var(--bg); border-radius:26px; overflow:hidden; position:relative; padding:22px 14px; }
.phone-notch { position:absolute; top:10px; left:50%; transform:translateX(-50%); width:70px; height:6px; background:rgba(255,255,255,.25); border-radius:4px; }
.phone-notify {
  background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:14px;
  box-shadow:var(--sh); margin-top:26px;
  animation: lpFloatCard 5s ease-in-out infinite;
}
.phone-notify-top { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.phone-notify-ic { width:26px; height:26px; border-radius:8px; background:var(--green-bg); color:var(--green); display:flex; align-items:center; justify-content:center; font-size:11px; }
.phone-notify-title { font-size:11.5px; font-weight:800; color:var(--ink); }
.phone-notify-amt { font-size:18px; font-weight:900; color:var(--green); margin-bottom:3px; }
.phone-notify-sub { font-size:10px; color:var(--muted); }
.phone-card2 {
  position:absolute; bottom:-18px; right:-30px; width:150px;
  background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:12px;
  box-shadow:var(--sh); animation: lpFloatChip 6s ease-in-out infinite .5s;
}
.phone-card2 .phone-notify-amt { font-size:14px; }

/* ── NETWORKS ── */
.network-grid2 { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; max-width:1000px; margin:0 auto; }
.network-card2 { background:var(--surface); border:1px solid var(--border); border-radius:18px; padding:22px; text-align:center; box-shadow:var(--sh-sm); transition:transform .2s var(--ease); }
.network-card2:hover { transform:translateY(-4px); box-shadow:var(--sh); }
.network-card2-ic { width:48px; height:48px; margin:0 auto 12px; border-radius:14px; background:#eff6ff; display:flex; align-items:center; justify-content:center; font-size:20px; }
.network-card2-name { font-size:16px; font-weight:800; color:var(--ink); margin-bottom:2px; }
.network-card2-chain { font-size:12px; color:var(--muted); margin-bottom:14px; }
.network-badges { display:flex; flex-wrap:wrap; gap:6px; justify-content:center; }
.net-badge { font-size:10px; font-weight:800; color:var(--green); background:var(--green-bg); border-radius:999px; padding:4px 10px; text-transform:uppercase; letter-spacing:.03em; }

/* ── LIVE WITHDRAWAL FEED ── */
.feed-section { background:var(--bg); }
.feed-card { max-width:520px; margin:0 auto; background:var(--surface); border:1px solid var(--border); border-radius:22px; box-shadow:var(--sh); overflow:hidden; }
.feed-head { display:flex; align-items:center; gap:10px; padding:16px 20px; border-bottom:1px solid var(--border); }
.feed-live-dot { width:8px; height:8px; border-radius:50%; background:var(--red); animation:lpPulseRed 1.6s infinite; }
@keyframes lpPulseRed { 0%,100%{box-shadow:0 0 0 0 rgba(185,28,28,.4)} 70%{box-shadow:0 0 0 6px rgba(185,28,28,0)} }
.feed-head-title { font-size:13px; font-weight:800; color:var(--ink); text-transform:uppercase; letter-spacing:.04em; }
.feed-viewport { height:260px; overflow:hidden; position:relative; -webkit-mask-image:linear-gradient(to bottom, transparent, #000 8%, #000 92%, transparent); mask-image:linear-gradient(to bottom, transparent, #000 8%, #000 92%, transparent); }
.feed-track { animation: lpFeedScroll 18s linear infinite; }
.feed-viewport:hover .feed-track { animation-play-state:paused; }
@keyframes lpFeedScroll { from{transform:translateY(0)} to{transform:translateY(-50%)} }
.feed-row { display:flex; align-items:center; gap:12px; padding:12px 20px; border-bottom:1px solid var(--border-2); }
.feed-avatar { width:36px; height:36px; border-radius:50%; background:#eff6ff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:800; flex-shrink:0; }
.feed-txt { flex:1; min-width:0; font-size:13px; color:var(--ink-2); }
.feed-txt b { color:var(--ink); font-weight:700; }
.feed-amt { font-size:13.5px; font-weight:800; color:var(--green); flex-shrink:0; }

/* ── COMMUNITY ── */
.community-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; max-width:1000px; margin:0 auto; }
.comm-card { background:var(--surface); border:1px solid var(--border); border-radius:18px; padding:24px; text-align:center; box-shadow:var(--sh-sm); text-decoration:none; display:block; transition:transform .2s var(--ease); }
a.comm-card:hover { transform:translateY(-4px); box-shadow:var(--sh); border-color:rgba(37,99,235,.25); }
.comm-ic { width:44px; height:44px; margin:0 auto 14px; border-radius:13px; background:#eff6ff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:18px; }
.comm-title { font-size:14.5px; font-weight:800; color:var(--ink); margin-bottom:5px; }
.comm-desc { font-size:12.5px; color:var(--muted); line-height:1.5; }

/* ── SECURITY ── */
.security-section { background:var(--hero); color:#fff; }
.security-grid2 { max-width:1160px; margin:0 auto; display:grid; grid-template-columns:1fr 1fr; gap:50px; align-items:center; }
.sec-list { display:flex; flex-direction:column; gap:20px; }
.sec-item { display:flex; align-items:flex-start; gap:14px; }
.sec-ic { width:42px; height:42px; border-radius:12px; background:rgba(255,255,255,.10); color:#93c5fd; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
.sec-txt-title { font-size:15px; font-weight:800; color:#fff; margin-bottom:2px; }
.sec-txt-sub { font-size:13px; color:rgba(255,255,255,.6); line-height:1.5; }
.sec-badge-wrap { display:flex; align-items:center; justify-content:center; }
.sec-badge {
  width:220px; height:220px; border-radius:50%;
  background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.14);
  display:flex; align-items:center; justify-content:center;
  position:relative;
  animation: lpFloatChip 7s ease-in-out infinite;
}
.sec-badge::before, .sec-badge::after {
  content:''; position:absolute; inset:-24px; border-radius:50%; border:1px solid rgba(255,255,255,.08);
}
.sec-badge::after { inset:-48px; }
.sec-badge i { font-size:64px; color:#fff; }

/* ── FAQ ── */
.faq-list { max-width:760px; margin:0 auto; display:flex; flex-direction:column; gap:12px; }
.faq-item { background:var(--surface); border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.faq-q {
  width:100%; text-align:left; background:none; border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:space-between; gap:16px;
  padding:19px 22px; font-size:15px; font-weight:700; color:var(--ink); font-family:inherit;
}
.faq-q i { color:var(--blue); flex-shrink:0; transition:transform .3s var(--ease); }
.faq-item.open .faq-q i { transform:rotate(45deg); }
.faq-a-wrap { max-height:0; overflow:hidden; transition:max-height .35s var(--ease); }
.faq-a { padding:0 22px 20px; font-size:14px; color:var(--ink-2); line-height:1.65; }

/* ── CTA ── */
.cta-section { padding:96px 24px; text-align:center; }
.cta-card {
  max-width: 680px; margin: 0 auto;
  background: var(--hero);
  border-radius: 28px;
  padding: 56px 40px;
  box-shadow: var(--sh-lg);
  position: relative; overflow: hidden;
}
.cta-card::before { content:''; position:absolute; inset:0; background:radial-gradient(ellipse 500px 260px at 50% -20%, rgba(37,99,235,.35), transparent 70%); pointer-events:none; }
.cta-title { position:relative; font-size: clamp(26px,4vw,38px); font-weight: 900; color:#fff; letter-spacing: -.03em; margin-bottom: 14px; }
.cta-sub { position:relative; font-size: 16px; color: rgba(255,255,255,.65); line-height: 1.65; max-width: 420px; margin: 0 auto 32px; }
.cta-actions { position:relative; display:flex; align-items:center; justify-content:center; gap:14px; flex-wrap:wrap; }
.btn-cta {
  position:relative; overflow:hidden;
  display: inline-flex; align-items: center; gap: 10px;
  text-decoration: none;
  background: #fff; color: var(--hero);
  font-size: 16px; font-weight: 800;
  padding: 17px 36px; border-radius: 14px;
  transition: all .25s var(--ease);
}
.btn-cta:hover { transform: translateY(-3px); box-shadow: 0 14px 40px rgba(0,0,0,.25); }
.btn-cta-outline {
  display:inline-flex; align-items:center; gap:8px; text-decoration:none;
  color:#fff; font-size:15px; font-weight:700; padding:16px 28px; border-radius:14px;
  border:1.5px solid rgba(255,255,255,.3);
}
.btn-cta-outline:hover { border-color:#fff; }

/* ── FOOTER ── */
footer { background:var(--ink); color:rgba(255,255,255,.5); padding:64px 24px 28px; }
.footer-grid { max-width:1160px; margin:0 auto; display:grid; grid-template-columns:1.4fr 1fr 1fr; gap:40px; padding-bottom:36px; border-bottom:1px solid rgba(255,255,255,.1); }
.footer-brand { font-size:19px; font-weight:800; color:#fff; margin-bottom:10px; }
.footer-brand span { color:var(--blue); }
.footer-blurb { font-size:13.5px; line-height:1.7; max-width:320px; }
.footer-col-title { font-size:12px; font-weight:800; color:rgba(255,255,255,.85); text-transform:uppercase; letter-spacing:.06em; margin-bottom:16px; }
.footer-links { display:flex; flex-direction:column; gap:11px; }
.footer-links a { color:rgba(255,255,255,.55); text-decoration:none; font-size:13.5px; transition:color .2s; }
.footer-links a:hover { color:#fff; }
.footer-bottom { max-width:1160px; margin:0 auto; padding-top:24px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:12.5px; }

/* ── ANIMATIONS ── */
@keyframes fadeUp { from{opacity:0;transform:translateY(18px)} to{opacity:1;transform:translateY(0)} }

/* ── RIPPLE ── */
.lp-ripple-fx { position:absolute; border-radius:50%; background:rgba(255,255,255,.5); transform:scale(0); animation: lpRipple .6s ease-out; pointer-events:none; }
.btn-cta .lp-ripple-fx { background:rgba(15,42,99,.25); }
@keyframes lpRipple { to { transform:scale(3); opacity:0; } }

/* ── RESPONSIVE ── */
@media (max-width: 980px) {
  .hero-grid { grid-template-columns:1fr; text-align:center; }
  .hero-copy { display:flex; flex-direction:column; align-items:center; }
  .hero-sub { max-width:520px; }
  .hero-art { min-height:320px; margin-top:20px; }
  .withdraw-grid { grid-template-columns:1fr; }
  .withdraw-copy .lp-tag, .withdraw-copy .lp-title { text-align:center; }
  .wd-list { max-width:480px; margin:0 auto; }
  .security-grid2 { grid-template-columns:1fr; text-align:center; }
  .sec-item { text-align:left; }
  .stats-grid { grid-template-columns:repeat(3,1fr); }
}
@media (max-width: 720px) {
  .nav-links { display:none; }
  .nav-menu-btn { display:inline-flex; align-items:center; justify-content:center; }
}
@media (max-width: 600px) {
  .navbar { padding: 0 16px; }
  .nav-brand .vg-wordmark { font-size:16px; }
  .nav-cta { gap:6px; }
  .btn-nav-signin { display:inline-flex; padding:8px 7px; }
  .nav-start-link { display:none; }
  .btn-nav-start { padding:9px 11px; font-size:12px; }
  .hero { padding:100px 16px 48px; }
  .hero-eyebrow { margin-bottom:18px; padding:6px 12px; font-size:10px; }
  .hero-headline { font-size:38px; margin-bottom:16px; }
  .hero-sub { font-size:15px; line-height:1.6; margin-bottom:24px; }
  .hero-trust { display:none; }
  .hero-art { display:none; }
  .lp-section { padding:48px 16px; }
  .stats-section { padding:0 16px 48px; }
  .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
  .stat-card { padding:18px 10px; }
  .feature-card { padding: 24px 20px; }
  .cta-card { padding: 40px 24px; }
  .btn-cta, .btn-cta-outline { width:100%; justify-content:center; }
  .cta-section { padding: 64px 16px; }
  .footer-grid { grid-template-columns:1fr; gap:28px; }
  .footer-bottom { flex-direction:column; align-items:flex-start; }
  .flow-track { min-width:560px; }
}

.compact-remove { display:none!important; }
.lp-blob,.hero-art-chip { display:none; }
.lp-section { padding-top:64px; padding-bottom:64px; }
.feature-grid,.timeline { gap:16px; }

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation: none !important; transition: none !important; }
}
</style>
<link rel="stylesheet" href="public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="public/assets/images/brand/favicon.svg">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="index.php" class="nav-brand">
      <span class="vg-wordmark">Vertex Group</span>
    </a>
    <div class="nav-links">
      <a href="#why">Why Vertex</a>
      <a href="#vip">VIP Levels</a>
      <a href="#networks">Networks</a>
      <a href="#faq">FAQ</a>
    </div>
    <div class="nav-cta">
      <?php if ($homepage_logged_in): ?>
      <a href="user/dashboard.php" class="btn-nav-start nav-session-link lp-ripple">Dashboard</a>
      <?php else: ?>
      <a href="user/login.php" class="btn-nav-signin">Sign In</a>
      <a href="<?php echo htmlspecialchars($register_url); ?>" class="btn-nav-start nav-start-link lp-ripple">Get Started</a>
      <?php endif; ?>
      <button class="nav-menu-btn" id="navMenuBtn" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobileMenu"><i class="fa-solid fa-bars"></i></button>
    </div>
  </div>
</nav>
<div class="mobile-menu" id="mobileMenu">
  <a href="#why">Why Vertex</a>
  <a href="#vip">VIP Levels</a>
  <a href="#networks">Networks</a>
  <a href="#faq">FAQ</a>
  <?php if ($homepage_logged_in): ?>
  <a href="user/dashboard.php">Go to Dashboard</a>
  <?php else: ?>
  <a href="<?php echo htmlspecialchars($register_url); ?>" class="mobile-menu-primary">Create Account</a>
  <?php endif; ?>
</div>

<!-- HERO -->
<section class="hero">
  <div class="lp-blob lp-blob-1"></div>
  <div class="lp-blob lp-blob-2"></div>
  <div class="lp-blob lp-blob-3"></div>
  <div class="hero-grid">
    <div class="hero-copy">
      <div class="hero-eyebrow"><span class="lp-dot"></span> Trusted by 16,000+ members worldwide</div>
      <h1 class="hero-headline">One Platform.<br>Multiple <span class="hl-blue">Income Opportunities.</span></h1>
      <p class="hero-sub">Vertex Group brings deposits, VIP investment tiers, daily tasks, and referral rewards into a single secure account — built for clarity and consistent growth.</p>
      <div class="hero-actions">
        <?php if ($homepage_logged_in): ?>
        <a href="user/dashboard.php" class="btn-hero-primary lp-ripple">
          Go to Dashboard <i class="fa-solid fa-arrow-right"></i>
        </a>
        <?php else: ?>
        <a href="<?php echo htmlspecialchars($register_url); ?>" class="btn-hero-primary lp-ripple">
          Create Account <i class="fa-solid fa-arrow-right"></i>
        </a>
        <a href="user/login.php" class="btn-hero-secondary">
          <i class="fa-regular fa-circle-user"></i> Sign In
        </a>
        <?php endif; ?>
      </div>
      <div class="hero-trust"><i class="fa-solid fa-shield-halved"></i> Encrypted balances · Automatic on-chain verification</div>
    </div>
    <div class="hero-art">
      <div class="hero-art-card">
        <div class="hero-art-top">
          <div class="hero-art-eyebrow">Available Balance</div>
          <div class="hero-art-balance">$12,480.00</div>
          <div class="hero-art-pill"><i class="fa-solid fa-arrow-trend-up"></i> +$186.40 today</div>
        </div>
        <div class="hero-art-rows">
          <div class="hero-art-row">
            <span class="hero-art-ic"><i class="fa-solid fa-crown"></i></span>
            <span class="hero-art-row-txt">
              <div class="hero-art-row-title">VIP 6 Active</div>
              <div class="hero-art-row-sub">Investment cycle running</div>
            </span>
            <span class="hero-art-row-val">+$160/day</span>
          </div>
          <div class="hero-art-row">
            <span class="hero-art-ic"><i class="fa-solid fa-users"></i></span>
            <span class="hero-art-row-txt">
              <div class="hero-art-row-title">Team Commission</div>
              <div class="hero-art-row-sub">3-level referral rewards</div>
            </span>
            <span class="hero-art-row-val">+$42.10</span>
          </div>
        </div>
      </div>
      <div class="hero-art-chip c1"><i class="fa-solid fa-chart-line"></i></div>
      <div class="hero-art-chip c2"><i class="fa-solid fa-circle-check"></i></div>
    </div>
  </div>
</section>

<!-- LIVE PLATFORM STATISTICS -->
<section class="stats-section">
  <div class="stats-grid">
    <div class="stat-card lp-reveal">
      <div class="stat-card-ic"><i class="fa-solid fa-users"></i></div>
      <div class="stat-num2" data-count-to="16000" data-suffix="+">0</div>
      <div class="stat-lbl2">Registered Members</div>
    </div>
    <div class="stat-card lp-reveal d1">
      <div class="stat-card-ic"><i class="fa-solid fa-crown"></i></div>
      <div class="stat-num2" data-count-to="1900" data-suffix="+">0</div>
      <div class="stat-lbl2">Active VIP Members</div>
    </div>
    <div class="stat-card lp-reveal d2">
      <div class="stat-card-ic"><i class="fa-solid fa-money-bill-transfer"></i></div>
      <div class="stat-num2" data-prefix="$" data-count-to="310000" data-suffix="+">0</div>
      <div class="stat-lbl2">Total Withdrawals</div>
    </div>
    <div class="stat-card lp-reveal d3">
      <div class="stat-card-ic"><i class="fa-solid fa-vault"></i></div>
      <div class="stat-num2" data-prefix="$" data-count-to="509000" data-suffix="+">0</div>
      <div class="stat-lbl2">Total Deposits</div>
    </div>
    <div class="stat-card lp-reveal d4">
      <div class="stat-card-ic"><i class="fa-solid fa-earth-americas"></i></div>
      <div class="stat-num2" data-count-to="42" data-suffix="+">0</div>
      <div class="stat-lbl2">Countries</div>
    </div>
    <div class="stat-card lp-reveal d5">
      <div class="stat-card-ic"><i class="fa-solid fa-list-check"></i></div>
      <div class="stat-num2" data-count-to="2600" data-suffix="+">0</div>
      <div class="stat-lbl2">Daily Completed Tasks</div>
    </div>
  </div>
</section>

<!-- WHY CHOOSE VERTEX GROUP -->
<section class="lp-section" id="why">
  <div class="lp-tag lp-reveal">Why Vertex Group</div>
  <h2 class="lp-title lp-reveal">Built for clarity, not confusion.</h2>
  <p class="lp-sub lp-reveal">Every feature is designed to be transparent and easy to understand — no fine print, no guesswork.</p>
  <div class="feature-grid">
    <div class="feature-card lp-reveal">
      <div class="feat-icon"><i class="fa-solid fa-bolt"></i></div>
      <div class="feat-title">Instant Deposits</div>
      <p class="feat-desc">Fund your account in seconds. Deposits are confirmed automatically on-chain — no manual approval delays.</p>
    </div>
    <div class="feature-card lp-reveal d1">
      <div class="feat-icon"><i class="fa-solid fa-money-bill-transfer"></i></div>
      <div class="feat-title">Automatic Withdrawals</div>
      <p class="feat-desc">Approved withdrawals are sent directly to your wallet by our automated treasury system.</p>
    </div>
    <div class="feature-card lp-reveal d2">
      <div class="feat-icon"><i class="fa-solid fa-vault"></i></div>
      <div class="feat-title">Secure Wallet System</div>
      <p class="feat-desc">Your balance is protected by encrypted infrastructure and continuous monitoring.</p>
    </div>
    <div class="feature-card lp-reveal d3">
      <div class="feat-icon"><i class="fa-regular fa-clock"></i></div>
      <div class="feat-title">18-Hour Earnings</div>
      <p class="feat-desc">Every active investment cycle matures in 18 hours, so you're never waiting long to see results.</p>
    </div>
    <div class="feature-card lp-reveal d4">
      <div class="feat-icon"><i class="fa-solid fa-layer-group"></i></div>
      <div class="feat-title">Multi-Level VIP</div>
      <p class="feat-desc">14 VIP tiers let you scale your investment and daily task limits as you grow.</p>
    </div>
    <div class="feature-card lp-reveal d5">
      <div class="feat-icon"><i class="fa-solid fa-people-group"></i></div>
      <div class="feat-title">Team Commissions</div>
      <p class="feat-desc">Earn commission across three referral levels whenever your team stays active.</p>
    </div>
  </div>
</section>

<!-- HOW VERTEX WORKS -->
<section class="lp-section timeline-section">
  <div class="lp-tag on-dark lp-reveal">How Vertex Works</div>
  <h2 class="lp-title on-dark lp-reveal">From sign-up to earnings, in five steps.</h2>
  <p class="lp-sub on-dark lp-reveal">A clear, repeatable process — the same every time.</p>
  <div class="timeline">
    <div class="tl-item lp-reveal">
      <div class="tl-num">1</div>
      <div class="tl-title">Create Account</div>
      <p class="tl-desc">Sign up with your email in under two minutes — no documents, no delays.</p>
    </div>
    <div class="tl-item lp-reveal d1">
      <div class="tl-num">2</div>
      <div class="tl-title">Deposit USDT</div>
      <p class="tl-desc">Fund your balance using any supported network. Deposits confirm automatically on-chain.</p>
    </div>
    <div class="tl-item lp-reveal d2">
      <div class="tl-num">3</div>
      <div class="tl-title">Activate VIP</div>
      <p class="tl-desc">Choose the VIP tier that matches your balance to unlock your daily task limit.</p>
    </div>
    <div class="tl-item lp-reveal d3">
      <div class="tl-num">4</div>
      <div class="tl-title">Complete Daily Tasks</div>
      <p class="tl-desc">Complete your available tasks each cycle to unlock that cycle's earnings.</p>
    </div>
    <div class="tl-item lp-reveal d4">
      <div class="tl-num">5</div>
      <div class="tl-title">Withdraw Automatically</div>
      <p class="tl-desc">Request a withdrawal any time — funds are released by our automated treasury system.</p>
    </div>
  </div>
</section>

<!-- VIP SYSTEM SHOWCASE -->
<section class="lp-section vip-section" id="vip">
  <div class="lp-tag lp-reveal">VIP System</div>
  <h2 class="lp-title lp-reveal">14 VIP levels. One clear path forward.</h2>
  <p class="lp-sub lp-reveal">Every tier scales together — investment, daily task limit, and earning potential all increase as you move up.</p>
  <div class="vip-points lp-reveal">
    <span class="vip-point"><i class="fa-solid fa-arrow-up-right-dots"></i> Higher investment tiers</span>
    <span class="vip-point"><i class="fa-regular fa-clock"></i> 18-hour duration</span>
    <span class="vip-point"><i class="fa-solid fa-coins"></i> Higher earning potential</span>
    <span class="vip-point"><i class="fa-solid fa-chart-line"></i> Clear total returns</span>
  </div>
  <div class="vip-strip-wrap lp-reveal">
    <div class="vip-strip" id="vipStrip"></div>
    <p class="vip-disclaimer">Choose a plan and sign in to activate your 18-hour earning cycle.</p>
  </div>
</section>

<!-- EARNINGS PROCESS -->
<section class="lp-section compact-remove">
  <div class="lp-tag lp-reveal">Earnings Process</div>
  <h2 class="lp-title lp-reveal">How your balance grows.</h2>
  <p class="lp-sub lp-reveal">A simple, repeating cycle from deposit to withdrawal.</p>
  <div class="flow-wrap lp-reveal">
    <div class="flow-track">
      <div class="flow-step">
        <div class="flow-ic"><i class="fa-solid fa-circle-plus"></i></div>
        <div class="flow-title">Deposit</div>
        <div class="flow-desc">Fund your balance</div>
      </div>
      <div class="flow-arrow"><i class="fa-solid fa-chevron-right"></i></div>
      <div class="flow-step">
        <div class="flow-ic"><i class="fa-solid fa-layer-group"></i></div>
        <div class="flow-title">Activate VIP</div>
        <div class="flow-desc">Choose your tier</div>
      </div>
      <div class="flow-arrow"><i class="fa-solid fa-chevron-right"></i></div>
      <div class="flow-step">
        <div class="flow-ic"><i class="fa-solid fa-list-check"></i></div>
        <div class="flow-title">Complete Tasks</div>
        <div class="flow-desc">Unlock the cycle</div>
      </div>
      <div class="flow-arrow"><i class="fa-solid fa-chevron-right"></i></div>
      <div class="flow-step">
        <div class="flow-ic"><i class="fa-regular fa-clock"></i></div>
        <div class="flow-title">Earn Every 18 Hours</div>
        <div class="flow-desc">Cycle matures</div>
      </div>
      <div class="flow-arrow"><i class="fa-solid fa-chevron-right"></i></div>
      <div class="flow-step">
        <div class="flow-ic"><i class="fa-solid fa-money-bill-transfer"></i></div>
        <div class="flow-title">Withdraw Directly</div>
        <div class="flow-desc">Straight to your wallet</div>
      </div>
    </div>
  </div>
</section>

<!-- AUTOMATIC WITHDRAWALS -->
<section class="lp-section withdraw-section compact-remove">
  <div class="withdraw-grid">
    <div class="withdraw-copy">
      <div class="lp-tag lp-reveal">Automatic Withdrawals</div>
      <h2 class="lp-title lp-reveal">Withdrawals that move at blockchain speed.</h2>
      <div class="wd-list lp-reveal">
        <div class="wd-item">
          <span class="wd-ic"><i class="fa-solid fa-bolt"></i></span>
          <span>
            <div class="wd-txt-title">Fully Automatic</div>
            <div class="wd-txt-sub">No manual queue — approved requests are released by the system.</div>
          </span>
        </div>
        <div class="wd-item">
          <span class="wd-ic"><i class="fa-solid fa-link"></i></span>
          <span>
            <div class="wd-txt-title">Blockchain Verification</div>
            <div class="wd-txt-sub">Every transaction is verified on-chain before it's marked complete.</div>
          </span>
        </div>
        <div class="wd-item">
          <span class="wd-ic"><i class="fa-solid fa-gauge-high"></i></span>
          <span>
            <div class="wd-txt-title">Fast Processing</div>
            <div class="wd-txt-sub">Most requests are confirmed within minutes of approval.</div>
          </span>
        </div>
        <div class="wd-item">
          <span class="wd-ic"><i class="fa-solid fa-vault"></i></span>
          <span>
            <div class="wd-txt-title">Secure Treasury Wallet</div>
            <div class="wd-txt-sub">Funds are held and released from a monitored, secure treasury.</div>
          </span>
        </div>
        <div class="wd-item">
          <span class="wd-ic"><i class="fa-solid fa-circle-nodes"></i></span>
          <span>
            <div class="wd-txt-title">Multiple Supported Networks</div>
            <div class="wd-txt-sub">Withdraw on whichever network you deposited from.</div>
          </span>
        </div>
      </div>
    </div>
    <div class="phone-wrap lp-reveal">
      <div class="phone">
        <div class="phone-screen">
          <div class="phone-notch"></div>
          <div class="phone-notify">
            <div class="phone-notify-top">
              <span class="phone-notify-ic"><i class="fa-solid fa-check"></i></span>
              <span class="phone-notify-title">Withdrawal Successful</span>
            </div>
            <div class="phone-notify-amt">+$240.00 USDT</div>
            <div class="phone-notify-sub">Confirmed on BEP20 · just now</div>
          </div>
        </div>
      </div>
      <div class="phone-card2">
        <div class="phone-notify-top">
          <span class="phone-notify-ic"><i class="fa-solid fa-check"></i></span>
          <span class="phone-notify-title" style="font-size:10px;">Confirmed</span>
        </div>
        <div class="phone-notify-amt">+$95.00</div>
      </div>
    </div>
  </div>
</section>

<!-- SUPPORTED NETWORKS -->
<section class="lp-section" id="networks">
  <div class="lp-tag lp-reveal">Supported Networks</div>
  <h2 class="lp-title lp-reveal">Deposit and withdraw USDT on your network of choice.</h2>
  <p class="lp-sub lp-reveal">We only support networks we can verify and process automatically.</p>
  <div class="network-grid2">
    <div class="network-card2 lp-reveal">
      <div class="network-card2-ic"><i class="fa-solid fa-circle-nodes" style="color:var(--blue)"></i></div>
      <div class="network-card2-name">TRC20</div>
      <div class="network-card2-chain">Tron</div>
      <div class="network-badges">
        <span class="net-badge">USDT</span><span class="net-badge">Secure</span><span class="net-badge">Fast</span>
      </div>
    </div>
    <div class="network-card2 lp-reveal d1">
      <div class="network-card2-ic"><i class="fa-solid fa-circle-nodes" style="color:#F0B90B"></i></div>
      <div class="network-card2-name">BEP20</div>
      <div class="network-card2-chain">BNB Smart Chain</div>
      <div class="network-badges">
        <span class="net-badge">USDT</span><span class="net-badge">Fast</span><span class="net-badge">Automatic</span>
      </div>
    </div>
    <div class="network-card2 lp-reveal d2">
      <div class="network-card2-ic"><i class="fa-brands fa-ethereum" style="color:#627EEA"></i></div>
      <div class="network-card2-name">ERC20</div>
      <div class="network-card2-chain">Ethereum</div>
      <div class="network-badges">
        <span class="net-badge">USDT</span><span class="net-badge">Secure</span><span class="net-badge">Automatic</span>
      </div>
    </div>
    <div class="network-card2 lp-reveal d3">
      <div class="network-card2-ic"><i class="fa-solid fa-circle-nodes" style="color:#8B5CF6"></i></div>
      <div class="network-card2-name">Polygon</div>
      <div class="network-card2-chain">Polygon PoS · POL gas</div>
      <div class="network-badges">
        <span class="net-badge">USDT</span><span class="net-badge">Fast</span><span class="net-badge">Automatic</span>
      </div>
    </div>
  </div>
</section>

<!-- REFERRAL SYSTEM -->
<section class="lp-section compact-remove">
  <div class="lp-tag lp-reveal">Referral System</div>
  <h2 class="lp-title lp-reveal">Build your team. Grow your income.</h2>
  <p class="lp-sub lp-reveal">Invite others and earn commission across three levels of your network — fully tracked in your dashboard.</p>
  <div class="feature-grid">
    <div class="feature-card lp-reveal">
      <div class="feat-icon"><i class="fa-solid fa-sitemap"></i></div>
      <div class="feat-title">3-Level Referral Rewards</div>
      <p class="feat-desc">Earn commission from your direct referrals and two levels beneath them.</p>
    </div>
    <div class="feature-card lp-reveal d1">
      <div class="feat-icon"><i class="fa-solid fa-people-group"></i></div>
      <div class="feat-title">Team Building</div>
      <p class="feat-desc">Grow a network of active members and watch your team expand over time.</p>
    </div>
    <div class="feature-card lp-reveal d2">
      <div class="feat-icon"><i class="fa-solid fa-coins"></i></div>
      <div class="feat-title">Passive Income</div>
      <p class="feat-desc">Earn ongoing commission whenever your team stays active — no extra work required.</p>
    </div>
    <div class="feature-card lp-reveal d3">
      <div class="feat-icon"><i class="fa-solid fa-chart-line"></i></div>
      <div class="feat-title">Referral Tracking</div>
      <p class="feat-desc">See every referral, their activity, and your earnings in real time.</p>
    </div>
    <div class="feature-card lp-reveal d4">
      <div class="feat-icon"><i class="fa-solid fa-gauge-high"></i></div>
      <div class="feat-title">Commission Dashboard</div>
      <p class="feat-desc">A dedicated dashboard shows your team size, structure, and commission earned.</p>
    </div>
    <div class="feature-card lp-reveal d5">
      <div class="feat-icon"><i class="fa-solid fa-user-plus"></i></div>
      <div class="feat-title">Invite Friends</div>
      <p class="feat-desc">Share your personal referral link and start building your team in seconds.</p>
    </div>
  </div>
</section>

<!-- HOMEPAGE-ONLY PLATFORM ACTIVITY -->
<section class="lp-section feed-section compact-remove">
  <div class="lp-tag lp-reveal">Recent Platform Activity</div>
  <h2 class="lp-title lp-reveal">A platform that stays active.</h2>
  <p class="lp-sub lp-reveal">Privacy-safe sample activity illustrating withdrawals, VIP tasks, deposits, and referral rewards.</p>
  <div class="feed-card lp-reveal">
    <div class="feed-head"><span class="feed-live-dot"></span><span class="feed-head-title">Recent Platform Activity</span></div>
    <div class="feed-viewport">
      <div class="feed-track" id="feedTrack"></div>
    </div>
  </div>
</section>

<!-- COMMUNITY -->
<section class="lp-section compact-remove">
  <div class="lp-tag lp-reveal">Community</div>
  <h2 class="lp-title lp-reveal">You're never on your own.</h2>
  <p class="lp-sub lp-reveal">Connect with other members, get help fast, and stay up to date.</p>
  <div class="community-grid">
    <a href="https://t.me/VertexGroup_Support" target="_blank" rel="noopener" class="comm-card lp-reveal">
      <div class="comm-ic"><i class="fa-brands fa-telegram"></i></div>
      <div class="comm-title">Telegram Community</div>
      <div class="comm-desc">Join thousands of members for updates and discussion.</div>
    </a>
    <div class="comm-card lp-reveal d1">
      <div class="comm-ic"><i class="fa-solid fa-headset"></i></div>
      <div class="comm-title">Support</div>
      <div class="comm-desc">Reach our support team directly from your dashboard.</div>
    </div>
    <div class="comm-card lp-reveal d2">
      <div class="comm-ic"><i class="fa-solid fa-bullhorn"></i></div>
      <div class="comm-title">Announcements</div>
      <div class="comm-desc">Stay informed on new features, VIP updates, and platform news.</div>
    </div>
    <div class="comm-card lp-reveal d3">
      <div class="comm-ic"><i class="fa-solid fa-graduation-cap"></i></div>
      <div class="comm-title">Learning Center</div>
      <div class="comm-desc">Guides and resources to help you get the most from Vertex Group.</div>
    </div>
  </div>
</section>

<!-- SECURITY -->
<section class="lp-section security-section compact-remove">
  <div class="security-grid2">
    <div>
      <div class="lp-tag on-dark lp-reveal">Security</div>
      <h2 class="lp-title on-dark lp-reveal" style="text-align:left;">Your balance, protected at every step.</h2>
      <div class="sec-list lp-reveal">
        <div class="sec-item">
          <span class="sec-ic"><i class="fa-solid fa-lock"></i></span>
          <span><div class="sec-txt-title">256-bit Encryption</div><div class="sec-txt-sub">All sensitive data is encrypted in transit and at rest.</div></span>
        </div>
        <div class="sec-item">
          <span class="sec-ic"><i class="fa-solid fa-user-shield"></i></span>
          <span><div class="sec-txt-title">Secure Authentication</div><div class="sec-txt-sub">Account access is protected against unauthorized entry.</div></span>
        </div>
        <div class="sec-item">
          <span class="sec-ic"><i class="fa-solid fa-link"></i></span>
          <span><div class="sec-txt-title">Verified Blockchain Transactions</div><div class="sec-txt-sub">Deposits and withdrawals are confirmed on-chain.</div></span>
        </div>
        <div class="sec-item">
          <span class="sec-ic"><i class="fa-solid fa-vault"></i></span>
          <span><div class="sec-txt-title">Automatic Treasury Management</div><div class="sec-txt-sub">Funds are managed by a monitored automated system.</div></span>
        </div>
        <div class="sec-item">
          <span class="sec-ic"><i class="fa-solid fa-shield-halved"></i></span>
          <span><div class="sec-txt-title">Protected User Balances</div><div class="sec-txt-sub">Your balance is continuously monitored for irregular activity.</div></span>
        </div>
      </div>
    </div>
    <div class="sec-badge-wrap lp-reveal">
      <div class="sec-badge"><i class="fa-solid fa-shield-halved"></i></div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="lp-section" id="faq">
  <div class="lp-tag lp-reveal">FAQ</div>
  <h2 class="lp-title lp-reveal">Common questions.</h2>
  <p class="lp-sub lp-reveal">Everything you need to know before getting started.</p>
  <div class="faq-list lp-reveal">
    <div class="faq-item">
      <button class="faq-q" type="button">How do I deposit? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">Sign in to your account, go to Deposit, choose a supported network (TRC20, BEP20, ERC20, or Polygon), and send USDT to the address shown. Deposits are confirmed automatically on-chain.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">How do withdrawals work? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">Request a withdrawal from your dashboard. Once approved, funds are sent automatically from our secure treasury wallet directly to your provided address.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">How long do withdrawals take? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">Most withdrawals are processed automatically after approval and confirmed on-chain within minutes, depending on network conditions.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">How do VIP levels work? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">Each VIP level unlocks at a minimum deposit amount and increases your daily task limit and earning potential. You can move up automatically as your balance grows.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">How often do I earn? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">Active investment cycles mature every 18 hours. Complete your daily tasks to unlock the earnings for that cycle.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">How does referral commission work? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">You earn commission across three levels of your referral team whenever your invited members deposit or stay active — tracked automatically in your dashboard.</p></div>
    </div>
    <div class="faq-item">
      <button class="faq-q" type="button">What networks are supported? <i class="fa-solid fa-plus"></i></button>
      <div class="faq-a-wrap"><p class="faq-a">We currently support USDT on TRC20 (Tron), BEP20 (BNB Smart Chain), ERC20 (Ethereum), and Polygon.</p></div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="cta-card lp-reveal">
    <h2 class="cta-title">Ready to Start Your Journey?</h2>
    <p class="cta-sub">Create your Vertex Group account in minutes and manage your activity with confidence.</p>
    <div class="cta-actions">
      <?php if ($homepage_logged_in): ?>
      <a href="user/dashboard.php" class="btn-cta lp-ripple">
        Go to Dashboard <i class="fa-solid fa-arrow-right"></i>
      </a>
      <?php else: ?>
      <a href="<?php echo htmlspecialchars($register_url); ?>" class="btn-cta lp-ripple">
        Create Account <i class="fa-solid fa-arrow-right"></i>
      </a>
      <a href="user/login.php" class="btn-cta-outline">Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-grid">
    <div>
      <div class="footer-brand">Vertex <span>Group</span></div>
      <p class="footer-blurb">A clear, secure investment account experience — deposits, VIP tiers, tasks, and referrals in one platform.</p>
    </div>
    <div>
      <div class="footer-col-title">Quick Links</div>
      <div class="footer-links">
        <a href="#">About</a>
        <a href="#">Support</a>
        <a href="#">Contact</a>
        <a href="https://t.me/VertexGroup_Support" target="_blank" rel="noopener">Telegram Community</a>
      </div>
    </div>
    <div>
      <div class="footer-col-title">Legal</div>
      <div class="footer-links">
        <a href="#">Terms of Service</a>
        <a href="#">Privacy Policy</a>
        <a href="#">Disclaimer</a>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?php echo date('Y'); ?> Vertex Group. All rights reserved.</span>
    <span>Built for clarity and consistent growth.</span>
  </div>
</footer>

<script>
/* MOBILE NAVIGATION */
(function(){
  var button=document.getElementById('navMenuBtn');
  var menu=document.getElementById('mobileMenu');
  if(!button||!menu)return;
  function closeMenu(){
    menu.classList.remove('open');
    button.setAttribute('aria-expanded','false');
    button.querySelector('i').className='fa-solid fa-bars';
  }
  button.addEventListener('click',function(){
    var open=menu.classList.toggle('open');
    button.setAttribute('aria-expanded',open?'true':'false');
    button.querySelector('i').className=open?'fa-solid fa-xmark':'fa-solid fa-bars';
  });
  menu.querySelectorAll('a').forEach(function(link){link.addEventListener('click',closeMenu);});
  window.addEventListener('resize',function(){if(window.innerWidth>720)closeMenu();});
})();

/* ── SCROLL REVEAL ── */
(function(){
  var els = document.querySelectorAll('.lp-reveal');
  if (!('IntersectionObserver' in window)) { els.forEach(function(e){ e.classList.add('lp-in'); }); return; }
  var io = new IntersectionObserver(function(entries){
    entries.forEach(function(entry){
      if (entry.isIntersecting) { entry.target.classList.add('lp-in'); io.unobserve(entry.target); }
    });
  }, { threshold:.15, rootMargin:'0px 0px -40px 0px' });
  els.forEach(function(e){ io.observe(e); });
})();

/* ── COUNTER ANIMATION ── */
(function(){
  function compact(n){
    if (n >= 1000000) return (n/1000000).toFixed(1).replace(/\.0$/,'') + 'M';
    if (n >= 1000) return (n/1000).toFixed(0) + 'K';
    return String(n);
  }
  function run(el){
    var to = parseFloat(el.getAttribute('data-count-to')) || 0;
    var prefix = el.getAttribute('data-prefix') || '';
    var suffix = el.getAttribute('data-suffix') || '';
    var isCompact = el.getAttribute('data-compact') === '1';
    var dur = 1600, t0 = null;
    function tick(ts){
      if (!t0) t0 = ts;
      var p = Math.min((ts - t0) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      var val = to * eased;
      el.textContent = prefix + (isCompact ? compact(Math.floor(val)) : Math.floor(val).toLocaleString()) + suffix;
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
  var counters = document.querySelectorAll('[data-count-to]');
  if (!('IntersectionObserver' in window)) { counters.forEach(run); return; }
  var io2 = new IntersectionObserver(function(entries){
    entries.forEach(function(entry){
      if (entry.isIntersecting) { run(entry.target); io2.unobserve(entry.target); }
    });
  }, { threshold:.4 });
  counters.forEach(function(c){ io2.observe(c); });
})();

/* ── VIP SHOWCASE STRIP (sample values only — illustrative, not live rates) ── */
(function(){
  var tiers = [
    [1,'17','0.68','17.68'],[2,'45','2.25','47.25'],[3,'95','5.70','100.70'],
    [4,'185','12.95','197.95'],[5,'350','28.00','378.00'],[6,'650','58.50','708.50'],
    [7,'1,150','115.00','1,265.00'],[8,'2,100','231.00','2,331.00'],[9,'4,200','546.00','4,746.00'],
    [10,'8,000','1,200.00','9,200.00'],[11,'15,000','2,700.00','17,700.00'],
    [12,'30,000','6,000.00','36,000.00'],[13,'60,000','13,800.00','73,800.00'],
    [14,'150,000','39,000.00','189,000.00']
  ];
  var wrap = document.getElementById('vipStrip');
  if (!wrap) return;
  wrap.innerHTML = tiers.map(function(t){
    var featured = t[0] === 6;
    return '<div class="vip-card' + (featured ? ' featured' : '') + '">' +
      '<div class="vip-card-lvl">VIP</div>' +
      '<div class="vip-card-name">' + t[0] + '</div>' +
      '<div class="vip-card-row"><span>Investment</span><b>$' + t[1] + '</b></div>' +
      '<div class="vip-card-row"><span>Earnings</span><b>$' + t[2] + '</b></div>' +
      '<div class="vip-card-row"><span>Total Return</span><b>$' + t[3] + '</b></div>' +
      '<div class="vip-card-row"><span>Duration</span><b>18 Hours</b></div>' +
    '</div>';
  }).join('');
})();

/* ── LIVE WITHDRAWAL FEED (frontend sample only — not connected to any database) ── */
(function(){
  var users=['jo***@gmail.com','ab***@outlook.com','mi***@gmail.com','sa***@yahoo.com','ch***@icloud.com','da***@gmail.com','gr***@outlook.com','ol***@gmail.com','em***@yahoo.com','no***@gmail.com'];
  var actions=[['withdrew','money-bill-transfer'],['deposited','circle-plus'],['completed a VIP task','list-check'],['earned a referral bonus','users'],['completed an 18-hour cycle','clock']];
  function rand(a,b){ return Math.floor(Math.random()*(b-a+1))+a; }
  function initials(n){ return n.charAt(0); }
  function sample(count){
    var out = [];
    for (var i=0;i<count;i++){
      var action=actions[rand(0,actions.length-1)];
      out.push({user:users[rand(0,users.length-1)],action:action[0],icon:action[1],amount:action[0].indexOf('task')>-1?'VIP '+rand(1,14):'$'+rand(20,2400).toLocaleString()});
    }
    return out;
  }
  var track = document.getElementById('feedTrack');
  if (!track) return;
  var entries = sample(500);
  function rowHtml(e){
    return '<div class="feed-row">' +
      '<span class="feed-avatar"><i class="fa-solid fa-' + e.icon + '"></i></span>' +
      '<span class="feed-txt"><b>' + e.user + '</b> ' + e.action + '</span>' +
      '<span class="feed-amt">' + e.amount + '</span>' +
    '</div>';
  }
  var cursor=0,visible=12;
  function renderActivityChunk(){
    var chunk=[];for(var i=0;i<visible;i++)chunk.push(entries[(cursor+i)%entries.length]);
    var html=chunk.map(rowHtml).join('');track.innerHTML=html+html;
  }
  renderActivityChunk();
  track.addEventListener('animationiteration',function(){cursor=(cursor+visible)%entries.length;renderActivityChunk();});
})();

/* ── FAQ ACCORDION ── */
(function(){
  document.querySelectorAll('.faq-item').forEach(function(item){
    var btn = item.querySelector('.faq-q');
    var wrap = item.querySelector('.faq-a-wrap');
    btn.addEventListener('click', function(){
      var isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach(function(other){
        if (other !== item) { other.classList.remove('open'); other.querySelector('.faq-a-wrap').style.maxHeight = null; }
      });
      if (isOpen) { item.classList.remove('open'); wrap.style.maxHeight = null; }
      else { item.classList.add('open'); wrap.style.maxHeight = wrap.scrollHeight + 'px'; }
    });
  });
})();

/* ── BUTTON RIPPLE ── */
(function(){
  document.querySelectorAll('.lp-ripple, .btn-hero-primary, .btn-cta').forEach(function(btn){
    btn.addEventListener('click', function(e){
      var rect = btn.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height);
      var fx = document.createElement('span');
      fx.className = 'lp-ripple-fx';
      fx.style.width = fx.style.height = size + 'px';
      fx.style.left = (e.clientX - rect.left - size/2) + 'px';
      fx.style.top = (e.clientY - rect.top - size/2) + 'px';
      btn.appendChild(fx);
      setTimeout(function(){ fx.remove(); }, 620);
    });
  });
})();

/* ── SUBTLE HERO PARALLAX ── */
(function(){
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var blobs = document.querySelectorAll('.lp-blob');
  if (!blobs.length) return;
  var ticking = false;
  window.addEventListener('scroll', function(){
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function(){
      var y = window.scrollY * 0.12;
      blobs.forEach(function(b, i){ b.style.transform = 'translateY(' + (y * (i+1) * .4) + 'px)'; });
      ticking = false;
    });
  }, { passive:true });
})();
</script>

</body>
</html>
