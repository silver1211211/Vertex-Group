<?php
// app/views/user/topbar.php
//
// Global header — identical markup on every tab page (Dashboard, Tasks,
// Team, VIP, Profile). Only the "Vertex Group" wordmark is shown; no
// page-name label ever appears beside it (the page content itself
// communicates where the user is).
//
// Fixed right-side icon group, same everywhere: Notification Bell,
// Telegram, Gift (Lucky Spin), Menu. This file only owns the header
// shell markup — each icon's behavior comes from a shared partial the
// consuming page also includes:
//   - Bell:     app/views/user/notifications.php (openNotif/closeNotif)
//   - Telegram: app/views/user/telegram_modal.php (openTelegramModal)
//   - Gift:     user/spin_wheel.php (openSpinner)
//   - Menu:     app/views/user/account_menu.php (openAccountMenu)
//
// Usage:
//   require __DIR__ . '/../app/views/user/topbar.php';
?>
<nav class="navbar anim">
  <div class="nav-brand">
    <span class="vg-wordmark">Vertex Group</span>
  </div>
  <div class="nav-actions">
    <button class="nav-ic-btn" onclick="openNotif()" aria-label="Notifications">
      <i class="fa-regular fa-bell"></i>
      <span class="nav-ic-badge" id="bell-badge" hidden></span>
    </button>
  </div>
</nav>
<?php
if (empty($topbarOwnNotifications)) require __DIR__ . '/notifications.php';
?>
<script src="../public/assets/js/notifications.js"></script>
