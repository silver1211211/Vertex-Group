<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';header_remove('X-Powered-By');$file=dirname(__DIR__).'/storage/logs/installation-report.json';if(!vertex_install_locked()||!is_file($file)){http_response_code(404);exit;}header('Content-Type: application/json');header('Content-Disposition: attachment; filename="vertex-installation-report.json"');header('Cache-Control: no-store');readfile($file);
