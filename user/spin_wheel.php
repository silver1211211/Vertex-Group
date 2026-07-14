<?php
/**
 * spin_wheel.php — Legacy optional module (Vertex Group presentation)
 * UI ONLY redesign — all PHP/JS backend logic preserved
 *
 * Brand System:
 *   Primary Purple  #E8541B / #2B2B2B
 *   Accent Lavender #D4B896
 *   Success Green   #16A34A / #22C55E
 *   Base White      #FFFFFF
 */
if (!isset($spin_chances)) $spin_chances = 0;
?>

<style>
/* Urbane/Barlow font loaded by the parent page */
/* spin_wheel.php only needs its own scoped styles */
/* ═══════════════════════════════════════════════════════
   SPIN WHEEL + SUPPORT — LEGACY OPTIONAL MODULE
   Brand: Purple Primary · Lavender Accent · Green Success
   Font: Urbane, Barlow
═══════════════════════════════════════════════════════ */

:root {
  --red-600:   #E8541B;   /* remapped → deep purple    */
  --red-500:   #F06530;   /* remapped → mid purple     */
  --red-400:   #C084FC;   /* remapped → light purple   */
  --red-50:    #F3E8FF;   /* remapped → lavender tint  */
  --red-100:   #EDE9FE;   /* remapped → lavender light */
  --orange-500:#D4B896;   /* remapped → lavender accent*/
  --orange-400:#D8B4FE;   /* remapped → pale lavender  */
  --orange-50: #F5F0FF;   /* remapped → softest purple */
  --green-600: #16A34A;
  --green-500: #22C55E;
  --green-50:  #F0FDF4;
  --white:     #FFFFFF;
  --gray-950:  #0A0A0A;
  --gray-900:  #0F0A1E;
  --gray-700:  #2E2445;
  --gray-500:  #6B5F80;
  --gray-400:  #9E8FB5;
  --gray-200:  #E6E0D8;
  --gray-100:  #F5EDE0;
  --gray-50:   #FAF8F5;
  --radius-sm: 10px;
  --radius-md: 16px;
  --radius-lg: 24px;
  --radius-xl: 32px;
  --shadow-sm: 0 1px 3px rgba(232,84,27,.06), 0 1px 2px rgba(232,84,27,.04);
  --shadow-md: 0 4px 16px rgba(232,84,27,.10), 0 2px 6px rgba(232,84,27,.06);
  --shadow-lg: 0 12px 40px rgba(232,84,27,.12), 0 4px 12px rgba(232,84,27,.06);
  --shadow-red:0 8px 28px rgba(232,84,27,.30), 0 2px 8px rgba(232,84,27,.15);
}

/* ── Keyframes ── */
@keyframes sw-fadein  { from{opacity:0} to{opacity:1} }
@keyframes sw-popin   { from{opacity:0;transform:scale(.94) translateY(8px)} to{opacity:1;transform:scale(1) translateY(0)} }
@keyframes sw-bounce  { from{transform:translateY(0) scale(1)} to{transform:translateY(-10px) scale(1.05)} }
@keyframes sw-pulse   { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.65;transform:scale(.8)} }
@keyframes sw-ringpulse {
  0%,100%{box-shadow:0 0 0 0 rgba(232,84,27,0), 0 0 20px rgba(232,84,27,.25)}
  50%{box-shadow:0 0 0 6px rgba(232,84,27,.08), 0 0 36px rgba(232,84,27,.4)}
}
@keyframes sw-shimmer {
  from{left:-100%} to{left:100%}
}
@keyframes sw-slideup { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
@keyframes sw-spin-dot { to{transform:rotate(360deg)} }
@keyframes sw-confetti {
  0%  {opacity:1;transform:translateY(0) rotate(0deg)}
  100%{opacity:0;transform:translateY(60px) rotate(360deg)}
}

/* ══════════════════════════════
   FLOAT MENU
══════════════════════════════ */
.sw-float-menu {
  position: fixed; right: 0; top: 50%; z-index: 350;
  transform: translateY(-50%);
  display: flex; flex-direction: column;
  background: var(--white);
  border: 1.5px solid var(--gray-100); border-right: none;
  border-radius: 18px 0 0 18px;
  box-shadow: -3px 0 24px rgba(0,0,0,.07), -1px 0 6px rgba(0,0,0,.04);
  overflow: hidden;
}

.sw-float-btn {
  width: 50px; height: 52px;
  display: flex; align-items: center; justify-content: center;
  background: var(--white); border: none;
  color: var(--gray-400); font-size: 19px;
  cursor: pointer; transition: all .28s cubic-bezier(.22,1,.36,1);
  position: relative; border-bottom: 1px solid var(--gray-100);
}
.sw-float-btn:last-child { border-bottom: none; }
.sw-float-btn:hover {
  background: var(--red-50); color: var(--red-600);
  transform: scale(1.06);
}
.sw-float-btn:active { transform: scale(0.95); }
.sw-float-btn::before {
  content: ''; position: absolute;
  left: 0; top: 25%; bottom: 25%;
  width: 3px; border-radius: 0 2px 2px 0;
  background: linear-gradient(180deg, var(--red-500), var(--orange-500));
  opacity: 0; transition: opacity .25s ease;
}
.sw-float-btn:hover::before { opacity: 1; }

.sw-badge {
  position: absolute; top: 6px; right: 6px;
  min-width: 18px; height: 18px; padding: 0 5px;
  background: linear-gradient(135deg, var(--red-500), var(--orange-500));
  color: #fff; border-radius: 9px;
  font-size: 9px; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
  border: 2px solid var(--white); line-height: 1;
  box-shadow: 0 2px 8px rgba(232,84,27,.35);
  font-family: 'Urbane', 'Barlow', sans-serif;
  animation: sw-pulse 2.2s ease-in-out infinite;
}
.sw-badge.zero {
  background: var(--gray-200);
  box-shadow: none; animation: none;
}

/* ══════════════════════════════
   OVERLAY BACKDROP
══════════════════════════════ */
.sw-overlay {
  position: fixed; inset: 0; z-index: 600;
  background: rgba(10,10,10,.45);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  display: none; align-items: center;
  justify-content: center; padding: 20px;
}
.sw-overlay.open {
  display: flex;
  animation: sw-fadein .22s cubic-bezier(.22,1,.36,1);
}

/* ══════════════════════════════
   SPIN MODAL
══════════════════════════════ */
.sw-modal {
  width: 100%; max-width: 380px;
  background: var(--white);
  border-radius: var(--radius-xl); overflow: hidden;
  box-shadow: var(--shadow-lg), 0 0 0 1px rgba(0,0,0,.04);
  animation: sw-popin .38s cubic-bezier(.22,1,.36,1);
  position: relative;
  font-family: 'Urbane', 'Barlow', sans-serif;
}

/* Decorative top strip */
.sw-modal::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 3px;
  background: linear-gradient(90deg, var(--red-600), var(--orange-500), var(--red-500));
  z-index: 10;
}

