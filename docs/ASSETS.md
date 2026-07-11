# Shared Assets

## CSS

| File | Extracted from | Used by |
|---|---|---|
| `public/assets/css/admin-base.css` | `admin/_layout.php`'s inline `<style>` block (verbatim, confirmed byte-identical via served-content spot-checks) | All 12 admin pages that include `_layout.php` (not `admin/login.php`, which is standalone) |
| `public/assets/css/user-navigation.css` | `.bnav`/`.nav-item`/`.ni` rules, confirmed identical (formatting-only differences) across 6 of 7 user pages | `dashboard.php`, `vip.php`, `tasks.php`, `team.php`, `withdraw.php`, `profile.php` |

**`user/recharge.php` was deliberately excluded** from
`user-navigation.css` — it references different custom-property names
(`--gray-200`/`--gray-400`) for the same visual rule, a genuine
implementation difference, not formatting noise. Its copy stays inline.

Both files depend on CSS custom properties (`--gp`, `--nav-h`, `--bd`,
etc.) defined in each page's own `:root` block, which is untouched and
still loads inline per-page. Custom properties resolve at paint time
regardless of which stylesheet references them, so this split is safe.

**Cascade order preserved:** each `<link>` was inserted in the exact
position the content it replaces used to occupy (immediately after the
Google Fonts / Font Awesome CDN links, immediately before any
remaining page-specific inline `<style>`), so any later page-specific
override still wins ties exactly as before.

## JavaScript

See `HELPERS.md` "Client-side JS utilities" for `toast.js`, `modal.js`,
`clipboard.js` — same directory, `public/assets/js/`.

## Not touched in Phase B

- Google Fonts (`Barlow`) and Font Awesome 6.5 CDN links — unchanged,
  not self-hosted, not bundled (explicitly out of scope per Phase B12).
- The dead `'Urbane'` font-family fallback-first declarations
  (identified in the original inspection, never actually loaded) —
  left as-is; removing them is a cosmetic cleanup with no functional
  effect, not prioritized in this phase.
- Per-page CSS/JS beyond what's listed above — see
  `PHASE_B_REFACTOR.md` "remaining duplication" for the full list of
  what was identified but intentionally left inline.
