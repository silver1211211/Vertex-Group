<?php
// user/recharge.php - Deposit/Recharge page
require_once __DIR__ . '/../config.php';
require_login();

 $user = get_logged_in_user();
 $page_title = t('recharge', 'Recharge');
 $api_token = $user['auth_token'];
 $minimum_deposit = max(0, (float)get_setting('min_deposit_amount', 10));
 $deposit_networks = oxapay_static_networks();
 $deposit_assets = oxapay_static_assets();
 $asset_priority = ['USDT|BSC','USDT|Ethereum','USDT|Tron','USDT|Polygon','USDT|The Open Network','BTC|Bitcoin','ETH|Ethereum','BNB|BSC','TRX|Tron'];
 usort($deposit_assets, static function(array $a,array $b) use ($asset_priority): int {
   $ak=$a['currency'].'|'.$a['network']; $bk=$b['currency'].'|'.$b['network'];
   $ai=array_search($ak,$asset_priority,true); $bi=array_search($bk,$asset_priority,true);
   $ai=$ai===false?999:$ai; $bi=$bi===false?999:$bi;
   return $ai===$bi?strcmp($a['name'],$b['name']):($ai<=>$bi);
 });
?>

<!DOCTYPE html>
<html lang="<?php echo get_language(); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title><?php echo $page_title; ?> — Vertex Group</title>
<link rel="icon" type="image/jpeg" href="images/A.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../public/assets/css/user-navigation.css">
<link rel="stylesheet" href="../public/assets/css/vertex-app-shell.css?v=3">
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<style>
/* ══════════════════════════════════════════
   ALICORE — FLAT DESIGN SYSTEM
   Palette: Black #1A1A1A · Orange #E8541B · Cream #F0EBE0 · White #FFFFFF
   Rule: ZERO gradients. Flat, solid, rich.
══════════════════════════════════════════ */
:root {
  --black:  #1A1A1A;
  --orange: #E8541B;
  --cream:  #F0EBE0;
  --white:  #FFFFFF;
  --rp:     #E8541B;
  --dp:     #1A1A1A;
  --ap:     #D4B896;
  --green:      #16A34A;
  --green-light:#22C55E;
  --green-bg:   rgba(22,163,74,0.08);
  --amber:      #F59E0B;
  --amber-bg:   rgba(245,158,11,0.08);
  /* grey scale remapped to warm/flat tones */
  --gray-50:  #F7F3EE;
  --gray-100: #F0EBE0;
  --gray-200: #DDD5C8;
  --gray-300: #C8BFB2;
  --gray-400: #8C8278;
  --gray-500: #5C5C5C;
  --gray-600: #3D3D3D;
  --gray-700: #2A2A2A;
  --gray-900: #1A1A1A;
  --nav-h:  68px;
  --top-h:  60px;
  --r:  14px;
  --r2: 18px;
  --r3: 24px;
  --ease:   cubic-bezier(.25,.46,.45,.94);
  --spring: cubic-bezier(.34,1.56,.64,1);
  --sh-sm:  0 1px 4px rgba(0,0,0,0.07);
  --sh:     0 4px 16px rgba(0,0,0,0.09);
}

*,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
html { -webkit-text-size-adjust:100%; scroll-behavior:smooth; }
body {
  font-family:'Barlow',sans-serif;
  background:var(--cream); color:var(--gray-900);
  min-height:100vh;
  padding-top:var(--top-h,72px);
  padding-bottom:calc(var(--nav-h)+28px);
  overflow-x:hidden; -webkit-font-smoothing:antialiased;
}

/* ── ANIMATIONS ── */
@keyframes fadeUp    { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeIn    { from{opacity:0} to{opacity:1} }
@keyframes spin      { to{transform:rotate(360deg)} }
@keyframes pulse-dot { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.35;transform:scale(.65)} }
@keyframes expandDown{ from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }

.anim { opacity:0; animation:fadeUp .5s var(--ease) forwards; animation-delay:var(--d,0s); }