/* Ambient glow particles */
.sw-sparkles { position: absolute; inset: 0; pointer-events: none; overflow: hidden; border-radius: var(--radius-xl); }
.sw-spark {
  position: absolute; border-radius: 50%;
  animation: sw-sparkle 4s infinite;
}
.sw-spark:nth-child(1){width:5px;height:5px;background:rgba(232,84,27,.18);top:10%;left:15%;animation-delay:0s}
.sw-spark:nth-child(2){width:3px;height:3px;background:rgba(212,184,150,.22);top:20%;right:18%;animation-delay:.6s}
.sw-spark:nth-child(3){width:6px;height:6px;background:rgba(232,84,27,.12);bottom:25%;left:12%;animation-delay:1.1s}
.sw-spark:nth-child(4){width:4px;height:4px;background:rgba(212,184,150,.16);top:55%;right:22%;animation-delay:1.7s}
.sw-spark:nth-child(5){width:3px;height:3px;background:rgba(232,84,27,.2);bottom:16%;right:12%;animation-delay:2.3s}
@keyframes sw-sparkle{0%,100%{opacity:0;transform:scale(0)}45%,55%{opacity:1;transform:scale(1)}}

/* ── Header ── */
.sw-head {
  padding: 20px 20px 0; position: relative; z-index: 2;
  display: flex; align-items: center; justify-content: space-between;
}
.sw-title {
  font-size: 17px; font-weight: 800; color: var(--gray-900);
  display: flex; align-items: center; gap: 9px;
  letter-spacing: -0.02em; font-family: 'Urbane', 'Barlow', sans-serif;
}
.sw-title-icon {
  width: 36px; height: 36px; border-radius: 11px;
  background: linear-gradient(135deg, var(--red-600), var(--orange-500));
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; color: #fff;
  box-shadow: 0 4px 12px rgba(232,84,27,.3);
  flex-shrink: 0;
}
.sw-close {
  width: 36px; height: 36px; border-radius: 11px;
  background: var(--gray-50); border: 1px solid var(--gray-100);
  color: var(--gray-400); cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; transition: all .25s cubic-bezier(.22,1,.36,1);
}
.sw-close:hover { background: var(--red-50); color: var(--red-600); border-color: var(--red-100); transform: scale(1.06); }
.sw-close:active { transform: scale(0.95); }

/* ── Chances pill ── */
.sw-chances-row {
  text-align: center; padding: 14px 20px 0;
  position: relative; z-index: 2;
}
.sw-chances-pill {
  display: inline-flex; align-items: center; gap: 7px;
  background: linear-gradient(135deg, var(--red-50), var(--orange-50));
  border: 1.5px solid var(--red-100);
  border-radius: 100px; padding: 8px 18px;
  font-size: 12px; font-weight: 700; color: var(--red-600);
  font-family: 'Urbane', 'Barlow', sans-serif;
}
.sw-chances-pill i { font-size: 12px; color: var(--orange-500); }
.sw-chances-pill strong { font-weight: 900; color: var(--red-600); }

