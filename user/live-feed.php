<?php
/*
 * live-feed.php
 * Floating live activity popup widget.
 * Include on any page with: <?php include 'live-feed.php'; ?>
 * Place the include BEFORE the closing </body> tag.
 * Requires Font Awesome 6 to already be loaded on the page.
 */
?>

<!-- ══════════════════════════════════════════
     LIVE FEED — floating popup container
     Position: bottom-left, above bottom nav
══════════════════════════════════════════ -->
<div id="lf-container"></div>

<style>
/* Scoped so it never clashes with page styles */
#lf-container {
  position: fixed;
  top: 60px;
  left: 0;
  z-index: 70;
  width: 260px;
  overflow: hidden;
  padding-left: 16px;
  box-sizing: border-box;
  pointer-events: none;
}
.lf-popup {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 4px 10px;
  background: rgba(255, 255, 255, 0.55);
 backdrop-filter: blur(8px);
-webkit-backdrop-filter: blur(8px);
  border: 0.5px solid #e5e7eb;
  border-left: 3px solid transparent;
  border-radius: 16px;
  box-shadow: 0 8px 28px rgba(0, 0, 0, 0.11);
  pointer-events: auto;
opacity: 1;
transform: translateX(-260px);
transition: transform .45s cubic-bezier(0.25, 1, 0.5, 1);
}
.lf-popup.lf-in  { transform: translateX(0); }
.lf-popup.lf-out { transform: translateX(-260px); }
 
