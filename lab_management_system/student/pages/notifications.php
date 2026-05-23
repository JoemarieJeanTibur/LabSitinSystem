<?php
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    redirect(APP_URL . '/login.php');
}

// Notifications are now a popup in the navbar.
// Redirect anyone who visits this URL directly back to dashboard.
redirect(APP_URL . '/student/dashboard.php');