/* ── Wheel wrap ── */
.sw-wheel-wrap {
  display: flex; align-items: center; justify-content: center;
  padding: 22px 20px 10px; position: relative; z-index: 2;
}
.sw-wheel-outer { position: relative; width: 244px; height: 244px; flex-shrink: 0; }

/* Pointer */
.sw-pointer {
  position: absolute; top: -10px; left: 50%; transform: translateX(-50%);
  width: 0; height: 0; z-index: 10;
  border-left: 11px solid transparent; border-right: 11px solid transparent;
  border-top: 24px solid var(--red-600);
  filter: drop-shadow(0 3px 8px rgba(232,84,27,.5));
}

/* Ring border */
.sw-ring {
  position: absolute; inset: -7px; border-radius: 50%;
  background: conic-gradient(
    var(--red-600)   0deg,   rgba(232,84,27,.15)  45deg,
    var(--red-600)   45deg,  rgba(232,84,27,.15)  90deg,
    var(--orange-500) 90deg, rgba(212,184,150,.15) 135deg,
    var(--orange-500) 135deg,rgba(212,184,150,.15) 180deg,
    var(--red-600)   180deg, rgba(232,84,27,.15)  225deg,
    var(--red-600)   225deg, rgba(232,84,27,.15)  270deg,
    var(--orange-500) 270deg,rgba(212,184,150,.15) 315deg,
    var(--orange-500) 315deg,rgba(212,184,150,.15) 360deg
  );
  animation: sw-ringpulse 3s ease-in-out infinite;
}

canvas#sw-canvas {
  position: relative; z-index: 2;
  width: 244px; height: 244px; border-radius: 50%;
  box-shadow: var(--shadow-md);
}

/* Spin center button */
.sw-spin-btn {
  position: absolute; top: 50%; left: 50%;
  transform: translate(-50%,-50%);
  z-index: 10; width: 62px; height: 62px; border-radius: 50%;
  background: linear-gradient(160deg, var(--red-500) 0%, var(--red-600) 50%, #9B1C1C 100%);
  border: 3px solid rgba(255,255,255,.6);
  box-shadow: var(--shadow-red), inset 0 1px 3px rgba(255,255,255,.3);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: transform .25s cubic-bezier(.22,1,.36,1), box-shadow .25s ease;
  font-family: 'Urbane', 'Barlow', sans-serif;
  font-size: 10px; font-weight: 900; color: #FFFFFF;
  text-transform: uppercase; letter-spacing: .1em; text-align: center; line-height: 1.2;
  overflow: hidden;
}
.sw-spin-btn::after {
  content: ''; position: absolute;
  top: -50%; left: -100%; width: 60%; height: 200%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,.18), transparent);
  transform: skewX(-20deg);
  animation: sw-shimmer 2.5s ease-in-out infinite;
}
.sw-spin-btn:hover {
  transform: translate(-50%,-50%) scale(1.08);
  box-shadow: 0 10px 36px rgba(232,84,27,.45), inset 0 1px 3px rgba(255,255,255,.3);
}
.sw-spin-btn:active { transform: translate(-50%,-50%) scale(.95); }
.sw-spin-btn.spinning { pointer-events: none; opacity: .75; }

/* ── Hint ── */
.sw-hint {
  font-size: 10px; font-weight: 600; color: var(--gray-400);
  text-align: center; padding: 0 20px 4px; position: relative; z-index: 2;
  letter-spacing: 0.06em; text-transform: uppercase;
  font-family: 'Urbane', 'Barlow', sans-serif;
}

