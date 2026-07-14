<?php
require_once __DIR__ . '/../config.php';
require_login();
$user = get_logged_in_user();
$page_title = t('withdraw', 'Withdraw');

global $pdo;
$today          = date('Y-m-d');
$crawEnteredAt  = isset($user['craw_entered_at']) ? $user['craw_entered_at'] : null;
$crawModeRaw    = isset($user['craw_mode'])       ? (int)$user['craw_mode'] : 0;

if (!empty($crawEnteredAt) && $crawEnteredAt !== $today) {
    try {
        if ($crawModeRaw === 1) {
            $pdo->prepare("
                UPDATE users
                SET craw_completed_today  = 0,
                    craw_task_step        = 1,
                    craw_recharge_paid    = 0,
                    craw_snapshot_balance = 0,
                    craw_balance_after_t1 = 0,
                    craw_balance_after_t2 = 0,
                    craw_t3_price         = 0,
                    craw_entered_at       = ?
                WHERE id = ?
            ")->execute([$today, $user['id']]);
        } else {
            $pdo->prepare("UPDATE users SET craw_completed_today = 0 WHERE id = ?")->execute([$user['id']]);
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$user['id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("CRAW daily reset skipped: " . $e->getMessage());
    }
}

if (empty($_SESSION['withdrawal_csrf'])) {
    $_SESSION['withdrawal_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token     = $_SESSION['withdrawal_csrf'];
$totalDeposited = (float)$user['total_deposited'];
$balance        = (float)$user['balance'];
$commBal        = (float)$user['commission_balance'];
$totalBalance   = $balance;
$crawMode       = (int)($user['craw_mode']            ?? 0);
$crawDone       = (int)($user['craw_completed_today'] ?? 0);
$crawStep       = (int)($user['craw_task_step']       ?? 0);
$withdrawalFeePct = (float)get_setting('withdrawal_fee_percentage', 2);
$minWithdrawal = max(0.01, (float)get_setting('min_withdrawal_amount', 0.01));
$withdrawalVipRestricted = (int)($user['withdrawal_min_vip_level'] ?? 0) > (int)($user['svip_level'] ?? 0);
?>

<!DOCTYPE html>
<html lang="<?php echo get_language(); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no,viewport-fit=cover">
<title><?php echo $page_title; ?> — Vertex Group</title>
<link rel="icon" type="image/jpeg" href="images/A.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<!-- PHASE B11: shared bottom-nav CSS, extracted verbatim from this file's <style> block below -->
<link rel="stylesheet" href="../public/assets/css/user-navigation.css">
<link rel="stylesheet" href="../public/assets/css/vertex-app-shell.css?v=3">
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
  --dp:     #1A1A1A;
  --rp:     #E8541B;
  --ap:     #D4B896;
  --ap-soft:rgba(212,184,150,0.10);
  --bg:     #F0EBE0;
  --sf:     #FFFFFF;
  --sf2:    #E8E0D4;
  --tp:     #1A1A1A;
  --ts:     #5C5C5C;
  --tl:     #999999;
  --bd:     #DDD5C8;
  --bdl:    #E8E0D4;
  --green:       #16A34A;
  --green-light: #22C55E;
  --green-bg:    rgba(22,163,74,0.08);
  --amber:       #F59E0B;
  --amber-bg:    rgba(245,158,11,0.08);
  --amber-border:rgba(245,158,11,0.22);
  --nav-h:  70px;
  --top-h:  64px;
  --r:  14px;
  --r2: 18px;
  --r3: 24px;
  --ease:   cubic-bezier(.25,1,.5,1);
  --spring: cubic-bezier(.34,1.56,.64,1);
  --sh-sm:  0 1px 4px rgba(0,0,0,0.07);
  --sh:     0 4px 16px rgba(0,0,0,0.09);
  --sh-md:  0 8px 24px rgba(0,0,0,0.11);
}

*,*::before,*::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html { -webkit-text-size-adjust:100%; scroll-behavior:smooth; }
body {
  font-family:'Barlow',sans-serif;
  background:var(--bg); color:var(--tp);
  min-height:100vh;
  padding-bottom:calc(var(--nav-h)+28px);
  overflow-x:hidden; -webkit-font-smoothing:antialiased;
}
body::before, body::after { display:none; }
.bg-blob, .hex-accent, .light-ray { display:none; }

/* ── ANIMATIONS ── */
@keyframes fadeUp   { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeIn   { from{opacity:0} to{opacity:1} }
@keyframes scaleIn  { from{transform:scale(.88);opacity:0} to{transform:scale(1);opacity:1} }
@keyframes slideUp  { from{transform:translateY(48px);opacity:0} to{transform:translateY(0);opacity:1} }
@keyframes spin     { to{transform:rotate(360deg)} }
@keyframes pulseAmber { 0%,100%{box-shadow:0 0 0 0 rgba(245,158,11,.3)} 50%{box-shadow:0 0 0 8px rgba(245,158,11,0)} }

.anim { opacity:0; animation:fadeUp .5s var(--ease) forwards; animation-delay:var(--d,0s); }
[data-reveal] { opacity:0; transform:translateY(16px); transition:opacity .5s var(--ease),transform .5s var(--ease); transition-delay:var(--d,0s); }
[data-reveal].vis { opacity:1; transform:translateY(0); }

@media(prefers-reduced-motion:reduce){
  .anim,[data-reveal]{animation:none!important;transition:none!important;opacity:1;transform:none;}
}

/* ── TOPBAR ── */
.topbar {
  background:var(--white);
  height:var(--top-h);
  position:sticky; top:0; z-index:200;
  display:flex; align-items:center; gap:14px;
  padding:0 20px;
  border-bottom:1.5px solid var(--bd);
}
.back-btn {
  width:40px; height:40px;
  background:var(--cream); border:1.5px solid var(--bd);
  border-radius:12px; display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:var(--ts); font-size:15px;
  text-decoration:none; flex-shrink:0; transition:all .18s;
}
.back-btn:hover  { background:var(--sf2); color:var(--rp); }
.back-btn:active { transform:scale(.92); }
.tb-info  { flex:1; }
.tb-title { font-size:17px; font-weight:800; color:var(--dp); letter-spacing:-.02em; }
.tb-sub   { font-size:10px; color:var(--ts); font-weight:500; margin-top:1px; }
.tb-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:var(--green-bg); border:1px solid rgba(22,163,74,.25);
  border-radius:8px; padding:6px 14px;
  font-size:10px; font-weight:800; color:var(--green);
  letter-spacing:.05em; text-transform:uppercase; flex-shrink:0;
}

/* ── BALANCE HERO — flat black ── */
.balance-hero {
  background:var(--black);
  padding:28px 20px 36px; position:relative; overflow:hidden;
}
.balance-hero::before, .balance-hero::after { display:none; }
.hero-pattern { display:none; }
.hero-shine   { display:none; }

.bh-inner  { position:relative; z-index:1; }
.bh-label  { font-size:9px; font-weight:800; color:rgba(255,255,255,.35); text-transform:uppercase; letter-spacing:.1em; margin-bottom:8px; }
.bh-amount {
  font-size:48px; font-weight:800; color:#fff;
  line-height:1; margin-bottom:14px;
  display:flex; align-items:baseline; gap:2px;
}
.bh-dec  { font-size:26px; color:rgba(255,255,255,.35); }
.bh-unit { font-size:16px; color:rgba(255,255,255,.3); margin-left:10px; font-weight:500; }
.bh-tags { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.bh-tag {
  display:inline-flex; align-items:center; gap:5px;
  background:rgba(22,163,74,.15); border:1px solid rgba(22,163,74,.25);
  border-radius:6px; padding:5px 13px;
  font-size:10px; font-weight:800; color:#6EE7B7;
}
.bh-tag-comm {
  display:inline-flex; align-items:center; gap:5px;
  background:rgba(245,158,11,.12); border:1px solid rgba(245,158,11,.2);
  border-radius:6px; padding:5px 13px;
  font-size:10px; font-weight:800; color:#FCD34D;
}

/* ── PAGE WRAP ── */
.page-wrap { max-width:640px; margin:0 auto; padding:0 18px; }

/* ── CRAW WALL ── */
.craw-wall {
  margin-top:16px; background:var(--white);
  border:1.5px solid var(--amber-border);
  border-radius:var(--r2); overflow:hidden;
  position:relative;
}
/* flat amber top stripe */
.craw-wall::before {
  content:''; position:absolute; top:0; left:0; right:0; height:3px;
  background:var(--amber); z-index:2;
}
.craw-shine { display:none; }

/* craw wall header — flat amber */
.craw-wall-header {
  background:var(--amber);
  padding:22px 20px; position:relative; overflow:hidden;
}
.craw-wall-header::before { display:none; }
.craw-wall-header.green-hdr { background:var(--green); }

.cw-badge {
  display:inline-flex; align-items:center; gap:5px;
  background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.25);
  border-radius:6px; padding:4px 12px;
  font-size:9px; font-weight:800; color:#fff;
  text-transform:uppercase; letter-spacing:.07em;
  margin-bottom:10px; position:relative; z-index:1;
}
.cw-title   { font-size:20px; font-weight:800; color:#fff; letter-spacing:-.03em; margin-bottom:4px; position:relative; z-index:1; }
.cw-sub-hdr { font-size:12px; color:rgba(255,255,255,.65); position:relative; z-index:1; font-weight:500; }

.craw-wall-body { padding:20px; position:relative; z-index:2; }
.cw-steps { display:flex; align-items:center; margin-bottom:18px; }
.cw-step {
  width:36px; height:36px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:800; flex-shrink:0;
  border:2px solid var(--bd); color:var(--tl); background:var(--cream);
  transition:all .3s;
}
.cw-step.done   { background:var(--green); border-color:var(--green-light); color:#fff; }
.cw-step.active { background:var(--amber); border-color:#FCD34D; color:#fff; animation:pulseAmber 2s infinite; }
.cw-line        { flex:1; height:2px; background:var(--bdl); margin:0 6px; }
.cw-line.done   { background:var(--green); }

.cw-progress-text { font-size:13px; color:var(--ts); line-height:1.7; margin-bottom:18px; }
.cw-progress-text strong { color:var(--tp); }

/* craw buttons — flat */
.cw-btn {
  width:100%; display:flex; align-items:center; justify-content:center; gap:8px;
  background:var(--amber);
  color:#fff; border:none; border-radius:10px; padding:15px;
  font-size:13px; font-weight:800;
  text-decoration:none; cursor:pointer; transition:opacity .15s; letter-spacing:.01em;
}
.cw-btn:hover  { opacity:.9; }
.cw-btn:active { transform:scale(.97); }
.cw-btn-support { background:var(--green); }

/* ── FORM CARD ── */
.form-card {
  margin-top:16px; background:var(--white);
  border:1.5px solid var(--bd); border-radius:var(--r2);
  overflow:hidden; position:relative; transition:box-shadow .22s;
}
.form-card:hover { box-shadow:var(--sh); }
/* flat orange top stripe */
.form-card::before {
  content:''; position:absolute; top:0; left:0; right:0; height:3px;
  background:var(--rp); z-index:2;
}
.form-card .card-shine { display:none; }

.form-header {
  padding:16px 20px; border-bottom:1.5px solid var(--bdl);
  display:flex; align-items:center; gap:10px; background:var(--cream);
  position:relative; z-index:2;
}
.fh-icon {
  width:34px; height:34px;
  background:rgba(232,84,27,.08); border:1px solid rgba(232,84,27,.15);
  border-radius:10px; display:flex; align-items:center; justify-content:center;
  color:var(--rp); font-size:13px; flex-shrink:0;
}
.fh-title { font-size:11px; font-weight:800; color:var(--ts); text-transform:uppercase; letter-spacing:.08em; }
.form-body { padding:20px; position:relative; z-index:2; }

/* Fields */
.field       { margin-bottom:18px; }
.field:last-child { margin-bottom:0; }
.field-label {
  font-size:10px; font-weight:800; color:var(--ts);
  text-transform:uppercase; letter-spacing:.08em;
  margin-bottom:7px; display:flex; align-items:center; gap:5px;
}
.field-label i { color:var(--rp); font-size:10px; }
.field-input {
  width:100%; background:var(--cream);
  border:1.5px solid var(--bd); border-radius:10px;
  padding:13px 16px; font-size:14px; font-weight:600; color:var(--tp);
  outline:none; transition:all .2s; -webkit-appearance:none;
}
.field-input:focus {
  border-color:var(--rp); background:#fff;
  box-shadow:0 0 0 3px rgba(232,84,27,.08);
}
.field-input::placeholder { color:var(--tl); font-weight:400; }

select.field-input {
  appearance:none;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%23999999' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 16px center; padding-right:42px;
  background-color:var(--cream); cursor:pointer;
}
select.field-input:focus {
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%23E8541B' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E");
  background-color:#fff;
}

.amount-wrap  { position:relative; }
.amount-field { padding-right:72px; font-size:18px; }
.amount-unit  { position:absolute; right:16px; top:50%; transform:translateY(-50%); font-size:11px; font-weight:800; color:var(--tl); pointer-events:none; }

.quick-btns { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-top:10px; }
.quick-btn {
  background:var(--white); border:1.5px solid var(--bd); border-radius:8px;
  padding:9px 4px; font-size:12px; font-weight:800;
  color:var(--ts); cursor:pointer; transition:all .18s; text-align:center;
}
.quick-btn:hover  { border-color:rgba(232,84,27,.3); color:var(--rp); background:rgba(232,84,27,.05); }
.quick-btn:active { transform:scale(.96); }
.quick-btn.max    { border-color:rgba(232,84,27,.3); color:var(--rp); background:rgba(232,84,27,.05); }

.fee-row {
  display:flex; align-items:center; justify-content:space-between;
  background:var(--cream); border:1.5px solid var(--bdl);
  border-radius:10px; padding:12px 16px; margin-top:10px;
}
.fee-lbl { font-size:12px; font-weight:600; color:var(--ts); }
.fee-val { font-size:15px; font-weight:800; color:var(--tp); }

/* Submit button — flat orange */
.submit-btn {
  width:100%; margin-top:18px;
  background:var(--rp);
  color:#fff; border:none; border-radius:12px; padding:16px;
  font-size:14px; font-weight:800;
  cursor:pointer; transition:opacity .15s;
  display:flex; align-items:center; justify-content:center; gap:8px;
}
.submit-btn::after { display:none; }
.submit-btn:hover   { opacity:.9; }
.submit-btn:active  { transform:scale(.97); }
.submit-btn:disabled { background:var(--cream); color:var(--tl); cursor:not-allowed; transform:none; opacity:1; }
.btn-spin {
  width:16px; height:16px;
  border:2.5px solid rgba(255,255,255,.35); border-top-color:#fff;
  border-radius:50%; animation:spin .7s linear infinite; display:none; flex-shrink:0;
}

/* ── RULES CARD ── */
.rules-card {
  margin-top:12px; background:var(--white);
  border:1.5px solid var(--bd); border-radius:var(--r2);
  overflow:hidden; position:relative;
}
/* flat orange top stripe */
.rules-card::before {
  content:''; position:absolute; top:0; left:0; right:0; height:3px;
  background:var(--rp); z-index:2;
}
.rules-header {
  display:flex; align-items:center; gap:10px; padding:14px 18px;
  border-bottom:1.5px solid var(--bdl); background:var(--cream); position:relative; z-index:2;
}
.rh-icon {
  width:30px; height:30px;
  background:var(--amber-bg); border:1px solid var(--amber-border);
  border-radius:8px; display:flex; align-items:center; justify-content:center;
  color:var(--amber); font-size:12px; flex-shrink:0;
}
.rh-title { font-size:10px; font-weight:800; color:var(--ts); text-transform:uppercase; letter-spacing:.08em; }
.rules-list { padding:16px 18px; display:flex; flex-direction:column; gap:12px; position:relative; z-index:2; }
.rule-item  { display:flex; gap:12px; align-items:flex-start; }
.rule-num   {
  width:22px; height:22px; border-radius:50%;
  background:rgba(232,84,27,.08); border:1px solid rgba(232,84,27,.15);
  display:flex; align-items:center; justify-content:center;
  font-size:10px; font-weight:800; color:var(--rp); flex-shrink:0; margin-top:1px;
}
.rule-text { font-size:13px; color:var(--ts); line-height:1.7; }
.rule-text strong { color:var(--tp); }

/* ── CONFIRM MODAL ── */
.modal-overlay {
  position:fixed; inset:0; z-index:600;
  background:rgba(0,0,0,.45);
  display:none; align-items:flex-end; justify-content:center;
}
.modal-overlay.open { display:flex; animation:fadeIn .2s ease; }
.modal {
  width:100%; max-width:560px; background:var(--white);
  border-radius:var(--r3) var(--r3) 0 0;
  padding:28px 22px 44px;
  animation:slideUp .3s var(--ease);
  position:relative; overflow:hidden;
}
/* flat orange top stripe */
.modal::before {
  content:''; position:absolute; top:0; left:0; right:0; height:3px;
  background:var(--rp);
}
.modal-handle { width:36px; height:4px; background:var(--bd); border-radius:2px; margin:0 auto 22px; }
.modal-icon   {
  width:56px; height:56px;
  background:rgba(232,84,27,.08); border:1px solid rgba(232,84,27,.15);
  border-radius:16px; display:flex; align-items:center; justify-content:center;
  font-size:22px; color:var(--rp); margin:0 auto 14px;
}
.modal-title { font-size:20px; font-weight:800; color:var(--tp); text-align:center; margin-bottom:5px; }
.modal-sub   { font-size:13px; color:var(--ts); text-align:center; margin-bottom:20px; line-height:1.6; }
.modal-detail {
  background:var(--cream); border:1.5px solid var(--bd);
  border-radius:12px; overflow:hidden; margin-bottom:18px;
}
.md-row { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; border-bottom:1px solid var(--bdl); }
.md-row:last-child { border-bottom:none; }
.md-lbl { font-size:12px; color:var(--ts); font-weight:500; }
.md-val { font-size:13px; font-weight:800; color:var(--tp); }
.md-val.green { color:var(--green); }
.md-val.addr  { max-width:160px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:11px; }
.modal-btns { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.modal-cancel {
  background:var(--cream); border:none; border-radius:10px; padding:14px;
  font-size:13px; font-weight:800; color:var(--ts); cursor:pointer; transition:background .15s;
}
.modal-cancel:hover  { background:var(--sf2); }
.modal-cancel:active { transform:scale(.97); }
.modal-confirm {
  background:var(--rp); border:none; border-radius:10px; padding:14px;
  font-size:13px; font-weight:800; color:#fff;
  cursor:pointer; transition:opacity .15s;
}
.modal-confirm:hover  { opacity:.9; }
.modal-confirm:active { transform:scale(.97); }

/* ── SUPPORT MODAL ── */
.support-overlay {
  position:fixed; inset:0; z-index:700;
  background:rgba(0,0,0,.45);
  display:none; align-items:center; justify-content:center; padding:24px;
}
.support-overlay.open { display:flex; animation:fadeIn .2s ease; }
.support-modal {
  width:100%; max-width:340px; background:var(--white);
  border-radius:var(--r3); padding:28px 22px 24px; text-align:center;
  animation:scaleIn .3s var(--spring);
  box-shadow:0 28px 60px rgba(0,0,0,.15);
}
.sm-icon-wrap {
  width:60px; height:60px; border-radius:16px; margin:0 auto 16px;
  background:#2AABEE;
  display:flex; align-items:center; justify-content:center;
}
.sm-icon-wrap i { color:#fff; font-size:26px; }
.sm-title { font-size:20px; font-weight:800; color:var(--tp); margin-bottom:6px; }
.sm-sub   { font-size:13px; color:var(--ts); line-height:1.65; margin-bottom:20px; }
.sm-link {
  display:flex; align-items:center; gap:12px;
  background:var(--cream); border:1.5px solid var(--bd);
  border-radius:12px; padding:14px 16px; margin-bottom:12px;
  cursor:pointer; text-decoration:none; transition:all .18s;
}
.sm-link:hover { border-color:rgba(42,171,238,.3); background:rgba(42,171,238,.04); }
.sm-link-ic   { width:40px; height:40px; border-radius:12px; background:#2AABEE; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.sm-link-ic i { color:#fff; font-size:17px; }
.sm-link-name { font-size:14px; font-weight:700; color:var(--tp); flex:1; text-align:left; }
.sm-link-arr  { color:var(--tl); font-size:12px; }
.sm-close {
  width:100%; background:var(--cream); border:none; border-radius:10px; padding:13px;
  font-size:13px; font-weight:800; color:var(--ts); cursor:pointer; transition:background .15s;
}
.sm-close:hover { background:var(--sf2); }

/* ── FEEDBACK OVERLAY ── */
.toast-overlay {
  position:fixed; top:50%; left:50%;
  transform:translate(-50%,-50%) scale(.88);
  z-index:800; background:rgba(26,26,26,.92);
  color:#fff; padding:28px 26px; border-radius:20px;
  text-align:center; line-height:1.6;
  display:flex; flex-direction:column; align-items:center; gap:12px;
  max-width:280px; width:88%;
  opacity:0; pointer-events:none;
  transition:all .35s var(--spring);
  border:1px solid rgba(255,255,255,.08);
}
.toast-overlay.show { opacity:1; transform:translate(-50%,-50%) scale(1); pointer-events:auto; }
.tov-icon { font-size:30px; }
.tov-msg  { font-size:14px; font-weight:600; line-height:1.65; }

/* ── TOAST ── */
.toast {
  position:fixed; bottom:calc(var(--nav-h)+16px); left:50%;
  transform:translateX(-50%) translateY(10px);
  background:var(--black); color:#fff;
  padding:12px 22px; border-radius:10px;
  font-size:13px; font-weight:700;
  display:flex; align-items:center; gap:8px;
  box-shadow:0 10px 30px rgba(0,0,0,.18); z-index:700;
  opacity:0; pointer-events:none;
  transition:all .3s var(--spring);
  white-space:nowrap; max-width:calc(100vw - 40px);
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast.ok   { background:var(--green); }
.toast.err  { background:#DC2626; }

/* PHASE B11: .bnav/.nav-item/.ni bottom-nav rules moved to public/assets/css/user-navigation.css */
</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<style>
/* Vertex withdrawal presentation layer — IDs and behavior remain unchanged */
:root{--bg:#f5f7fb;--sf:#fff;--sf2:#eef2f7;--tp:#0f172a;--ts:#475569;--tl:#64748b;--bd:#e2e8f0;--bdl:#eef2f7;--rp:#2563eb;--dp:#0f2a63;--white:#fff;--black:#0f2a63;--green:#15803d;--green-bg:#ecfdf3;--amber:#b45309;--amber-bg:#fffbeb;--amber-border:#fde68a;--sh-sm:0 1px 2px rgba(15,23,42,.06);--sh:0 10px 28px rgba(15,23,42,.08);--sh-md:0 20px 45px rgba(15,23,42,.12)}
body{font-family:'Urbane','Barlow',sans-serif;background:var(--bg);color:var(--tp);padding-top:var(--top-h);padding-bottom:calc(var(--nav-h) + 28px)}
.topbar{display:none}.page-wrap{max-width:640px;padding:0 16px}.balance-hero{max-width:608px;margin:20px auto 0;padding:27px 25px;border-radius:24px;background:linear-gradient(145deg,#0f2a63,#173b7a);box-shadow:0 18px 40px rgba(15,42,99,.18)}.bh-label{font-size:10px;color:rgba(255,255,255,.6)}.bh-amount{font-size:44px}.bh-tag{background:rgba(134,239,172,.12);border-color:rgba(134,239,172,.2);color:#86efac;border-radius:9px}.bh-tag-comm{background:rgba(255,255,255,.09);border-color:rgba(255,255,255,.13);color:#bfdbfe;border-radius:9px}
.form-card,.rules-card,.craw-wall{background:#fff;border:1px solid var(--bd);border-radius:20px;box-shadow:var(--sh-sm);margin-top:16px;overflow:hidden}.form-header,.rules-header{padding:18px 20px;border-bottom:1px solid var(--bdl);background:#fff}.fh-icon,.rh-icon{background:#eff6ff;color:var(--rp);border:1px solid #dbeafe}.fh-title,.rh-title{color:var(--tp)}.form-body{padding:20px}.field-label{color:var(--ts)}.field-label i{color:var(--rp)}.field-input{background:#fff;border:1.5px solid var(--bd);color:var(--tp);border-radius:12px}.field-input:focus{border-color:var(--rp);box-shadow:0 0 0 3px rgba(37,99,235,.1)}.quick-btn{background:#eff6ff;border:1px solid #dbeafe;color:var(--rp);border-radius:9px}.quick-btn.max{background:var(--rp);color:#fff;border-color:var(--rp)}.amount-unit{color:var(--rp)}.fee-row{background:#f8fafc;border:1px solid var(--bd);border-radius:12px;padding:13px 15px}.submit-btn{background:var(--rp);border-radius:12px;box-shadow:0 9px 22px rgba(37,99,235,.22)}.submit-btn:hover{background:#1d4ed8;transform:translateY(-1px)}
.withdraw-network-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}.withdraw-network{position:relative;text-align:left;background:#fff;border:1.5px solid var(--bd);border-radius:13px;padding:13px 11px;cursor:pointer;transition:.18s var(--ease);min-width:0}.withdraw-network:hover{border-color:#93c5fd;transform:translateY(-1px)}.withdraw-network.active{border-color:var(--rp);background:#eff6ff;box-shadow:0 0 0 3px rgba(37,99,235,.08)}.wn-top{display:flex;align-items:center;gap:8px;margin-bottom:7px}.wn-icon{width:30px;height:30px;border-radius:9px;background:var(--rp);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;flex:none}.wn-name{display:block;font-size:12px;font-weight:850;color:var(--tp)}.wn-chain{display:block;font-size:8.5px;color:var(--tl);font-weight:750;text-transform:uppercase;letter-spacing:.03em;margin-top:2px}.wn-state{display:flex;align-items:center;gap:5px;font-size:8.5px;font-weight:800;margin-top:8px;color:var(--green)}.wn-state .dot{width:6px;height:6px;border-radius:50%;background:currentColor}.wn-state.setup{color:var(--amber)}
.withdraw-network:disabled{cursor:not-allowed;opacity:.68;background:#f8fafc}.withdraw-network:disabled:hover{transform:none;border-color:var(--bd)}
.rules-list{padding:5px 18px 14px}.rule-item{border-bottom:1px solid var(--bdl);padding:13px 0}.rule-num{background:#eff6ff;color:var(--rp);border:1px solid #dbeafe}.rule-text{color:var(--ts)}.rule-text strong{color:var(--tp)}
.modal-overlay,.support-overlay{background:rgba(15,23,42,.52);backdrop-filter:blur(3px)}.modal,.support-modal{border-radius:24px;background:#fff;box-shadow:var(--sh-md)}.modal-icon,.sm-icon-wrap{background:#eff6ff;color:var(--rp)}.modal-detail{background:#f8fafc;border-color:var(--bd)}.modal-confirm,.sm-link{background:var(--rp)}.modal-cancel,.sm-close{background:#fff;border-color:var(--bd);color:var(--ts)}
.craw-wall-header{background:var(--amber)}.craw-wall-header.green-hdr{background:var(--green)}.cw-btn{background:var(--rp);border-radius:11px}.cw-btn-support{background:#229ed9}
@media(max-width:640px){.balance-hero{margin:12px 14px 0;border-radius:20px;padding:23px 20px}.bh-amount{font-size:38px}.form-body{padding:17px}.form-card,.rules-card,.craw-wall{border-radius:17px}.withdraw-network-grid{grid-template-columns:1fr}.withdraw-network{display:grid;grid-template-columns:1fr auto;align-items:center}.wn-top{margin:0}.wn-state{margin:0}}
</style>
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<?php require __DIR__ . '/../app/views/user/topbar.php'; ?>

<!-- BALANCE HERO -->
<div class="balance-hero anim" style="--d:0.04s">
  <div class="bh-inner">
    <div class="bh-label">Available For Withdrawal</div>
    <div class="bh-amount">
      <?php
        $b = floatval($user['balance']);
        $parts = explode('.', number_format($b, 2));
        echo $parts[0];
      ?><span class="bh-dec">.</span><?php echo $parts[1] ?? '00'; ?><span class="bh-unit">USDT</span>
    </div>
    <div class="bh-tags">
      <span class="bh-tag"><i class="fa-solid fa-shield-halved"></i> Funds Secured</span>
      <?php if($commBal > 0): ?>
        <span class="bh-tag-comm"><i class="fa-solid fa-coins"></i> $<?php echo number_format($commBal,2); ?> commission earned</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="page-wrap">

  <?php if ($crawMode && !$crawDone): ?>
  <!-- CRAW WALL — tasks required -->
  <div class="craw-wall anim" style="--d:0.1s" data-reveal>
    <div class="craw-wall-header">
      <div class="cw-badge"><i class="fa-solid fa-lock"></i> Withdrawal Task Required</div>
      <div class="cw-title">Complete Withdrawal Tasks</div>
      <div class="cw-sub-hdr">Complete 3 tasks to unlock your funds</div>
    </div>
    <div class="craw-wall-body">
      <div class="cw-steps">
        <div class="cw-step <?php echo $crawStep > 1 ? 'done' : ($crawStep === 1 ? 'active' : ''); ?>">
          <?php echo $crawStep > 1 ? '<i class="fa-solid fa-check"></i>' : '1'; ?>
        </div>
        <div class="cw-line <?php echo $crawStep > 1 ? 'done' : ''; ?>"></div>
        <div class="cw-step <?php echo $crawStep > 2 ? 'done' : ($crawStep === 2 ? 'active' : ''); ?>">
          <?php echo $crawStep > 2 ? '<i class="fa-solid fa-check"></i>' : '2'; ?>
        </div>
        <div class="cw-line <?php echo $crawStep > 2 ? 'done' : ''; ?>"></div>
        <div class="cw-step <?php echo $crawStep > 3 ? 'done' : ($crawStep === 3 ? 'active' : ''); ?>">
          <?php echo $crawStep > 3 ? '<i class="fa-solid fa-check"></i>' : '3'; ?>
        </div>
      </div>
      <div class="cw-progress-text">
        <?php if ($crawStep === 0 || $crawStep === 1): ?>
          Task 1 of 3 is ready. Head to the Tasks page to begin your first withdrawal task.
        <?php elseif ($crawStep === 2): ?>
          <strong>Task 1 ✓ complete.</strong> Task 2 of 3 is waiting for you on the Tasks page.
        <?php elseif ($crawStep === 3): ?>
          <strong>Tasks 1 &amp; 2 ✓ complete.</strong> Your final task is ready to claim!
        <?php endif; ?>
      </div>
      <a href="tasks.php" class="cw-btn"><i class="fa-solid fa-list-check"></i> Go to Withdrawal Tasks</a>
    </div>
  </div>

  <?php elseif ($crawDone): ?>
  <!-- CRAW DONE — contact support -->
  <div class="craw-wall anim" style="--d:0.1s" data-reveal>
    <div class="craw-wall-header green-hdr">
      <div class="cw-badge"><i class="fa-solid fa-circle-check"></i> All Tasks Complete</div>
      <div class="cw-title">Contact Support to Withdraw</div>
      <div class="cw-sub-hdr">All 3 tasks completed successfully — one step left</div>
    </div>
    <div class="craw-wall-body">
      <div class="cw-progress-text">
        Congratulations! All 3 withdrawal tasks are complete. Contact our support team to finalise and process your withdrawal now.
      </div>
      <button class="cw-btn cw-btn-support" onclick="openSupportModal()">
        <i class="fa-brands fa-telegram"></i> Contact Support Now
      </button>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!$crawMode): ?>

  <!-- WITHDRAWAL FORM -->
  <div class="form-card anim" style="--d:0.1s" data-reveal>
    <div class="form-header">
      <div class="fh-icon"><i class="fa-solid fa-money-bill-transfer"></i></div>
      <div class="fh-title">Withdrawal Details</div>
    </div>
    <div class="form-body">

      <div class="field">
        <div class="field-label"><i class="fa-solid fa-network-wired"></i> Network</div>
        <input type="hidden" id="network" value="BEP20">
        <div class="withdraw-network-grid" role="radiogroup" aria-label="Withdrawal network">
          <button type="button" class="withdraw-network active" data-network="BEP20" onclick="selectWithdrawalNetwork(this)"><span class="wn-top"><span class="wn-icon"><i class="fa-solid fa-link"></i></span><span><span class="wn-name">USDT</span><span class="wn-chain">BEP20 · BSC</span></span></span><span class="wn-state"><span class="dot"></span>Connected</span></button>
          <button type="button" class="withdraw-network" disabled data-network="ERC20" onclick="selectWithdrawalNetwork(this)"><span class="wn-top"><span class="wn-icon"><i class="fa-brands fa-ethereum"></i></span><span><span class="wn-name">USDT</span><span class="wn-chain">ERC20 · Ethereum</span></span></span><span class="wn-state setup"><span class="dot"></span>Setup required</span></button>
          <button type="button" class="withdraw-network" disabled data-network="POLYGON" onclick="selectWithdrawalNetwork(this)"><span class="wn-top"><span class="wn-icon"><i class="fa-solid fa-circle-nodes"></i></span><span><span class="wn-name">USDT</span><span class="wn-chain">Polygon PoS</span></span></span><span class="wn-state setup"><span class="dot"></span>Setup required</span></button>
        </div>
      </div>

      <div class="field">
        <div class="field-label"><i class="fa-solid fa-wallet"></i> Wallet Address</div>
        <input type="text" class="field-input" id="walletAddr"
          placeholder="Enter a BNB Smart Chain wallet address"
          autocomplete="off" autocorrect="off" spellcheck="false">
      </div>

      <div class="field">
        <div class="field-label"><i class="fa-solid fa-dollar-sign"></i> Amount (<span id="assetLabel">USDT</span>)</div>
        <div class="amount-wrap">
          <input type="number" class="field-input amount-field" id="amount"
            placeholder="0.00" min="1" step="0.01" oninput="updateFee()">
          <span class="amount-unit" id="amountUnit">USDT</span>
        </div>
        <div class="quick-btns">
          <button class="quick-btn" onclick="setAmount(50)">$50</button>
          <button class="quick-btn" onclick="setAmount(100)">$100</button>
          <button class="quick-btn max" onclick="setMax()">Max</button>
        </div>
      </div>

      <div class="fee-row">
        <span class="fee-lbl">Requested amount</span>
        <span class="fee-val" id="requestedVal">—</span>
      </div>
      <div class="fee-row">
        <span class="fee-lbl">Platform fee (<?php echo htmlspecialchars((string)$withdrawalFeePct);?>%)</span>
        <span class="fee-val" id="feeVal">—</span>
      </div>

      <div class="fee-row">
        <span class="fee-lbl">You will receive</span>
        <span class="fee-val" id="receiveVal">—</span>
      </div>

      <button class="submit-btn" id="submitBtn" onclick="openConfirm()">
        <div class="btn-spin" id="btnSpin"></div>
        <i class="fa-solid fa-arrow-up-from-line" id="btnIc"></i>
        Confirm Withdrawal
      </button>
    </div>
  </div>

  <!-- RULES CARD -->
  <div class="rules-card anim" style="--d:0.16s" data-reveal>
    <div class="rules-header">
      <div class="rh-icon"><i class="fa-solid fa-shield-halved"></i></div>
      <div class="rh-title">Withdrawal Rules</div>
    </div>
    <div class="rules-list">
      <div class="rule-item">
        <div class="rule-num">1</div>
        <div class="rule-text">Minimum withdrawal is <strong><?php echo number_format($minWithdrawal,2);?> USDT</strong>.</div>
      </div>
      <div class="rule-item">
        <div class="rule-num">2</div>
        <div class="rule-text">Daily limit: <strong>1 withdrawal request per day.</strong> Resets at 00:00 UTC.</div>
      </div>
      <div class="rule-item">
        <div class="rule-num">3</div>
        <div class="rule-text">Approved withdrawals are broadcast automatically and completed after blockchain confirmation.</div>
      </div>
    </div>
  </div>

  <?php endif; ?>

  <!-- SECURITY NOTE -->
  <div style="display:flex;align-items:center;justify-content:center;gap:6px;padding:14px 0 4px;font-size:11px;color:var(--tl);font-weight:700;" class="anim" style="--d:0.22s">
    <i class="fa-solid fa-lock" style="font-size:10px;color:var(--green);"></i>
    Secure request · Address validation · Blockchain confirmation
  </div>

</div><!-- /page-wrap -->

<!-- CONFIRM MODAL -->
<div class="modal-overlay" id="modalOverlay" onclick="if(event.target===this)closeModal()">
  <div class="modal">
    <div class="modal-handle"></div>
    <div class="modal-icon"><i class="fa-solid fa-arrow-up-from-line"></i></div>
    <div class="modal-title">Confirm Withdrawal</div>
    <div class="modal-sub">Review carefully before submitting — this cannot be undone.</div>
    <div class="modal-detail">
      <div class="md-row"><span class="md-lbl">Network</span><span class="md-val" id="mNet">—</span></div>
      <div class="md-row"><span class="md-lbl">Wallet Address</span><span class="md-val md-val addr" id="mAddr">—</span></div>
      <div class="md-row"><span class="md-lbl">Amount</span><span class="md-val" id="mAmt">—</span></div>
      <div class="md-row"><span class="md-lbl">Platform Fee (<?php echo htmlspecialchars((string)$withdrawalFeePct);?>%)</span><span class="md-val" id="mFee">—</span></div>
      <div class="md-row"><span class="md-lbl" style="font-weight:800;color:var(--tp);">You receive</span><span class="md-val green" id="mReceive">—</span></div>
    </div>
    <div style="font-size:11px;color:var(--tl);text-align:center;margin-bottom:16px;display:flex;align-items:center;justify-content:center;gap:5px;">
      <i class="fa-solid fa-lock" style="font-size:10px;color:var(--green);"></i>
      Secure &amp; encrypted transaction
    </div>
    <div class="modal-btns">
      <button class="modal-cancel" onclick="closeModal()">Cancel</button>
      <button class="modal-confirm" onclick="submitWithdrawal()">Submit</button>
    </div>
  </div>
</div>

<!-- WITHDRAWAL ELIGIBILITY MODAL -->
<div class="support-overlay" id="eligibilityOverlay" role="dialog" aria-modal="true" aria-labelledby="eligibilityTitle" onclick="if(event.target===this)closeEligibilityModal()">
  <div class="support-modal" style="text-align:center;">
    <div class="sm-icon-wrap" style="margin-left:auto;margin-right:auto;"><i class="fa-solid fa-lock"></i></div>
    <div class="sm-title" id="eligibilityTitle">Withdrawal unavailable</div>
    <div class="sm-sub">Your account does not currently meet the withdrawal eligibility requirements. A minimum VIP 2 membership is required under the platform's withdrawal policy. Please contact support for more information.</div>
    <button class="sm-close" onclick="closeEligibilityModal()">Close</button>
  </div>
</div>

<!-- SUPPORT MODAL -->
<div class="support-overlay" id="supportOverlay" onclick="if(event.target===this)closeSupportModal()">
  <div class="support-modal">
    <div class="sm-icon-wrap"><i class="fa-brands fa-telegram"></i></div>
    <div class="sm-title">Contact Support</div>
    <div class="sm-sub">Connect with our team to finalise your withdrawal.</div>
    <a href="https://t.me/VertexGroup_Support" target="_blank" rel="noopener noreferrer" class="sm-link">
      <div class="sm-link-ic"><i class="fa-brands fa-telegram"></i></div>
      <div class="sm-link-name">Vertex Group Support</div>
      <i class="fa-solid fa-chevron-right sm-link-arr"></i>
    </a>
    <button class="sm-close" onclick="closeSupportModal()">Close</button>
  </div>
</div>

<!-- FEEDBACK OVERLAY -->
<div class="toast-overlay" id="toastOverlay">
  <div class="tov-icon" id="toastOverlayIcon"></div>
  <div class="tov-msg"  id="toastOverlayMsg"></div>
</div>

<div class="toast" id="toast"></div>

<?php $currentNav = ''; $bottomNavSpacer = true; require __DIR__ . '/../app/views/user/bottom_nav.php'; ?>

<!-- PHASE B6: shared showToast(), was previously defined inline in this file's <script> block below -->
<script src="../public/assets/js/toast.js"></script>
<script>
const CSRF_TOKEN  = '<?php echo addslashes($csrf_token); ?>';
const token       = '<?php echo addslashes($user['auth_token'] ?? ''); ?>';
const MAX_BALANCE = <?php echo floatval($user['balance']); ?>;
const COMM_BAL    = <?php echo floatval($user['commission_balance']); ?>;
const TOTAL_BAL   = MAX_BALANCE;
const TOTAL_DEP   = <?php echo floatval($user['total_deposited']); ?>;
const CRAW_MODE   = <?php echo $crawMode ? 'true' : 'false'; ?>;
const CRAW_DONE   = <?php echo $crawDone ? 'true' : 'false'; ?>;
const DAILY_LIMIT = 500;
const FEE_PERCENT = <?php echo json_encode($withdrawalFeePct); ?>;
const MIN_USDT = <?php echo json_encode($minWithdrawal); ?>;
const WITHDRAWAL_VIP_RESTRICTED = <?php echo $withdrawalVipRestricted ? 'true' : 'false'; ?>;
const CRAW_THRESHOLD = 0.10;
let usedToday = 0;

/* Reveal observer */
(function(){
  var obs=new IntersectionObserver(function(entries){
    entries.forEach(function(e){if(e.isIntersecting){e.target.classList.add('vis');obs.unobserve(e.target);}});
  },{threshold:0.06,rootMargin:'0px 0px -20px 0px'});
  document.querySelectorAll('[data-reveal]').forEach(function(el){obs.observe(el);});
})();

async function loadLimits(){
  try{
    var r=await fetch('../api/get_withdrawal_limits.php',{headers:{'Authorization':'Bearer '+token}});
    var d=await r.json();
    if(d.success) usedToday=parseFloat(d.used_today??0);
  }catch(e){}
}

function updateFee(){
  var amt=parseFloat(document.getElementById('amount').value)||0;
  var fee=amt*FEE_PERCENT/100,asset=document.getElementById('network').value==='BNB'?'BNB':'USDT';
  var digits=asset==='BNB'?6:2;
  document.getElementById('requestedVal').textContent=amt>0?amt.toFixed(digits)+' '+asset:'—';
  document.getElementById('feeVal').textContent=amt>0?fee.toFixed(asset==='BNB'?6:2)+' '+asset:'—';
  document.getElementById('receiveVal').textContent=amt>0?Math.max(0,amt-fee).toFixed(digits)+' '+asset:'—';
}
function selectWithdrawalNetwork(button){
  document.querySelectorAll('.withdraw-network').forEach(function(el){el.classList.remove('active');el.setAttribute('aria-checked','false');});
  button.classList.add('active');button.setAttribute('aria-checked','true');
  document.getElementById('network').value=button.dataset.network;
  updateAssetUi();updateFee();
  document.getElementById('walletAddr').placeholder='Enter destination address for '+button.querySelector('.wn-chain').textContent;
}
function updateAssetUi(){var a=document.getElementById('network').value==='BNB'?'BNB':'USDT';document.getElementById('assetLabel').textContent=a;document.getElementById('amountUnit').textContent=a;}
function setAmount(v){ document.getElementById('amount').value=v; updateFee(); }
function setMax(){
  var avail=Math.min(TOTAL_BAL,DAILY_LIMIT-usedToday);
  document.getElementById('amount').value=Math.max(0,avail).toFixed(2);
  updateFee();
}

function closeModal(){ document.getElementById('modalOverlay').classList.remove('open'); document.body.style.overflow=''; }
function openSupportModal(){ document.getElementById('supportOverlay').classList.add('open'); document.body.style.overflow='hidden'; }
function closeSupportModal(){ document.getElementById('supportOverlay').classList.remove('open'); document.body.style.overflow=''; }
function openEligibilityModal(){ document.getElementById('eligibilityOverlay').classList.add('open'); document.body.style.overflow='hidden'; }
function closeEligibilityModal(){ document.getElementById('eligibilityOverlay').classList.remove('open'); document.body.style.overflow=''; }

async function openConfirm(){
  if(WITHDRAWAL_VIP_RESTRICTED){ openEligibilityModal(); return; }
  var addr=document.getElementById('walletAddr').value.trim();
  var rawVal=document.getElementById('amount').value.trim();
  var amt=rawVal===''?NaN:Number(rawVal);
  var net=document.getElementById('network').value;

  if(!addr){ showOverlayToast('💳','Please enter your wallet address'); return; }
  if(rawVal===''||isNaN(amt)||amt<=0){ showOverlayToast('💵','Please enter a withdrawal amount'); return; }
  var minimum=MIN_USDT;
  if(amt<minimum){ showOverlayToast('⚠️','Amount is below the minimum for this asset'); return; }
  if(TOTAL_BAL<minimum){ showOverlayToast('⚠️','Balance is below the minimum withdrawal'); return; }
  if(amt>TOTAL_BAL){ showOverlayToast('⚠️','Insufficient balance. Available: <strong>$'+TOTAL_BAL.toFixed(2)+'</strong>'); return; }

  /* PHASE A9: the CRAW task-gating requirement has been retired — it
     previously redirected any withdrawal over 10% of total deposited to
     a task flow (api/enter_craw_mode.php) whose backing columns no
     longer exist, which made every such withdrawal attempt un-completable
     regardless of the user's real balance/eligibility. Withdrawals are
     now gated only by the real, server-enforced checks in
     api/submit_withdrawal.php (balance, min amount, daily limit, CSRF). */

  var fee=amt*FEE_PERCENT/100;
  var receive=Math.round((amt-fee)*100)/100;
  if(receive<=0){ showOverlayToast('⚠️','Amount too low after fees'); return; }

  document.getElementById('mNet').textContent     = net+' — '+(net==='BNB'?'BNB':'USDT');
  document.getElementById('mAddr').textContent    = addr;
  document.getElementById('mAmt').textContent     = '$'+amt.toFixed(2);
  document.getElementById('mFee').textContent     = '$'+fee.toFixed(2);
  document.getElementById('mReceive').textContent = '$'+receive.toFixed(2)+' USDT';
  document.getElementById('modalOverlay').classList.add('open');
  document.body.style.overflow='hidden';
}

async function submitWithdrawal(){
  var addr=document.getElementById('walletAddr').value.trim();
  var amt=parseFloat(document.getElementById('amount').value);
  var net=document.getElementById('network').value;
  closeModal(); setBtnLoading(true);
  try{
    var r=await fetch('../api/submit_withdrawal.php',{
      method:'POST',
      headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},
      credentials:'same-origin',
      body:JSON.stringify({network:net,wallet_address:addr,amount:amt,currency:net==='BNB'?'BNB':'USDT',csrf_token:CSRF_TOKEN})
    });
    var d=await r.json();
    if(d.success){
      document.getElementById('amount').value='';
      document.getElementById('walletAddr').value='';
      usedToday+=amt;
      showOverlayToast('✅','Withdrawal submitted successfully!');
      setTimeout(function(){ window.location.href='dashboard.php'; },2800);
    }else{
      if((d.message||'').indexOf('minimum VIP 2 membership')!==-1) openEligibilityModal();
      else showOverlayToast('❌',d.message||'Withdrawal failed. Please try again.');
    }
  }catch(e){
    showOverlayToast('❌','Network error. Please try again.');
  }finally{ setBtnLoading(false); }
}

function setBtnLoading(on){
  var btn=document.getElementById('submitBtn'); if(!btn)return;
  var sp=document.getElementById('btnSpin'); var ic=document.getElementById('btnIc');
  btn.disabled=on;
  sp.style.display=on?'block':'none';
  ic.style.display=on?'none':'inline';
}

var _ot;
function showOverlayToast(icon,msg){
  var t=document.getElementById('toastOverlay');
  document.getElementById('toastOverlayIcon').textContent=icon;
  document.getElementById('toastOverlayMsg').innerHTML=msg;
  t.classList.add('show'); clearTimeout(_ot);
  _ot=setTimeout(function(){ t.classList.remove('show'); },3500);
}


document.addEventListener('DOMContentLoaded',function(){ loadLimits(); updateFee(); });
document.addEventListener('keydown',function(e){ if(e.key==='Escape'){ closeModal(); closeSupportModal(); closeEligibilityModal(); } });
</script>

<?php include 'support-widget.php'; ?>
</body>
</html>
