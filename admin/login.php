<?php
require_once __DIR__ . '/../config.php';
if(isset($_SESSION['admin_id'])&&$_SESSION['is_admin']){header('Location: dashboard.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $username=$_POST['username']??''; $password=$_POST['password']??'';
  global $pdo;
  $stmt=$pdo->prepare("SELECT * FROM users WHERE (username=? OR email=?) AND is_admin=1 LIMIT 1");
  $stmt->execute([$username,$username]);
  $admin=$stmt->fetch(PDO::FETCH_ASSOC);
  if($admin&&verify_password($password,$admin['password_hash'])){
    $_SESSION['admin_id']=$admin['id'];$_SESSION['is_admin']=true;$_SESSION['admin_username']=$admin['username'];
    log_activity($admin['id'],'admin_login','Admin logged in from '.$_SERVER['REMOTE_ADDR']);
    header('Location: dashboard.php');exit;
  }else{$error='Invalid credentials';app_log("Admin login failed: $username",'WARNING');}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Login — Vertex Group</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
body{
  font-family:'Urbane','Barlow',sans-serif;
  background:#F5F3F0;
  min-height:100vh;display:flex;align-items:center;justify-content:center;
  padding:20px;-webkit-font-smoothing:antialiased;
  animation:fadeIn .4s ease;
}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
/* subtle grid pattern */
body::before{
  content:'';position:fixed;inset:0;
  background-image:linear-gradient(rgba(232,84,27,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(232,84,27,.04) 1px,transparent 1px);
  background-size:32px 32px;pointer-events:none;
}
.wrap{position:relative;z-index:1;width:100%;max-width:420px;}

/* top brand strip */
.brand-bar{
  text-align:center;margin-bottom:28px;
}
.brand-bar .logo{
  /*width:56px;height:56px;*/
  display:inline-flex;align-items:center;justify-content:center;
  margin-bottom:14px;
}
.brand-bar .logo i{color:#fff;font-size:24px;}
.brand-bar h1{
  font-family:'Urbane','Barlow',sans-serif;
  font-size:26px;font-weight:900;color:#0A0A0A;letter-spacing:.01em;
}
.brand-bar p{font-size:13px;color:#9CA3AF;font-weight:500;margin-top:3px;}

/* card */
.box{
  background:#FFFFFF;
  border:1px solid #E8EAED;
  border-radius:20px;
  padding:32px;
  box-shadow:0 4px 24px rgba(0,0,0,.06),0 1px 4px rgba(0,0,0,.04);
}
.error{
  background:#fee2e2;border:1px solid #fecaca;border-radius:10px;
  padding:11px 14px;font-size:13px;font-weight:600;color:#b91c1c;
  margin-bottom:20px;display:flex;align-items:center;gap:8px;
}
.label{display:block;font-size:11px;font-weight:700;color:#374151;letter-spacing:.03em;margin-bottom:6px;}
.field{position:relative;margin-bottom:16px;}
.field-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#9CA3AF;font-size:14px;pointer-events:none;}
.inp{
  width:100%;background:#FFFFFF;
  border:1.5px solid #D1D5DB;border-radius:10px;
  padding:11px 14px 11px 40px;
  font-family:'Urbane','Barlow',sans-serif;font-size:14px;color:#0A0A0A;
  outline:none;transition:border-color .15s,box-shadow .15s;
  min-height:44px;
}
.inp:focus{border-color:#E8541B;box-shadow:0 0 0 3px rgba(232,84,27,.12);}
.inp::placeholder{color:#9CA3AF;}
.btn-login{
  width:100%;padding:13px;
  background:#E8541B;border:none;border-radius:10px;
  font-family:'Urbane','Barlow',sans-serif;font-size:14px;font-weight:800;color:#fff;
  cursor:pointer;transition:all .18s;
  display:flex;align-items:center;justify-content:center;gap:9px;
  box-shadow:0 4px 16px rgba(232,84,27,.32);
  margin-top:8px;
}
.btn-login:hover{background:#D44F1A;transform:translateY(-1px);box-shadow:0 6px 20px rgba(232,84,27,.38);}
.btn-login:active{transform:scale(.98);}
.warn{
  margin-top:20px;background:#fff7ed;
  border:1px solid #fed7aa;border-radius:10px;
  padding:11px 14px;font-size:12.5px;color:#92400e;
  display:flex;align-items:center;gap:8px;font-weight:600;
}
.footer-note{text-align:center;margin-top:18px;font-size:12px;color:#9CA3AF;}

</style>
<link rel="stylesheet" href="../public/assets/css/vertex-design-system.css?v=1">
<link rel="icon" type="image/svg+xml" href="../public/assets/images/brand/favicon.svg">
</head>
<body>
<div class="wrap">
  <div class="brand-bar">
    <div class="logo" style="width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#2B2B2B,#444);display:inline-flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(43,43,43,.3);margin-bottom:14px;">
      <i class="fa-solid fa-chart-line" style="color:#E8541B;font-size:22px;"></i>
    </div>
    <h1>Vertex Group</h1>
    <p>Admin Panel &mdash; Secure Access</p>
  </div>
  <div class="box">
    <?php if($error):?>
    <div class="error"><i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error);?></div>
    <?php endif;?>
    <form method="POST">
      <label class="label">Username or Email</label>
      <div class="field">
        <i class="fa-solid fa-user field-icon"></i>
        <input type="text" name="username" class="inp" placeholder="Administrator username" autocomplete="username" required autofocus>
      </div>
      <label class="label">Password</label>
      <div class="field">
        <i class="fa-solid fa-lock field-icon"></i>
        <input type="password" name="password" class="inp" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn-login">
        <i class="fa-solid fa-shield-halved"></i> Sign In to Admin
      </button>
    </form>
    <div class="warn">
      <i class="fa-solid fa-triangle-exclamation"></i>
      Restricted access. Unauthorized entry is prohibited.
    </div>
  </div>
  <div class="footer-note">Vertex Group &copy; <?php echo date('Y'); ?> &mdash; Operations console</div>
</div>
</body>
</html>
