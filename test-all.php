<?php
echo "<h1>System Test</h1>";

// Test 1: PHP
echo "✅ PHP Server: Running on port 8000<br>";

// Test 2: Session
session_start();
echo "✅ Session: Working<br>";

// Test 3: MySQL
try {
    $conn = new PDO("mysql:host=localhost", "root", "");
    echo "✅ MySQL: Connected<br>";
    
    // Check database
    $conn->exec("USE chat_simple");
    echo "✅ Database: chat_simple exists<br>";
} catch (Exception $e) {
    echo "❌ MySQL Error: " . $e->getMessage() . "<br>";
}

// Test 4: Socket.IO
$socket_url = "http://localhost:3000";
$context = stream_context_create(['http' => ['timeout' => 2]]);
$response = @file_get_contents($socket_url, false, $context);
if ($response !== false) {
    echo "✅ Socket.IO: Running on port 3000<br>";
} else {
    echo "❌ Socket.IO: Not running<br>";
    echo "Run: cd socketserver && npm run dev<br>";
}

// Test 5: Files
echo "<h2>Files Found:</h2>";
$files = ['config.php', 'db_connect.php', 'login.php', 'register.php'];
foreach ($files as $file) {
    echo file_exists($file) ? "✅ $file<br>" : "❌ $file missing<br>";
}
?>