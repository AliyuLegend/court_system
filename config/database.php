<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'court_system');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:20px;color:red;"><b>Database Connection Failed:</b> ' . htmlspecialchars($conn->connect_error) . '<br>Please edit config/database.php with your database credentials.</div>');
}
$conn->set_charset('utf8mb4');
