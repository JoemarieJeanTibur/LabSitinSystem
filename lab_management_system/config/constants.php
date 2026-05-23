<?php
// Global App Configuration Constants
define('APP_NAME', 'Lab Sit-in System');

// Check if we are running on local XAMPP
if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    define('APP_URL', 'http://localhost/lab_management_system');
} else {
    // Otherwise, use the live InfinityFree URL
    define('APP_URL', 'https://labmanagementsystem.42web.io');
}

define('MAX_SESSIONS', 30);     // max sit-in sessions per student
define('POINTS_PER_SITIN', 1);  // reward points awarded per sit-in

// Report export formats
define('EXPORT_CSV', 'csv');
define('EXPORT_DOCX', 'docx');
define('EXPORT_PDF', 'pdf');
?>