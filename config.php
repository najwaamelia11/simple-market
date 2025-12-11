<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_NAME', 'simple_market');
define('DB_USER', 'root');
define('DB_PASS', ''); 

define('SITE_NAME', 'Simple Market');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/tugas-akhir');

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit();
}
$_SESSION['last_activity'] = time();
?>