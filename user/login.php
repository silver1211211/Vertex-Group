<?php
// user/login.php
require_once __DIR__ . '/../config.php';
security_headers(true);
if (is_logged_in()) { header('Location: dashboard.php'); exit; }
$loginCsrf=csrf_token('user_login_csrf');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!csrf_validate('user_login_csrf',$_POST['csrf_token']??null)){$error='Your session changed. Refresh and try again.';}
    $login_method = $_POST['login_method'] ?? 'email';
    $identifier   = trim($_POST['identifier'] ?? '');
    $password     = $_POST['password'] ?? '';
    global $pdo;$identifierHash=hash('sha256',strtolower($identifier));$rate=$pdo->prepare('SELECT COUNT(*) FROM user_login_attempts WHERE ip_address=? AND identifier_hash=? AND succeeded=0 AND attempted_at>=DATE_SUB(NOW(),INTERVAL ? SECOND)');$rate->execute([get_client_ip(),$identifierHash,LOGIN_ATTEMPT_WINDOW]);if((int)$rate->fetchColumn()>=MAX_LOGIN_ATTEMPTS)$error='Too many attempts. Please try again later.';
    if(!empty($error)){$loginCsrf=csrf_token('user_login_csrf');}else{
    $stmt = $login_method === 'email'
        ? $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1")
        : $pdo->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
    $stmt->execute([$identifier]);
    $user = $stmt->fetch();
    if ($user && verify_password($password, $user['password_hash'])) {
        if ($user['account_status'] !== 'active') {
            $error = 'Your account is ' . $user['account_status'] . '.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            $_SESSION['user_session_started_at']=time();$_SESSION['user_last_activity']=time();
            $_SESSION['user_session_version']=(int)($user['session_version']??1);
            $pdo->prepare('INSERT INTO user_login_attempts(ip_address,identifier_hash,user_id,succeeded,user_agent,attempted_at) VALUES(?,?,?,?,?,NOW())')->execute([get_client_ip(),$identifierHash,$user['id'],1,substr($_SERVER['HTTP_USER_AGENT']??'',0,255)]);
            $stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
            $stmt->execute([get_client_ip(), $user['id']]);
            $today = date('Y-m-d');
            if ($user['last_withdrawal_date'] !== $today) {
                $stmt = $pdo->prepare("UPDATE users SET daily_withdrawal_count = 0, last_withdrawal_date = ? WHERE id = ?");
                $stmt->execute([$today, $user['id']]);
            }
            log_activity($user['id'], 'login', 'User logged in');
            record_user_login($pdo,(int)$user['id'],true);
            header('Location: dashboard.php'); exit;
        }
    } else { $pdo->prepare('INSERT INTO user_login_attempts(ip_address,identifier_hash,user_id,succeeded,user_agent,attempted_at) VALUES(?,?,?,?,?,NOW())')->execute([get_client_ip(),$identifierHash,$user['id']??null,0,substr($_SERVER['HTTP_USER_AGENT']??'',0,255)]);if($user){record_user_login($pdo,(int)$user['id'],false);$failures=$pdo->prepare('SELECT COUNT(*) FROM user_login_attempts WHERE user_id=? AND succeeded=0 AND attempted_at>=DATE_SUB(NOW(),INTERVAL ? SECOND)');$failures->execute([$user['id'],LOGIN_ATTEMPT_WINDOW]);if((int)$failures->fetchColumn()===MAX_LOGIN_ATTEMPTS){increment_user_risk($pdo,(int)$user['id'],10);account_security_alert($pdo,(int)$user['id'],'excessive_login_failures','warning',['window_seconds'=>LOGIN_ATTEMPT_WINDOW]);}}$error = 'Invalid credentials. Please try again.'; }
    }
    $loginCsrf=csrf_token('user_login_csrf');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Sign In — Vertex Group</title>
    <link rel="icon" type="image/jpeg" href="images/img.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    :root {
    --tp:  #111111;   /* was #FFFFFF */
    --ts:  #888888;   /* was rgba(255,255,255,0.65) */
    --tl:  #BBBBBB;   /* was rgba(255,255,255,0.38) */
    --bd:  #E5E5E5;   /* was rgba(255,255,255,0.18) */
    --bg:  #FFFFFF;
}

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
        html, body { height:100%; }

        body {
            font-family: 'Urbane', 'Barlow', sans-serif;
            min-height: 100vh;
            color: var(--tp);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            position: relative;
            /* ── background image: dark city skyline at night (Unsplash CDN) ── */
            background-image: url('https://images.unsplash.com/photo-1480714378408-67cf0d13bc1b?auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center center;
            background-attachment: fixed;
        }

        /* ══ DARK OVERLAY ══ */
        /*.bg-overlay {*/
        /*    position: fixed; inset: 0; z-index: 1;*/
        /*    background:*/
        /*        linear-gradient(160deg,*/
        /*            rgba(43,27,10,0.88)   0%,*/
        /*            rgba(30,20,5,0.72)   40%,*/
        /*            rgba(10,5,0,0.86)  100%);*/
        /*}*/

        /* dot-grid texture on overlay */
        /*.bg-overlay::after {*/
        /*    content: '';*/
        /*    position: absolute; inset: 0;*/
        /*    background-image:*/
        /*        radial-gradient(circle, rgba(212,184,150,0.07) 1.5px, transparent 1.5px),*/
        /*        radial-gradient(circle, rgba(212,184,150,0.03) 1px,   transparent 1px);*/
        /*    background-size: 30px 30px, 15px 15px;*/
        /*    background-position: 0 0, 15px 15px;*/
        /*}*/

        /* ══ SILVER LIGHT RAYS ══ */
        .ray {
            position: fixed; top: -20%; height: 140%;
            pointer-events: none; will-change: transform, opacity;
            z-index: 2;
        }
        .ray-wide {
            width: 90px; left: -5%;
            background: linear-gradient(90deg,transparent,rgba(255,255,255,0.035) 30%,rgba(255,255,255,0.10) 50%,rgba(255,255,255,0.035) 70%,transparent);
            transform: skewX(-18deg);
            animation: raySweep 9s cubic-bezier(.4,0,.6,1) infinite;
        }
        .ray-thin {
            width: 36px; left: -5%;
            background: linear-gradient(90deg,transparent,rgba(255,255,255,0.13) 50%,transparent);
            transform: skewX(-18deg);
            animation: raySweep 9s cubic-bezier(.4,0,.6,1) 4.5s infinite;
        }
        @keyframes raySweep {
            0%   { transform: translateX(-200px) skewX(-18deg); opacity:0; }
            6%   { opacity:1; }
            92%  { opacity:1; }
            100% { transform: translateX(calc(100vw + 300px)) skewX(-18deg); opacity:0; }
        }

        /* ══ LAYOUT ══ */
        .page-wrap {
            position: relative; z-index: 10;
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px 60px;
        }

        .app-container {
            width: 100%;
            max-width: 440px;
        }

        /* ══ BRAND HEADER ══ */
        .brand-header {
            text-align: center;
           
            animation: fadeUp .6s var(--ease) both;
        }
        .brand-logo-wrap {
            display: inline-flex; align-items: center; justify-content: center;
            width: 68px; height: 68px;
            background: linear-gradient(135deg, var(--rp), var(--dp));
            border-radius: 22px;
      
            margin-bottom: 16px;
            box-shadow: 0 8px 30px rgba(232,84,27,0.55), 0 0 0 1px rgba(212,184,150,0.2);
        }
        .brand-logo-wrap img {
            width: 42px; height: 42px;
            object-fit: contain;
            filter: brightness(0) invert(1);
        }
        .brand-name {
            font-family: 'Urbane', 'Barlow', sans-serif;
            font-size: 28px; font-weight: 800;
            color: #fff; letter-spacing: -.02em;
            display: block; text-shadow: 0 2px 20px rgba(212,184,150,0.3);
        }
        .brand-tagline {
            font-size: 13px; color: var(--ts);
            margin-top: 6px; font-weight: 500;
            letter-spacing: .02em;
        }

        /* ══ GLASS CARD ══ */
        .login-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(28px) saturate(180%);
            -webkit-backdrop-filter: blur(28px) saturate(180%);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 28px;
            padding: 38px 32px;
            box-shadow:
                0 0 0 0.5px rgba(255,255,255,0.08) inset,
                0 24px 60px rgba(0,0,0,0.35),
                0 4px 16px rgba(232,84,27,0.2);
            animation: fadeUp .65s var(--ease) .1s both;
            position: relative;
            overflow: hidden;
        }

        /* top shimmer border */
        .login-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 1px;
            background: linear-gradient(90deg, transparent, rgba(212,184,150,0.6), transparent);
        }

        /* internal card shine */
        .login-card::after {
            content: '';
            position: absolute; top: 0; left: -60%; width: 50%; height: 100%;
            background: linear-gradient(90deg,transparent,rgba(255,255,255,0.04),transparent);
            transform: skewX(-18deg);
            animation: cardShine 6s ease-in-out 2s infinite;
            pointer-events: none;
        }
        @keyframes cardShine { 0%{left:-60%} 100%{left:130%} }

        .card-head { margin-bottom: 26px; }
        .card-head h1 {
            font-family: 'Urbane', 'Barlow', sans-serif;
            font-size: 26px; font-weight: 700;
            color: #000; letter-spacing: -.03em; margin-bottom: 6px;
        }
        .card-head p { font-size: 14px; color: var(--ts); line-height: 1.5; }

        /* ══ TABS ══ */
        .tab-group {
            display: flex;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            padding: 4px; border-radius: 13px;
            margin-bottom: 26px;
        }
        .tab-btn {
            flex: 1; border: none; background: transparent;
            padding: 10px 8px; border-radius: 10px;
            font-family: 'Urbane', 'Barlow', sans-serif;
            font-size: 12px; font-weight: 700; color: var(--ts);
            cursor: pointer; transition: all .2s var(--ease);
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .tab-btn.active {
            background: rgba(212,184,150,0.22);
            color: #fff;
            box-shadow: 0 2px 10px rgba(232,84,27,0.25);
            border: 1px solid rgba(212,184,150,0.25);
        }

        /* ══ INPUTS ══ */
        .input-group { margin-bottom: 18px; }
        .input-label {
            display: block;
            font-size: 11px; font-weight: 700;
            color: rgba(255,255,255,0.55);
            text-transform: uppercase; letter-spacing: .07em;
            margin-bottom: 8px;
        }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-icon {
            position: absolute; left: 16px;
            color: rgba(255,255,255,0.35); font-size: 15px;
            pointer-events: none; transition: color .2s; z-index:1;
        }
        .form-input {
            width: 100%;
            padding: 15px 16px 15px 46px;
            font-family: 'Urbane', 'Barlow', sans-serif;
            font-size: 15px; color: #fff;
            background: rgba(255,255,255,0.08);
            border: 1.5px solid rgba(255,255,255,0.15);
            border-radius: 14px; outline: none;
            transition: all .22s var(--ease);
            -webkit-appearance: none;
        }
        .form-input::placeholder { color: rgba(255,255,255,0.28); }
        .form-input:focus {
            background: rgba(255,255,255,0.13);
            border-color: rgba(212,184,150,0.6);
            box-shadow: 0 0 0 4px rgba(232,84,27,0.20);
        }
        .form-input:focus + .input-icon,
        .form-input:focus ~ .input-icon { color: var(--ap); }

        /* autofill override */
        .form-input:-webkit-autofill,
        .form-input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px rgba(43,27,10,0.60) inset !important;
            -webkit-text-fill-color: #fff !important;
            caret-color: #fff;
        }

        .toggle-pw {
            position: absolute; right: 14px;
            background: none; border: none;
            color: rgba(255,255,255,0.35);
            cursor: pointer; padding: 4px; font-size: 14px;
            transition: color .2s; z-index:1;
        }
        .toggle-pw:hover { color: var(--ap); }

        /* ══ BUTTON ══ */
        .btn-primary {
            width: 100%; padding: 16px;
            background: linear-gradient(135deg, var(--rp) 0%, var(--dp) 100%);
            color: #fff; border: none; border-radius: 14px;
            font-family: 'Urbane', 'Barlow', sans-serif;
            font-size: 15px; font-weight: 700;
            cursor: pointer; transition: all .25s var(--ease);
            display: flex; justify-content: center; align-items: center; gap: 8px;
            margin-top: 8px;
            box-shadow: 0 8px 28px rgba(232,84,27,0.45), 0 0 0 1px rgba(212,184,150,0.2);
            letter-spacing: .01em;
            position: relative; overflow: hidden;
        }
        .btn-primary::after {
            content: '';
            position: absolute; top: 0; width: 30%; height: 100%;
            background: linear-gradient(90deg,transparent,rgba(255,255,255,0.2),transparent);
            animation: btnShimmer 2.8s ease-in-out infinite;
        }
        @keyframes btnShimmer { 0%{left:-60%} 100%{left:160%} }
       .btn-primary {
    background: #E8541B;   /* solid, no gradient */
    box-shadow: none;
    /* DELETE: ::after btnShimmer animation */
}
.btn-primary:hover { background: #C94310; transform: none; }

        /* ══ ALERT ══ */
        .alert-box {
            background: rgba(220,38,38,0.18);
            border: 1px solid rgba(252,165,165,0.3);
            color: #FCA5A5;
            padding: 12px 16px; border-radius: 12px;
            font-size: 13px; font-weight: 600; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
            animation: fadeIn .3s ease;
        }

        /* ══ DIVIDER ══ */
        .divider {
            display: flex; align-items: center;
            margin: 22px 0;
            color: var(--tl); font-size: 12px; font-weight: 600;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px;
            background: rgba(255,255,255,0.12);
        }
        .divider span { padding: 0 12px; }

        .auth-link {
            text-align: center; font-size: 14px;
            color: var(--ts); font-weight: 500;
        }
        .auth-link a {
            color: var(--ap); text-decoration: none;
            font-weight: 700; transition: color .2s;
        }
        .auth-link a:hover { color: #fff; text-decoration: underline; }

        /* ══ TRUST ROW ══ */
        .trust-row {
            display: flex; justify-content: center;
            gap: 20px; flex-wrap: wrap;
            margin-top: 24px;
            animation: fadeIn .8s var(--ease) .4s both;
        }
        .trust-item {
            display: flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 600;
            color: rgba(255,255,255,0.45);
        }
        .trust-item i { color: rgba(212,184,150,0.7); }

        /* ══ PANES ══ */
        .pane { display: none; }
        .pane.active { display: block; animation: fadeIn .25s ease; }

        .empty-state { text-align: center; padding: 28px 0; }
        .empty-icon {
            width: 60px; height: 60px;
            background: rgba(212,184,150,0.15);
            color: var(--ap);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; margin: 0 auto 14px;
            border: 1px solid rgba(212,184,150,0.2);
        }
        .empty-state h3 { font-size:16px; font-weight:700; color:#fff; margin-bottom:6px; }
        .empty-state p  { font-size:13px; color:var(--ts); line-height:1.65; }

        /* ══ KEYFRAMES ══ */
        @keyframes fadeUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        @keyframes fadeIn { from{opacity:0} to{opacity:1} }

        /* ══ RESPONSIVE ══ */
        @media (max-width: 480px) {
            .login-card { padding: 28px 20px; border-radius: 22px; }
            .brand-name  { font-size: 24px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, .ray { animation: none !important; transition: none !important; }
        }
        .logo {
  height: 80px;  /* adjust this number — this is what actually works */
  width: auto;   /* preserves aspect ratio */
  display: block;
}
.logobox{
  display:flex;
  justify-content:center;
}
    </style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="stylesheet" href="../public/assets/css/auth-lite.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>

<!-- GRAPHITE OVERLAY -->
<div class="bg-overlay"></div>

<!-- SILVER LIGHT RAYS -->
<div class="ray ray-wide"></div>
<div class="ray ray-thin"></div>

<!-- PAGE CONTENT -->
<div class="page-wrap">
    <div class="app-container">

        <!-- Brand -->
        <div class="brand-header">
           <div class="logobox">
                <span class="vg-wordmark">Vertex Group</span>
         </div>
            <p class="brand-tagline">Invest. Complete Tasks. Earn. Repeat.</p>
        </div>

        <!-- Glass card -->
        <div class="login-card">
            <div class="card-head">
                <h1>Welcome back</h1>
                <p>Sign in to access your investment portfolio.</p>
            </div>

            <?php if (isset($error)): ?>
            <div class="alert-box">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <div class="tab-group">
                <button class="tab-btn active" onclick="switchTab('email', this)">
                    <i class="fa-regular fa-envelope"></i> Email
                </button>
                <button class="tab-btn" onclick="switchTab('phone', this)">
                    <i class="fa-solid fa-mobile-screen"></i> Phone
                </button>
                <button class="tab-btn" onclick="switchTab('telegram', this)">
                    <i class="fa-brands fa-telegram"></i> Telegram
                </button>
            </div>

            <!-- EMAIL -->
            <div id="email" class="pane active">
                <form method="POST" action=""><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($loginCsrf)?>">
                    <input type="hidden" name="login_method" value="email">
                    <div class="input-group">
                        <label class="input-label">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-envelope input-icon"></i>
                            <input type="email" name="identifier" class="form-input"
                                required placeholder="name@example.com" autocomplete="email">
                        </div>
                    </div>
                    <div class="input-group">
                        <label class="input-label">Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" name="password" id="pw-email" class="form-input"
                                required placeholder="••••••••" autocomplete="current-password">
                            <button type="button" class="toggle-pw" onclick="togglePassword('pw-email')">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">
                        Sign In &nbsp;<i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>
            </div>

            <!-- PHONE -->
            <div id="phone" class="pane">
                <form method="POST" action=""><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($loginCsrf)?>">
                    <input type="hidden" name="login_method" value="phone">
                    <div class="input-group">
                        <label class="input-label">Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="tel" name="identifier" class="form-input"
                                required placeholder="+1 (555) 000-0000">
                        </div>
                    </div>
                    <div class="input-group">
                        <label class="input-label">Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" name="password" id="pw-phone" class="form-input"
                                required placeholder="••••••••" autocomplete="current-password">
                            <button type="button" class="toggle-pw" onclick="togglePassword('pw-phone')">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">
                        Sign In &nbsp;<i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>
            </div>

            <!-- TELEGRAM -->
            <div id="telegram" class="pane">
                <div class="empty-state">
                    <div class="empty-icon"><i class="fa-brands fa-telegram"></i></div>
                    <h3>Telegram Login</h3>
                    <p>One-tap login via Telegram is coming soon.<br>Please use email or phone for now.</p>
                </div>
            </div>

            <div class="divider"><span>OR</span></div>
            <div class="auth-link">New to Vertex Group? <a href="register.php">Create an account</a></div>
        </div>

        <!-- Trust row -->
        <div class="trust-row">
            <div class="trust-item"><i class="fa-solid fa-shield-halved"></i> SSL Secured</div>
            <div class="trust-item"><i class="fa-solid fa-lock"></i> Encrypted</div>
            <div class="trust-item"><i class="fa-solid fa-headset"></i> 24/7 Support</div>
        </div>

    </div>
</div>

<script>
    /* ── Tab switcher ── */
    function switchTab(id, btn) {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.pane').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(id).classList.add('active');
    }

    /* ── Password toggle ── */
    function togglePassword(id) {
        const input = document.getElementById(id);
        const icon  = input.nextElementSibling.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

</script>
</body>
</html>
