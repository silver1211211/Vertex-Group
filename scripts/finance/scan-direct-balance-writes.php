<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}$root=dirname(__DIR__,2);$allowed=['app/services/ledger.php','database/','scripts/finance/'];$violations=[];
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($it as $f){if(!$f->isFile()||strtolower($f->getExtension())!=='php')continue;$rel=str_replace('\\','/',substr($f->getPathname(),strlen($root)+1));if(array_filter($allowed,fn($p)=>str_starts_with($rel,$p)))continue;$text=file_get_contents($f->getPathname());if(preg_match('/UPDATE\s+users\s+SET[\s\S]{0,250}\b(balance|total_deposited|commission_balance|total_withdrawn)\b/i',$text))$violations[]=$rel;}
foreach($violations as $v)echo "DIRECT_BALANCE_WRITE $v\n";exit($violations?2:0);
