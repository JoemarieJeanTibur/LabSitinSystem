<?php
require_once 'config/database.php';
$conn = getConnection();

echo "<h2>Database Schema Diagnostics</h2>";

function checkTable($conn, $table) {
    echo "<h3>Table: $table</h3>";
    $res = $conn->query("DESCRIBE $table");
    if (!$res) {
        echo "<p style='color:red'>Table '$table' DOES NOT EXIST!</p>";
        return;
    }
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

checkTable($conn, 'users');
checkTable($conn, 'announcements');
checkTable($conn, 'sit_in_sessions');

echo "<h3>Applying Fixes...</h3>";

$queries = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(255) DEFAULT NULL AFTER total_points",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS notifs_read_at TIMESTAMP NULL DEFAULT NULL AFTER profile_picture",
    "ALTER TABLE announcements ADD COLUMN IF NOT EXISTS recipient_id VARCHAR(50) DEFAULT NULL AFTER created_by",
    "ALTER TABLE sit_in_sessions ADD COLUMN IF NOT EXISTS purpose VARCHAR(255) DEFAULT NULL AFTER student_id"
];

foreach ($queries as $sql) {
    if ($conn->query($sql)) {
        echo "<p style='color:green'>SUCCESS: $sql</p>";
    } else {
        echo "<p style='color:red'>ERROR: " . $conn->error . " (Query: $sql)</p>";
    }
}

echo "<h3>Verifying after fixes...</h3>";
checkTable($conn, 'users');

echo "<p>Migration complete. Delete this file after use.</p>";
?>