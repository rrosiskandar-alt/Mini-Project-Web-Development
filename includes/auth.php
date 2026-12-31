
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '/Mini-Project-Web-Development/');

// Check whether user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect user to their dashboard
function redirectDashboard() {

    $role = strtolower(trim($_SESSION['role'] ?? ''));

    switch ($role) {

        case 'admin':
            header("Location: " . BASE_URL . "admin/dashboard.php");
            break;

        case 'coordinator':
            header("Location: " . BASE_URL . "coordinator/dashboard.php");
            break;

        case 'donor':
            header("Location: " . BASE_URL . "donor/dashboard.php");
            break;

        case 'recipient':
            header("Location: " . BASE_URL . "recipient/dashboard.php");
            break;

        default:
            session_unset();
            session_destroy();
            header("Location: " . BASE_URL . "login.php?error=invalid_role");   
    }

    exit;
}
// Protect pages based on user role
function requireRole($role) {

    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "login.php");
        exit;
    }

    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit("Access denied.");
    }
}

// Generate CSRF token
function csrfToken() {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function verifyCsrf($token) {

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
