<?php
// Auto-detect environment (works with ports like :8000 and any local IP)
$is_localhost = (isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'], '10.0.') !== false || strpos($_SERVER['HTTP_HOST'], '192.168.') !== false || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false)) || (php_sapi_name() === 'cli') || (php_sapi_name() === 'cli-server');

if ($is_localhost) {
    // 🏠 LOCAL DATABASE SETTINGS
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $db = 'hospital_queue';
    $port = '3306';
} else {
    // 🌐 INFINITYFREE DATABASE SETTINGS
    $host = 'sql206.infinityfree.com';
    $user = 'if0_41481042';
    $pass = 'W5zpW5qqJQovI';
    $db = 'if0_41481042_hospital_queue';
    $port = '3306';
}

$conn = mysqli_init();

// Connection logic
$conn->real_connect($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Select database
if ($conn->select_db($db) === false) {
    die("Database not found: " . $db);
}
?>