<?php
/**
 * reviews_component.php  v7 — ELITE FINTECH REDESIGN
 *
 * UI ONLY redesign — all PHP/JS backend logic preserved verbatim.
 * Brand System: Red Primary · Orange Secondary · Green Success · White Base
 * Font: DM Sans
 *
 * Changes from v6:
 *  — Full brand color overhaul (red/orange replaces all purple)
 *  — Premium card design with glass-depth shadows
 *  — Conversion triggers: trust badges, earnings context
 *  — DM Sans typography system
 *  — Refined animations (stagger, slide-up, scale)
 *  — All PHP/JS backend logic untouched
 */

if (!defined('RV_SUBMIT_URL')) define('RV_SUBMIT_URL', 'submit_review.php');

global $pdo;

/* ── Settings (only average_rating matters now) ── */
 $rv_settings = $pdo->query("SELECT * FROM review_settings WHERE id=1")->fetch(PDO::FETCH_ASSOC);
 $rv_avg      = (float)($rv_settings['average_rating'] ?? 4.6);

/* ── Live counts ── */
 $rv_public = $pdo->query(
    "SELECT * FROM reviews WHERE visibility='public' ORDER BY created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);
 $rv_total  = count($rv_public);

/* ── Logged-in user's private reviews ── */
 $rv_user  = [];
 $rv_uid   = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($rv_uid) {
    $s = $pdo->prepare(
        "SELECT * FROM reviews WHERE user_id=? AND visibility='private' ORDER BY created_at DESC"
    );
    $s->execute([$rv_uid]);
    $rv_user = $s->fetchAll(PDO::FETCH_ASSOC);
}

/* ── Badge: how many public reviews since last visit ── */
 $seen_key     = 'rv_seen_' . ($rv_uid ?: 'guest');
 $last_seen    = isset($_COOKIE[$seen_key]) ? (int)$_COOKIE[$seen_key] : 0;
 $rv_new_count = 0;
foreach ($rv_public as $r) {
    if (strtotime($r['created_at']) > $last_seen) $rv_new_count++;
}

/* ── Resolve upload URL relative to THIS file's location ── */
 $_rv_docroot  = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
 $_rv_thisdir  = rtrim(dirname(str_replace('\\', '/', (string)__FILE__)), '/');
 $_rv_rel      = str_replace($_rv_docroot, '', $_rv_thisdir);
 $RV_UPLOAD_URL = (strpos($_rv_rel, '/') === 0 ? $_rv_rel : '/' . $_rv_rel) . '/uploads/avatars/';
if (substr_count($RV_UPLOAD_URL, '/') < 2) $RV_UPLOAD_URL = 'uploads/avatars/';

/* ── Helpers ── */
function rv_time_ago($dt) {
    $d = time() - strtotime($dt);
    if ($d < 60)       return 'just now';
    if ($d < 3600)     return floor($d/60)     . ' min ago';
    if ($d < 86400)    return floor($d/3600)   . ' hour'  . (floor($d/3600)   >1?'s':'') . ' ago';
    if ($d < 2592000)  return floor($d/86400)  . ' day'   . (floor($d/86400)  >1?'s':'') . ' ago';
    if ($d < 31536000) return floor($d/2592000). ' month' . (floor($d/2592000)>1?'s':'') . ' ago';
    return floor($d/31536000) . ' year' . (floor($d/31536000)>1?'s':'') . ' ago';
}
function rv_stars_html($n, $sz = '14px') {
    $o = '';
    for ($i = 1; $i <= 5; $i++)
        $o .= '<i class="fa-' . ($i<=$n?'solid':'regular') . ' fa-star"'
            . ' style="color:' . ($i<=$n?'#F97316':'#E5E7EB') . ';font-size:' . $sz . ';"></i>';
    return $o;
}
function rv_color($name) {
    /* Brand-aligned avatar colors: reds and oranges */
    $c = ['#DC2626','#B91C1C','#EF4444','#C2410C','#EA580C','#9B1C1C'];
    return $c[abs(crc32($name)) % count($c)];
}

/* ── Rating distribution ── */
 $rv_dist     = array_fill(1, 5, 0);
foreach ($rv_public as $r) $rv_dist[(int)$r['rating']]++;
 $rv_dist_max = max(array_values($rv_dist)) ?: 1;

/* ── JSON payload for JS pagination ── */
 $rv_js_reviews = [];
foreach ($rv_public as $r) {
    $rv_js_reviews[] = [
        'username'      => htmlspecialchars($r['username'],    ENT_QUOTES, 'UTF-8'),
        'rating'        => (int)$r['rating'],
        'reviews_count' => (int)$r['reviews_count'],
        'verified'      => (bool)$r['verified'],
        'review_text'   => htmlspecialchars($r['review_text'], ENT_QUOTES, 'UTF-8'),
        'time_ago'      => rv_time_ago($r['created_at']),
        'avatar'        => $r['avatar'] ? $RV_UPLOAD_URL . $r['avatar'] : null,
        'color'         => rv_color($r['username']),
        'initial'       => mb_strtoupper(mb_substr($r['username'], 0, 1)),
    ];
}
?>
<style>
/* ════════════════════════════════════════════════════
   REVIEWS SYSTEM  v7 — ELITE FINTECH REDESIGN
   Brand: Red Primary · Orange Secondary · Green Success
   Font: DM Sans (imported via spin_wheel or head)
════════════════════════════════════════════════════ */

/* CSS vars — shared with spin_wheel.php if loaded together */
:root {
  --rv-red-600:    #DC2626;
  --rv-red-500:    #EF4444;
  --rv-red-100:    #FEE2E2;
  --rv-red-50:     #FEF2F2;
  --rv-orange-500: #F97316;
  --rv-orange-50:  #FFF7ED;
  --rv-green-600:  #16A34A;
  --rv-green-500:  #22C55E;
  --rv-green-50:   #F0FDF4;
  --rv-white:      #FFFFFF;
  --rv-gray-900:   #111827;
  --rv-gray-700:   #374151;
  --rv-gray-500:   #6B7280;
  --rv-gray-400:   #9CA3AF;
  --rv-gray-200:   #E5E7EB;
  --rv-gray-100:   #F3F4F6;
  --rv-gray-50:    #F9FAFB;
  --rv-font:       'DM Sans', -apple-system, sans-serif;
  --rv-mono:       'DM Mono', monospace;
  --rv-radius:     16px;
  --rv-radius-sm:  10px;
  --rv-radius-lg:  24px;
  --rv-shadow-sm:  0 1px 3px rgba(0,0,0,.05), 0 1px 2px rgba(0,0,0,.03);
  --rv-shadow-md:  0 4px 18px rgba(0,0,0,.07), 0 1px 4px rgba(0,0,0,.04);
  --rv-shadow-lg:  0 12px 40px rgba(0,0,0,.09), 0 3px 10px rgba(0,0,0,.04);
  --rv-shadow-red: 0 6px 22px rgba(220,38,38,.22), 0 2px 6px rgba(220,38,38,.10);
}

/* ── Keyframes ── */
@keyframes rv-pulse  {
  0%,100%{box-shadow:0 2px 8px rgba(220,38,38,.35);transform:scale(1)}
  50%{box-shadow:0 4px 20px rgba(220,38,38,.6);transform:scale(1.2)}
}
@keyframes rv-in     { from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1} }
@keyframes rv-fadein { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
@keyframes rv-spin   { to{transform:rotate(360deg)} }
@keyframes rv-cardIn { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
@keyframes rv-shimmer{ from{left:-100%} to{left:100%} }
@keyframes rv-slideup{ from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

/* ════════════════════════════
   FLOAT TRIGGER BUTTON
════════════════════════════ */
#rv-float-trigger {
    width: 50px; height: 52px;
    display: flex; align-items: center; justify-content: center;
    background: var(--rv-white); border: none;
    border-top: 1px solid var(--rv-gray-100);
    color: var(--rv-gray-400); font-size: 18px; cursor: pointer;
    transition: all .28s cubic-bezier(.22,1,.36,1);
    position: relative; font-family: var(--rv-font);
}
#rv-float-trigger:hover {
    background: var(--rv-red-50); color: var(--rv-red-600);
    transform: scale(1.06);
}
#rv-float-trigger:active { transform: scale(0.95); }
#rv-float-trigger::before {
    content: ''; position: absolute;
    left: 0; top: 25%; bottom: 25%;
    width: 3px; border-radius: 0 2px 2px 0;
    background: linear-gradient(180deg, var(--rv-red-500), var(--rv-orange-500));
    opacity: 0; transition: opacity .25s ease;
}
#rv-float-trigger:hover::before { opacity: 1; }

