<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
if (!$user || !is_array($user)) { session_destroy(); header('Location: login.php'); exit; }

$page_title = t('vip', 'Investment Plans');

global $pdo;
$stmt = $pdo->prepare("SELECT * FROM svip_tiers WHERE status = 'active' AND svip_level > 0 ORDER BY display_order ASC, svip_level ASC");
$stmt->execute();
$tiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$plansForJs = array_map(function ($t) {
    $principal = round((float)$t['unlock_amount'], 2);
    $rate      = (float)$t['investment_return_percentage'];
    $profit    = round($principal * $rate, 2);
    return [
        'level'       => (int)$t['svip_level'],
        'name'        => $t['display_name'] ?: ('VIP ' . $t['svip_level']),
        'principal'   => $principal,
        'rate'        => $rate,
        'profit'      => $profit,
        'total_claim' => round($principal + $profit, 2),
        'hours'       => (int)$t['duration_hours'],
    ];
}, $tiers);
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
<link rel="stylesheet" href="../public/assets/css/vertex-app-shell.css?v=1">
<style>
/* ══════════════════════════════════════════════════════════
   VERTEX GROUP — INVESTMENT PLANS (VIP) PAGE
   Global Layout Consistency pass: tokens, header, and shell width
   now come from the shared public/assets/css/vertex-app-shell.css
   (this page no longer duplicates them). Only page-specific
   components remain below.
   ══════════════════════════════════════════════════════════ */
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { -webkit-text-size-adjust:100%; scroll-behavior:smooth; }

