<?php define('PUBLIC_PAGE', true); require 'inc.php';
$dest = (($_SESSION['u']['role'] ?? '') === 'pembeli') ? 'toko.php' : 'login.php';
$_SESSION = [];
session_destroy();
back($dest);