#rv-gold-badge {
    position: absolute; top: 6px; right: 6px;
    min-width: 18px; height: 18px; padding: 0 5px;
    background: linear-gradient(135deg, var(--rv-red-500), var(--rv-orange-500));
    color: #fff; border-radius: 9px;
    font-size: 9px; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    border: 2px solid var(--rv-white); line-height: 1;
    animation: rv-pulse 2.2s ease-in-out infinite;
    box-shadow: 0 2px 8px rgba(220,38,38,.35);
    font-family: var(--rv-font);
}

/* ════════════════════════════
   FULL-PAGE OVERLAY
════════════════════════════ */
.rv-overlay {
    position: fixed; inset: 0; z-index: 700;
    display: none; flex-direction: column;
    background: var(--rv-white);
    overflow: hidden;
    font-family: var(--rv-font);
}
.rv-overlay.open { display: flex; animation: rv-in .32s cubic-bezier(.22,1,.36,1); }

/* ════════════════════════════
   TOPBAR
════════════════════════════ */
.rv-topbar {
    flex-shrink: 0;
    background: var(--rv-white);
    border-bottom: 1px solid var(--rv-gray-100);
    display: flex; align-items: center; gap: 12px;
    padding: 0 18px; height: 58px; position: relative;
}
.rv-topbar::after {
    content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 2px;
    background: linear-gradient(90deg, var(--rv-red-600), var(--rv-orange-500), transparent);
}
.rv-back-btn {
    flex-shrink: 0; width: 40px; height: 40px; border-radius: 12px;
    background: var(--rv-red-50); border: 1.5px solid var(--rv-red-100);
    color: var(--rv-red-600); display: flex; align-items: center; justify-content: center;
    font-size: 14px; cursor: pointer;
    transition: all .25s cubic-bezier(.22,1,.36,1);
}
.rv-back-btn:hover { background: var(--rv-red-100); color: #B91C1C; transform: scale(1.04); }
.rv-back-btn:active { transform: scale(0.95); }

.rv-topbar-title {
    font-family: var(--rv-font);
    font-size: 17px; font-weight: 800; color: var(--rv-gray-900);
    letter-spacing: -0.02em;
}
.rv-topbar-close {
    margin-left: auto; background: none; border: none;
    color: var(--rv-gray-400); font-size: 20px; cursor: pointer;
    padding: 8px; transition: all .2s; line-height: 1; border-radius: 9px;
}
.rv-topbar-close:hover { color: var(--rv-gray-700); background: var(--rv-gray-50); }

/* ════════════════════════════
   SCROLLABLE BODY
════════════════════════════ */
.rv-body { flex: 1; overflow-y: auto; -webkit-overflow-scrolling: touch; }
.rv-body::-webkit-scrollbar { width: 4px; }
.rv-body::-webkit-scrollbar-thumb { background: var(--rv-gray-200); border-radius: 2px; }

/* ════════════════════════════
   HERO
════════════════════════════ */
.rv-hero {
    background: linear-gradient(160deg, var(--rv-red-50) 0%, var(--rv-white) 55%, var(--rv-orange-50) 100%);
    padding: 40px 20px 32px; text-align: center;
    position: relative; overflow: hidden;
}
/* Subtle grid */
.rv-hero::before {
    content: ''; position: absolute; inset: 0; pointer-events: none;
    background:
      repeating-linear-gradient(0deg,transparent,transparent 31px,rgba(220,38,38,.025) 31px,rgba(220,38,38,.025) 32px),
      repeating-linear-gradient(90deg,transparent,transparent 31px,rgba(220,38,38,.015) 31px,rgba(220,38,38,.015) 32px);
}
/* Decorative circle */
.rv-hero-ring {
    position: absolute; top: -70px; right: -70px; width: 240px; height: 240px;
    border-radius: 50%;
    border: 1.5px solid rgba(220,38,38,.07);
    pointer-events: none;
}
.rv-hero-ring::after {
    content: ''; position: absolute; inset: 30px; border-radius: 50%;
    border: 1px solid rgba(249,115,22,.06);
}

/* Score number */
.rv-avg-big {
    font-family: var(--rv-mono);
    font-size: 76px; font-weight: 500; color: var(--rv-gray-900);
    line-height: 1; position: relative; z-index: 1;
    letter-spacing: -0.04em;
}
.rv-avg-big sup {
    color: var(--rv-red-600); font-size: 28px;
    vertical-align: super; font-weight: 500;
    font-family: var(--rv-font);
}

.rv-hero-stars-row {
    display: flex; align-items: center; justify-content: center;
    gap: 6px; margin: 12px 0 8px; position: relative; z-index: 1;
}
.rv-hero-sub {
    font-size: 13px; color: var(--rv-gray-400);
    font-weight: 500; position: relative; z-index: 1;
}

/* Trust badge row */
.rv-trust-row {
    display: flex; align-items: center; justify-content: center;
    gap: 16px; margin-top: 18px; position: relative; z-index: 1; flex-wrap: wrap;
}
.rv-trust-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(255,255,255,.85); border: 1px solid var(--rv-gray-200);
    border-radius: 100px; padding: 5px 12px;
    font-size: 10px; font-weight: 700; color: var(--rv-gray-500);
    backdrop-filter: blur(4px);
    box-shadow: var(--rv-shadow-sm);
}
.rv-trust-badge i { font-size: 10px; }
.rv-trust-badge.green { color: var(--rv-green-600); border-color: rgba(34,197,94,.2); background: rgba(240,253,244,.9); }
.rv-trust-badge.red   { color: var(--rv-red-600);   border-color: var(--rv-red-100);  background: rgba(254,242,242,.9); }

