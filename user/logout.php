<?php
// user/logout.php - User logout
require_once __DIR__ . '/../config.php';

session_destroy();
header('Location: ../index.php');
exit;
