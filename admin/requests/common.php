<?php
require_once __DIR__.'/../../includes/auth.php';
requireRole('admin');
require_once __DIR__.'/../../config/database.php';
$conn->query("SET time_zone = '+08:00'");

function requestQuery($sql, ...$values) {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($values) $stmt->bind_param(str_repeat('s',count($values)), ...$values);
    $stmt->execute();
    return $stmt->get_result() ?: $stmt->affected_rows;
}

function requestHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$adminId = (int) $_SESSION['user_id'];
if (!requestQuery("SELECT user_id FROM users WHERE user_id=? AND role='admin'", $adminId)->num_rows) {
    http_response_code(403);
    exit('Admin access required.');
}
