<?php
require_once __DIR__.'/../../includes/auth.php';
requireRole('admin');
require_once __DIR__.'/../../config/database.php';

function userHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function userQuery($sql, ...$args) {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($args) {
        $stmt->bind_param(str_repeat('s', count($args)), ...$args);
    }
    $stmt->execute();
    return $stmt->get_result() ?: $stmt->affected_rows;
}

function userNotice($message, $success = false) {
    $_SESSION[$success ? 'flash_success' : 'flash_error'] = $message;
    header('Location: users.php', true, 303);
    exit;
}

function checkUserPost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('POST required.');
    }
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Reload the page and try again.');
    }
}

function userIdFrom($source) {
    $id = filter_input($source, 'id', FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if (!$id) userNotice('Invalid user ID.');
    return $id;
}

$adminId = (int)$_SESSION['user_id'];
if (!userQuery("SELECT user_id FROM users WHERE user_id=? AND role='admin'", $adminId)->num_rows) {
    http_response_code(403);
    exit('Admin access required.');
}

// Only offer roles supported by the installed database.
$roleType = userQuery("SHOW COLUMNS FROM users LIKE 'role'")->fetch_assoc()['Type'];
$roles = ['donor', 'coordinator'];
if (strpos($roleType, "'recipient'") !== false) $roles[] = 'recipient';
