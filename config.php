<?php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'pawcketdb');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
