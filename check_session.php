<?php
require_once 'config.php';

echo "<h1>Session Info</h1>";
echo "Session ID: " . session_id() . "<br>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Username: " . ($_SESSION['username'] ?? 'NOT SET') . "<br>";

// Show cookies
echo "<h2>Cookies:</h2>";
foreach ($_COOKIE as $key => $value) {
    echo "$key: $value<br>";
}
?>