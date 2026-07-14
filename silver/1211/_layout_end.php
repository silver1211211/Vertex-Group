<?php
/*
 * admin/_layout_end.php
 *
 * PHASE A10: every admin page ends with `include '_layout_end.php';`
 * but the file never existed, so every admin page rendered with
 * `<div class="content">`, `<div class="main">`, `<body>`, and `<html>`
 * left unclosed (a PHP include warning plus invalid DOM nesting on
 * every single admin page load).
 *
 * This file closes exactly the tags admin/_layout.php opens and
 * nothing else:
 *   admin/_layout.php opens, in order:
 *     <body> -> <div class="main"> -> <header class="topbar">...</header>
 *     -> <div class="content">
 *   (the <aside class="sidebar">, <nav class="bottom-nav">, and
 *   <div class="drawer-overlay"> are already self-closed within
 *   _layout.php itself, so nothing here needs to close them.)
 *
 * No new design, no duplicate scripts — admin/_layout.php already
 * defines showToast/openModal/closeModal/openSidebar/closeSidebar and
 * the Escape-key/swipe-to-close handlers; none of that is repeated here.
 */
?>
    </div><!-- /.admin-content -->
  </main><!-- /.content -->
</div><!-- /.main -->
</div><!-- /.admin-app -->
<script>window.VERTEX_ADMIN_NAV=<?php echo json_encode($admin_nav_payload,JSON_UNESCAPED_SLASHES);?>;window.VERTEX_ADMIN_SEARCH_URL=<?php echo json_encode(api_url('admin/global_search.php'),JSON_UNESCAPED_SLASHES);?>;</script>
<script src="<?php echo htmlspecialchars(versioned_asset_url('js/modal.js'),ENT_QUOTES);?>"></script>
<script src="<?php echo htmlspecialchars(versioned_asset_url('js/admin-ui.js'),ENT_QUOTES);?>"></script>
<script src="<?php echo htmlspecialchars(versioned_asset_url('js/admin-search.js'),ENT_QUOTES);?>"></script>
<script src="<?php echo htmlspecialchars(versioned_asset_url('js/admin-tables.js'),ENT_QUOTES);?>"></script>
</body>
</html>
