<?php
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__,2);$failed=[];foreach(['storage/install.lock','storage/.htaccess','.htaccess'] as $file)if(!is_file($root.'/'.$file))$failed[]=$file;foreach(['storage','storage/logs','storage/sessions'] as $dir)if(!is_dir($root.'/'.$dir)||!is_writable($root.'/'.$dir))$failed[]=$dir;fwrite($failed?STDERR:STDOUT,$failed?'Security check failed.\n':'Security check passed.\n');exit($failed?1:0);

