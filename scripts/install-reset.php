<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$confirmed=in_array('--confirm=RESET-INSTALLER',$argv,true);
if(!$confirmed){fwrite(STDERR,"Usage: php scripts/install-reset.php --confirm=RESET-INSTALLER\nThis removes only the installation lock. It never deletes configuration or database data.\n");exit(2);}
$lock=$root.'/storage/install.lock';if(!is_file($lock)){fwrite(STDOUT,"Installer is already unlocked.\n");exit;}
@chmod($lock,0640);if(!@unlink($lock)){fwrite(STDERR,"The installation lock could not be removed.\n");exit(3);}fwrite(STDOUT,"Installer lock removed. Existing database detection remains active; production data was not changed.\n");