/* Accent bars */
.lf-popup.acc-g { border-left-color: #10b981; }
.lf-popup.acc-y { border-left-color: #f59e0b; }
.lf-popup.acc-r { border-left-color: #ef4444; }
.lf-popup.acc-b { border-left-color: #3b82f6; }
.lf-popup.acc-p { border-left-color: #8b5cf6; }
.lf-popup.acc-o { border-left-color: #f97316; }

/* Icon tiles */
.lf-ico {
 width: 30px; height: 30px; border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; font-size: 15px;
}
.lf-ico.ico-task    { background: linear-gradient(135deg, #d1fae5, #6ee7b7); color: #065f46; }
.lf-ico.ico-vip     { background: linear-gradient(135deg, #fef9c3, #fde68a); color: #92400e; }
.lf-ico.ico-cash    { background: linear-gradient(135deg, #fee2e2, #fca5a5); color: #991b1b; }
.lf-ico.ico-ref     { background: linear-gradient(135deg, #dbeafe, #93c5fd); color: #1e40af; }
.lf-ico.ico-deposit { background: linear-gradient(135deg, #ede9fe, #c4b5fd); color: #5b21b6; }
.lf-ico.ico-elite   { background: linear-gradient(135deg, #ffedd5, #fb923c); color: #7c2d12; }

/* Text */
.lf-popup .lf-msg  { font-size: 10.5px; color: #111827; line-height: 1.4; font-weight: 500; font-family: 'Inter', sans-serif; }
.lf-popup .lf-msg strong { font-weight: 700; }
.lf-popup .lf-meta { display: flex; align-items: center; gap: 5px; font-size: 10px; color: #9ca3af; margin-top: 3px; font-family: 'Inter', sans-serif; }
.lf-live-dot { width: 5px; height: 5px; background: #10b981; border-radius: 50%; animation: lfDotPulse 1.8s ease-in-out infinite; }
@keyframes lfDotPulse { 0%,100%{opacity:1;} 50%{opacity:.3;} }
</style>

<script>
(function () {
  var container = document.getElementById('lf-container');
  if (!container) return;

  var current = null;
  var SHOW_MS = 4500; // ms each popup stays visible before auto-dismiss

  function rI(a, b) { return a + Math.floor(Math.random() * (b - a + 1)); }
  function rF(a, b) { return (a + Math.random() * (b - a)).toFixed(2); }
  function pick(a)  { return a[Math.floor(Math.random() * a.length)]; }

  /* ── Message templates ─────────────────────
     ico  : CSS class for tile colour
     acc  : CSS class for left accent bar colour
     em   : Font Awesome icon HTML string
     msg  : innerHTML for the message line
  ─────────────────────────────────────────── */
  var commonMsgs = [
    function () {
      var v = rI(1,4), c = rI(1,5), e = rF(8,90);
      return { ico:'ico-task', acc:'acc-g', em:'<i class="fa-solid fa-circle-check"></i>',
        msg: '<strong>' + c + ' VIP ' + v + ' user' + (c > 1 ? 's' : '') + '</strong> completed daily task — <strong>+$' + e + '</strong>' };
    },
    function () {
      var v = rI(1,4), e = rF(30,180);
      return { ico:'ico-task', acc:'acc-g', em:'<i class="fa-solid fa-sack-dollar"></i>',
        msg: 'A VIP ' + v + ' user earned <strong>$' + e + '</strong> from today\'s tasks' };
    },
    function () {
      var v = rI(1,4), c = rI(1,3);
      return { ico:'ico-vip', acc:'acc-y', em:'<i class="fa-solid fa-crown"></i>',
        msg: '<strong>' + c + ' user' + (c > 1 ? 's' : '') + '</strong> just unlocked <strong>VIP ' + v + '</strong>' };
    },
    function () {
      return { ico:'ico-ref', acc:'acc-b', em:'<i class="fa-solid fa-hand-holding-dollar"></i>',
        msg: 'A user earned <strong>1% commission</strong> from a referral deposit' };
    },
    function () {
      return { ico:'ico-ref', acc:'acc-b', em:'<i class="fa-solid fa-people-arrows"></i>',
        msg: 'A user earned <strong>2% commission</strong> from a referral VIP Upgrade' };
    },
    function () {
      return { ico:'ico-ref', acc:'acc-p', em:'<i class="fa-solid fa-bullseye"></i>',
        msg: 'A user earned <strong>3% referral commission</strong> — highest tier bonus' };
    },
    function () {
      var p = rI(40,90), a = rF(30,600);
      return { ico:'ico-cash', acc:'acc-r', em:'<i class="fa-solid fa-money-bill-transfer"></i>',
        msg: 'A user withdrew <strong>' + p + '%</strong> of their earnings — <strong>$' + a + '</strong>' };
    },
    function () {
      var a = rF(50,500), v = rI(1,3);
      return { ico:'ico-deposit', acc:'acc-p', em:'<i class="fa-solid fa-vault"></i>',
        msg: 'New member deposited <strong>$' + a + '</strong> &amp; activated VIP ' + v };
    },
    function () {
      var c = rI(2,6), v = rI(1,4), e = rF(15,60);
      return { ico:'ico-task', acc:'acc-g', em:'<i class="fa-solid fa-list-check"></i>',
        msg: '<strong>' + c + ' VIP ' + v + ' users</strong> just completed tasks — <strong>+$' + e + '</strong> each' };
    },
  ];

  /* VIP 5–10 — fires very rarely (8–14 min interval) */
  var rareMsgs = [
    function () {
      var v = rI(5,7);
      return { ico:'ico-elite', acc:'acc-o', em:'<i class="fa-solid fa-fire-flame-curved"></i>',
        msg: 'Someone just unlocked <strong>VIP ' + v + '</strong> — Elite tier' };
    },
    function () {
      var v = rI(8,10), e = rF(400,1200);
      return { ico:'ico-elite', acc:'acc-o', em:'<i class="fa-solid fa-rocket"></i>',
        msg: 'VIP ' + v + ' elite member earned <strong>$' + e + '</strong> today' };
    },
    function () {
      var v = rI(5,10);
      return { ico:'ico-elite', acc:'acc-o', em:'<i class="fa-solid fa-bolt"></i>',
        msg: 'Rare: A user upgraded to <strong>VIP ' + v + '</strong> — Top performer' };
    },
  ];

  /* ── Core show function ── */
  function showPopup(data) {
    // Dismiss any existing popup first
    if (current) {
      current.classList.remove('lf-in');
      current.classList.add('lf-out');
      var old = current;
      setTimeout(function () { if (old.parentNode) old.parentNode.removeChild(old); }, 430);
      current = null;
    }

    var el = document.createElement('div');
    el.className = 'lf-popup ' + data.acc;
    el.innerHTML =
      '<div class="lf-ico ' + data.ico + '">' + data.em + '</div>' +
      '<div style="flex:1;min-width:0;">' +
        '<div class="lf-msg">' + data.msg + '</div>' +
        '<div class="lf-meta"><div class="lf-live-dot"></div> Just now</div>' +
      '</div>';

    container.appendChild(el);
    current = el;

    // Slide in
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { el.classList.add('lf-in'); });
    });

    // Auto-dismiss after SHOW_MS
    setTimeout(function () {
      el.classList.remove('lf-in');
      el.classList.add('lf-out');
      setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
        if (current === el) current = null;
      }, 430);
    }, SHOW_MS);
  }

  /* ── Schedulers ── */

  // Common events — random gap 6–25 seconds
  function scheduleCommon() {
    var delay = rI(6, 25) * 1000;
    setTimeout(function () {
      showPopup(pick(commonMsgs)());
      scheduleCommon();
    }, delay);
  }

  // Rare events (VIP 5–10) — random gap 8–14 minutes
  function scheduleRare() {
    var delay = rI(8, 14) * 60 * 1000;
    setTimeout(function () {
      showPopup(pick(rareMsgs)());
      scheduleRare();
    }, delay);
  }

  // Kick off: first popup after 3s, then schedulers start at 8s
  setTimeout(function () { showPopup(pick(commonMsgs)()); }, 3000);
  setTimeout(function () { showPopup(pick(commonMsgs)()); }, 8000);
  setTimeout(function () { scheduleCommon(); scheduleRare(); }, 11000);

})();
</script>