body {
  font-family:'Urbane','Barlow',sans-serif;
  background: var(--bg);
  color: var(--ink);
  min-height: 100vh;
  padding-top: var(--top-h);
  padding-bottom: calc(var(--nav-h) + env(safe-area-inset-bottom,0px) + 24px);
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

@keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
@keyframes popIn  { from{transform:scale(.92);opacity:0} to{transform:scale(1);opacity:1} }
.anim { opacity:0; animation:fadeUp .45s var(--ease) forwards; }
@media(prefers-reduced-motion:reduce){ .anim{ animation:none!important; opacity:1; } }

/* ── PAGE INTRO ── */
.vx-intro { padding:22px 20px 0; }
.vx-intro h1 { font-size:26px; font-weight:900; color:var(--ink); letter-spacing:-.03em; margin-bottom:4px; }
.vx-intro .vx-sub-label { font-size:12px; font-weight:700; color:var(--blue); text-transform:uppercase; letter-spacing:.08em; }

.vx-section { padding:18px 20px 0; }
.vx-section-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
.vx-section-head h2 { font-size:12px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; }

/* ── 18-HOUR CYCLE CARD ── */
.cycle-card {
  background:var(--surface); border:1px solid var(--border); border-radius:20px;
  padding:18px; box-shadow:var(--sh-sm);
  display:flex; align-items:center; gap:16px;
}
.cycle-ic {
  width:48px; height:48px; border-radius:14px; flex-shrink:0;
  background:rgba(37,99,235,.09); color:var(--blue);
  display:flex; align-items:center; justify-content:center; font-size:20px;
}
.cycle-body { min-width:0; }
.cycle-title { font-size:15.5px; font-weight:800; color:var(--ink); margin-bottom:3px; }
.cycle-title strong { color:var(--blue); }
.cycle-sub { font-size:12.5px; color:var(--ink-2); line-height:1.5; }

/* ── CURRENT STATUS CARD ── */
.status-card {
  background:var(--ink); color:#fff; border-radius:22px;
  padding:22px; box-shadow:var(--sh-lg);
}
.status-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; gap:10px; }
.status-badge-row { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.status-vip-pill { display:inline-flex; align-items:center; gap:6px; background:rgba(37,99,235,.20); color:#93c5fd; padding:5px 12px; border-radius:100px; font-size:11px; font-weight:800; }
.status-name { font-size:18px; font-weight:800; }
.status-countdown { font-size:12px; font-weight:700; color:rgba(255,255,255,.55); background:rgba(255,255,255,.08); padding:6px 12px; border-radius:9px; white-space:nowrap; flex-shrink:0; }
.status-countdown.ready { color:#8FE3B0; background:rgba(143,227,176,.14); }

.status-rows { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.10); border-radius:14px; overflow:hidden; margin-bottom:16px; }
.status-row { display:flex; justify-content:space-between; padding:12px 16px; border-bottom:1px solid rgba(255,255,255,.08); font-size:13px; }
.status-row:last-child { border-bottom:none; }
.status-row-lbl { color:rgba(255,255,255,.55); }
.status-row-val { font-weight:800; }
.status-row-val.accent { color:#8FE3B0; }

.status-link { display:block; text-align:center; background:var(--blue); color:#fff; border-radius:12px; padding:13px; font-weight:800; font-size:14px; text-decoration:none; box-shadow:0 8px 24px rgba(37,99,235,.35); }

.empty-status {
  background:var(--surface); border:1px solid var(--border); border-radius:22px;
  padding:36px 24px; text-align:center; box-shadow:var(--sh-sm);
}
.empty-ic { width:56px; height:56px; margin:0 auto 16px; border-radius:16px; background:rgba(37,99,235,.09); color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:22px; }
.empty-title { font-size:16px; font-weight:800; color:var(--ink); margin-bottom:6px; }
.empty-sub { font-size:13px; color:var(--ink-2); line-height:1.6; max-width:260px; margin:0 auto; }

/* ── PLAN NAVIGATION (chip strip) ── */
.plan-chips { display:flex; gap:10px; overflow-x:auto; padding:2px 2px 6px; scroll-snap-type:x proximity; -webkit-overflow-scrolling:touch; }
.plan-chips::-webkit-scrollbar { display:none; }
.plan-chip {
  scroll-snap-align:start; flex-shrink:0;
  background:var(--surface); border:1.5px solid var(--border); border-radius:14px;
  padding:11px 18px; font-size:13px; font-weight:800; color:var(--ink-2); cursor:pointer;
  transition:all .18s var(--ease); white-space:nowrap;
}
.plan-chip:active { transform:scale(.95); }
.plan-chip.active { background:var(--ink); border-color:var(--ink); color:#fff; box-shadow:var(--sh-sm); }

/* ── PLAN DETAIL CARD ── */
.plan-detail {
  background:var(--surface); border:1px solid var(--border); border-radius:22px;
  padding:22px; margin-top:16px; box-shadow:var(--sh);
  position:relative; overflow:hidden;
}
.plan-detail::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; background:linear-gradient(90deg,var(--blue),var(--blue-dk)); }
.pd-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:18px; gap:12px; }
.pd-name { font-size:21px; font-weight:900; color:var(--ink); letter-spacing:-.02em; }
.pd-badge { font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; padding:5px 11px; border-radius:100px; white-space:nowrap; }
.pd-badge.available { background:rgba(30,122,70,.09); color:var(--green); }
.pd-badge.current { background:rgba(37,99,235,.12); color:var(--blue); }
.pd-badge.locked { background:rgba(154,154,154,.14); color:var(--muted); }
.pd-badge.coming-next { background:rgba(29,78,216,.25); color:#1e40af; }

.pd-roi-row { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px; }
.pd-roi-cell { background:var(--bg); border:1px solid var(--border); border-radius:14px; padding:13px; text-align:center; }
.pd-roi-val { font-size:22px; font-weight:900; color:var(--ink); letter-spacing:-.02em; }
.pd-roi-lbl { font-size:10px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-top:3px; }
.pd-roi-cell.primary .pd-roi-val { color:var(--blue); }

.pd-rows { background:var(--bg); border:1px solid var(--border); border-radius:14px; overflow:hidden; margin-bottom:16px; }
.pd-row { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; border-bottom:1px solid var(--border); }
.pd-row:last-child { border-bottom:none; }
.pd-row-lbl { font-size:13px; color:var(--ink-2); font-weight:500; }
.pd-row-val { font-size:15px; font-weight:800; color:var(--ink); }
.pd-row-val.green { color:var(--green); }
.pd-row-val.orange { color:var(--blue); }

.pd-state { font-size:12.5px; font-weight:700; padding:11px 14px; border-radius:12px; text-align:center; margin-bottom:14px; line-height:1.5; }
.pd-state.locked { background:var(--amber-bg); color:var(--amber); }
.pd-state.coming-next { background:rgba(29,78,216,.22); color:#7A5C33; }

.vx-btn { width:100%; border:none; border-radius:12px; padding:15px; font-size:14.5px; font-weight:800; cursor:pointer; transition:all .18s var(--ease); display:flex; align-items:center; justify-content:center; gap:8px; text-decoration:none; }
.vx-btn-primary { background:var(--blue); color:#fff; box-shadow:0 8px 24px rgba(37,99,235,.32); }
.vx-btn-primary:hover { transform:translateY(-2px); box-shadow:0 12px 30px rgba(37,99,235,.4); }
.vx-btn-primary:disabled { background:var(--border); color:var(--muted); box-shadow:none; cursor:not-allowed; transform:none; }
.vx-btn-outline { background:var(--surface); border:1.5px solid var(--border); color:var(--ink); }
.vx-btn-outline:hover { border-color:var(--ink); }

/* ── IMPORTANT INFO ── */
.info-card {
  background:var(--surface); border:1px solid var(--border); border-radius:16px;
  padding:16px 18px; font-size:12.5px; color:var(--ink-2); line-height:1.65;
}
.info-card ul { padding-left:18px; margin-top:8px; }
.info-card li { margin-bottom:5px; }

/* ── CONFIRM SHEET ── */
.confirm-overlay { position:fixed; inset:0; z-index:700; background:rgba(26,26,26,.5); display:none; align-items:center; justify-content:center; padding:20px; }
.confirm-overlay.open { display:flex; animation:fadeIn .2s ease; }
.confirm-sheet {
  background:var(--surface); width:100%; max-width:380px; border-radius:20px;
  padding:22px;
  animation:popIn .3s var(--spring);
}
.cs-handle { width:36px; height:4px; background:var(--border); border-radius:2px; margin:0 auto 18px; }
.cs-title { font-size:19px; font-weight:800; color:var(--ink); text-align:center; margin-bottom:18px; }
.cs-rows { background:var(--bg); border:1px solid var(--border); border-radius:14px; overflow:hidden; margin-bottom:18px; }
.cs-row { display:flex; justify-content:space-between; padding:12px 16px; border-bottom:1px solid var(--border); font-size:13.5px; }
.cs-row:last-child { border-bottom:none; }
.cs-row-lbl { color:var(--ink-2); }
.cs-row-val { font-weight:800; color:var(--ink); }
.cs-row-val.orange { color:var(--blue); }
.cs-foot { display:flex; gap:10px; }
.cs-cancel { flex:1; padding:14px; background:var(--bg); border:1px solid var(--border); border-radius:12px; font-size:13.5px; font-weight:700; color:var(--ink-2); cursor:pointer; }
.cs-confirm { flex:2; padding:14px; background:var(--blue); border:none; border-radius:12px; font-size:13.5px; font-weight:800; color:#fff; cursor:pointer; }
.balance-notice { position:fixed; top:50%; left:50%; z-index:800; transform:translate(-50%,-50%) scale(.96); width:max-content; max-width:calc(100vw - 40px); padding:10px 14px; border:1px solid rgba(255,255,255,.18); border-radius:10px; background:rgba(15,23,42,.86); backdrop-filter:blur(8px); color:#fff; box-shadow:0 8px 24px rgba(0,0,0,.18); font-size:12px; font-weight:700; text-align:center; opacity:0; pointer-events:none; transition:opacity .16s,transform .16s; }
.balance-notice.show { opacity:1; transform:translate(-50%,-50%) scale(1); }
.cs-confirm:disabled { opacity:.6; cursor:not-allowed; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+18px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:var(--ink); color:#fff; padding:12px 22px; border-radius:12px;
  font-size:13px; font-weight:700; display:flex; align-items:center; gap:8px;
  box-shadow:var(--sh-lg); z-index:800; opacity:0; pointer-events:none;
  transition:all .3s var(--spring); white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok  { background:var(--green); }
.toast.err { background:var(--red); }

@media (max-width:359px) {
  .pd-roi-val { font-size:19px; }
  .plan-chip { padding:10px 14px; font-size:12.5px; }
}

/* Premium VIP journey redesign — presentation only */
.vip-hero{margin:20px 20px 0;padding:30px;border-radius:28px;background:linear-gradient(135deg,#101a34 0%,#172554 58%,#1d4ed8 150%);color:#fff;position:relative;overflow:hidden;box-shadow:0 22px 55px rgba(15,23,42,.24)}
.vx-shell{max-width:640px!important}.vip-hero{display:none}.vx-intro{display:block;padding-top:24px}
.vip-hero:before,.vip-hero:after{content:'';position:absolute;border-radius:50%;pointer-events:none}.vip-hero:before{width:260px;height:260px;right:-90px;top:-120px;background:rgba(96,165,250,.19)}.vip-hero:after{width:170px;height:170px;right:12%;bottom:-125px;background:rgba(255,255,255,.07)}
.vip-hero-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(240px,.65fr);gap:30px;align-items:center;position:relative;z-index:1}.vip-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 11px;border-radius:100px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.14);font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#bfdbfe}.vip-eyebrow i{color:#fbbf24}.vip-hero h1{font-size:clamp(29px,4vw,44px);line-height:1.05;letter-spacing:-.045em;margin:16px 0 11px;max-width:560px}.vip-hero-copy{font-size:14px;line-height:1.65;color:rgba(255,255,255,.68);max-width:540px}.vip-hero-points{display:flex;gap:18px;flex-wrap:wrap;margin-top:20px}.vip-hero-point{display:flex;align-items:center;gap:7px;font-size:11px;font-weight:700;color:rgba(255,255,255,.82)}.vip-hero-point i{color:#86efac}
.vip-balance-card{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);border-radius:21px;padding:21px;backdrop-filter:blur(10px)}.vip-balance-label{font-size:10px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#bfdbfe}.vip-balance-value{font-size:31px;font-weight:900;letter-spacing:-.035em;margin:7px 0 16px}.vip-mini-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}.vip-mini-stat{padding:11px;border-radius:12px;background:rgba(4,10,28,.22)}.vip-mini-val{font-size:13px;font-weight:850}.vip-mini-lbl{font-size:9px;color:rgba(255,255,255,.55);margin-top:3px;text-transform:uppercase;letter-spacing:.05em}
.vip-content-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(290px,.75fr);gap:18px;padding:20px}.vip-main,.vip-side{min-width:0}.vip-main .vx-section,.vip-side .vx-section{padding:0;margin-bottom:18px}.vip-side{position:relative}.vip-side-inner{position:sticky;top:calc(var(--top-h) + 18px)}
.vip-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.vip-step{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:14px;min-width:0}.vip-step-num{width:28px;height:28px;border-radius:9px;background:#eff6ff;color:var(--blue);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;margin-bottom:10px}.vip-step-title{font-size:12px;font-weight:800;color:var(--ink);margin-bottom:3px}.vip-step-copy{font-size:10.5px;line-height:1.4;color:var(--muted)}
.plan-chips{padding:3px 2px 10px}.plan-chip{min-width:76px;text-align:center}.plan-chip.active{background:linear-gradient(135deg,#172554,#2563eb);border-color:#2563eb}.plan-detail{margin-top:10px;border-radius:24px;padding:24px}.pd-top{padding-bottom:15px;border-bottom:1px solid var(--border)}.cycle-card{background:linear-gradient(145deg,#fff,#f8fbff)}.info-card{border-radius:18px}.status-card{background:linear-gradient(145deg,#111b34,#1e3a8a)}
.plan-chips{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;overflow:visible;padding:0;scroll-snap-type:none}.plan-chip{min-width:0;text-align:left;padding:20px;background:var(--surface);border:1px solid var(--border);border-radius:20px;color:var(--ink);white-space:normal;box-shadow:0 5px 18px rgba(15,23,42,.04);transition:transform .18s var(--ease),border-color .18s var(--ease),box-shadow .18s var(--ease)}.plan-chip:hover{transform:translateY(-3px);border-color:#bfdbfe;box-shadow:0 12px 28px rgba(37,99,235,.09)}.plan-chip.active{background:#fff;color:var(--ink);border-color:var(--blue);box-shadow:0 0 0 1px var(--blue),0 12px 28px rgba(37,99,235,.1)}
.pc-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:13px}.pc-name{font-size:19px;font-weight:900;line-height:1;color:var(--blue);letter-spacing:-.02em}.pc-status{display:inline-flex;align-items:center;gap:4px;font-size:9px;font-weight:800;text-transform:uppercase;padding:5px 8px;border-radius:999px;background:var(--bg);color:var(--muted);border:1px solid var(--border)}.pc-status.available{background:var(--green-bg);border-color:#bbf7d0;color:var(--green)}.pc-status.current{background:var(--blue);border-color:var(--blue);color:#fff}.pc-group{font-size:10px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#64748b;margin-bottom:15px}.pc-metrics{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:13px}.pc-metric{background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:9px}.pc-metric-label{display:block;font-size:8.5px;font-weight:750;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:3px}.pc-metric-value{font-size:12px;font-weight:850;color:var(--ink)}.pc-profit{display:block;font-size:18px;font-weight:900;color:var(--green);margin-bottom:4px}.pc-total{display:block;font-size:10px;color:var(--muted);margin-bottom:14px}.pc-action{width:100%;border:0;border-radius:10px;padding:11px 8px;background:var(--blue);color:#fff;font:800 11px 'Urbane','Barlow',sans-serif;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px}.pc-action.secondary{background:var(--bg);color:var(--ink-2);border:1px solid var(--border)}.pc-action:disabled{cursor:default;opacity:.75}
.vip-catchy{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:18px 20px 0;padding:14px 17px;border:1px solid #dbeafe;border-radius:15px;background:linear-gradient(90deg,#eff6ff,#fff);box-shadow:0 4px 14px rgba(37,99,235,.05)}.vip-catchy-main{display:flex;align-items:center;gap:11px;min-width:0}.vip-catchy-icon{width:36px;height:36px;border-radius:11px;background:var(--blue);color:#fff;display:flex;align-items:center;justify-content:center;flex:none}.vip-catchy-title{font-size:13px;font-weight:850;color:var(--ink)}.vip-catchy-copy{font-size:10.5px;color:var(--muted);margin-top:2px}.vip-catchy-balance{text-align:right;flex:none}.vip-catchy-balance small{display:block;font-size:8px;text-transform:uppercase;font-weight:800;color:var(--muted);letter-spacing:.05em}.vip-catchy-balance strong{font-size:15px;color:var(--blue)}
.plan-detail{display:none}
.vip-steps-section{display:none}
@media(max-width:900px){.vip-hero-grid,.vip-content-grid{grid-template-columns:1fr}.vip-side-inner{position:static}.vip-balance-card{max-width:420px}.vip-content-grid{padding-top:16px}}
@media(max-width:640px){.vip-hero{margin:12px 12px 0;padding:23px 19px;border-radius:22px}.vip-hero h1{font-size:30px}.vip-hero-grid{gap:22px}.vip-content-grid{padding:14px 12px}.vip-steps{grid-template-columns:1fr 1fr}.vip-balance-card{padding:17px}.vip-hero-points{gap:10px 14px}.vx-section-head{margin-bottom:10px}.plan-chips{grid-template-columns:1fr}.plan-chip{padding:18px}.vip-catchy{margin:12px 12px 0;padding:12px}.vip-catchy-copy{display:none}}
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<?php $topbarTag = 'Investment Plans'; $topbarActiveId = 'tbActiveBadge'; require __DIR__ . '/../app/views/user/topbar.php'; ?>

<main>
  <div class="vx-shell">

    <section class="vip-hero anim">
      <div class="vip-hero-grid">
        <div>
          <div class="vip-eyebrow"><i class="fa-solid fa-crown"></i> Vertex VIP Membership</div>
          <h1>Build your next earning cycle.</h1>
          <p class="vip-hero-copy">Explore fourteen progressive VIP plans, compare returns clearly, and activate the level that fits your available deposited balance.</p>
          <div class="vip-hero-points"><span class="vip-hero-point"><i class="fa-solid fa-circle-check"></i> 18-hour cycles</span><span class="vip-hero-point"><i class="fa-solid fa-circle-check"></i> Principal plus profit</span><span class="vip-hero-point"><i class="fa-solid fa-circle-check"></i> One active plan</span></div>
        </div>
        <div class="vip-balance-card">
          <div class="vip-balance-label">Deposited balance</div>
          <div class="vip-balance-value">$<?php echo number_format((float)$user['total_deposited'],2);?></div>
          <div class="vip-mini-grid"><div class="vip-mini-stat"><div class="vip-mini-val"><?php echo count($tiers);?></div><div class="vip-mini-lbl">VIP plans</div></div><div class="vip-mini-stat"><div class="vip-mini-val">18 hrs</div><div class="vip-mini-lbl">Per cycle</div></div></div>
        </div>
      </div>
    </section>

    <section class="vx-intro anim">
      <h1>Investment Plans</h1>
      <div class="vx-sub-label">VIP 1 – VIP 14 · 18-Hour Cycles</div>
    </section>

    <div class="vip-catchy anim"><div class="vip-catchy-main"><span class="vip-catchy-icon"><i class="fa-solid fa-crown"></i></span><div><div class="vip-catchy-title">Choose the VIP plan that fits your balance</div><div class="vip-catchy-copy">Compare every plan clearly. One active investment at a time.</div></div></div><div class="vip-catchy-balance"><small>Deposited balance</small><strong>$<?php echo number_format((float)$user['total_deposited'],2);?></strong></div></div>

    <!-- 18-HOUR CYCLE -->
    <section class="vx-section anim">
      <div class="cycle-card">
        <div class="cycle-ic"><i class="fa-regular fa-clock"></i></div>
        <div class="cycle-body">
          <div class="cycle-title"><strong>18 Hours</strong> per Cycle</div>
          <div class="cycle-sub">Each investment matures after 18 hours. Claim your original investment and profit together when the cycle completes.</div>
        </div>
      </div>
    </section>

    <!-- CURRENT STATUS — only shown when the user actually has an active/claimable investment -->
    <section class="vx-section anim" id="statusSection" hidden>
      <div id="currentInvestment"></div>
    </section>

    <!-- PLAN NAVIGATION -->
    <section class="vx-section anim">
      <div class="vx-section-head"><h2><i class="fa-solid fa-layer-group" style="color:var(--blue);margin-right:6px"></i>All VIP Investment Tiers</h2></div>
      <div class="plan-chips" id="planChips" role="tablist" aria-label="VIP plan level"></div>
      <div id="planDetail" aria-live="polite"></div>
    </section>

    <!-- IMPORTANT INFO -->
    <section class="vx-section anim vip-steps-section">
      <div class="vx-section-head"><h2>How each cycle works</h2></div>
      <div class="vip-steps">
        <div class="vip-step"><div class="vip-step-num">01</div><div class="vip-step-title">Choose</div><div class="vip-step-copy">Compare VIP levels and select a plan.</div></div>
        <div class="vip-step"><div class="vip-step-num">02</div><div class="vip-step-title">Activate</div><div class="vip-step-copy">Confirm using your deposited balance.</div></div>
        <div class="vip-step"><div class="vip-step-num">03</div><div class="vip-step-title">Mature</div><div class="vip-step-copy">Your investment runs for 18 hours.</div></div>
        <div class="vip-step"><div class="vip-step-num">04</div><div class="vip-step-title">Claim</div><div class="vip-step-copy">Receive principal and profit together.</div></div>
      </div>
    </section>

    <section class="vx-section anim" style="padding-bottom:8px;">
      <div class="vx-section-head"><h2>Important Investment Information</h2></div>
      <div class="info-card">
        Every investment runs on an 18-hour cycle. When you activate a plan, your investment amount is deducted from your deposited balance immediately.
        <ul>
          <li>Only one investment can be active at a time.</li>
          <li>After 18 hours, claim your principal and profit together from the Investments page.</li>
          <li>Once resolved, you may select the same plan again or a different eligible plan.</li>
        </ul>
      </div>
    </section>

  </div>
</main>

<?php $currentNav = 'vip'; $bottomNavSpacer = true; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<div class="balance-notice" id="balanceNotice" role="status" aria-live="polite"></div>

<!-- CONFIRM SHEET -->
<div class="confirm-overlay" id="confirmOverlay" onclick="if(event.target===this)closeConfirmSheet()">
  <div class="confirm-sheet">
    <div class="cs-handle"></div>
    <div class="cs-title">Confirm <span id="cs-plan-name">VIP 1</span> Investment</div>
    <div class="cs-rows">
      <div class="cs-row"><span class="cs-row-lbl">Investment amount</span><span class="cs-row-val" id="cs-principal">—</span></div>
      <div class="cs-row"><span class="cs-row-lbl">Return</span><span class="cs-row-val" id="cs-rate">—</span></div>
      <div class="cs-row"><span class="cs-row-lbl">Profit after 18 hours</span><span class="cs-row-val" id="cs-profit">—</span></div>
      <div class="cs-row"><span class="cs-row-lbl">Total claim</span><span class="cs-row-val orange" id="cs-total">—</span></div>
      <div class="cs-row"><span class="cs-row-lbl">Duration</span><span class="cs-row-val">18 hours</span></div>
    </div>
    <div class="cs-foot">
      <button class="cs-cancel" onclick="closeConfirmSheet()">Cancel</button>
      <button class="cs-confirm" id="csConfirmBtn" onclick="doActivate()">Confirm</button>
    </div>
  </div>
</div>

<script src="../public/assets/js/toast.js"></script>
<script>
const PLANS = <?php echo json_encode($plansForJs); ?>;
const USER_DEPOSITED = <?php echo json_encode(round((float)$user['total_deposited'], 2)); ?>;

function money(v){ return '$' + parseFloat(v||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function pct(v){ var p=parseFloat(v||0)*100; return (Math.round(p*100)/100).toString().replace(/\.00$/,'') + '%'; }
/* Display-only projection for the "Daily ROI" figure the redesign
   requires. Never used for activation/claim math — those endpoints
   are untouched and remain the sole source of truth. Derived
   transparently from the real 18-hour rate: (rate / 18) * 24. */
function dailyPct(rate18h){ return pct((parseFloat(rate18h||0) / 18) * 24); }
function escHtml(s){ var d=document.createElement('div'); d.textContent = (s===null||s===undefined)?'':String(s); return d.innerHTML; }
function showInsufficient(required){
  const need=Math.max(0,parseFloat(required)-USER_DEPOSITED), el=document.getElementById('balanceNotice');
  el.textContent='Balance not enough. Need '+need.toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2})+' more USDT.';
  el.classList.add('show'); clearTimeout(window._balanceNoticeTimer);
  window._balanceNoticeTimer=setTimeout(function(){el.classList.remove('show');},2400);
}

let selectedLevel = PLANS.length ? PLANS[0].level : null;
let hasActiveInvestment = false;
let activeInvestmentLevel = null;

/* ── Plan chip strip ── */
function renderChips(){
  const wrap = document.getElementById('planChips');
  if (!PLANS.length){ wrap.innerHTML = ''; return; }
  wrap.innerHTML = PLANS.map(function(p){
    const current=hasActiveInvestment&&activeInvestmentLevel===p.level;
    const available=!hasActiveInvestment&&USER_DEPOSITED>=p.principal;
    const label=current?'Active':available?'Available':'Locked';
    const state=current?' current':available?' available':'';
    const group=p.level<=4?'Starter Tier':p.level<=9?'Growth Tier':'Premium Tier';
    let action='';
    if(current) action='<button class="pc-action secondary" disabled><i class="fa-solid fa-circle-check"></i> Investment active</button>';
    else if(hasActiveInvestment) action='<button class="pc-action secondary" disabled><i class="fa-solid fa-lock"></i> Another plan is active</button>';
    else if(available) action='<button class="pc-action" onclick="event.stopPropagation();openConfirmSheet('+p.level+')"><i class="fa-solid fa-bolt"></i> Activate plan</button>';
    else action='<button class="pc-action" onclick="event.stopPropagation();showInsufficient('+p.principal+')"><i class="fa-solid fa-arrow-up"></i> '+money(Math.max(0,p.principal-USER_DEPOSITED))+' needed</button>';
    return '<div class="plan-chip' + (p.level===selectedLevel?' active':'') + '" role="tab" tabindex="0" aria-selected="'+(p.level===selectedLevel)+'" onclick="selectPlan('+p.level+')">'
      +'<div class="pc-top"><span class="pc-name">VIP '+p.level+'</span><span class="pc-status'+state+'"><i class="fa-solid fa-'+(current?'circle-dot':available?'check':'lock')+'"></i>'+label+'</span></div>'
      +'<div class="pc-group">'+group+'</div>'
      +'<div class="pc-metrics"><div class="pc-metric"><span class="pc-metric-label">Invest amount</span><span class="pc-metric-value">'+money(p.principal)+'</span></div><div class="pc-metric"><span class="pc-metric-label">Return</span><span class="pc-metric-value">'+pct(p.rate)+'</span></div><div class="pc-metric"><span class="pc-metric-label">Duration</span><span class="pc-metric-value">'+p.hours+' hours</span></div><div class="pc-metric"><span class="pc-metric-label">Total claim</span><span class="pc-metric-value">'+money(p.total_claim)+'</span></div></div>'
      +'<span class="pc-profit">+'+money(p.profit)+' profit</span><span class="pc-total">Principal and profit paid together after maturity</span>'+action+'</div>';
  }).join('');
}

function selectPlan(level){
  selectedLevel = level;
  renderChips();
  renderPlanDetail();
}

function renderPlanDetail(){
  const wrap = document.getElementById('planDetail');
  const plan = PLANS.find(function(p){ return p.level === selectedLevel; });
  if (!plan){ wrap.innerHTML = ''; return; }

  const isCurrent = hasActiveInvestment && activeInvestmentLevel === plan.level;
  const isLockedByOther = hasActiveInvestment && !isCurrent;
  const insufficient = !hasActiveInvestment && USER_DEPOSITED < plan.principal;

  let badgeHtml, stateHtml = '', actionHtml;

  if (isCurrent){
    badgeHtml = '<span class="pd-badge current">Current Plan</span>';
    actionHtml = '<button class="vx-btn vx-btn-outline" disabled><i class="fa-solid fa-check"></i> Investment Active</button>';
  } else if (isLockedByOther){
    badgeHtml = '<span class="pd-badge locked">Locked</span>';
    stateHtml = '<div class="pd-state locked"><i class="fa-solid fa-lock"></i> Complete or claim your active investment before starting another.</div>';
    actionHtml = '<button class="vx-btn vx-btn-primary" disabled>Locked</button>';
  } else if (insufficient){
    const need = Math.max(0, plan.principal - USER_DEPOSITED);
    badgeHtml = '<span class="pd-badge coming-next">Coming Next</span>';
    stateHtml = '<div class="pd-state coming-next"><i class="fa-solid fa-arrow-trend-up"></i> Upgrade requirement: ' + money(need) + ' more deposited balance needed.</div>';
    actionHtml = '<button class="vx-btn vx-btn-outline" onclick="showInsufficient('+plan.principal+')"><i class="fa-solid fa-lock"></i> Balance not enough</button>';
  } else {
    badgeHtml = '<span class="pd-badge available">Available</span>';
    actionHtml = '<button class="vx-btn vx-btn-primary" onclick="openConfirmSheet('+plan.level+')"><i class="fa-solid fa-bolt"></i> Activate ' + escHtml(plan.name) + '</button>';
  }

  wrap.innerHTML = '<div class="plan-detail">'
    + '<div class="pd-top"><span class="pd-name">' + escHtml(plan.name) + '</span>' + badgeHtml + '</div>'
    + '<div class="pd-roi-row">'
    +   '<div class="pd-roi-cell"><div class="pd-roi-val">' + dailyPct(plan.rate) + '</div><div class="pd-roi-lbl">Daily ROI (est.)</div></div>'
    +   '<div class="pd-roi-cell primary"><div class="pd-roi-val">' + pct(plan.rate) + '</div><div class="pd-roi-lbl">18 Hour ROI</div></div>'
    + '</div>'
    + '<div class="pd-rows">'
    +   '<div class="pd-row"><span class="pd-row-lbl">Minimum investment</span><span class="pd-row-val">' + money(plan.principal) + '</span></div>'
    +   '<div class="pd-row"><span class="pd-row-lbl">Profit after 18 hours</span><span class="pd-row-val green">' + money(plan.profit) + '</span></div>'
    +   '<div class="pd-row"><span class="pd-row-lbl">Total claim amount</span><span class="pd-row-val orange">' + money(plan.total_claim) + '</span></div>'
    +   '<div class="pd-row"><span class="pd-row-lbl">Investment duration</span><span class="pd-row-val">18 hours</span></div>'
    + '</div>'
    + stateHtml
    + actionHtml
    + '</div>';
}

/* ── Current Status (reuses api/get_investments.php — no backend change) ── */
let countdownTimer = null;

function renderCurrentInvestment(active, claimable, serverNow){
  const wrap = document.getElementById('currentInvestment');
  const badge = document.getElementById('tbActiveBadge');
  const section = document.getElementById('statusSection');
  const inv = (claimable && claimable[0]) || (active && active[0]) || null;
  hasActiveInvestment = !!inv;
  activeInvestmentLevel = inv ? inv.svip_level : null;
  badge.hidden = !inv;

  if (!inv){
    section.hidden = true;
    wrap.innerHTML = '';
    renderChips();renderPlanDetail();
    return;
  }

  section.hidden = false;
  const isReady = !!(claimable && claimable[0]);
  wrap.innerHTML = '<div class="status-card">'
    + '<div class="status-top"><div>'
    +   '<div class="status-badge-row"><span class="status-vip-pill"><i class="fa-solid fa-layer-group"></i> VIP ' + inv.svip_level + '</span></div>'
    +   '<div class="status-name">' + (isReady ? 'Cycle Complete' : 'Investment Active') + '</div>'
    + '</div>'
    + '<span class="status-countdown' + (isReady?' ready':'') + '" id="iscCountdown">' + (isReady?'Ready to claim':'Loading…') + '</span></div>'
    + '<div class="status-rows">'
    +   '<div class="status-row"><span class="status-row-lbl">Current Investment</span><span class="status-row-val">' + money(inv.principal_amount) + '</span></div>'
    +   '<div class="status-row"><span class="status-row-lbl">Current Cycle</span><span class="status-row-val">18 Hours</span></div>'
    +   '<div class="status-row"><span class="status-row-lbl">Current Profit</span><span class="status-row-val accent">' + money(inv.profit_amount) + '</span></div>'
    +   '<div class="status-row"><span class="status-row-lbl">Total Expected Claim</span><span class="status-row-val accent">' + money(inv.total_claim_amount) + '</span></div>'
    + '</div>'
    + '<a href="tasks.php" class="status-link">' + (isReady ? 'View & Claim Investment' : 'View Pending Investment') + '</a>'
    + '</div>';

  if (!isReady){
    const deltaToMaturity = new Date(inv.matures_at.replace(' ','T')) - new Date(serverNow.replace(' ','T'));
    const fetchedAt = Date.now();
    if (countdownTimer) clearInterval(countdownTimer);
    const tick = function(){
      const remaining = deltaToMaturity - (Date.now() - fetchedAt);
      const el = document.getElementById('iscCountdown');
      if (!el) { clearInterval(countdownTimer); return; }
      if (remaining <= 0){ el.textContent = 'Ready to claim'; el.classList.add('ready'); clearInterval(countdownTimer); loadCurrentInvestment(); return; }
      const totalMin = Math.floor(remaining/60000), h = Math.floor(totalMin/60), m = totalMin%60;
      el.textContent = 'Next claim: ' + h+'h '+m+'m';
    };
    tick();
    countdownTimer = setInterval(tick, 30000);
  }

  renderChips();renderPlanDetail();
}

async function loadCurrentInvestment(){
  try{
    const r = await fetch('../api/get_investments.php', {credentials:'same-origin', cache:'no-store'});
    const d = await r.json();
    if (!d.success) throw new Error(d.message || 'Failed');
    renderCurrentInvestment(d.data.active, d.data.claimable, d.data.server_now);
  }catch(e){
    document.getElementById('statusSection').hidden = true;
    document.getElementById('currentInvestment').innerHTML = '';
  }
}

/* ── Confirm sheet + activation (unchanged endpoint/contract) ── */
function openConfirmSheet(level){
  const plan = PLANS.find(function(p){ return p.level === level; });
  if (!plan) return;
  document.getElementById('cs-plan-name').textContent = plan.name;
  document.getElementById('cs-principal').textContent = money(plan.principal);
  document.getElementById('cs-rate').textContent = pct(plan.rate);
  document.getElementById('cs-profit').textContent = money(plan.profit);
  document.getElementById('cs-total').textContent = money(plan.total_claim);
  document.getElementById('confirmOverlay').dataset.level = level;
  document.getElementById('confirmOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeConfirmSheet(){
  document.getElementById('confirmOverlay').classList.remove('open');
  document.body.style.overflow = '';
}

let activating = false;
async function doActivate(){
  if (activating) return;
  const level = parseInt(document.getElementById('confirmOverlay').dataset.level, 10);
  if (!level) return;
  activating = true;
  const btn = document.getElementById('csConfirmBtn');
  btn.disabled = true; btn.textContent = 'Activating…';
  try{
    const r = await fetch('../api/activate_investment.php', {
      method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({svip_level: level})
    });
    const d = await r.json();
    closeConfirmSheet();
    if (d.success){
      showToast('VIP ' + level + ' investment activated!', 'ok');
      loadCurrentInvestment();
    } else {
      showToast(d.message || 'Failed to activate investment.', 'err');
      if (r.status === 409) loadCurrentInvestment();
    }
  }catch(e){
    closeConfirmSheet();
    showToast('Network error. Please try again.', 'err');
  }
  btn.disabled = false; btn.textContent = 'Confirm';
  activating = false;
}

document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeConfirmSheet(); });

renderChips();
document.addEventListener('DOMContentLoaded', loadCurrentInvestment);
</script>

<?php include 'support-widget.php'; ?>
</body>
</html>
