<?php
// config.php - Configuration File
session_start();

// Display all errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'chat_simple');

// Application URLs
define('SOCKET_URL', 'http://localhost:3000');
define('SITE_NAME', "Desmond's Chat App");

// Timezone
date_default_timezone_set('UTC');
?>