/* ── TOPBAR — flat black ── */
.topbar {
  background:var(--black);
  height:var(--top-h); position:sticky; top:0; z-index:200;
  display:flex; align-items:center; gap:14px;
  padding:0 20px;
  border-bottom:1px solid rgba(255,255,255,.06);
}
.back-btn {
  width:38px; height:38px;
  background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.10);
  border-radius:10px; display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:rgba(255,255,255,.65); font-size:14px;
  text-decoration:none; flex-shrink:0; transition:background .18s;
}
.back-btn:hover  { background:rgba(255,255,255,.14); color:#fff; }
.back-btn:active { transform:scale(.92); }
.header-info  { flex:1; }
.header-title { font-size:17px; font-weight:800; color:#fff; letter-spacing:-.02em; }
.header-sub   { font-size:10px; color:rgba(255,255,255,.35); font-weight:500; margin-top:1px; }
.header-badge {
  display:inline-flex; align-items:center; gap:6px;
  padding:6px 14px;
  background:rgba(232,84,27,.18); border:1px solid rgba(232,84,27,.3);
  border-radius:6px; font-size:10px; font-weight:800;
  letter-spacing:.06em; text-transform:uppercase; color:var(--rp); flex-shrink:0;
}
.pulse-dot { width:6px; height:6px; background:var(--rp); border-radius:50%; animation:pulse-dot 1.6s ease-in-out infinite; }

/* ── BALANCE HERO — flat black ── */
.balance-hero {
  background:var(--black);
  padding:28px 20px 36px; position:relative; overflow:hidden;
}
.balance-hero::before, .balance-hero::after { display:none; }
.bh-inner  { position:relative; z-index:1; }
.bh-label  { font-size:9px; font-weight:800; color:rgba(255,255,255,.35); text-transform:uppercase; letter-spacing:.1em; margin-bottom:8px; }
.bh-amount {
  font-size:44px; font-weight:800; color:#fff; line-height:1; margin-bottom:14px; letter-spacing:-1.5px;
}
.bh-amount span { font-size:16px; color:rgba(255,255,255,.35); margin-left:8px; font-weight:500; }
.bh-secure {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.10);
  border-radius:6px; padding:5px 14px;
  font-size:10px; font-weight:700; color:rgba(255,255,255,.6);
}

/* ── PAGE WRAP ── */
.page-wrap { max-width:560px; margin:0 auto; padding:0 16px; }
.balance-hero{display:none}.page-wrap{max-width:640px;padding:0 16px}.section-card{max-width:100%;margin:24px auto 0}.header{background:#f5f7fb!important}.network-btn.active{background:#eff6ff;border-color:#2563eb;color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.08)}.sc-icon{background:#eff6ff;border-color:#dbeafe;color:#2563eb}.check-ring,.copy-btn{background:#2563eb}.generate-btn{width:100%;margin-top:14px;padding:14px;border:0;border-radius:12px;background:#2563eb;color:#fff;font-weight:800;cursor:pointer}.generate-btn:disabled{background:var(--gray-200);color:var(--gray-400);cursor:not-allowed}

/* ── SECTION CARD ── */
.section-card {
  background:var(--white); border:1.5px solid var(--gray-200);
  border-radius:var(--r2); padding:20px;
  margin-top:16px;
  transition:box-shadow .2s;
}
.section-card:hover { box-shadow:var(--sh); }
.section-card{border-color:#dbe5f3!important;border-top:3px solid #2563eb!important;box-shadow:0 12px 32px rgba(37,99,235,.07)!important}
.sc-header { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
.sc-icon {
  width:36px; height:36px;
  background:rgba(232,84,27,.08); border:1px solid rgba(232,84,27,.15);
  border-radius:10px; display:flex; align-items:center; justify-content:center;
  color:var(--rp); font-size:14px; flex-shrink:0;
}
.sc-title { font-size:11px; font-weight:800; color:var(--gray-400); text-transform:uppercase; letter-spacing:.08em; }

/* ── NETWORK GRID ── */
.network-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:9px; }
.legacy-network-grid{display:none!important}
.network-btn {
  position:relative; height:54px; min-height:54px; padding:6px 8px; background:var(--white);overflow:hidden;
  border:1.5px solid var(--gray-200); border-radius:var(--r);
  color:var(--gray-400); cursor:pointer; font-size:12px; font-weight:700;
  transition:all .2s var(--ease); text-align:left;
  display:grid; grid-template-columns:28px minmax(0,1fr); align-items:center; gap:8px;
}
.network-btn:hover  { border-color:rgba(232,84,27,.3); color:var(--gray-700); transform:translateY(-1px); }
.network-btn:active { transform:scale(.97); }
.network-btn.active {
  background:rgba(232,84,27,.05);
  border-color:var(--rp);
  color:var(--rp);
  box-shadow:0 0 0 3px rgba(232,84,27,.08);
}
.net-icon { width:42px;height:42px;border-radius:50%;font-size:19px;transition:transform .2s var(--spring);display:flex!important;align-items:center;justify-content:center;background:#10a37f;color:#fff!important;grid-row:1/3; }
.network-btn.active .net-icon { transform:scale(1.1); }
.net-name { font-weight:800; font-size:12px;color:#1e293b;align-self:end;line-height:1.1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
.net-tag {
  font-size:8px; font-weight:800; letter-spacing:.03em; text-transform:uppercase;
  color:#94a3b8;background:transparent;padding:0;border:0;transition:all .2s;align-self:start;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.network-btn.active .net-tag { color:var(--rp); background:rgba(232,84,27,.06); border-color:rgba(232,84,27,.2); }

/* check ring — flat orange */
.check-ring {
  position:absolute; top:10px; right:10px;
  width:18px; height:18px; border-radius:50%;
  background:var(--rp);
  display:flex; align-items:center; justify-content:center;
  font-size:8px; color:#fff;
  transform:scale(0); transition:transform .25s var(--spring);
}
.network-btn.active .check-ring { transform:scale(1); }
.net-icon-img{width:28px;height:28px;border-radius:50%;padding:5px;background:#fff;box-shadow:0 2px 6px rgba(15,23,42,.10);grid-row:1/3;object-fit:contain}.network-btn.active .net-icon-img{transform:scale(1.06)}
.net-icon-stack{position:relative;width:28px;height:28px;grid-row:1/3}.net-icon-stack .net-icon-img{position:absolute;inset:0;z-index:2;grid-row:auto}.net-icon-fallback{position:absolute;inset:0;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#eff6ff;color:#2563eb;font-size:8px;font-weight:900;z-index:1}
.deposit-page-intro{width:calc(100% - 32px);max-width:608px;margin:20px auto 0;padding:20px 22px;border-radius:20px;background:linear-gradient(145deg,#0f2a63,#173b7a);color:#fff;box-shadow:0 16px 34px rgba(15,42,99,.16)}
.deposit-page-intro h1{font-size:22px;font-weight:850;margin:0 0 5px}.deposit-page-intro p{font-size:12.5px;line-height:1.5;color:rgba(255,255,255,.68);margin:0}.deposit-page-intro i{color:#93c5fd;margin-right:7px}
@media(max-width:640px){.deposit-page-intro{margin:12px 14px 0;border-radius:17px;padding:17px 18px}.deposit-page-intro h1{font-size:19px}}
.net-bitcoin{background:#f7931a}.net-ethereum{background:#627eea}.net-base{background:#0052ff}.net-tron{background:#ef0027}.net-bsc{background:#f3ba2f;color:#111!important}.net-polygon{background:#8247e5}.net-ton{background:#0098ea}.net-doge{background:#c2a633}.net-litecoin{background:#345d9d}.net-solana{background:#111}.net-monero{background:#ff6600}.net-bch{background:#0ac18e}
@media(max-width:640px){.network-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:370px){.network-grid{grid-template-columns:repeat(2,1fr)}.network-btn{padding:10px 8px}}

/* ── INLINE ADDRESS PANEL ── */
.addr-panel {
  max-height:0; overflow:hidden; opacity:0;
  transition:max-height .55s var(--ease), opacity .35s ease;
}
.addr-panel{position:fixed;inset:0;z-index:600;max-height:none!important;background:rgba(15,23,42,.58);padding:20px;overflow-y:auto;display:none;opacity:1}.addr-panel.open{display:flex;align-items:center;justify-content:center}.addr-modal{width:100%;max-width:520px;max-height:calc(100vh - 40px);overflow-y:auto;background:#fff;border-radius:22px;padding:22px;margin:auto;box-shadow:0 24px 60px rgba(15,23,42,.22);position:relative;animation:modalIn .2s ease-out}.addr-modal-close{position:absolute;right:16px;top:16px;width:34px;height:34px;border:1px solid var(--gray-200);border-radius:10px;background:#fff;color:var(--gray-500);cursor:pointer;z-index:2}.ap-sep{display:none}@keyframes modalIn{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:none}}@media(max-width:560px){.page-wrap{padding:0 14px}.addr-panel{padding:14px}.addr-modal{border-radius:18px;max-height:calc(100vh - 28px);padding:18px}}
.addr-panel.open { max-height:1000px; opacity:1; }

/* Final compact deposit dialog */
.section-card{transform:none!important}
.addr-panel{position:fixed!important;inset:0!important;width:100vw!important;height:100vh!important;z-index:5000!important;padding:16px!important;overflow-x:hidden!important;overflow-y:auto!important;background:rgba(15,23,42,.62)!important}
.addr-panel.open{display:flex!important;align-items:flex-start!important;justify-content:center!important}
.addr-modal{width:100%!important;max-width:360px!important;max-height:none!important;overflow:hidden!important;border-radius:16px!important;padding:15px!important;margin:auto!important}
.ap-net-bar,.qr-scan-label,.addr-label,.polling-bar{display:none!important}
.qr-block{background:#fff!important;padding:4px!important;margin:0 0 14px!important;border-radius:0!important}
.qr-frame{padding:6px!important;border:1px solid var(--gray-200)!important;border-radius:10px!important;width:max-content!important;margin:auto!important}
.qr-frame #qrcode canvas,.qr-frame #qrcode img{width:128px!important;height:128px!important}
.address-copy-row{display:flex;align-items:stretch;gap:7px;margin-bottom:12px}
.address-copy-row .addr-box{flex:1;min-width:0;min-height:40px;margin:0!important;padding:8px 10px!important;border:1px solid var(--gray-200)!important;border-radius:9px!important;background:#f8fafc!important;display:flex!important;align-items:center!important}
.address-copy-row .addr-text{font-size:11px!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
.address-copy-row .copy-btn{width:48px!important;min-width:48px!important;min-height:40px!important;margin:0!important;padding:0 7px!important;border-radius:9px!important;box-shadow:none!important;background:#2563eb!important;font-size:10px!important}
.address-copy-row .copy-btn span{display:none!important}
.address-copy-row .copy-btn.copied{width:58px!important;min-width:58px!important;background:#2563eb!important}
.address-copy-row .copy-btn.copied i{display:none!important}
.address-copy-row .copy-btn.copied span{display:inline!important}
.ap-instructions{margin:0!important;padding:10px 12px!important;border:1px solid var(--gray-200)!important;border-radius:10px!important;background:#f8fafc!important}
.inst-title{font-size:12px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;margin-bottom:5px!important}
.inst-item{display:block!important;padding:2px 0!important;border:0!important;font-size:10.5px!important;line-height:1.35!important;color:var(--gray-500)!important}
.inst-item strong{font-weight:800!important;color:var(--gray-700)!important}
.trust-strip,.security-banner{display:none!important}
@media(max-width:560px){.addr-panel{padding:12px!important}.addr-modal{max-width:340px!important;max-height:calc(100vh - 24px)!important;padding:16px 14px!important}.qr-frame #qrcode canvas,.qr-frame #qrcode img{width:124px!important;height:124px!important}}
@media(max-width:560px){.addr-modal{max-height:none!important}}
.deposit-guide{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:16px auto 0;max-width:640px}
.deposit-info-card{background:#fff;border:1px solid var(--gray-200);border-radius:18px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,.05)}
.deposit-info-head{display:flex;align-items:center;gap:10px;padding:15px 17px;border-bottom:1px solid var(--gray-200)}
.deposit-info-icon{width:34px;height:34px;border-radius:10px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:13px}
.deposit-info-title{font-size:14px;font-weight:850;color:#172033}
.deposit-info-body{padding:14px 17px}
.deposit-step{display:flex;gap:10px;align-items:flex-start;padding:8px 0;font-size:12px;line-height:1.45;color:#64748b}
.deposit-step-num{width:22px;height:22px;flex:0 0 22px;border-radius:7px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:850}
.deposit-rule{display:flex;gap:9px;align-items:flex-start;padding:8px 0;border-bottom:1px solid #eef2f7;font-size:12px;line-height:1.45;color:#64748b}
.deposit-rule:last-child{border-bottom:0}.deposit-rule i{color:#2563eb;margin-top:3px;font-size:10px}.deposit-rule strong{color:#334155;font-weight:800}
@media(max-width:640px){.deposit-guide{grid-template-columns:1fr;margin-top:12px}.deposit-info-card{border-radius:16px}}

.ap-sep { height:1px; background:var(--gray-200); margin:18px 0 16px; }

.ap-net-bar {
  display:inline-flex; align-items:center; gap:7px;
  background:rgba(232,84,27,.07); border:1px solid rgba(232,84,27,.18);
  border-radius:6px; padding:5px 14px;
  font-size:10px; font-weight:800; color:var(--rp);
  letter-spacing:.04em; text-transform:uppercase; margin-bottom:16px;
}

.ap-loading   { padding:32px 0; text-align:center; }
.spin-ring    { width:44px; height:44px; position:relative; margin:0 auto 14px; }
.spin-ring::before,.spin-ring::after {
  content:''; position:absolute; inset:0; border-radius:50%; border:2.5px solid transparent;
}
.spin-ring::before { border-top-color:var(--rp); animation:spin .8s linear infinite; }
.spin-ring::after  { border-bottom-color:var(--gray-200); animation:spin 1.3s linear infinite reverse; }
.loading-text { font-size:13px; color:var(--gray-400); font-weight:600; }

.ap-content { display:none; }
.ap-content.active { display:block; animation:expandDown .4s var(--ease); }

/* ── QR BLOCK — flat black ── */
.qr-block {
  background:var(--black);
  border-radius:18px; padding:24px 20px;
  text-align:center; position:relative; overflow:hidden;
  margin-bottom:16px;
}
.qr-block::before, .qr-block::after { display:none; }
.qr-scan-label {
  font-size:9px; font-weight:800; color:rgba(255,255,255,.4);
  text-transform:uppercase; letter-spacing:.12em; margin-bottom:18px;
  display:flex; align-items:center; justify-content:center; gap:6px;
}
.qr-frame {
  display:inline-block; padding:14px; background:#fff;
  border-radius:14px; box-shadow:0 4px 20px rgba(0,0,0,.20);
}
#qrcode { display:inline-block; }
#qrcode img,#qrcode canvas { border-radius:4px; display:block; }

/* Address display */
.addr-label {
  font-size:10px; font-weight:800; color:var(--gray-400);
  text-transform:uppercase; letter-spacing:.1em;
  margin-bottom:10px; display:flex; align-items:center; gap:6px;
}
.addr-label i { color:var(--rp); }
.addr-box {
  background:var(--gray-50); border:1.5px solid var(--gray-200);
  border-radius:12px; padding:14px 16px; margin-bottom:14px;
  transition:border-color .2s;
}
.addr-box:hover { border-color:rgba(232,84,27,.3); }
.addr-text {
  font-family:'Barlow',monospace;
  font-size:12px; font-weight:600; color:var(--gray-700);
  word-break:break-all; line-height:1.8;
}

/* Copy button — flat orange */
.copy-btn {
  width:100%; padding:16px;
  background:var(--rp);
  color:#fff; border:none; border-radius:12px;
  font-size:14px; font-weight:800;
  cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px;
  transition:opacity .15s;
}
.copy-btn::after { display:none; } /* no shimmer */
.copy-btn:hover  { opacity:.9; }
.copy-btn:active { transform:scale(.97); }
.copy-btn.copied { background:var(--green); }

/* Blockchain monitoring bar */
.polling-bar {
  margin:14px 0 0;
  background:var(--green-bg); border:1px solid rgba(22,163,74,.2);
  border-radius:10px; padding:12px 16px;
  display:none; align-items:center; gap:10px;
}
.polling-bar.active { display:flex; }
.polling-dot {
  width:8px; height:8px; background:var(--green-light); border-radius:50%;
  animation:pulse-dot 1.4s ease-in-out infinite; flex-shrink:0;
}
.polling-text { font-size:12px; color:var(--green); font-weight:700; }

/* Instructions */
.ap-instructions {
  margin:18px 0 4px; background:var(--gray-50);
  border:1.5px solid var(--gray-200); border-radius:var(--r2); padding:18px;
}
.inst-title {
  font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase;
  color:var(--gray-500); margin-bottom:14px;
  display:flex; align-items:center; gap:7px;
}
.inst-item { display:flex; gap:10px; margin-bottom:12px; font-size:12px; color:var(--gray-600); line-height:1.65; align-items:flex-start; }
.inst-item:last-child { margin-bottom:0; }
.inst-ic {
  width:28px; height:28px; background:var(--white);
  border:1.5px solid var(--gray-200); border-radius:8px;
  display:flex; align-items:center; justify-content:center;
  font-size:11px; flex-shrink:0; margin-top:1px;
}
.inst-ic.red    { color:var(--rp);    border-color:rgba(232,84,27,.2);  background:rgba(232,84,27,.04); }
.inst-ic.green  { color:var(--green); border-color:rgba(22,163,74,.2);  background:var(--green-bg); }
.inst-ic.orange { color:var(--rp);    border-color:rgba(232,84,27,.15); background:rgba(232,84,27,.04); }

/* ── TRUST STRIP ── */
.trust-strip { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-top:16px; }
.ts-cell {
  background:var(--white); border:1.5px solid var(--gray-200);
  border-radius:12px; padding:14px 10px; text-align:center;
}
.ts-icon  { font-size:18px; margin-bottom:6px; color:var(--rp); }
.ts-label { font-size:10px; font-weight:800; color:var(--gray-600); line-height:1.3; }

/* ── SECURITY BANNER — flat black ── */
.security-banner {
  background:var(--black); border-radius:var(--r2);
  padding:16px 18px; margin-top:16px;
  display:flex; align-items:center; gap:14px;
  position:relative; overflow:hidden;
}
.security-banner::before { display:none; }
/* orange left accent */
.security-banner::after {
  content:''; position:absolute; left:0; top:0; bottom:0;
  width:3px; background:var(--rp);
}
.sb-icon {
  width:44px; height:44px; flex-shrink:0;
  background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.10);
  border-radius:12px; display:flex; align-items:center; justify-content:center;
  font-size:18px; color:var(--ap); position:relative; z-index:1;
}
.sb-text  { position:relative; z-index:1; }
.sb-title { font-size:13px; font-weight:800; color:#fff; margin-bottom:2px; }
.sb-sub   { font-size:11px; color:rgba(255,255,255,.35); }

/* ── BOTTOM NAV ── */
.bnav {
  position:fixed; bottom:0; left:0; right:0; z-index:300;
  height:var(--nav-h);
  background:var(--white);
  border-top:1.5px solid var(--gray-200);
  display:flex; align-items:stretch;
}
.nav-item {
  flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center;
  gap:4px; text-decoration:none; color:var(--gray-400);
  font-size:9px; font-weight:800; text-transform:uppercase; letter-spacing:.05em;
  transition:color .2s; position:relative; cursor:pointer;
}
.nav-item.active { color:var(--rp); }
.nav-item.active::before {
  content:''; position:absolute; top:0; left:20%; right:20%;
  height:2.5px; background:var(--rp);
  border-radius:0 0 3px 3px;
}
.ni { font-size:21px; transition:transform .2s var(--spring); }
.nav-item.active .ni { transform:scale(1.12); }
.nav-item:active   .ni { transform:scale(.92); }

/* ── CENTER TOAST ── */
.rc-toast {
  position:fixed; top:50%; left:50%;
  transform:translate(-50%,-50%) scale(.88);
  z-index:9999; background:var(--white);
  border:1.5px solid var(--gray-200);
  padding:28px 24px; border-radius:20px; text-align:center;
  display:flex; flex-direction:column; align-items:center; gap:12px;
  max-width:300px; width:88%; opacity:0; pointer-events:none;
  transition:all .35s var(--spring);
  box-shadow:0 20px 60px rgba(0,0,0,.12);
}
.rc-toast.show { opacity:1; transform:translate(-50%,-50%) scale(1); pointer-events:auto; }
.toast-icon-wrap {
  width:56px; height:56px; border-radius:16px;
  display:flex; align-items:center; justify-content:center; font-size:24px;
}
.rc-toast.success .toast-icon-wrap { background:var(--green-bg);          color:var(--green); }
.rc-toast.error   .toast-icon-wrap { background:rgba(232,84,27,.08);       color:var(--rp);    }
.rc-toast.info    .toast-icon-wrap { background:var(--amber-bg);           color:var(--amber); }
.rc-toast-title { font-size:17px; font-weight:800; color:var(--gray-900); letter-spacing:-.02em; }
.rc-toast-msg   { font-size:13px; color:var(--gray-500); font-weight:500; line-height:1.6; }

@media(prefers-reduced-motion:reduce){
  .anim { animation:none; opacity:1; }
  .addr-panel { transition:none; }
}
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<?php require __DIR__ . '/../app/views/user/topbar.php'; ?>

<div class="deposit-page-intro anim" style="--d:0.02s">
  <h1><i class="fa-solid fa-circle-plus"></i>Deposit funds</h1>
  <p>Choose an asset and network below to generate your permanent deposit address.</p>
</div>

<!-- BALANCE HERO -->
<div class="balance-hero anim" style="--d:0.02s">
  <div class="bh-inner">
    <div class="bh-label">Current Balance</div>
    <div class="bh-amount">
      <?php echo number_format((float)($user['balance'] ?? 0), 2); ?><span>USDT</span>
    </div>
    <div class="bh-secure"><i class="fa-solid fa-shield-halved"></i>Funds Protected</div>
  </div>
</div>

<div class="page-wrap">

  <!-- NETWORK SELECTOR + INLINE ADDRESS PANEL -->
  <div class="section-card anim" style="--d:0.08s">
    <div class="sc-header">
      <div class="sc-icon"><i class="fa-solid fa-network-wired"></i></div>
      <div class="sc-title">Choose Network</div>
    </div>

    <div class="network-grid legacy-network-grid">
      <button class="network-btn" onclick="selectNetwork('Tron','TRC20',this)">
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <img class="net-icon-img" src="https://cdn.simpleicons.org/tron/EF0027" alt="Tron"><div class="net-name">Tron</div><div class="net-tag">TRC20 · TRX / USDT</div>
      </button>
      <button class="network-btn" onclick="selectNetwork('BSC','BEP20',this)">
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <img class="net-icon-img" src="https://cdn.simpleicons.org/bnbchain/F0B90B" alt="BNB Chain"><div class="net-name">BNB Chain</div><div class="net-tag">BEP20 · BNB / USDT</div>
      </button>
      <button class="network-btn" onclick="selectNetwork('Ethereum','ERC20',this)">
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <img class="net-icon-img" src="https://cdn.simpleicons.org/ethereum/627EEA" alt="Ethereum"><div class="net-name">Ethereum</div><div class="net-tag">ERC20 · ETH / USDT / USDC</div>
      </button>
      <button class="network-btn" onclick="selectNetwork('Polygon','Polygon',this)">
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <img class="net-icon-img" src="https://cdn.simpleicons.org/polygon/8247E5" alt="Polygon"><div class="net-name">Polygon</div><div class="net-tag">Polygon PoS · POL / USDT</div>
      </button>
      <button class="network-btn" onclick="selectNetwork('The Open Network','TON',this)">
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <img class="net-icon-img" src="https://cdn.simpleicons.org/ton/0098EA" alt="TON"><div class="net-name">TON</div><div class="net-tag">Open Network · TON / USDT</div>
      </button>
      <button class="network-btn" onclick="selectNetwork('Bitcoin','Bitcoin',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/bitcoin/F7931A" alt="Bitcoin"><div class="net-name">Bitcoin</div><div class="net-tag">Bitcoin · BTC</div></button>
      <button class="network-btn" onclick="selectNetwork('Base','Base',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/base/0052FF" alt="Base"><div class="net-name">Base</div><div class="net-tag">Base · ETH</div></button>
      <button class="network-btn" onclick="selectNetwork('Dogecoin','Dogecoin',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/dogecoin/C2A633" alt="Dogecoin"><div class="net-name">Dogecoin</div><div class="net-tag">Dogecoin · DOGE</div></button>
      <button class="network-btn" onclick="selectNetwork('Litecoin','Litecoin',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/litecoin/A6A9AA" alt="Litecoin"><div class="net-name">Litecoin</div><div class="net-tag">Litecoin · LTC</div></button>
      <button class="network-btn" onclick="selectNetwork('Solana','Solana',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/solana/9945FF" alt="Solana"><div class="net-name">Solana</div><div class="net-tag">Solana · SOL</div></button>
      <button class="network-btn" onclick="selectNetwork('DigiByte','DigiByte',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/digibyte/0066CC" alt="DigiByte"><div class="net-name">DigiByte</div><div class="net-tag">DigiByte · DGB</div></button>
      <button class="network-btn" onclick="selectNetwork('Monero','Monero',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/monero/FF6600" alt="Monero"><div class="net-name">Monero</div><div class="net-tag">Monero · XMR</div></button>
      <button class="network-btn" onclick="selectNetwork('BitcoinCash','Bitcoin Cash',this)"><div class="check-ring"><i class="fa-solid fa-check"></i></div><img class="net-icon-img" src="https://cdn.simpleicons.org/bitcoincash/0AC18E" alt="Bitcoin Cash"><div class="net-name">Bitcoin Cash</div><div class="net-tag">BitcoinCash · BCH</div></button>
    </div>

    <div class="network-grid asset-network-grid">
      <?php foreach ($deposit_assets as $asset): ?>
      <button class="network-btn" onclick='selectAsset(<?php echo json_encode($asset['currency']); ?>,<?php echo json_encode($asset['network']); ?>,<?php echo json_encode($asset['network_label']); ?>,this)'>
        <div class="check-ring"><i class="fa-solid fa-check"></i></div>
        <span class="net-icon-stack"><span class="net-icon-fallback"><?php echo htmlspecialchars(substr($asset['currency'],0,3)); ?></span><img class="net-icon-img" src="https://cdn.simpleicons.org/<?php echo rawurlencode($asset['icon']); ?>/<?php echo rawurlencode($asset['color']); ?>" alt="<?php echo htmlspecialchars($asset['name']); ?>" onerror="this.style.display='none'"></span>
        <div class="net-name"><?php echo htmlspecialchars($asset['name']); ?></div>
        <div class="net-tag"><?php echo htmlspecialchars($asset['currency'].' · '.$asset['network_label']); ?></div>
      </button>
      <?php endforeach; ?>
    </div>

    <div class="addr-panel" id="addrPanel">
      <div class="addr-modal"><button class="addr-modal-close" onclick="closeAddressModal()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
      <div class="ap-sep"></div>
      <div class="ap-net-bar">
        <img id="apNetIcon" src="" alt="" style="width:20px;height:20px;border-radius:50%;background:#fff;padding:3px">
        <span id="apNetLabel">TRC20</span>
        &nbsp;· Deposit Address
      </div>
      <div class="ap-loading" id="apLoading">
        <div class="spin-ring"></div>
        <div class="loading-text">Generating secure deposit address…</div>
      </div>
      <div class="ap-content" id="apContent">
        <div class="qr-block">
          <div class="qr-scan-label"><i class="fa-solid fa-qrcode"></i>Scan to Deposit</div>
          <div class="qr-frame">
            <div id="qrcode"></div>
          </div>
        </div>
        <div class="addr-label">
          <i class="fa-solid fa-wallet"></i>Wallet Address
        </div>
        <div class="address-copy-row">
        <div class="addr-box">
          <div class="addr-text" id="depositAddress">—</div>
        </div>
        <button class="copy-btn" id="copyBtn" onclick="copyAddress()">
          <i class="fa-regular fa-copy"></i><span>Copy</span>
        </button>
        </div>
        <div class="polling-bar" id="pollingBar">
          <div class="polling-dot"></div>
          <div class="polling-text">Monitoring blockchain for your deposit…</div>
        </div>
        <div class="ap-instructions">
          <div class="inst-title">Rules</div>
          <div class="inst-item">
            <div>Scan the QR code or copy the address above to send your deposit.</div>
          </div>
          <div class="inst-item">
            <div><strong>Minimum deposit:</strong> $<?php echo number_format($minimum_deposit,2);?>.</div>
          </div>
          <div class="inst-item">
            <div><strong>Arrival time:</strong> Deposits usually arrive automatically within about 3 minutes after confirmation.</div>
          </div>
        </div>
      </div>
      </div>
    </div>
  </div>

  <div class="deposit-guide anim" style="--d:0.14s">
    <section class="deposit-info-card">
      <div class="deposit-info-head"><div class="deposit-info-icon"><i class="fa-solid fa-arrow-down"></i></div><div class="deposit-info-title">How to deposit</div></div>
      <div class="deposit-info-body">
        <div class="deposit-step"><span class="deposit-step-num">1</span><span>Select the asset and blockchain network you want to use.</span></div>
        <div class="deposit-step"><span class="deposit-step-num">2</span><span>Scan the QR code or copy your permanent deposit address.</span></div>
        <div class="deposit-step"><span class="deposit-step-num">3</span><span>Send funds and wait for the required blockchain confirmations.</span></div>
      </div>
    </section>
    <section class="deposit-info-card">
      <div class="deposit-info-head"><div class="deposit-info-icon"><i class="fa-solid fa-shield-halved"></i></div><div class="deposit-info-title">Deposit rules</div></div>
      <div class="deposit-info-body">
        <div class="deposit-rule"><i class="fa-solid fa-check"></i><span><strong>Minimum deposit:</strong> $<?php echo number_format($minimum_deposit,2);?>.</span></div>
        <div class="deposit-rule"><i class="fa-solid fa-check"></i><span><strong>Correct network:</strong> Send only through the network selected above.</span></div>
        <div class="deposit-rule"><i class="fa-solid fa-check"></i><span><strong>Automatic credit:</strong> Deposits usually arrive within about 3 minutes after confirmation.</span></div>
      </div>
    </section>
  </div>

  <!-- TRUST STRIP -->
  <div class="trust-strip anim" style="--d:0.14s">
    <div class="ts-cell">
      <div class="ts-icon"><i class="fa-solid fa-bolt"></i></div>
      <div class="ts-label">Automatic Credit</div>
    </div>
    <div class="ts-cell">
      <div class="ts-icon"><i class="fa-solid fa-lock"></i></div>
      <div class="ts-label">Encrypted</div>
    </div>
    <div class="ts-cell">
      <div class="ts-icon"><i class="fa-solid fa-circle-check"></i></div>
      <div class="ts-label">Auto Verified</div>
    </div>
  </div>

  <!-- SECURITY BANNER -->
  <div class="security-banner anim" style="--d:0.2s">
    <div class="sb-icon"><i class="fa-solid fa-shield-halved"></i></div>
    <div class="sb-text">
      <div class="sb-title">Secure Deposit Processing</div>
      <div class="sb-sub">Deposits are monitored and credited automatically after confirmation.</div>
    </div>
  </div>

</div>

<?php $currentNav = ''; $bottomNavSpacer = false; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<!-- TOAST -->
<div class="rc-toast" id="rcToast">
  <div class="toast-icon-wrap"><i id="rcToastIcon" class="fa-solid fa-circle-check"></i></div>
  <div class="rc-toast-title" id="rcToastTitle"></div>
  <div class="rc-toast-msg"   id="rcToastMsg"></div>
</div>
<div style="height:90px;width:100%;display:block;pointer-events:none;flex-shrink:0;"></div>

<script>
const authToken = <?php echo json_encode($api_token); ?>;
let currentAddress   = null;
let currentAddressId = null;
let pollingInterval  = null;
let toastTimer       = null;
let selectedNetwork  = null;
let selectedLabel    = null;
let selectedCurrency = 'USDT';

/* Keep the modal at viewport level so transformed page sections cannot constrain it. */
var addressPanel=document.getElementById('addrPanel');
if(addressPanel&&addressPanel.parentNode!==document.body)document.body.appendChild(addressPanel);

function rcToast(title,msg,type,duration){duration=duration===undefined?3000:duration;var el=document.getElementById('rcToast');var ico=document.getElementById('rcToastIcon');var icons={success:'fa-circle-check',error:'fa-circle-xmark',info:'fa-circle-info',loading:'fa-spinner fa-spin'};ico.className='fa-solid '+(icons[type]||'fa-circle-info');el.className='rc-toast show '+(type||'info');document.getElementById('rcToastTitle').textContent=title||'';document.getElementById('rcToastMsg').textContent=msg||'';clearTimeout(toastTimer);if(duration>0)toastTimer=setTimeout(function(){el.classList.remove('show');},duration);}

function selectNetwork(network,label,btn){selectedNetwork=network;selectedLabel=label;document.querySelectorAll('.network-btn').forEach(function(b){b.classList.remove('active');});btn.classList.add('active');var icon=btn.querySelector('.net-icon-img');var modalIcon=document.getElementById('apNetIcon');if(icon&&modalIcon){modalIcon.src=icon.src;modalIcon.alt=icon.alt;}generateSelectedAddress();}
function selectAsset(currency,network,label,btn){selectedCurrency=currency;selectNetwork(network,currency+' · '+label,btn);}
function generateSelectedAddress(){if(!selectedNetwork)return;document.getElementById('apNetLabel').textContent=selectedLabel;document.getElementById('apLoading').style.display='block';document.getElementById('apContent').classList.remove('active');document.getElementById('pollingBar').classList.remove('active');document.getElementById('qrcode').innerHTML='';document.getElementById('addrPanel').classList.add('open');document.body.style.overflow='hidden';getDepositAddress(selectedNetwork);}
function closeAddressModal(){document.getElementById('addrPanel').classList.remove('open');document.body.style.overflow='';}

async function getDepositAddress(network){currentAddress=null;currentAddressId=null;if(pollingInterval){clearInterval(pollingInterval);pollingInterval=null;}try{var response=await fetch('../api/get_deposit_address.php',{method:'POST',headers:{'Content-Type':'application/json','X-User-Token':authToken},body:JSON.stringify({currency:selectedCurrency,network:network})});var data=await response.json();if(data.success&&data.data&&data.data.address){currentAddress=data.data.address;currentAddressId=data.data.address_id;document.getElementById('depositAddress').textContent=currentAddress;new QRCode(document.getElementById('qrcode'),{text:currentAddress,width:176,height:176,colorDark:'#1A1A1A',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.H});document.getElementById('apLoading').style.display='none';document.getElementById('apContent').classList.add('active');setTimeout(function(){document.getElementById('pollingBar').classList.add('active');startDepositPolling();},700);}else{throw new Error(data.message||'Failed to get deposit address');}}catch(error){document.getElementById('apLoading').style.display='none';closeAddressModal();document.querySelectorAll('.network-btn').forEach(function(b){b.classList.remove('active');});rcToast('Error',error.message,'error',5000);}}

function copyAddress(){if(!currentAddress)return;var btn=document.getElementById('copyBtn');var p=(navigator.clipboard&&navigator.clipboard.writeText)?navigator.clipboard.writeText(currentAddress):Promise.resolve().then(function(){var inp=document.createElement('input');inp.value=currentAddress;Object.assign(inp.style,{position:'fixed',opacity:'0'});document.body.appendChild(inp);inp.select();document.execCommand('copy');document.body.removeChild(inp);});p.then(function(){btn.classList.add('copied');btn.innerHTML='<i class="fa-solid fa-check"></i><span>Copied</span>';setTimeout(function(){btn.classList.remove('copied');btn.innerHTML='<i class="fa-regular fa-copy"></i><span>Copy</span>';},2000);}).catch(function(){rcToast('Error','Could not copy. Please copy manually.','error',3000);});}

function startDepositPolling(){if(pollingInterval)clearInterval(pollingInterval);pollingInterval=setInterval(async function(){if(!currentAddressId)return;try{var response=await fetch('../api/check_new_deposits.php',{method:'POST',headers:{'Content-Type':'application/json','X-User-Token':authToken},body:JSON.stringify({address_id:currentAddressId})});var data=await response.json();if(data.success&&data.data&&data.data.new_deposits>0){clearInterval(pollingInterval);pollingInterval=null;document.getElementById('pollingBar').classList.remove('active');document.getElementById('addrPanel').classList.remove('open');document.querySelectorAll('.network-btn').forEach(function(b){b.classList.remove('active');});rcToast('🎉 Deposit Received!',data.data.total_amount+' USDT credited to your account.','success',0);setTimeout(function(){window.location.href='dashboard.php';},3200);}}catch(e){console.error(e);}},5000);}

window.addEventListener('beforeunload',function(){if(pollingInterval)clearInterval(pollingInterval);});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeAddressModal();});
</script>

<?php include 'support-widget.php'; ?>
</body>
</html>
