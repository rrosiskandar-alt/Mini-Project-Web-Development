<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

function finishCentreDeletion($key, $message)
{
    $_SESSION[$key] = $message;
    header('Location: relief_centres.php', true, 303);
    exit;
}

// Accept only the POST form on the relief centre list.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the Delete button on the Relief Centres page.');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request. Reload the Relief Centres page and try again.');
}

$centreId = filter_input(
    INPUT_POST,
    'centre_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
);

if (!$centreId) {
    finishCentreDeletion('flash_error', 'Invalid relief centre ID.');
}

require_once __DIR__ . '/../../config/database.php';

try {
    // ON DELETE RESTRICT protects centres referenced by food_requests.
    // The database checks the relationship during this same operation.
    $stmt = $conn->prepare(
        'DELETE FROM relief_centres WHERE centre_id = ?'
    );
    $stmt->bind_param('i', $centreId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted === 0) {
        finishCentreDeletion('flash_error', 'Relief centre not found. It may already have been deleted.');
    }

    finishCentreDeletion('flash_success', 'Relief centre deleted successfully.');
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1451) {
        finishCentreDeletion(
            'flash_error',
            'This centre has linked records and cannot be deleted. You can deactivate it instead.'
        );
    }

    error_log($e->getMessage());
    finishCentreDeletion('flash_error', 'Unable to delete this relief centre. Please try again.');
}
