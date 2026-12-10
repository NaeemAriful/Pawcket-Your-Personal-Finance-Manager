<?php
// Database settings come from environment variables when they are set (Docker / Render),
// and fall back to the XAMPP defaults for local development.
define('DB_SERVER', getenv('DB_HOST') ?: 'localhost');
define('DB_USERNAME', getenv('DB_USER') ?: 'root');
define('DB_PASSWORD', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'pawcketdb');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