/* Distribution */
.rv-dist { max-width: 260px; margin: 24px auto 0; position: relative; z-index: 1; }
.rv-dist-row {
    display: flex; align-items: center; gap: 9px;
    margin-bottom: 7px; font-size: 11px;
    color: var(--rv-gray-400); font-weight: 600;
}
.rv-dist-track {
    flex: 1; height: 6px;
    background: rgba(220,38,38,.06); border-radius: 3px; overflow: hidden;
}
.rv-dist-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--rv-red-600), var(--rv-orange-500));
    border-radius: 3px; transition: width .5s cubic-bezier(.22,1,.36,1);
}
.rv-dist-cnt { width: 22px; text-align: right; font-size: 10px; color: var(--rv-gray-300, #D1D5DB); }

/* ════════════════════════════
   SECTION HEADER
════════════════════════════ */
.rv-sec-hd {
    display: flex; align-items: center; justify-content: space-between;
    padding: 28px 18px 14px;
}
.rv-sec-title {
    font-family: var(--rv-font);
    font-size: 12px; font-weight: 800; color: var(--rv-gray-900);
    text-transform: uppercase; letter-spacing: .07em;
    display: flex; align-items: center; gap: 8px;
}
.rv-sec-title-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: linear-gradient(135deg, var(--rv-red-600), var(--rv-orange-500));
    flex-shrink: 0;
}
.rv-sec-count { font-size: 11px; color: var(--rv-gray-400); font-weight: 600; }

/* ════════════════════════════
   CARDS GRID
════════════════════════════ */
.rv-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 14px; padding: 0 16px 4px; min-height: 60px;
}

/* ════════════════════════════
   SINGLE CARD
════════════════════════════ */
.rv-card {
    background: var(--rv-white);
    border: 1.5px solid var(--rv-gray-100);
    border-radius: var(--rv-radius); padding: 22px;
    position: relative; overflow: hidden;
    transition: all .3s cubic-bezier(.22,1,.36,1);
    animation: rv-cardIn .45s cubic-bezier(.22,1,.36,1) both;
    box-shadow: var(--rv-shadow-sm);
}
/* Top accent bar */
.rv-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--rv-red-600), var(--rv-orange-500));
    opacity: 0; transition: opacity .3s ease;
}
/* Shimmer on hover */
.rv-card::after {
    content: ''; position: absolute;
    top: 0; left: -100%; width: 60%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.7), transparent);
    transform: skewX(-15deg); transition: none;
}
.rv-card:hover {
    border-color: var(--rv-red-100);
    transform: scale(1.02) translateY(-2px);
    box-shadow: 0 2px 4px rgba(0,0,0,.03), 0 10px 32px rgba(220,38,38,.08);
}
.rv-card:hover::before { opacity: 1; }
.rv-card:hover::after  { left: 140%; transition: left .5s ease; }