/* ── Footer ── */
.sw-footer {
  background: linear-gradient(135deg, var(--red-50), var(--orange-50));
  border-top: 1px solid var(--red-100);
  padding: 14px 20px 18px; position: relative; z-index: 2;
}
.sw-invite-note {
  font-size: 12px; color: var(--gray-600, #4B5563);
  text-align: center; line-height: 1.65;
  display: flex; align-items: flex-start; gap: 8px;
  font-family: 'Urbane', 'Barlow', sans-serif;
}
.sw-invite-note i { color: var(--orange-500); flex-shrink: 0; margin-top: 1px; font-size: 14px; }
.sw-invite-note strong { color: var(--red-600); }

/* ══════════════════════════════
   WIN OVERLAY
══════════════════════════════ */
.sw-win {
  position: absolute; inset: 0; z-index: 20;
  background: rgba(255,255,255,.97);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  display: none; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 8px; border-radius: var(--radius-xl);
  animation: sw-fadein .3s cubic-bezier(.22,1,.36,1);
  font-family: 'Urbane', 'Barlow', sans-serif;
}
.sw-win.show { display: flex; }

/* Confetti dots */
.sw-win::before {
  content: '';
  position: absolute; inset: 0;
  background:
    radial-gradient(circle 4px at 20% 20%, rgba(232,84,27,.2) 100%, transparent 100%),
    radial-gradient(circle 3px at 80% 15%, rgba(212,184,150,.3) 100%, transparent 100%),
    radial-gradient(circle 5px at 15% 80%, rgba(212,184,150,.2) 100%, transparent 100%),
    radial-gradient(circle 3px at 85% 75%, rgba(232,84,27,.25) 100%, transparent 100%),
    radial-gradient(circle 4px at 50% 10%, rgba(232,84,27,.15) 100%, transparent 100%);
  pointer-events: none; border-radius: var(--radius-xl);
}

.sw-win-emoji {
  font-size: 52px; line-height: 1;
  animation: sw-bounce .7s cubic-bezier(.22,1,.36,1) infinite alternate;
}
.sw-win-title {
  font-size: 11px; font-weight: 800; letter-spacing: .1em;
  text-transform: uppercase;
  background: linear-gradient(135deg, var(--red-600), var(--orange-500));
  -webkit-background-clip: text; -webkit-text-fill-color: transparent;
  background-clip: text;
}
.sw-win-amount {
  font-family: 'Barlow', monospace;
  font-size: 52px; font-weight: 500;
  color: var(--gray-900); line-height: 1;
  letter-spacing: -0.03em;
}
.sw-win-amount span { color: var(--green-600); }
.sw-win-sub {
  font-size: 12px; color: var(--gray-400); font-weight: 500;
  display: flex; align-items: center; gap: 6px;
}
.sw-win-sub::before {
  content: '';
  display: inline-block; width: 8px; height: 8px; border-radius: 50%;
  background: var(--green-500);
  box-shadow: 0 0 6px rgba(34,197,94,.5);
  animation: sw-pulse 1.5s ease infinite;
}
.sw-win-claim {
  margin-top: 14px;
  background: linear-gradient(135deg, var(--red-600), var(--orange-500));
  color: #FFFFFF; border: none; border-radius: var(--radius-md);
  padding: 15px 44px;
  font-family: 'Urbane', 'Barlow', sans-serif;
  font-size: 13px; font-weight: 800;
  text-transform: uppercase; letter-spacing: .08em;
  cursor: pointer; transition: all .28s cubic-bezier(.22,1,.36,1);
  box-shadow: var(--shadow-red); position: relative; overflow: hidden;
}
.sw-win-claim::after {
  content: ''; position: absolute;
  top: 0; left: -100%; width: 100%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,.15), transparent);
  transition: left .5s ease;
}
.sw-win-claim:hover::after { left: 100%; }
.sw-win-claim:hover { transform: translateY(-2px) scale(1.02); box-shadow: 0 12px 36px rgba(232,84,27,.35); }
.sw-win-claim:active { transform: scale(0.97); }

/* ══════════════════════════════
   SUPPORT MODAL
══════════════════════════════ */
.sw-sup-modal {
  width: 100%; max-width: 390px;
  background: var(--white);
  border-radius: var(--radius-xl); overflow: hidden;
  box-shadow: var(--shadow-lg), 0 0 0 1px rgba(0,0,0,.04);
  animation: sw-popin .38s cubic-bezier(.22,1,.36,1);
  font-family: 'Urbane', 'Barlow', sans-serif;
}
.sw-sup-head {
  background: linear-gradient(150deg, var(--red-600) 0%, #9B1C1C 100%);
  padding: 24px 22px 22px; position: relative; overflow: hidden;
}
/* Mesh overlay on header */
.sw-sup-head::before {
  content:''; position: absolute; inset: 0; pointer-events: none;
  background:
    radial-gradient(ellipse 100% 100% at 100% 110%, rgba(212,184,150,.3) 0%, transparent 60%),
    repeating-linear-gradient(45deg, transparent, transparent 20px, rgba(255,255,255,.02) 20px, rgba(255,255,255,.02) 21px);
}
.sw-sup-head-row {
  display: flex; align-items: center; justify-content: space-between;
  position: relative; z-index: 2;
}
.sw-sup-title {
  font-size: 17px; font-weight: 800; color: #FFFFFF;
  display: flex; align-items: center; gap: 10px; letter-spacing: -0.02em;
}
.sw-sup-title i { color: rgba(255,255,255,.7); }
.sw-sup-close {
  width: 36px; height: 36px; border-radius: 11px;
  background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2);
  color: rgba(255,255,255,.8); cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; transition: all .25s cubic-bezier(.22,1,.36,1);
}
.sw-sup-close:hover { background: rgba(255,255,255,.22); color: #fff; transform: scale(1.06); }
.sw-sup-sub {
  font-size: 12px; color: rgba(255,255,255,.6); margin-top: 6px;
  position: relative; z-index: 2; font-weight: 400;
}
.sw-sup-status {
  display: inline-flex; align-items: center; gap: 7px;
  background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2);
  border-radius: 100px; padding: 6px 14px;
  font-size: 11px; font-weight: 700; color: #FFFFFF;
  margin-top: 14px; position: relative; z-index: 2;
}
.sw-sup-dot {
  width: 7px; height: 7px; border-radius: 50%;
  background: #4ADE80; animation: sw-pulse 1.5s ease-in-out infinite;
  box-shadow: 0 0 8px rgba(74,222,128,.6);
}

