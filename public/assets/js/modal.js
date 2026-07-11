/*
 * public/assets/js/modal.js
 *
 * PHASE B7 — generic modal open/close utility. Behavior matches
 * admin/_layout.php's existing openModal()/closeModal() exactly (same
 * class toggled, same body-scroll-lock approach) — that file has been
 * updated to load this script instead of declaring the same two
 * functions inline, with zero behavior change.
 *
 * NOT wired into user-facing pages in Phase B: each user page
 * (dashboard/vip/tasks/withdraw/profile/recharge/team) currently
 * hand-rolls its own open/close pair for its own specific overlay IDs,
 * and several of those overlays have page-specific extra behavior
 * (e.g. profile.php's openSlide()/closeSlide() also toggles a
 * `.slide-page` class, spin_wheel.php exposes its functions via an
 * IIFE-scoped `window.` assignment). Forcing all of them onto one
 * generic helper in this phase would touch ~10 files' worth of modal
 * call sites for a purely internal-structure win — judged too risky
 * for the value in this pass. See docs/PHASE_B_REFACTOR.md.
 */
function openModal(id) {
  var el = document.getElementById(id);
  if (!el) return;
  el.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  var el = document.getElementById(id);
  if (!el) return;
  el.classList.remove('open');
  document.body.style.overflow = '';
}
