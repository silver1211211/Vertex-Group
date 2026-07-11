<?php
// app/views/user/topbar.php
//
// Global Layout Consistency pass — shared app header, matching the
// Homepage (index.php) navbar exactly (position, height, padding,
// blur, left-aligned logo). Extracted so every page renders the
// identical markup, the same way app/views/user/bottom_nav.php
// already guarantees identical bottom-nav markup across pages.
//
// Usage:
//   $topbarTag = 'Investment Plans';   // small label next to the wordmark; omit/empty for none
//   $topbarActiveId = 'tbActiveBadge'; // optional: id for a JS-toggled "Active" badge; omit for none
//   $topbarRight = '<button ...>...</button>'; // optional: raw HTML for the right side
//                                                 (e.g. a notification bell) — takes
//                                                 priority over $topbarActiveId when set,
//                                                 so a page can have real functional
//                                                 controls while still sharing the exact
//                                                 same header structure/spacing/height.
//   require __DIR__ . '/../app/views/user/topbar.php';
$topbarTag = $topbarTag ?? '';
$topbarActiveId = $topbarActiveId ?? null;
$topbarRight = $topbarRight ?? null;
?>
<nav class="navbar anim">
  <div class="nav-brand">
    <span class="vg-wordmark">Vertex Group</span>
    <?php if ($topbarTag !== ''): ?><span class="nav-page-tag"><?php echo htmlspecialchars($topbarTag); ?></span><?php endif; ?>
  </div>
  <?php if ($topbarRight !== null): ?>
  <?php echo $topbarRight; ?>
  <?php elseif ($topbarActiveId): ?>
  <span class="nav-active-badge" id="<?php echo htmlspecialchars($topbarActiveId); ?>" hidden><i class="fa-solid fa-circle-check"></i> Active</span>
  <?php endif; ?>
</nav>
