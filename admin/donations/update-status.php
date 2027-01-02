<?php
require_once __DIR__.'/../../includes/auth.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Reload Donations and try again.');
}
require_once __DIR__.'/../../config/database.php';
$conn->query("SET time_zone = '+08:00'");
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
$money = $action === 'cash';
try {
    if (!$id || $id < 1 || !in_array($action, ['approved','rejected','cash'], true)) {
        throw new DomainException('Invalid donation or action.');
    }
    if ($money) {
        $stmt = $conn->prepare("UPDATE monetary_donations SET payment_status='successful'
            WHERE monetary_id=? AND payment_method='Cash' AND payment_status='pending' AND amount>0");
        $stmt->bind_param('i',$id);
    } else {
        $stmt = $conn->prepare("UPDATE donations SET status=?
            WHERE donation_id=? AND status='pending'
            AND (?='rejected' OR (availability='available' AND expiry_date>=CURDATE() AND quantity>0))");
        $stmt->bind_param('sis',$action,$id,$action);
    }
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        throw new DomainException('No change. Check the latest status, availability and expiry date.');
    }
    $_SESSION['flash_success'] = $money ? 'Cash receipt confirmed.' : "Food donation $action.";
} catch (DomainException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $_SESSION['flash_error'] = 'Unable to update this record.';
}
header('Location: donations.php'.($money?'?type=money':''),true,303);
exit;
