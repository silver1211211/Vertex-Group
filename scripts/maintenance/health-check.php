<?php
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__,2);if(!is_file($root.'/storage/install.lock')){fwrite(STDERR,"Installation lock is missing.\n");exit(1);}require $root.'/config.php';try{$pdo->query('SELECT 1');foreach(['storage/cache','storage/logs','storage/uploads','storage/temp','storage/sessions'] as $dir)if(!is_writable($root.'/'.$dir))throw new RuntimeException('Storage check failed');fwrite(STDOUT,"Vertex Group health check passed.\n");}catch(Throwable){fwrite(STDERR,"Vertex Group health check failed.\n");exit(1);}

