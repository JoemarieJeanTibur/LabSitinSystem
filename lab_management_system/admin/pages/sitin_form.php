<?php
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

// AJAX: fetch student info by ID
if (isset($_GET['fetch_student'])) {
    $conn = getConnection();
    $id = trim($_GET['id'] ?? '');
    $stmt = $conn->prepare("SELECT first_name, middle_name, last_name, remaining_hours, course FROM users WHERE id_number = ? AND role = 'student' LIMIT 1");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $s = $stmt->get_result()->fetch_assoc();
    header('Content-Type: application/json');
    echo $s ? json_encode(['found' => true, 'name' => trim(($s['first_name'] ?? '').' '.($s['middle_name'] ?? '').' '.($s['last_name'] ?? '')), 'remaining' => $s['remaining_hours'], 'course' => $s['course']]) : json_encode(['found' => false]);
    exit;
}

// POST: submit sit-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sitin_submit'])) {
    $conn = getConnection();
    $student_id = trim($_POST['student_id'] ?? '');
    $purpose    = trim($_POST['purpose'] ?? '');
    $lab        = trim($_POST['lab'] ?? '');
    $station    = trim($_POST['station'] ?? '');

    // Validate student exists
    $stmt = $conn->prepare("SELECT remaining_hours FROM users WHERE id_number = ? AND role = 'student' LIMIT 1");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();

    if (!$student) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?sitin_error=Student not found.');
        exit;
    }

    if ($student['remaining_hours'] <= 0) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?sitin_error=Student has no remaining hours.');
        exit;
    }

    // Check for active session
    $check = $conn->prepare("SELECT id FROM sit_in_sessions WHERE student_id = ? AND status = 'active' LIMIT 1");
    $check->bind_param("s", $student_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?sitin_error=Student already has an active session.');
        exit;
    }

    // Insert new session
    $ins = $conn->prepare("INSERT INTO sit_in_sessions (student_id, purpose, lab_name, station_number) VALUES (?, ?, ?, ?)");
    $ins->bind_param("ssss", $student_id, $purpose, $lab, $station);
    if ($ins->execute()) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?sitin_success=1');
    } else {
        header('Location: ' . APP_URL . '/admin/dashboard.php?sitin_error=Failed to start sit-in session: ' . urlencode($conn->error));
    }
    exit;
}

// If accessed directly without POST or AJAX, redirect to dashboard
header('Location: ' . APP_URL . '/admin/dashboard.php');
exit;
?>