<?php
declare(strict_types=1);
function vertex_install_root(): string {return dirname(__DIR__);}
function vertex_install_locked(): bool {return is_file(vertex_install_root().'/storage/install.lock');}
function vertex_install_is_request(): bool {$path=(string)(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)??'');return preg_match('~(?:^|/)install(?:/|$)~',$path)===1;}
function vertex_install_legacy_exists(): bool {
    if(is_file(vertex_install_root().'/storage/config.php'))return true;
    try{$pdo=new PDO('mysql:host=localhost;port=3306;dbname=allycoop_db;charset=utf8mb4','allycoop_user','allycoop_user',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$tables=$pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','ledger_entries','deposits','withdrawals')")->fetchAll(PDO::FETCH_COLUMN);if(count($tables)<3)return false;$admins=(int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_admin=1')->fetchColumn();return $admins>0;}catch(Throwable){return false;}
}
function vertex_install_base_url(): string {$script=str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/'));if(str_ends_with($script,'/install'))$script=substr($script,0,-8);return rtrim($script,'/');}
function vertex_install_bootstrap(): void {
    if(PHP_SAPI==='cli')return;
    $installer=vertex_install_is_request();
    if(vertex_install_locked()||vertex_install_legacy_exists()){if($installer)return;return;}
    if($installer)return;
    $base=vertex_install_base_url();header('Location: '.($base?:'').'/install',true,302);exit;
}
