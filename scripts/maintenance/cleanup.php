<?php
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__,2);$cutoff=time()-86400;$removed=0;foreach([$root.'/storage/temp',$root.'/storage/cache'] as $dir){foreach(glob($dir.'/*')?:[] as $file){if(is_file($file)&&filemtime($file)<$cutoff&&str_starts_with(realpath($file)?:'',realpath($dir)?:'!')){if(@unlink($file))$removed++;}}}fwrite(STDOUT,"Removed $removed expired temporary file(s).\n");

