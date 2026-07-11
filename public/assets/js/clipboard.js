/*
 * public/assets/js/clipboard.js
 *
 * PHASE B7 — generic "copy to clipboard, with a fallback for browsers
 * without navigator.clipboard, plus button success feedback" utility.
 *
 * This is NEW code, not a migration of an existing single
 * implementation: user/dashboard.php, profile.php, team.php, and
 * recharge.php each currently have their OWN copy-to-clipboard
 * function (copyRef, copyRef, copyCode/copyLink, copyAddress
 * respectively) targeting different element IDs, calling different
 * toast functions, and using different revert timings (2000-2500ms).
 * None were rewired to this file in Phase B — doing so touches 4
 * pages' worth of button onclick handlers and toast-calling
 * conventions for a purely internal-structure win, judged higher risk
 * than value for this pass. Available for new/updated code to use
 * instead of hand-rolling the same clipboard+fallback dance again.
 * See docs/PHASE_B_REFACTOR.md "remaining duplication".
 */
function copyToClipboard(text, onSuccess, onError) {
  function fallback() {
    try {
      var inp = document.createElement('input');
      inp.value = text;
      inp.style.position = 'fixed';
      inp.style.opacity = '0';
      document.body.appendChild(inp);
      inp.select();
      document.execCommand('copy');
      inp.remove();
      if (onSuccess) onSuccess();
    } catch (e) {
      if (onError) onError(e);
    }
  }

  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(function () {
      if (onSuccess) onSuccess();
    }, fallback);
  } else {
    fallback();
  }
}

// Convenience wrapper matching the "swap button text/icon briefly, then
// restore" pattern already used by the page-local copy functions.
function copyButtonFeedback(button, successHtml, revertMs) {
  if (!button) return;
  var original = button.innerHTML;
  button.innerHTML = successHtml;
  setTimeout(function () {
    button.innerHTML = original;
  }, revertMs || 2200);
}
