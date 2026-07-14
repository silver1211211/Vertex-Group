<?php
http_response_code(404);
$_SERVER['REDIRECT_STATUS'] = 404;
require __DIR__ . '/error.php';