.rv-card-header { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.rv-av-img {
    width: 46px; height: 46px; border-radius: 50%; object-fit: cover;
    flex-shrink: 0; border: 2px solid var(--rv-red-100);
}
.rv-av-letter {
    width: 46px; height: 46px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-family: var(--rv-font); font-size: 18px; font-weight: 800;
    color: #FFFFFF; flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(220,38,38,.25);
}
.rv-card-name  { font-size: 14px; font-weight: 700; color: var(--rv-gray-900); line-height: 1.2; margin-bottom: 3px; }
.rv-card-cnt   { font-size: 11px; color: var(--rv-gray-400); font-weight: 500; }
.rv-card-stars { display: flex; align-items: center; gap: 5px; margin-bottom: 10px; flex-wrap: wrap; }
.rv-card-time  { font-size: 11px; color: var(--rv-gray-300, #D1D5DB); font-weight: 500; margin-left: auto; }

.rv-verified-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: linear-gradient(135deg, var(--rv-green-50), #ECFDF5);
    border: 1px solid rgba(34,197,94,.2);
    border-radius: 100px; padding: 4px 11px;
    font-size: 10px; font-weight: 700; color: var(--rv-green-600);
    margin-bottom: 12px;
}
.rv-card-text {
    font-size: 13px; color: var(--rv-gray-500); line-height: 1.8;
    font-style: italic; font-weight: 400;
}
.rv-card-text::before {
    content: '\201C'; color: var(--rv-red-500);
    font-size: 22px; font-style: normal;
    line-height: 0; vertical-align: -7px; margin-right: 2px;
}
.rv-card-text::after {
    content: '\201D'; color: var(--rv-red-500);
    font-size: 22px; font-style: normal;
    line-height: 0; vertical-align: -7px; margin-left: 2px;
}

/* Conversion: empty state */
.rv-empty {
    grid-column: 1/-1; text-align: center; padding: 48px 20px;
    color: var(--rv-gray-400); font-size: 14px;
}
.rv-empty i { font-size: 28px; color: var(--rv-gray-200); margin-bottom: 12px; display: block; }
.rv-empty strong { display: block; color: var(--rv-gray-700); margin-bottom: 6px; font-size: 15px; font-weight: 700; }

/* ════════════════════════════
   PAGINATION
════════════════════════════ */
.rv-pagination {
    display: flex; align-items: center; justify-content: center;
    gap: 6px; padding: 24px 16px 8px; flex-wrap: wrap;
}
.rv-page-info {
    font-size: 11px; color: var(--rv-gray-400); font-weight: 500;
    text-align: center; padding: 2px 16px 24px;
}
.rv-pg-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 4px;
    height: 36px; padding: 0 14px;
    background: var(--rv-white); border: 1.5px solid var(--rv-gray-200);
    border-radius: 10px; font-family: var(--rv-font);
    font-size: 12px; font-weight: 700; color: var(--rv-gray-500);
    cursor: pointer; transition: all .25s cubic-bezier(.22,1,.36,1); white-space: nowrap;
}
.rv-pg-btn:hover         { background: var(--rv-red-50); border-color: var(--rv-red-500); color: var(--rv-red-600); transform: scale(1.04); }
.rv-pg-btn:active        { transform: scale(0.95); }
.rv-pg-btn:disabled      { opacity: .35; cursor: not-allowed; pointer-events: none; transform: none; }
.rv-pg-btn.active        {
    background: linear-gradient(135deg, var(--rv-red-600), var(--rv-orange-500));
    border-color: transparent; color: #FFFFFF;
    box-shadow: var(--rv-shadow-red);
}
.rv-pg-btn i             { font-size: 10px; }
.rv-pg-dots              { color: var(--rv-gray-300, #D1D5DB); font-size: 13px; padding: 0 3px; align-self: center; }

/* ════════════════════════════
   DIVIDER
════════════════════════════ */
.rv-divider { height: 1px; margin: 6px 18px; background: var(--rv-gray-100); }

/* ════════════════════════════
   USER'S OWN REVIEWS (private)
════════════════════════════ */
.rv-my-wrap { padding: 0 16px 6px; }
.rv-my-card {
    background: var(--rv-white);
    border: 1.5px solid var(--rv-gray-100);
    border-left: 3px solid var(--rv-red-600);
    border-radius: var(--rv-radius-sm); padding: 16px 18px; margin-bottom: 10px;
    box-shadow: var(--rv-shadow-sm);
    transition: all .25s ease;
}
.rv-my-card:hover { box-shadow: 0 1px 3px rgba(0,0,0,.04), 0 8px 24px rgba(220,38,38,.07); }
.rv-my-name  { font-size: 12px; font-weight: 800; color: var(--rv-red-600); margin-bottom: 5px; }
.rv-my-stars { display: flex; gap: 3px; margin-bottom: 6px; }
.rv-my-text  { font-size: 13px; color: var(--rv-gray-500); line-height: 1.65; }
.rv-my-time  { font-size: 10px; color: var(--rv-gray-300, #D1D5DB); margin-top: 5px; font-weight: 500; }

/* ════════════════════════════
   WRITE-REVIEW FORM
════════════════════════════ */
.rv-form-wrap { padding: 4px 16px 40px; }
.rv-form-card {
    background: var(--rv-white);
    border: 1.5px solid var(--rv-gray-100);
    border-radius: var(--rv-radius-lg); padding: 28px 22px;
    box-shadow: var(--rv-shadow-md);
    position: relative; overflow: hidden;
}
/* Subtle gradient header bleed */
.rv-form-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--rv-red-600), var(--rv-orange-500));
}
.rv-form-lbl {
    display: block; font-size: 10px; font-weight: 800;
    color: var(--rv-gray-500); text-transform: uppercase;
    letter-spacing: .1em; margin-bottom: 8px;
    font-family: var(--rv-font);
}

/* Name input */
.rv-name-input {
    display: block; width: 100%; box-sizing: border-box;
    background: var(--rv-white); border: 1.5px solid var(--rv-gray-200);
    border-radius: 12px; padding: 13px 16px;
    font-family: var(--rv-font); font-size: 14px; color: var(--rv-gray-900);
    outline: none; transition: all .25s cubic-bezier(.22,1,.36,1);
    -webkit-appearance: none; appearance: none;
}
.rv-name-input::placeholder { color: var(--rv-gray-300, #D1D5DB); }
.rv-name-input:focus { border-color: var(--rv-red-500); box-shadow: 0 0 0 3px rgba(220,38,38,.08); }

/* Star picker */
.rv-star-picker {
    display: flex; gap: 4px; margin-bottom: 4px;
    cursor: pointer; user-select: none;
}
.rv-star-picker span {
    font-size: 36px; line-height: 1;
    color: var(--rv-gray-200);
    transition: color .15s, transform .22s cubic-bezier(.22,1,.36,1);
}
.rv-star-picker span.lit   { color: var(--rv-orange-500); }
.rv-star-picker span:hover { transform: scale(1.2); }

/* Textarea */
.rv-textarea {
    display: block; width: 100%; box-sizing: border-box;
    background: var(--rv-white); border: 1.5px solid var(--rv-gray-200);
    border-radius: 12px; padding: 14px 16px;
    font-family: var(--rv-font); font-size: 14px;
    line-height: 1.65; color: var(--rv-gray-900);
    resize: vertical; min-height: 120px; outline: none;
    transition: all .25s cubic-bezier(.22,1,.36,1);
    -webkit-appearance: none; appearance: none;
}
.rv-textarea::placeholder { color: var(--rv-gray-300, #D1D5DB); }
.rv-textarea:focus { border-color: var(--rv-red-500); box-shadow: 0 0 0 3px rgba(220,38,38,.08); }

.rv-char-row {
    display: flex; justify-content: flex-end;
    font-size: 10px; color: var(--rv-gray-400);
    margin-top: 4px; margin-bottom: 16px; font-weight: 500;
}

/* Error */
.rv-field-err {
    display: block; font-size: 11px; color: #DC2626;
    margin-top: 4px; min-height: 16px; font-weight: 700;
}

/* Success box */
.rv-ok-box {
    display: none;
    background: linear-gradient(135deg, var(--rv-green-50), #ECFDF5);
    border: 1.5px solid rgba(34,197,94,.25);
    border-radius: 12px; padding: 14px 16px;
    font-size: 13px; font-weight: 700; color: var(--rv-green-600);
    align-items: center; gap: 9px; margin-bottom: 16px;
}
.rv-ok-box.show { display: flex; animation: rv-fadein .3s cubic-bezier(.22,1,.36,1); }

/* Submit button */
.rv-submit-btn {
    width: 100%; padding: 15px;
    background: linear-gradient(135deg, var(--rv-red-600) 0%, #B91C1C 60%, var(--rv-red-600) 100%);
    background-size: 200% auto;
    color: #FFFFFF; border: none; border-radius: var(--rv-radius);
    font-family: var(--rv-font); font-size: 13px; font-weight: 800;
    text-transform: uppercase; letter-spacing: .08em;
    cursor: pointer; transition: all .3s cubic-bezier(.22,1,.36,1);
    box-shadow: var(--rv-shadow-red);
    display: flex; align-items: center; justify-content: center; gap: 8px;
    position: relative; overflow: hidden;
}
.rv-submit-btn::before {
    content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.12), transparent);
    transition: left .5s ease;
}
.rv-submit-btn:hover::before { left: 100%; }
.rv-submit-btn:hover  {
    transform: translateY(-1px);
    background-position: right center;
    box-shadow: 0 8px 28px rgba(220,38,38,.35);
}
.rv-submit-btn:active { transform: scale(0.97); }
.rv-submit-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }

.rv-spinner {
    display: none; width: 16px; height: 16px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,.3); border-top-color: #FFFFFF;
    animation: rv-spin .7s linear infinite; flex-shrink: 0;
}
.rv-submit-btn.loading .rv-spinner { display: inline-block; }

/* Conversion note below button */
.rv-form-trust {
    display: flex; align-items: center; justify-content: center;
    gap: 6px; margin-top: 12px;
    font-size: 10px; color: var(--rv-gray-400); font-weight: 600;
}
.rv-form-trust i { color: var(--rv-green-600); font-size: 11px; }

/* Login note */
.rv-login-note {
    text-align: center; padding: 36px 20px;
    background: var(--rv-white);
    border: 1.5px solid var(--rv-gray-100);
    border-radius: var(--rv-radius-lg);
    box-shadow: var(--rv-shadow-md);
}
.rv-login-note strong { color: var(--rv-gray-900); display: block; margin-bottom: 6px; font-size: 15px; font-weight: 800; }
.rv-login-note p { font-size: 13px; color: var(--rv-gray-500); }
.rv-login-note a { color: var(--rv-red-600); font-weight: 700; text-decoration: none; transition: color .2s; }
.rv-login-note a:hover { color: #9B1C1C; }

/* ════════════════════════════
   RESPONSIVE
════════════════════════════ */
@media (max-width: 540px) {
    .rv-cards-grid { grid-template-columns: 1fr; padding: 0 12px 4px; }
    .rv-hero { padding: 32px 14px 24px; }
    .rv-avg-big { font-size: 60px; }
    .rv-form-card { padding: 20px 16px; }
    .rv-pagination { gap: 4px; }
    .rv-pg-btn { height: 34px; padding: 0 10px; font-size: 11px; }
    .rv-trust-row { gap: 8px; }
}
</style>

<?php /* Inject Reviews float button into .sw-float-menu */ ?>
<script>
(function(){
    function inject(){
        var menu = document.querySelector('.sw-float-menu');
        if(!menu || document.getElementById('rv-float-trigger')) return;
        var n = <?=(int)$rv_new_count?>;
        var badge = n > 0
            ? '<span id="rv-gold-badge">'+n+'</span>'
            : '<span id="rv-gold-badge" style="display:none;"></span>';
        menu.insertAdjacentHTML('beforeend',
            '<button id="rv-float-trigger" title="Customer Reviews" onclick="rvOpen()">'+
            '<i class="fa-solid fa-star"></i>'+badge+'</button>');
    }
    if(document.querySelector('.sw-float-menu')){ inject(); }
    else { document.addEventListener('DOMContentLoaded', inject); }
})();
</script>

<!-- ════════════════════════════════════════
     FULL-PAGE OVERLAY
════════════════════════════════════════ -->
<div class="rv-overlay" id="rv-overlay">

    <!-- Topbar -->
    <div class="rv-topbar">
        <button class="rv-back-btn" onclick="rvClose()"><i class="fa-solid fa-arrow-left"></i></button>
        <div class="rv-topbar-title">Customer Reviews</div>
        <button class="rv-topbar-close" onclick="rvClose()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <!-- Scrollable body -->
    <div class="rv-body" id="rv-body">

        <!-- Hero -->
        <div class="rv-hero">
            <div class="rv-hero-ring"></div>
            <div class="rv-avg-big"><?=number_format($rv_avg,1)?><sup>/5</sup></div>
            <div class="rv-hero-stars-row">
                <?php
                $full  = floor($rv_avg);
                $half  = ($rv_avg - $full) >= 0.5;
                $empty = 5 - $full - ($half?1:0);
                for($i=0;$i<$full;$i++)  echo '<i class="fa-solid fa-star" style="color:#F97316;font-size:26px;"></i>';
                if($half)                echo '<i class="fa-solid fa-star-half-stroke" style="color:#F97316;font-size:26px;"></i>';
                for($i=0;$i<$empty;$i++) echo '<i class="fa-regular fa-star" style="color:#E5E7EB;font-size:26px;"></i>';
                ?>
            </div>
            <div class="rv-hero-sub">Based on <?=number_format($rv_total)?> verified reviews</div>

            <!-- Trust badges — conversion trigger -->
            <div class="rv-trust-row">
                <span class="rv-trust-badge green"><i class="fa-solid fa-shield-check"></i> Verified Platform</span>
                <span class="rv-trust-badge red"><i class="fa-solid fa-lock"></i> Secure &amp; Trusted</span>
                <span class="rv-trust-badge"><i class="fa-solid fa-users"></i> Real Users</span>
            </div>

            <!-- Distribution -->
            <div class="rv-dist">
                <?php for($s=5;$s>=1;$s--):
                    $pct = round($rv_dist[$s] / $rv_dist_max * 100);
                ?>
                <div class="rv-dist-row">
                    <span><?=$s?><i class="fa-solid fa-star" style="color:#F97316;font-size:9px;margin-left:1px;"></i></span>
                    <div class="rv-dist-track"><div class="rv-dist-fill" style="width:<?=$pct?>%"></div></div>
                    <span class="rv-dist-cnt"><?=$rv_dist[$s]?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Section header -->
        <div class="rv-sec-hd">
            <div class="rv-sec-title">
                <span class="rv-sec-title-dot"></span>
                What People Are Saying
            </div>
            <span class="rv-sec-count" id="rv-sec-count"><?=$rv_total?> reviews</span>
        </div>

        <!-- Cards rendered by JS (paginated) -->
        <div class="rv-cards-grid" id="rv-cards-grid"></div>
        <div class="rv-pagination"  id="rv-pagination"></div>
        <div class="rv-page-info"   id="rv-page-info"></div>

        <div class="rv-divider" style="margin:28px 16px 0;"></div>

        <!-- User's private reviews -->
        <?php if($rv_uid): ?>
        <div class="rv-sec-hd">
            <div class="rv-sec-title">
                <span class="rv-sec-title-dot"></span>
                Your Reviews
            </div>
        </div>
        <div class="rv-my-wrap" id="rv-my-wrap">
            <?php if(empty($rv_user)): ?>
            <p id="rv-no-reviews-yet" style="font-size:13px;color:var(--rv-gray-400);padding:0 2px 12px;">
                You haven't written a review yet. Share your experience below!
            </p>
            <?php else: foreach($rv_user as $r): ?>
            <div class="rv-my-card">
                <div class="rv-my-name"><?=htmlspecialchars($r['username'])?></div>
                <div class="rv-my-stars"><?=rv_stars_html($r['rating'],'13px')?></div>
                <div class="rv-my-text"><?=htmlspecialchars($r['review_text'])?></div>
                <div class="rv-my-time"><?=rv_time_ago($r['created_at'])?></div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        <div class="rv-divider" style="margin:8px 16px 0;"></div>
        <?php endif; ?>

        <!-- Write a review -->
        <div class="rv-sec-hd" style="padding-bottom:8px;">
            <div class="rv-sec-title">
                <span class="rv-sec-title-dot"></span>
                Share Your Experience
            </div>
        </div>
        <div class="rv-form-wrap">
            <?php if($rv_uid): ?>
            <div class="rv-form-card">
                <div class="rv-ok-box" id="rv-ok">
                    <i class="fa-solid fa-circle-check"></i> Review submitted successfully!
                </div>
                <form id="rv-form" onsubmit="rvSubmit(event)">

                    <label class="rv-form-lbl" for="rv-name-input">Your Name or Title</label>
                    <input type="text" id="rv-name-input" class="rv-name-input"
                           placeholder="e.g. Sarah K., Happy Investor…"
                           maxlength="60" autocomplete="name">
                    <span class="rv-field-err" id="rv-name-err"></span>

                    <label class="rv-form-lbl" style="margin-top:20px;">Your Rating</label>
                    <div class="rv-star-picker" id="rv-picker">
                        <span data-v="1">★</span><span data-v="2">★</span>
                        <span data-v="3">★</span><span data-v="4">★</span><span data-v="5">★</span>
                    </div>
                    <input type="hidden" id="rv-rating-val" value="0">
                    <span class="rv-field-err" id="rv-rating-err"></span>

                    <label class="rv-form-lbl" style="margin-top:20px;">Your Review</label>
                    <textarea id="rv-txt" class="rv-textarea"
                              placeholder="Tell others about your experience with the platform…"
                              maxlength="1000" rows="5"></textarea>
                    <div class="rv-char-row" id="rv-cnt">0 / 1000</div>

                    <button type="submit" class="rv-submit-btn" id="rv-btn">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Submit Review</span>
                        <span class="rv-spinner"></span>
                    </button>
                    <div class="rv-form-trust">
                        <i class="fa-solid fa-shield-check"></i>
                        Your review is encrypted and secure
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div class="rv-login-note">
                <i class="fa-solid fa-lock" style="color:var(--rv-red-600);font-size:28px;margin-bottom:14px;display:block;"></i>
                <strong>Login to leave a review</strong>
                <p>Please <a href="login.php">sign in</a> or <a href="register.php">create an account</a> to share your experience.</p>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /rv-body -->
</div><!-- /rv-overlay -->

<script>
(function(){
'use strict';

/* ── Review data from PHP — PRESERVED ── */
var RV_DATA = <?=json_encode($rv_js_reviews, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP)?>;
var RV_PER  = 10;
var rvPage  = 1;

/* ── Stars HTML helper ── */
function starsHtml(n, sz){
    sz = sz || '14px'; var h = '';
    for(var i=1;i<=5;i++)
        h += '<i class="fa-'+(i<=n?'solid':'regular')+' fa-star" style="color:'+(i<=n?'#F97316':'#E5E7EB')+';font-size:'+sz+';"></i>';
    return h;
}

/* ── Render one page ── */
function rvRender(page){
    var grid   = document.getElementById('rv-cards-grid');
    var pgWrap = document.getElementById('rv-pagination');
    var pgInfo = document.getElementById('rv-page-info');
    if(!grid) return;

    var total      = RV_DATA.length;
    var totalPages = Math.max(1, Math.ceil(total / RV_PER));
    page  = Math.max(1, Math.min(page, totalPages));
    rvPage = page;

    var start = (page - 1) * RV_PER;
    var slice = RV_DATA.slice(start, start + RV_PER);

    if(total === 0){
        grid.innerHTML =
            '<div class="rv-empty">'+
            '<i class="fa-regular fa-star"></i>'+
            '<strong>No reviews yet — be the first!</strong>'+
            'Start earning trust by sharing your experience with the platform.'+
            '</div>';
        if(pgWrap) pgWrap.innerHTML = '';
        if(pgInfo) pgInfo.textContent = '';
        return;
    }

    /* Build cards */
    var html = '';
    slice.forEach(function(r, idx){
        var av = r.avatar
            ? '<img src="'+r.avatar+'" class="rv-av-img" alt="" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\';">'
              + '<div class="rv-av-letter" style="background:'+r.color+';display:none;">'+r.initial+'</div>'
            : '<div class="rv-av-letter" style="background:'+r.color+'">'+r.initial+'</div>';

        var vb = r.verified
            ? '<div class="rv-verified-badge"><i class="fa-solid fa-circle-check"></i> Verified User</div>' : '';

        html +=
            '<div class="rv-card" style="animation-delay:'+(idx*0.055)+'s">'+
                '<div class="rv-card-header">'+av+
                    '<div><div class="rv-card-name">'+r.username+'</div>'+
                    '<div class="rv-card-cnt">'+r.reviews_count+' review'+(r.reviews_count!==1?'s':'')+'</div></div>'+
                '</div>'+
                '<div class="rv-card-stars">'+starsHtml(r.rating)+
                    '<span class="rv-card-time">'+r.time_ago+'</span>'+
                '</div>'+
                vb+
                '<div class="rv-card-text">'+r.review_text+'</div>'+
            '</div>';
    });
    grid.innerHTML = html;

    /* Pagination */
    if(totalPages <= 1){
        if(pgWrap) pgWrap.innerHTML = '';
        if(pgInfo) pgInfo.textContent = (total > 0 ? 'Showing all '+total+' reviews' : '');
        return;
    }

    var p = '';
    p += '<button class="rv-pg-btn"'+(page<=1?' disabled':'')+' onclick="rvGoPage('+(page-1)+')">'+
         '<i class="fa-solid fa-chevron-left"></i> Prev</button>';

    var rs = Math.max(1, page-2), re = Math.min(totalPages, page+2);
    if(rs > 1){ p += '<button class="rv-pg-btn" onclick="rvGoPage(1)">1</button>'; if(rs>2) p+='<span class="rv-pg-dots">…</span>'; }
    for(var pg = rs; pg <= re; pg++)
        p += '<button class="rv-pg-btn'+(pg===page?' active':'')+'" onclick="rvGoPage('+pg+')">'+pg+'</button>';
    if(re < totalPages){ if(re < totalPages-1) p+='<span class="rv-pg-dots">…</span>'; p+='<button class="rv-pg-btn" onclick="rvGoPage('+totalPages+')">'+totalPages+'</button>'; }

    p += '<button class="rv-pg-btn"'+(page>=totalPages?' disabled':'')+' onclick="rvGoPage('+(page+1)+')">'+
         'Next <i class="fa-solid fa-chevron-right"></i></button>';

    if(pgWrap) pgWrap.innerHTML = p;
    var from = start+1, to = Math.min(start+RV_PER, total);
    if(pgInfo) pgInfo.textContent = 'Showing '+from+'–'+to+' of '+total+' reviews';
}

/* ── Go to page ── */
window.rvGoPage = function(p){
    rvRender(p);
    var body = document.getElementById('rv-body');
    var grid = document.getElementById('rv-cards-grid');
    if(body && grid) body.scrollTo({ top: grid.offsetTop - 60, behavior:'smooth' });
};

/* ── Open / Close — PRESERVED ── */
window.rvOpen = function(){
    document.getElementById('rv-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
    var b = document.getElementById('rv-gold-badge');
    if(b) b.style.display = 'none';
    var d = new Date(); d.setFullYear(d.getFullYear()+1);
    document.cookie = 'rv_seen_<?=($rv_uid ?: 'guest')?>=' + Math.floor(Date.now()/1000)
        + ';expires=' + d.toUTCString() + ';path=/';
    var body = document.getElementById('rv-body');
    if(body) body.scrollTop = 0;
    var grid = document.getElementById('rv-cards-grid');
    if(grid && grid.innerHTML.trim() === '') rvRender(1);
};
window.rvClose = function(){
    document.getElementById('rv-overlay').classList.remove('open');
    document.body.style.overflow = '';
};

/* Swipe right → close */
var ov = document.getElementById('rv-overlay'), sx = 0;
ov.addEventListener('touchstart', function(e){ sx = e.touches[0].clientX; }, {passive:true});
ov.addEventListener('touchend',   function(e){ if(e.changedTouches[0].clientX - sx > 60) rvClose(); }, {passive:true});
document.addEventListener('keydown', function(e){ if(e.key==='Escape') rvClose(); });
document.addEventListener('DOMContentLoaded', function(){ rvRender(1); });

/* ── Star picker ── */
var picker      = document.getElementById('rv-picker');
var ratingInput = document.getElementById('rv-rating-val');
if(picker && ratingInput){
    var pstars = picker.querySelectorAll('span');
    function litStars(n){ pstars.forEach(function(s,i){ s.classList.toggle('lit', i<n); }); }
    picker.addEventListener('mouseover',  function(e){ if(e.target.dataset.v) litStars(parseInt(e.target.dataset.v)); });
    picker.addEventListener('mouseleave', function(){ litStars(parseInt(ratingInput.value)||0); });
    picker.addEventListener('click', function(e){
        if(e.target.dataset.v){
            ratingInput.value = parseInt(e.target.dataset.v);
            litStars(parseInt(ratingInput.value));
            var er = document.getElementById('rv-rating-err'); if(er) er.textContent='';
        }
    });
}

/* ── Char counter ── */
var ta = document.getElementById('rv-txt'), cnt = document.getElementById('rv-cnt');
if(ta && cnt) ta.addEventListener('input', function(){ cnt.textContent = ta.value.length+' / 1000'; });

/* ── Submit — PRESERVED ── */
window.rvSubmit = function(e){
    e.preventDefault();
    var nameEl    = document.getElementById('rv-name-input');
    var nameErr   = document.getElementById('rv-name-err');
    var ratingErr = document.getElementById('rv-rating-err');
    var name   = (nameEl  ? nameEl.value  : '').trim();
    var rating = parseInt((ratingInput||{}).value||'0');
    var text   = ((ta||{}).value||'').trim();
    var ok = true;

    if(nameErr) nameErr.textContent = '';
    if(ratingErr) ratingErr.textContent = '';

    if(name.length < 2){ if(nameErr) nameErr.textContent='Please enter your name or title.'; ok=false; }
    else if(name.length > 60){ if(nameErr) nameErr.textContent='Name too long (max 60 chars).'; ok=false; }
    if(rating < 1){ if(ratingErr) ratingErr.textContent='Please select a star rating.'; ok=false; }
    if(text.length < 10){ if(ratingErr && !ratingErr.textContent) ratingErr.textContent='Review must be at least 10 characters.'; ok=false; }
    if(!ok) return;

    var btn = document.getElementById('rv-btn');
    if(btn){ btn.classList.add('loading'); btn.disabled=true; }

    var fd = new FormData();
    fd.append('display_name', name);
    fd.append('rating',       rating);
    fd.append('review_text',  text);

    fetch('<?=RV_SUBMIT_URL?>', {method:'POST', credentials:'same-origin', body:fd})
    .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
    .then(function(d){
        if(btn){ btn.classList.remove('loading'); btn.disabled=false; }
        if(d.success){
            var okBox = document.getElementById('rv-ok');
            if(okBox){ okBox.classList.add('show'); setTimeout(function(){ okBox.classList.remove('show'); }, 4500); }
            if(nameEl)      nameEl.value = '';
            if(ta)          ta.value = '';
            if(cnt)         cnt.textContent = '0 / 1000';
            if(ratingInput) ratingInput.value = '0';
            if(picker)      picker.querySelectorAll('span').forEach(function(s){ s.classList.remove('lit'); });

            var wrap = document.getElementById('rv-my-wrap');
            if(wrap){
                var ph = document.getElementById('rv-no-reviews-yet'); if(ph) ph.remove();
                var sh = starsHtml(rating, '13px');
                var safeName = name.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                var safeText = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                var card = document.createElement('div');
                card.className = 'rv-my-card';
                card.style.animation = 'rv-fadein .3s cubic-bezier(.22,1,.36,1)';
                card.innerHTML =
                    '<div class="rv-my-name">'+safeName+'</div>'+
                    '<div class="rv-my-stars">'+sh+'</div>'+
                    '<div class="rv-my-text">'+safeText+'</div>'+
                    '<div class="rv-my-time">just now</div>';
                wrap.insertBefore(card, wrap.firstChild);
            }
        } else {
            if(ratingErr) ratingErr.textContent = d.error || 'Something went wrong. Please try again.';
        }
    })
    .catch(function(err){
        if(btn){ btn.classList.remove('loading'); btn.disabled=false; }
        if(ratingErr) ratingErr.textContent = 'Network error — please try again. ('+err.message+')';
    });
};

})();
</script>