<?php
// app/views/user/telegram_modal.php
//
// Shared "Join Community / Contact Support" popup — the single Telegram
// entry point used by the global header's Telegram icon (and by
// support-widget.php's floating button, which opens this instead of
// navigating away immediately). Paired with
// public/assets/js/telegram-modal.js. URLs come from one source of
// truth (TELEGRAM_COMMUNITY_URL / TELEGRAM_SUPPORT_URL in that file) —
// same t.me/VertexGroup_Support destination used everywhere already,
// values unchanged.
//
// Usage:
//   require __DIR__ . '/../app/views/user/telegram_modal.php';
//   <script src="../public/assets/js/telegram-modal.js"></script>
?>
<div class="tg-overlay" id="tgOverlay" hidden style="display:none" onclick="if(event.target===this)closeTelegramModal()">
  <div class="tg-modal">
    <button class="tg-modal-close" onclick="closeTelegramModal()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    <div class="tg-modal-art"><i class="fa-brands fa-telegram"></i></div>
    <div class="tg-modal-title">Vertex Group on Telegram</div>
    <p class="tg-modal-sub">Join the community for announcements and discussion, or reach our support team directly.</p>
    <div class="tg-modal-actions">
      <a class="vx-btn vx-btn-primary" href="#" id="tgJoinBtn" target="_blank" rel="noopener noreferrer" onclick="closeTelegramModal()">
        <i class="fa-brands fa-telegram"></i> Join Community
      </a>
      <a class="vx-btn vx-btn-outline" href="#" id="tgSupportBtn" target="_blank" rel="noopener noreferrer" onclick="closeTelegramModal()">
        <i class="fa-solid fa-headset"></i> Contact Support
      </a>
    </div>
  </div>
</div>
