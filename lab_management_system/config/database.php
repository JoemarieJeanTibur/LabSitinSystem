<?php
// Check if we are running on local XAMPP
if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    // Local XAMPP Database Credentials
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'lab_management_system');
} else {
    // Live InfinityFree Database Credentials
    define('DB_HOST', 'sql102.byetcluster.com');
    define('DB_USER', 'if0_41983455');
    define('DB_PASS', 'joems1201');
    define('DB_NAME', 'if0_41983455_labdb');
}

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}
?>