/* Support body */
.sw-sup-body { padding: 22px 20px 24px; }
.sw-sup-desc {
  font-size: 13px; color: var(--gray-500); line-height: 1.7;
  margin-bottom: 20px; font-weight: 400;
}
.sw-sup-channel {
  display: flex; align-items: center; gap: 14px;
  background: var(--gray-50); border: 1.5px solid var(--gray-100);
  border-radius: var(--radius-md); padding: 16px;
  text-decoration: none; color: inherit;
  transition: all .28s cubic-bezier(.22,1,.36,1); cursor: pointer; margin-bottom: 10px;
  position: relative; overflow: hidden;
}
.sw-sup-channel::before {
  content: ''; position: absolute;
  left: 0; top: 0; bottom: 0; width: 3px;
  background: linear-gradient(180deg, var(--red-500), var(--orange-500));
  opacity: 0; transition: opacity .25s ease;
}
.sw-sup-channel:hover {
  border-color: var(--red-100); background: var(--red-50);
  transform: translateX(4px);
  box-shadow: 0 2px 16px rgba(232,84,27,.07);
}
.sw-sup-channel:hover::before { opacity: 1; }
.sw-sup-channel:active { transform: translateX(3px) scale(0.99); }
.sw-sup-ch-ic {
  width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0;
  background: linear-gradient(135deg, #2AABEE 0%, #229ED9 100%);
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 4px 14px rgba(42,171,238,.3);
}
.sw-sup-ch-ic svg { width: 24px; height: 24px; }
.sw-sup-ch-info { flex: 1; min-width: 0; }
.sw-sup-ch-name { font-size: 14px; font-weight: 700; color: var(--gray-900); margin-bottom: 2px; }
.sw-sup-ch-sub  { font-size: 11px; color: var(--gray-400); font-weight: 500; }
.sw-sup-ch-arr  { color: var(--gray-300, #D1D5DB); font-size: 13px; flex-shrink: 0; transition: all .25s ease; }
.sw-sup-channel:hover .sw-sup-ch-arr { color: var(--red-500); transform: translateX(3px); }

.sw-sup-hours {
  display: flex; align-items: center; gap: 9px;
  background: linear-gradient(135deg, var(--green-50), #F0FFF4);
  border: 1.5px solid rgba(34,197,94,.2);
  border-radius: var(--radius-sm); padding: 12px 14px;
  font-size: 11px; color: var(--gray-600, #4B5563);
  font-weight: 600; margin-top: 6px;
}
.sw-sup-hours i { color: var(--green-600); font-size: 13px; flex-shrink: 0; }

/* ══════════════════════════════
   TOAST
══════════════════════════════ */
#sw-toast {
  position: fixed; bottom: calc(var(--nav-h, 64px) + 16px);
  left: 50%; transform: translateX(-50%) translateY(12px);
  background: var(--white); color: var(--gray-900);
  padding: 12px 20px; border-radius: var(--radius-md);
  font-size: 13px; font-weight: 600;
  display: flex; align-items: center; gap: 9px;
  box-shadow: var(--shadow-lg), 0 0 0 1px rgba(0,0,0,.05);
  border: 1.5px solid var(--gray-100);
  z-index: 9999; opacity: 0; pointer-events: none;
  transition: all .32s cubic-bezier(.22,1,.36,1);
  white-space: nowrap; max-width: calc(100vw - 40px);
  font-family: 'Urbane', 'Barlow', sans-serif;
}
#sw-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
#sw-toast.err  { border-color: var(--red-100); color: var(--red-600); background: var(--red-50); }
#sw-toast.err i { color: var(--red-500); }
#sw-toast:not(.err) i { color: var(--green-600); }

/* ══════════════════════════════
   RESPONSIVE
══════════════════════════════ */
@media (max-width: 420px) {
  .sw-modal, .sw-sup-modal { border-radius: var(--radius-lg); max-width: 340px; }
  .sw-wheel-outer { width: 220px; height: 220px; }
  canvas#sw-canvas { width: 220px; height: 220px; }
}

/* Vertex blue presentation — spin rules and prize logic remain unchanged. */
.sw-overlay{background:rgba(15,23,42,.58);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
.sw-modal{max-width:390px;border-radius:24px;border:1px solid #dbe5f3;box-shadow:0 28px 70px rgba(15,42,99,.24)}
.sw-modal::before{height:4px;background:linear-gradient(90deg,#0f2a63,#2563eb,#60a5fa)}
.sw-sparkles{display:none}
.sw-head{padding:18px 18px 0}
.sw-title{font-size:18px;color:#111b31;gap:11px}
.sw-title-icon{width:40px;height:40px;border-radius:12px;background:linear-gradient(145deg,#1d4ed8,#2563eb);box-shadow:0 8px 20px rgba(37,99,235,.25)}
.sw-close{width:40px;height:40px;border-radius:12px;background:#f8fafc;border:1px solid #dbe5f3;color:#64748b;font-size:15px}
.sw-close:hover{background:#eff6ff;color:#2563eb;border-color:#bfdbfe;transform:none}
.sw-chances-row{padding-top:12px}
.sw-chances-pill{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;padding:8px 16px}
.sw-chances-pill i,.sw-chances-pill strong{color:#2563eb}
.sw-wheel-wrap{padding-top:20px}
.sw-ring{background:linear-gradient(145deg,#dbeafe,#2563eb);animation:none;box-shadow:0 0 0 5px #eff6ff,0 12px 32px rgba(37,99,235,.20)}
.sw-pointer{border-top-color:#2563eb;filter:drop-shadow(0 3px 7px rgba(37,99,235,.35))}
.sw-spin-btn{background:linear-gradient(145deg,#2563eb,#0f2a63);box-shadow:0 8px 24px rgba(37,99,235,.32),inset 0 1px 3px rgba(255,255,255,.28)}
.sw-spin-btn:hover{box-shadow:0 10px 30px rgba(37,99,235,.38),inset 0 1px 3px rgba(255,255,255,.28)}
.sw-hint{color:#64748b;padding-bottom:10px}
.sw-footer{background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 20px 16px}
.sw-invite-note{color:#64748b}.sw-invite-note i,.sw-invite-note strong{color:#2563eb}
.sw-float-menu{border-color:#dbe5f3;box-shadow:-5px 0 24px rgba(37,99,235,.12)}
.sw-float-btn{color:#2563eb}.sw-float-btn:hover{background:#eff6ff;color:#1d4ed8}
.sw-float-btn::before{background:#2563eb}.sw-badge{background:#2563eb;box-shadow:0 2px 8px rgba(37,99,235,.3)}
.sw-win-title{background:linear-gradient(135deg,#0f2a63,#2563eb);-webkit-background-clip:text;background-clip:text}
.sw-win-claim{background:linear-gradient(135deg,#2563eb,#0f2a63);box-shadow:0 8px 24px rgba(37,99,235,.28)}
@media(max-width:420px){.sw-overlay{padding:12px}.sw-modal{max-width:340px;border-radius:20px}.sw-head{padding:15px 15px 0}.sw-title-icon,.sw-close{width:36px;height:36px}.sw-footer{padding:12px 15px 14px}}
</style>

<!-- Floating side menu -->
<div class="sw-float-menu">
  <button class="sw-float-btn" onclick="openSpinner()" title="Lucky Spin">
    <i class="fa-solid fa-gift"></i>
    <span class="sw-badge <?php echo $spin_chances === 0 ? 'zero' : ''; ?>" id="sw-badge"><?php echo (int)$spin_chances; ?></span>
  <!--</button>-->
  <!--<button class="sw-float-btn" onclick="openSupport()" title="Support">-->
  <!--  <i class="fa-solid fa-headphones"></i>-->
  <!--</button>-->
</div>

<div id="sw-toast"></div>

<!-- Spinner overlay -->
<div class="sw-overlay" id="sw-overlay" onclick="if(event.target===this)closeSpinner()">
  <div class="sw-modal">
    <div class="sw-sparkles">
      <div class="sw-spark"></div><div class="sw-spark"></div>
      <div class="sw-spark"></div><div class="sw-spark"></div><div class="sw-spark"></div>
    </div>

    <!-- WIN STATE -->
    <div class="sw-win" id="sw-win">
      <div class="sw-win-emoji">🎉</div>
      <div class="sw-win-title">You Won!</div>
      <div class="sw-win-amount" id="sw-win-amount"><span>$</span>0.66</div>
      <div class="sw-win-sub">Added to your balance</div>
      <button class="sw-win-claim" onclick="swClaimWin()">Claim Reward</button>
    </div>

    <!-- HEADER -->
    <div class="sw-head">
      <div class="sw-title">
        <div class="sw-title-icon"><i class="fa-solid fa-gift"></i></div>
        Lucky Spin
      </div>
      <button class="sw-close" onclick="closeSpinner()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <!-- CHANCES -->
    <div class="sw-chances-row">
      <div class="sw-chances-pill">
        <i class="fa-solid fa-ticket"></i>
        <span>Remaining Spins: <strong id="sw-count"><?php echo (int)$spin_chances; ?></strong></span>
      </div>
    </div>

    <!-- WHEEL -->
    <div class="sw-wheel-wrap">
      <div class="sw-wheel-outer">
        <div class="sw-ring"></div>
        <div class="sw-pointer"></div>
        <canvas id="sw-canvas" width="244" height="244"></canvas>
        <div class="sw-spin-btn" id="sw-spin-btn" onclick="swDoSpin()">SPIN</div>
      </div>
    </div>

    <div class="sw-hint">Possible prizes on this wheel</div>

    <!-- FOOTER -->
    <div class="sw-footer">
      <div class="sw-invite-note">
        <i class="fa-solid fa-users"></i>
        Earn <strong>1 free spin</strong> for each friend (SVIP 3+) you invite. The more you invite, the more you spin!
      </div>
    </div>
  </div>
</div>

<!-- Support overlay -->
<div class="sw-overlay" id="sw-sup-overlay" onclick="if(event.target===this)closeSupport()">
  <div class="sw-sup-modal">
    <div class="sw-sup-head">
      <div class="sw-sup-head-row">
        <div class="sw-sup-title"><i class="fa-solid fa-headset"></i>Online Service</div>
        <button class="sw-sup-close" onclick="closeSupport()"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="sw-sup-sub">Choose your preferred customer service contact method</div>
      <div class="sw-sup-status"><span class="sw-sup-dot"></span>Online Now</div>
    </div>
    <div class="sw-sup-body">
      <p class="sw-sup-desc">Our support team is ready to help you with deposits, withdrawals, tasks, and account issues.</p>
      <a href="https://t.me/VertexGroup_Support" target="_blank" rel="noopener" class="sw-sup-channel">
        <div class="sw-sup-ch-ic">
          <svg viewBox="0 0 24 24" fill="white"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.194 1.006.131.833.941z"/></svg>
        </div>
        <div class="sw-sup-ch-info">
          <div class="sw-sup-ch-name">Dollar Support</div>
          <div class="sw-sup-ch-sub">Chat with us on Telegram</div>
        </div>
        <i class="fa-solid fa-chevron-right sw-sup-ch-arr"></i>
      </a>
      <a href="https://t.me/VertexGroup_Support" target="_blank" rel="noopener" class="sw-sup-channel">
        <div class="sw-sup-ch-ic" style="background:linear-gradient(135deg,var(--red-600),var(--orange-500));box-shadow:0 4px 14px rgba(232,84,27,.3);">
          <i class="fa-solid fa-bullhorn" style="color:#fff;font-size:20px;"></i>
        </div>
        <div class="sw-sup-ch-info">
          <div class="sw-sup-ch-name">Updates &amp; Deals</div>
          <div class="sw-sup-ch-sub">Join our Telegram channel for latest news</div>
        </div>
        <i class="fa-solid fa-chevron-right sw-sup-ch-arr"></i>
      </a>
      <div class="sw-sup-hours">
        <i class="fa-regular fa-clock"></i>
        Available 24/7 — Average response time under 5 minutes
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  /* ═══════════════════════════════════════════
     ALL BACKEND LOGIC PRESERVED — UI redesign only
     Segment colors updated to match brand palette
  ═══════════════════════════════════════════ */
  var SW = {
    chances:       <?php echo (int)$spin_chances; ?>,
    spinning:      false,
    angle:         0,
    pendingWin:    null,
    claimEndpoint: 'ajax_spin_claim.php'
  };

  /* Legacy wheel segments; module is intentionally de-emphasized in primary navigation. */
  var SEGMENTS = [
    { label: '$0.66',  color: '#2563EB', prize: 0.66,  landable: true  },
    { label: '$5,180', color: '#0F2A63', prize: null,   landable: false },
    { label: '$1.66',  color: '#3B82F6', prize: 1.66,  landable: true  },
    { label: '$980',   color: '#172554', prize: null,   landable: false },
    { label: '$0.66',  color: '#1D4ED8', prize: 0.66,  landable: true  },
    { label: '$380',   color: '#1E3A8A', prize: null,   landable: false },
    { label: '$1.66',  color: '#60A5FA', prize: 1.66,  landable: true  },
    { label: '$680',   color: '#334155', prize: null,   landable: false },
    { label: '$0.66',  color: '#2563EB', prize: 0.66,  landable: true  },
    { label: '$180',   color: '#0F2A63', prize: null,   landable: false },
    { label: '$1.66',  color: '#93C5FD', prize: 1.66,  landable: true  },
    { label: '$1,580', color: '#1E40AF', prize: null,   landable: false }
  ];

  var N = SEGMENTS.length, SA = 2 * Math.PI / N;

  var _tt;
  function swToast(msg, isErr) {
    var el = document.getElementById('sw-toast');
    if (!el) return;
    clearTimeout(_tt);
    el.innerHTML = '<i class="fa-solid fa-' + (isErr ? 'circle-exclamation' : 'circle-check') + '"></i> ' + msg;
    el.className = 'show' + (isErr ? ' err' : '');
    _tt = setTimeout(function () { el.classList.remove('show'); }, 3200);
  }

  function swDraw(angle) {
    var c = document.getElementById('sw-canvas');
    if (!c) return;
    var ctx = c.getContext('2d'), W = c.width, cx = W/2, cy = W/2, r = W/2 - 4;
    ctx.clearRect(0, 0, W, W);
    for (var i = 0; i < N; i++) {
      var sa = angle + i * SA - Math.PI/2, ea = sa + SA;
      ctx.beginPath(); ctx.moveTo(cx,cy); ctx.arc(cx,cy,r,sa,ea); ctx.closePath();
      ctx.fillStyle = SEGMENTS[i].color; ctx.fill();
      ctx.beginPath(); ctx.moveTo(cx,cy); ctx.arc(cx,cy,r,sa,ea); ctx.closePath();
      ctx.strokeStyle = 'rgba(255,255,255,.25)'; ctx.lineWidth = 1.5; ctx.stroke();
      ctx.save();
      ctx.translate(cx, cy);
      ctx.rotate(sa + SA / 2);
      ctx.textAlign = 'right';
      ctx.fillStyle = '#FFFFFF';
      var lbl = SEGMENTS[i].label;
      ctx.font = (lbl.length > 5 ? 'bold 11px' : 'bold 13px') + ' "Urbane", "Barlow", sans-serif';
      ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 4;
      ctx.fillText(lbl, r - 10, 5);
      ctx.restore();
    }
    /* Center hub */
    ctx.beginPath(); ctx.arc(cx, cy, 30, 0, 2*Math.PI);
    ctx.fillStyle = 'rgba(232,84,27,.08)'; ctx.fill();
    ctx.strokeStyle = 'rgba(255,255,255,.2)'; ctx.lineWidth = 2; ctx.stroke();
  }

  function swSyncBadge() {
    var b = document.getElementById('sw-badge'), ct = document.getElementById('sw-count');
    if (b)  { b.textContent = SW.chances; b.className = 'sw-badge' + (SW.chances === 0 ? ' zero' : ''); }
    if (ct) { ct.textContent = SW.chances; }
  }

  function swUpdateBalance(v) {
    var p = v.toFixed(2).split('.');
    var bi = document.getElementById('bi'), bd = document.getElementById('bd');
    if (bi) bi.textContent = parseInt(p[0]).toLocaleString();
    if (bd) bd.textContent = p[1];
  }

  function swClaim(prize) {
    fetch(SW.claimEndpoint, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      credentials: 'same-origin',
      body: JSON.stringify({prize: prize})
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d.success) {
        SW.chances = d.spin_chances;
        swSyncBadge();
        if (d.new_balance !== undefined) swUpdateBalance(d.new_balance);
      } else {
        SW.chances++;
        swSyncBadge();
        document.getElementById('sw-win').classList.remove('show');
        swToast(d.error || 'Spin failed. Please try again.', true);
      }
    })
    .catch(function () {
      SW.chances++;
      swSyncBadge();
      swToast('Network error. Balance may not have updated.', true);
    });
  }

  window.swDoSpin = function () {
    if (SW.spinning) return;
    if (SW.chances <= 0) {
      swToast('No spins available! Refer SVIP 3+ friends to earn spins.', true);
      return;
    }
    SW.spinning = true;
    var btn = document.getElementById('sw-spin-btn');
    btn.classList.add('spinning'); btn.textContent = '...';

    var prize = Math.random() < 0.5 ? 0.66 : 1.66;
    var targets = [];
    for (var i = 0; i < N; i++) {
      if (SEGMENTS[i].landable && SEGMENTS[i].prize === prize) targets.push(i);
    }
    var seg = targets[Math.floor(Math.random() * targets.length)];
    var targetCenter = -(seg * SA + SA / 2);
    var fullSpins = (5 + Math.floor(Math.random() * 3)) * 2 * Math.PI;
    var finalAngle = SW.angle + fullSpins + ((targetCenter - SW.angle % (2 * Math.PI) + 2 * Math.PI * 3) % (2 * Math.PI));
    var duration = 3800, startAngle = SW.angle, startTime = null;

    function ease(t) { return 1 - Math.pow(1 - t, 4); }
    function animate(ts) {
      if (!startTime) startTime = ts;
      var progress = Math.min((ts - startTime) / duration, 1);
      SW.angle = startAngle + (finalAngle - startAngle) * ease(progress);
      swDraw(SW.angle);
      if (progress < 1) { requestAnimationFrame(animate); return; }
      SW.pendingWin = prize;
      SW.chances--;
      SW.spinning = false;
      btn.classList.remove('spinning'); btn.textContent = 'SPIN';
      swSyncBadge();
      setTimeout(function () {
        var amtEl = document.getElementById('sw-win-amount');
        if (amtEl) amtEl.innerHTML = '<span>$</span>' + prize.toFixed(2);
        document.getElementById('sw-win').classList.add('show');
      }, 300);
      swClaim(prize);
    }
    requestAnimationFrame(animate);
  };

  window.swClaimWin = function () {
    document.getElementById('sw-win').classList.remove('show');
    closeSpinner();
    if (SW.pendingWin !== null) {
      swToast('🎉 $' + SW.pendingWin.toFixed(2) + ' added to your balance!');
      SW.pendingWin = null;
    }
  };

  window.openSpinner = function () {
    document.getElementById('sw-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(function () { swDraw(SW.angle); }, 50);
  };
  window.closeSpinner = function () {
    document.getElementById('sw-overlay').classList.remove('open');
    document.body.style.overflow = '';
    document.getElementById('sw-win').classList.remove('show');
  };
  window.openSupport = function () {
    document.getElementById('sw-sup-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
  };
  window.closeSupport = function () {
    document.getElementById('sw-sup-overlay').classList.remove('open');
    document.body.style.overflow = '';
  };

  document.addEventListener('DOMContentLoaded', function () { swDraw(SW.angle); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeSpinner(); closeSupport(); }
  });

})();
</script>
