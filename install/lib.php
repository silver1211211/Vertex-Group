<?php
declare(strict_types=1);
const VERTEX_INSTALL_MIN_PHP='8.1.0';
function install_root(): string{return dirname(__DIR__);}
function install_escape(string $v): string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function install_json(array $v,int $status=200): never {http_response_code($status);header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode($v);exit;}
function install_session(): void {if(session_status()===PHP_SESSION_ACTIVE)return;session_name('vertex_installer');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Strict']);session_start();}
function install_csrf(): string {return $_SESSION['install_csrf']??=bin2hex(random_bytes(32));}
function install_require_csrf(): void {if(!hash_equals((string)($_SESSION['install_csrf']??''),(string)($_POST['csrf']??'')))throw new RuntimeException('Your installer session expired. Refresh and try again.');}
function install_requirements(): array {
 $extensions=['pdo'=>'PDO','pdo_mysql'=>'PDO MySQL','bcmath'=>'BCMath','openssl'=>'OpenSSL','mbstring'=>'Mbstring','json'=>'JSON','fileinfo'=>'FileInfo','gd'=>'GD','zip'=>'ZIP','curl'=>'cURL'];$out=[];
 $out[]=['name'=>'PHP '.VERTEX_INSTALL_MIN_PHP.' or newer','state'=>version_compare(PHP_VERSION,VERTEX_INSTALL_MIN_PHP,'>=')?'passed':'failed','detail'=>PHP_VERSION];
 foreach($extensions as $ext=>$label)$out[]=['name'=>$label,'state'=>extension_loaded($ext)?'passed':'failed','detail'=>extension_loaded($ext)?'Available':'Required extension is missing'];
 foreach(['storage','storage/cache','storage/logs','storage/uploads','storage/temp','storage/sessions','silver/1211/uploads'] as $dir){$path=install_root().'/'.$dir;if(!is_dir($path))@mkdir($path,0750,true);$out[]=['name'=>ucwords(str_replace(['/','-'],' ',$dir)),'state'=>is_dir($path)&&is_writable($path)?'passed':'failed','detail'=>is_writable($path)?'Writable':'Must be writable'];}
 return $out;
}
function install_requirements_pass(): bool {return !array_filter(install_requirements(),fn($r)=>$r['state']==='failed');}
function install_https(): bool {return (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https';}
function install_url(): string {$scheme=install_https()?'https':'http';$host=preg_replace('/[^A-Za-z0-9.\-:\[\]]/','',(string)($_SERVER['HTTP_HOST']??'localhost'));$base=vertex_install_base_url();return $scheme.'://'.$host.($base?:'');}
function install_cpanel_available(): bool {return extension_loaded('curl')&&getenv('CPANEL_HOST')&&getenv('CPANEL_USERNAME')&&getenv('CPANEL_API_TOKEN');}
function install_cpanel_call(string $module,string $function,array $params): array {if(!install_cpanel_available())throw new RuntimeException('cPanel provisioning is unavailable.');$host=preg_replace('/[^A-Za-z0-9.\-]/','',(string)getenv('CPANEL_HOST'));$user=(string)getenv('CPANEL_USERNAME');$url='https://'.$host.':2083/execute/'.$module.'/'.$function.'?'.http_build_query($params);$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Authorization: cpanel '.$user.':'.getenv('CPANEL_API_TOKEN')],CURLOPT_SSL_VERIFYPEER=>true]);$raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);$result=json_decode((string)$raw,true);if($status!==200||!is_array($result)||($result['status']??0)!==1)throw new RuntimeException('cPanel could not provision the database.');return $result;}
function install_cpanel_provision(): array {$account=preg_replace('/[^a-z0-9]/','',strtolower((string)getenv('CPANEL_USERNAME')));$suffix=substr(bin2hex(random_bytes(5)),0,8);$database=substr($account.'_vertex_'.$suffix,0,63);$username=substr($account.'_vx_'.$suffix,0,32);$password=install_random_secret(24).'!9aA';install_cpanel_call('Mysql','create_database',['name'=>$database]);try{install_cpanel_call('Mysql','create_user',['name'=>$username,'password'=>$password]);install_cpanel_call('Mysql','set_privileges_on_database',['user'=>$username,'database'=>$database,'privileges'=>'ALL PRIVILEGES']);}catch(Throwable $e){try{install_cpanel_call('Mysql','delete_database',['name'=>$database]);}catch(Throwable){}throw $e;}return ['host'=>'localhost','port'=>3306,'database'=>$database,'username'=>$username,'password'=>$password];}
function install_safe_error(Throwable $e): string {error_log('Vertex installer: '.$e->getMessage());return 'The operation could not be completed safely. Check the supplied details and try again.';}
function install_config_export(array $values): string {$allowed=['APP_ENV','APP_NAME','APP_URL','APP_TIMEZONE','APP_CURRENCY','APP_LOGO','SUPPORT_EMAIL','SUPPORT_TELEGRAM','DB_HOST','DB_PORT','DB_DATABASE','DB_USERNAME','DB_PASSWORD','APP_KEY','ENCRYPTION_KEY','SESSION_SECRET','CSRF_SECRET','COOKIE_SECRET','JWT_SECRET','ADMIN_EMAIL','ADMIN_ROUTE','ADMIN_LOGIN_METHOD','WEBAUTHN_RP_ID','WEBAUTHN_ORIGIN','WEBAUTHN_RP_NAME'];$data=array_intersect_key($values,array_flip($allowed));return "<?php\nif (!defined('BASE_PATH')) { http_response_code(404); exit; }\nreturn ".var_export($data,true).";\n";}
function install_random_secret(int $bytes=32): string{return rtrim(strtr(base64_encode(random_bytes($bytes)),'+/','-_'),'=');}
function install_crons(string $base): array {$php='php';return [
 'Investments'=>'Use the hosting scheduler configured for the existing investment engine; no duplicate runner is installed.',
 'Withdrawal confirmations'=>"$php $base/scripts/blockchain/confirm-withdrawals.php",
 'Security checks'=>"$php $base/scripts/maintenance/security-check.php",
 'Cleanup'=>"$php $base/scripts/maintenance/cleanup.php",
 'Maintenance'=>"$php $base/scripts/maintenance/health-check.php",
 ];}
