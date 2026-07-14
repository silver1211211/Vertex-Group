/*
 * public/assets/js/telegram-modal.js
 *
 * Shared "Join Community / Contact Support" popup behavior. Replaces
 * the previous pattern of the Telegram icon/button navigating away
 * immediately (support-widget.php's window.open on click) with a
 * premium popup first — same destination URLs as before, unchanged.
 *
 * Requires app/views/user/telegram_modal.php to be included on the page
 * (provides #tgOverlay, #tgJoinBtn, #tgSupportBtn).
 */
var TELEGRAM_COMMUNITY_URL = 'https://t.me/VertexGroup_Support';
var TELEGRAM_SUPPORT_URL = 'https://t.me/VertexGroup_Support';

document.addEventListener('DOMContentLoaded', function () {
  var joinBtn = document.getElementById('tgJoinBtn');
  var supportBtn = document.getElementById('tgSupportBtn');
  if (joinBtn) joinBtn.href = TELEGRAM_COMMUNITY_URL;
  if (supportBtn) supportBtn.href = TELEGRAM_SUPPORT_URL;
});

function openTelegramModal() { var el=document.getElementById('tgOverlay');if(!el)return;el.hidden=false;el.style.display='';el.classList.add('open'); }
function closeTelegramModal() { var el=document.getElementById('tgOverlay');if(!el)return;el.classList.remove('open');el.hidden=true;el.style.display='none'; }
