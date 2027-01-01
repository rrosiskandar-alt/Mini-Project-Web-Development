<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

function returnToCentres($key, $message)
{
    $_SESSION[$key] = $message;
    header('Location: relief_centres.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the status button on the Relief Centres page.');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request. Reload the Relief Centres page and try again.');
}

$centreId = filter_input(
    INPUT_POST,
    'centre_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$status = $_POST['status'] ?? '';

if (!$centreId || !in_array($status, ['active', 'inactive'], true)) {
    returnToCentres('flash_error', 'Invalid relief centre ID or status.');
}

require_once __DIR__ . '/../../config/database.php';

try {
    // Set the requested value explicitly so a repeated POST cannot reverse it.
    $stmt = $conn->prepare(
        'UPDATE relief_centres SET status = ? WHERE centre_id = ?'
    );
    $stmt->bind_param('si', $status, $centreId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();

    if ($changed === 0) {
        // A matching row may already have the requested status.
        $check = $conn->prepare(
            'SELECT status FROM relief_centres WHERE centre_id = ?'
        );
        $check->bind_param('i', $centreId);
        $check->execute();
        $check->bind_result($currentStatus);
        $found = $check->fetch();
        $check->close();

        if (!$found) {
            returnToCentres('flash_error', 'Relief centre not found.');
        }
        if ($currentStatus !== $status) {
            returnToCentres('flash_error', 'Status changed. Check the list and try again.');
        }
        returnToCentres('flash_success', "Relief centre is already $status.");
    }

    $message = $status === 'active'
        ? 'Relief centre activated successfully.'
        : 'Relief centre deactivated successfully.';

    returnToCentres('flash_success', $message);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    returnToCentres('flash_error', 'Unable to update centre status. Please try again.');
}
