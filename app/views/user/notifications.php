<?php
// app/views/user/notifications.php
//
// Shared notification-bell dropdown markup, paired with the header bell
// button in app/views/user/topbar.php and the shared behavior in
// public/assets/js/notifications.js. Hits the existing api/notifications.php
// endpoint (unchanged) via loadNotif().
//
// Usage:
//   require __DIR__ . '/../app/views/user/notifications.php';
//   <script src="../public/assets/js/notifications.js"></script>
?>
<div class="n-overlay" id="nOverlay" hidden style="display:none" onclick="if(event.target===this)closeNotif()">
  <div class="n-modal">
    <div class="n-head">
      <span class="n-title">Notifications</span>
      <button class="n-close" onclick="closeNotif()" aria-label="Close notifications"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="n-body" id="nm-body-content">
      <div id="nm-loading" style="padding:40px;text-align:center;color:var(--muted);">
        <i class="fa-solid fa-spinner fa-spin"></i>
      </div>
    </div>
  </div>
</div>
