<?php
$code = (int)($_GET['status'] ?? $_SERVER['REDIRECT_STATUS'] ?? $_SERVER['REDIRECT_REDIRECT_STATUS'] ?? 500);
$allowed = [400,401,402,403,404,405,408,409,410,413,419,422,429,500,501,502,503,504];
if (!in_array($code, $allowed, true)) $code = 500;
http_response_code($code);
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$errors = [
  400=>['Bad request','We could not understand that request. Check the information and try again.','triangle-exclamation'],
  401=>['Sign in required','Your session may have ended. Sign in and try that action again.','user-lock'],
  402=>['Action required','This request needs an additional account action before it can continue.','circle-info'],
  403=>['Access unavailable','You do not have permission to view this page or perform this action.','shield-halved'],
  404=>['Page not found','The page may have moved, the link may be outdated, or the address may be incorrect.','map-location-dot'],
  405=>['Action not allowed','This page does not support the request method that was used.','hand'],
  408=>['Request timed out','The request took too long. Check your connection and try again.','clock'],
  409=>['Request conflict','The information changed before the action completed. Refresh and try again.','arrows-rotate'],
  410=>['No longer available','This page or feature has been permanently removed.','box-archive'],
  413=>['Request too large','The submitted data is larger than the server can accept.','file-circle-exclamation'],
  419=>['Session expired','Your security token expired. Refresh the previous page and submit again.','hourglass-end'],
  422=>['Check your information','Some submitted details could not be accepted. Review them and try again.','list-check'],
  429=>['Please slow down','Too many requests were received. Wait briefly before trying again.','gauge-high'],
  500=>['Something went wrong','An unexpected server error occurred. Please try again in a moment.','server'],
  501=>['Not available yet','The requested functionality is not available on this server.','screwdriver-wrench'],
  502=>['Service connection failed','A connected service returned an invalid response. Please try again shortly.','link-slash'],
  503=>['Temporarily unavailable','The service is undergoing maintenance or is temporarily busy.','wrench'],
  504=>['Service timed out','A connected service took too long to respond. Please try again shortly.','stopwatch'],
];
[$title,$message,$icon] = $errors[$code];
$canRetry = in_array($code,[408,409,419,429,500,502,503,504],true);
$scriptDirectory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/error.php')));
$basePath = $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/');
$assetBase = $basePath . '/public/assets';
$homeUrl = $basePath . '/';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<title><?php echo $code.' — '.htmlspecialchars($title); ?> | Vertex Group</title>
<link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars($assetBase.'/images/brand/favicon.svg',ENT_QUOTES); ?>">
<link rel="stylesheet" href="<?php echo htmlspecialchars($assetBase.'/vendor/fontawesome/css/all.min.css',ENT_QUOTES); ?>">
<style>
:root{--blue:#2555dc;--blue-dark:#173aa9;--ink:#0f172a;--muted:#64748b;--line:#dbe3ef;--surface:#fff;--bg:#f3f6fb}*{box-sizing:border-box;margin:0;padding:0}html,body{min-height:100%}body{font-family:'Barlow',system-ui,sans-serif;background:var(--bg);color:var(--ink);display:grid;place-items:center;padding:24px;min-height:100vh;overflow-x:hidden}body:before,body:after{content:'';position:fixed;border-radius:50%;filter:blur(2px);pointer-events:none}body:before{width:420px;height:420px;left:-170px;top:-180px;background:radial-gradient(circle,rgba(37,85,220,.15),transparent 68%)}body:after{width:360px;height:360px;right:-150px;bottom:-170px;background:radial-gradient(circle,rgba(56,189,248,.13),transparent 68%)}.page{width:100%;max-width:560px;position:relative}.brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:18px;font-weight:900;font-size:20px;color:#142451}.mark{width:38px;height:38px;display:grid;place-items:center;border-radius:11px;background:linear-gradient(145deg,var(--blue),var(--blue-dark));color:#fff;box-shadow:0 10px 26px rgba(37,85,220,.24)}.card{background:rgba(255,255,255,.94);border:1px solid var(--line);border-radius:26px;padding:42px 38px;text-align:center;box-shadow:0 24px 70px rgba(15,23,42,.09);backdrop-filter:blur(12px)}.icon{width:70px;height:70px;margin:0 auto 20px;border-radius:20px;display:grid;place-items:center;background:#edf3ff;color:var(--blue);font-size:27px;border:1px solid #dbe7ff}.code{font-size:12px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;color:var(--blue);margin-bottom:9px}.title{font-size:30px;line-height:1.1;font-weight:900;letter-spacing:-.035em;margin-bottom:12px}.message{max-width:410px;margin:0 auto;color:var(--muted);font-size:16px;line-height:1.65}.actions{display:flex;justify-content:center;gap:10px;margin-top:28px}.btn{min-height:46px;border-radius:12px;padding:12px 20px;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;border:1px solid var(--line);font:800 14px 'Barlow',sans-serif;cursor:pointer;background:#fff;color:var(--ink)}.btn-primary{background:var(--blue);border-color:var(--blue);color:#fff;box-shadow:0 10px 24px rgba(37,85,220,.22)}.help{font-size:12px;color:#94a3b8;text-align:center;margin-top:16px}@media(max-width:560px){body{padding:16px}.card{padding:34px 20px;border-radius:22px}.title{font-size:26px}.message{font-size:15px}.actions{flex-direction:column}.btn{width:100%}}
@media(prefers-color-scheme:dark){:root{--blue:#7593ff;--blue-dark:#315bea;--ink:#f4f7fb;--muted:#a8b2c2;--line:#303b4b;--surface:#171e29;--bg:#0f141d;color-scheme:dark}.brand{color:var(--ink)}.card{background:rgba(23,30,41,.96);box-shadow:0 24px 70px rgba(0,0,0,.32)}.icon{background:#1d2a4d;border-color:#334a82}.btn{background:#202a38;color:var(--ink)}.btn-primary{background:var(--blue-dark);border-color:var(--blue-dark);color:#fff}.help{color:var(--muted)}}
</style>
</head>
<body>
<main class="page">
  <div class="brand"><span class="mark">V</span> Vertex Group</div>
  <section class="card" aria-labelledby="errorTitle">
    <div class="icon"><i class="fa-solid fa-<?php echo htmlspecialchars($icon); ?>" aria-hidden="true"></i></div>
    <div class="code">Error <?php echo $code; ?></div>
    <h1 class="title" id="errorTitle"><?php echo htmlspecialchars($title); ?></h1>
    <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <div class="actions">
      <a class="btn btn-primary" href="<?php echo htmlspecialchars($homeUrl,ENT_QUOTES); ?>"><i class="fa-solid fa-house"></i> Return home</a>
      <?php if($canRetry): ?><button class="btn" type="button" onclick="location.reload()"><i class="fa-solid fa-rotate-right"></i> Try again</button><?php else: ?><button class="btn" type="button" data-home="<?php echo htmlspecialchars($homeUrl,ENT_QUOTES); ?>" onclick="history.length>1?history.back():location.assign(this.dataset.home)"><i class="fa-solid fa-arrow-left"></i> Go back</button><?php endif; ?>
    </div>
  </section>
  <p class="help">If the problem continues, contact Vertex Group support.</p>
</main>
</body>
</html>
