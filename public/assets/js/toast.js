/*
 * public/assets/js/toast.js
 *
 * PHASE B6 — shared toast notification, extracted from 4 confirmed
 * byte-for-byte-equivalent inline copies (user/dashboard.php, vip.php,
 * tasks.php, withdraw.php — verified identical: same #toast target
 * element, same textContent assignment, same class toggling, same
 * 3500ms timeout, before extraction).
 *
 * user/team.php (3000ms timeout) and user/profile.php (innerHTML +
 * icon rendering) were deliberately NOT folded into this file — their
 * behavior genuinely differs, not just their formatting, so per Phase
 * B6 ("do not blindly replace" / "only extract when signatures are
 * equivalent") they keep their own inline implementations. See
 * docs/PHASE_B_REFACTOR.md "remaining duplication" for the reasoning.
 *
 * Requires a `<div class="toast" id="toast"></div>` element on the
 * page (unchanged markup/id/class from before this extraction).
 */
(function () {
  var _tt;
  window.showToast = function (msg, type) {
    var el = document.getElementById('toast');
    if (!el) return;
    clearTimeout(_tt);
    el.textContent = msg;
    el.className = 'toast show ' + (type || '');
    _tt = setTimeout(function () {
      el.classList.remove('show');
    }, 3500);
  };
})();
