<?php
require_once __DIR__ . '/../config/database.php';

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)));
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function getUserByIdNumber(string $id_number): array|false {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ?");
    $stmt->bind_param("s", $id_number);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getRemainingHours(string $id_number): int {
    $user = getUserByIdNumber($id_number);
    return $user ? (int)$user['remaining_hours'] : 0;
}

function getUserPoints(string $id_number): int {
    $user = getUserByIdNumber($id_number);
    return $user ? (int)$user['total_points'] : 0;
}

function flashMessage(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool {
        return isset($_SESSION['user_id']);
    }
}
