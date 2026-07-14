<?php
require_once __DIR__.'/../../config.php';require_admin();require_method('POST');header('Content-Type: application/json');
json_error('Direct one-click approval is disabled. Create and authorize a withdrawal review batch.',410);
