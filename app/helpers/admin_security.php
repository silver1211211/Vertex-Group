<?php

function admin_client_ip(): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function admin_security_headers(): void {
    if (headers_sent()) return;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store, private');
}

function admin_not_found(): void {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Not Found';
    exit;
}

function admin_ip_restriction_enabled(): bool {
    return get_setting('admin_ip_restriction_enabled', '0') === '1';
}

function admin_ip_is_approved(string $ip): bool {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id FROM admin_allowed_ips WHERE ip_address=? AND status='active' LIMIT 1");
        $stmt->execute([$ip]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        app_log('Admin IP allowlist check failed', 'ERROR');
        return false;
    }
}

function enforce_admin_ip_allowlist(): void {
    if (!admin_ip_restriction_enabled()) return;
    $ip = admin_client_ip();
    if (!admin_ip_is_approved($ip)) admin_not_found();
    global $pdo;
    $pdo->prepare('UPDATE admin_allowed_ips SET last_used_at=NOW() WHERE ip_address=?')->execute([$ip]);
}

function admin_secure_session_cookie(): void {
    if (headers_sent() || session_status() !== PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(session_name(), session_id(), [
        'expires' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Strict'
    ]);
}

function admin_begin_session(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['is_admin'] = true;
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_started_at'] = time();
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['admin_ip'] = admin_client_ip();
    $_SESSION['admin_session_token'] = bin2hex(random_bytes(32));
    $_SESSION['admin_device_id'] = hash('sha256', (string)($_COOKIE['vertex_admin_device'] ?? bin2hex(random_bytes(32))));
    $deviceSeed = (string)($_COOKIE['vertex_admin_device'] ?? bin2hex(random_bytes(32)));
    setcookie('vertex_admin_device',$deviceSeed,['expires'=>time()+31536000,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Strict']);
    $_SESSION['admin_device_id'] = hash('sha256',$deviceSeed);
    global $pdo;
    try {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE admin_active_sessions SET invalidated_at=NOW(),invalidation_reason='replaced_by_new_login' WHERE admin_id=? AND invalidated_at IS NULL")->execute([(int)$admin['id']]);
        $pdo->prepare("INSERT INTO admin_active_sessions(admin_id,session_token_hash,device_id,ip_address,user_agent,created_at,last_seen_at) VALUES(?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE session_token_hash=VALUES(session_token_hash),device_id=VALUES(device_id),ip_address=VALUES(ip_address),user_agent=VALUES(user_agent),created_at=NOW(),last_seen_at=NOW(),invalidated_at=NULL,invalidation_reason=NULL")
            ->execute([(int)$admin['id'],hash('sha256',$_SESSION['admin_session_token']),$_SESSION['admin_device_id'],admin_client_ip(),substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]);
        $pdo->prepare("INSERT INTO admin_trusted_devices(admin_id,device_id,friendly_name,browser,operating_system,first_seen_at,last_used_at,last_ip,trusted_at) VALUES(?,?,?,?,?,NOW(),NOW(),?,NULL) ON DUPLICATE KEY UPDATE last_used_at=NOW(),last_ip=VALUES(last_ip),removed_at=NULL")
            ->execute([(int)$admin['id'],$_SESSION['admin_device_id'],'New device',admin_browser_name(),admin_os_name(),admin_client_ip()]);
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); app_log('Admin session registry unavailable','ERROR'); }
    admin_secure_session_cookie();
}

function admin_end_session(string $reason, bool $log = true): void {
    $adminId = (int)($_SESSION['admin_id'] ?? 0);
    if ($log && $adminId) log_activity($adminId, $reason, str_replace('_', ' ', ucfirst($reason)));
    unset($_SESSION['admin_id'], $_SESSION['is_admin'], $_SESSION['admin_username'],
        $_SESSION['admin_started_at'], $_SESSION['admin_last_activity'], $_SESSION['admin_ip']);
    session_regenerate_id(true);
}

function enforce_admin_session(): void {
    if (!is_admin()) return;
    global $pdo;
    $identity = $pdo->prepare('SELECT id,username,is_admin FROM users WHERE id=? AND is_admin=1 LIMIT 1');
    $identity->execute([(int)($_SESSION['admin_id'] ?? 0)]);
    $admin = $identity->fetch(PDO::FETCH_ASSOC);
    if (!$admin) {
        admin_end_session('admin_privilege_revoked');
        admin_not_found();
    }
    $now = time();
    $started = (int)($_SESSION['admin_started_at'] ?? $now);
    $last = (int)($_SESSION['admin_last_activity'] ?? $now);
    if (($now - $last) > ADMIN_IDLE_TIMEOUT || ($now - $started) > ADMIN_ABSOLUTE_TIMEOUT) {
        admin_end_session('admin_session_timeout');
        header('Location: ' . admin_url('login.php'));
        exit;
    }
    if (!hash_equals((string)($_SESSION['admin_ip'] ?? ''), admin_client_ip())) {
        admin_end_session('admin_session_ip_changed');
        admin_not_found();
    }
    $token=(string)($_SESSION['admin_session_token']??'');
    if($token===''){admin_end_session('admin_session_invalidated');header('Location: '.admin_url('login.php').'?replaced=1');exit;}
    $active=$pdo->prepare('SELECT session_token_hash,invalidated_at FROM admin_active_sessions WHERE admin_id=? LIMIT 1');
    $active->execute([(int)$_SESSION['admin_id']]);$active=$active->fetch(PDO::FETCH_ASSOC);
    if(!$active||$active['invalidated_at']!==null||!hash_equals((string)$active['session_token_hash'],hash('sha256',$token))){admin_end_session('admin_session_replaced');header('Location: '.admin_url('login.php').'?replaced=1');exit;}
    $pdo->prepare('UPDATE admin_active_sessions SET last_seen_at=NOW() WHERE admin_id=?')->execute([(int)$_SESSION['admin_id']]);
    $_SESSION['admin_last_activity'] = $now;
    $_SESSION['admin_username'] = (string)$admin['username'];
    admin_secure_session_cookie();
}

function admin_browser_name(): string { $ua=(string)($_SERVER['HTTP_USER_AGENT']??'Unknown'); foreach(['Edg'=>'Edge','Chrome'=>'Chrome','Firefox'=>'Firefox','Safari'=>'Safari'] as $n=>$v)if(stripos($ua,$n)!==false)return $v; return 'Other'; }
function admin_os_name(): string { $ua=(string)($_SERVER['HTTP_USER_AGENT']??'Unknown'); foreach(['Windows'=>'Windows','Android'=>'Android','iPhone'=>'iOS','Macintosh'=>'macOS','Linux'=>'Linux'] as $n=>$v)if(stripos($ua,$n)!==false)return $v; return 'Other'; }

function log_security_event(?int $actorId,string $actorType,string $action,string $outcome,array $context=[]): void {
    global $pdo; try{$pdo->prepare('INSERT INTO security_events(actor_id,actor_type,action,outcome,ip_address,device_id,user_agent,context_json,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())')->execute([$actorId,$actorType,$action,$outcome,admin_client_ip(),$_SESSION['admin_device_id']??null,substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),$context?json_encode($context,JSON_UNESCAPED_SLASHES):null]);}catch(Throwable $e){app_log('Security event logging failed','ERROR');}
}

function admin_login_rate_status(string $ip): array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) AS attempts, UNIX_TIMESTAMP(MAX(attempted_at)) AS latest_epoch FROM admin_login_attempts WHERE ip_address=? AND succeeded=0 AND attempted_at>=DATE_SUB(NOW(), INTERVAL ? SECOND)');
    $stmt->execute([$ip, LOGIN_ATTEMPT_WINDOW]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['attempts'=>0,'latest_epoch'=>null];
    $attempts = (int)$row['attempts'];
    $retry = $attempts >= MAX_LOGIN_ATTEMPTS && $row['latest_epoch'] ? max(1, LOGIN_ATTEMPT_WINDOW - (time() - (int)$row['latest_epoch'])) : 0;
    return ['locked'=>$retry > 0, 'retry_after'=>$retry, 'attempts'=>$attempts];
}

function record_admin_login_attempt(string $identifier, bool $success, ?int $adminId = null): void {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO admin_login_attempts(ip_address,identifier_hash,admin_id,succeeded,user_agent,attempted_at) VALUES(?,?,?,?,?,NOW())');
    $stmt->execute([admin_client_ip(), hash('sha256', strtolower(trim($identifier))), $adminId, $success ? 1 : 0, substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);
}
