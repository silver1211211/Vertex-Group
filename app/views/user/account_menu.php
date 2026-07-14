<div class="am-overlay" id="accountMenuOverlay" hidden style="display:none" onclick="if(event.target===this)closeAccountMenu()">
  <aside class="am-drawer" aria-label="Account menu">
    <div class="am-head"><span class="am-head-title">Menu</span><button class="am-close" onclick="closeAccountMenu()" aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button></div>
    <div class="am-body">
      <a class="am-item" href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      <a class="am-item" href="profile.php"><i class="fa-solid fa-user"></i> Account</a>
      <a class="am-item" href="recharge.php"><i class="fa-solid fa-circle-arrow-down"></i> Deposit</a>
      <a class="am-item" href="withdraw.php"><i class="fa-solid fa-circle-arrow-up"></i> Withdraw</a>
      <a class="am-item" href="vip.php"><i class="fa-solid fa-crown"></i> VIP Plans</a>
      <a class="am-item" href="team.php"><i class="fa-solid fa-users"></i> Team</a>
      <div class="am-sep"></div>
      <button class="am-item" onclick="closeAccountMenu();openTelegramModal()"><i class="fa-brands fa-telegram"></i> Community &amp; Support</button>
      <a class="am-item danger" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out</a>
    </div>
  </aside>
</div>
