<?php
$pageTitle = 'Search Students';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$query = trim($_GET['q'] ?? '');
$isAjax = isset($_GET['ajax']);

if ($isAjax) {
    header('Content-Type: application/json');
    if ($query === '') { echo '[]'; exit; }
    $conn = getConnection();
    $like = '%' . $query . '%';
    $stmt = $conn->prepare("
        SELECT id_number, first_name, last_name, middle_name, course, course_level, email, remaining_hours
        FROM users
        WHERE role = 'student'
          AND (id_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)
        ORDER BY last_name ASC
        LIMIT 50
    ");
    $stmt->bind_param("ssss", $like, $like, $like, $like);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($results);
    exit;
}

// Non-AJAX: just redirect to dashboard (modal handles everything now)
redirect(APP_URL . '/admin/dashboard.php');