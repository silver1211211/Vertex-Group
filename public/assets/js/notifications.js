/*
 * public/assets/js/notifications.js
 *
 * Shared notification-bell dropdown, extracted verbatim from
 * user/dashboard.php (previously the only page with a bell) so every
 * tab page can share one bell hitting the same api/notifications.php
 * endpoint. Behavior/response handling unchanged — only the markup it
 * targets moved from a bottom-sheet to a top-anchored dropdown (see
 * .n-overlay/.n-modal in vertex-app-shell.css).
 *
 * Requires app/views/user/notifications.php to be included on the page
 * (provides #nOverlay, #nm-body-content, #nm-loading, #bell-badge).
 */
var _notifData = null, _notifLoaded = false, _notifOpen = false;
var _notifSeenKey = 'vertex_notifications_seen';

function notifSignature(d) {
  return JSON.stringify([
    (d.announcements||[]).map(x=>[x.id,x.created_at]),
    (d.messages||[]).map(x=>[x.id,x.created_at]),
    (d.deposits||[]).map(x=>[x.id,x.status,x.created_at]),
    (d.withdrawals||[]).map(x=>[x.id,x.status,x.requested_at])
  ]);
}
function markNotificationsSeen() {
  if (!_notifData) return;
  try { localStorage.setItem(_notifSeenKey, notifSignature(_notifData)); } catch(e) {}
  applyBadges(0);
}

function applyBadges(total) {
  var bell = document.getElementById('bell-badge');
  if (bell) bell.hidden = !(total > 0);
}

function timeAgo(ds) {
  if (!ds) return 'Just now';
  var d = new Date(ds.replace(' ', 'T')), now = new Date(), s = Math.floor((now - d) / 1000);
  if (s < 60) return 'Just now';
  if (s < 3600) return Math.floor(s / 60) + 'm ago';
  if (s < 86400) return Math.floor(s / 3600) + 'h ago';
  return Math.floor(s / 86400) + 'd ago';
}

/* PHASE B38: escapes admin-authored title text before it's concatenated into
   an innerHTML template below (announcement/message titles previously went in
   unescaped — closes a stored-XSS gap reachable if an admin account is ever
   compromised or a malicious admin abuses the compose forms). */
function _escHtml(s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }

function renderNotifHTML(d) {
  var html = '';
  if (d.announcements && d.announcements.length) { d.announcements.forEach(a => { html += `<div class="nm-item"><div class="nm-ico o"><i class="fa-solid fa-bullhorn"></i></div><div class="nm-content"><div class="nm-title">${_escHtml(a.title)}</div><div class="nm-meta">${timeAgo(a.created_at)}</div></div></div>`; }); }
  if (d.messages && d.messages.length) { d.messages.forEach(m => { html += `<div class="nm-item"><div class="nm-ico b"><i class="fa-solid fa-envelope"></i></div><div class="nm-content"><div class="nm-title">${_escHtml(m.title)}</div><div class="nm-meta">${timeAgo(m.created_at)}</div></div></div>`; }); }
  if (d.deposits && d.deposits.length) { d.deposits.forEach(dep => { html += `<div class="nm-item"><div class="nm-ico g"><i class="fa-solid fa-circle-arrow-down"></i></div><div class="nm-content"><div class="nm-title">Deposit $${parseFloat(dep.amount).toFixed(2)} <span class="nm-status ${dep.status}">${dep.status}</span></div><div class="nm-meta">${timeAgo(dep.created_at)}</div></div></div>`; }); }
  if (d.withdrawals && d.withdrawals.length) { d.withdrawals.forEach(w => { html += `<div class="nm-item"><div class="nm-ico r"><i class="fa-solid fa-circle-arrow-up"></i></div><div class="nm-content"><div class="nm-title">Withdrawal $${parseFloat(w.amount).toFixed(2)} <span class="nm-status ${w.status}">${w.status}</span></div><div class="nm-meta">${timeAgo(w.requested_at)}</div></div></div>`; }); }
  if (!html) html = '<div style="padding:40px;text-align:center;color:var(--muted);">No new notifications</div>';
  return html;
}

function loadNotif() {
  document.getElementById('nm-loading').style.display = 'block';
  fetch('../api/notifications.php', { credentials: 'same-origin' }).then(r => r.json()).then(d => {
    document.getElementById('nm-loading').style.display = 'none';
    if (d.success) {
      _notifData = d; _notifLoaded = true;
      document.getElementById('nm-body-content').innerHTML = renderNotifHTML(d);
      var total = (d.announcements.length || 0) + (d.messages.length || 0) + (d.deposits.length || 0) + (d.withdrawals.length || 0);
      var seen='';try{seen=localStorage.getItem(_notifSeenKey)||'';}catch(e){}
      if(_notifOpen)markNotificationsSeen();else applyBadges(total>0&&notifSignature(d)!==seen?1:0);
    }
  }).catch(() => {
    document.getElementById('nm-loading').style.display = 'none';
    document.getElementById('nm-body-content').innerHTML = '<div style="padding:20px;text-align:center;">Connection Error</div>';
  });
}

function openNotif() { var el=document.getElementById('nOverlay');if(!el)return;_notifOpen=true;el.hidden=false;el.style.display='';el.classList.add('open');applyBadges(0);if(!_notifLoaded)loadNotif();else markNotificationsSeen(); }
function closeNotif() { var el=document.getElementById('nOverlay');if(!el)return;_notifOpen=false;el.classList.remove('open');el.hidden=true;el.style.display='none'; }

document.addEventListener('DOMContentLoaded', function () {
  var bell = document.getElementById('bell-badge');
  if (bell) bell.hidden = true;
  loadNotif();
});
