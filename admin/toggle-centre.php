
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

require_once __DIR__ . '/../config/database.php';

// Only allow POST requests

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: relief-centres.php");
    exit;
}

// Verify CSRF token

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit("Invalid request.");
}

// Validate centre ID

$centreId = filter_input(
    INPUT_POST,
    'centre_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$centreId) {
    http_response_code(400);
    exit("Invalid relief centre ID.");
}

// Update relief centre status

$stmt = $conn->prepare(
    "UPDATE relief_centres
     SET status = CASE
         WHEN status = 'active' THEN 'inactive'
         ELSE 'active'
     END
     WHERE centre_id = ?"
);

$stmt->bind_param("i", $centreId);
$stmt->execute();

if ($stmt->affected_rows > 0) {

    $_SESSION['flash_success'] =
        "Relief centre status updated successfully!";

} else {

    $_SESSION['flash_error'] =
        "Relief centre not found.";

}

$stmt->close();

header("Location: relief-centres.php");
exit;
