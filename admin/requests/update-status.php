<?php
require __DIR__.'/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Reload Food Requests and try again.');
}
$id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
$action = filter_input(INPUT_POST, 'action');
$reason = trim((string)filter_input(INPUT_POST, 'reason'));

try {
    $conn->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $conn->begin_transaction();
    if (!$id || $id<1 || !in_array($action,['approved','rejected'],true)) {
        throw new DomainException('Invalid request or decision.');
    }
    $r = requestQuery("SELECT donation_id,recipient_id,requested_quantity FROM food_requests
        WHERE request_id=? AND status='pending' AND donation_id IS NOT NULL FOR UPDATE",$id)->fetch_assoc();
    if (!$r) throw new DomainException('Request already reviewed or unavailable.');
    if ($action==='approved') {
        // Serialize approvals for the same donation. Fulfilled quantities stay consumed.
        $food = requestQuery("SELECT quantity FROM donations WHERE donation_id=? AND status='approved'
            AND availability='available' AND expiry_date>=CURDATE() FOR UPDATE",$r['donation_id'])->fetch_assoc();
        if (!$food) throw new DomainException('Donation unavailable, expired or not approved.');
        $used = requestQuery("SELECT COALESCE(SUM(requested_quantity),0) used_qty FROM food_requests
            WHERE donation_id=? AND status IN ('approved','fulfilled')",$r['donation_id'])->fetch_assoc();
        $remaining = $food['quantity'] - $used['used_qty'];
        if ($r['requested_quantity']<1 || $r['requested_quantity']>$remaining) {
            throw new DomainException('Insufficient stock. Available quantity: '.max(0,$remaining).'.');
        }
        $reason = null;
    } elseif ($reason==='' || strlen($reason)>255) {
        throw new DomainException('Enter a rejection reason of up to 255 bytes.');
    }
    $changed = requestQuery("UPDATE food_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),rejection_reason=?
        WHERE request_id=? AND status='pending'",$action,$adminId,$reason,$id);
    if ($changed!==1) throw new DomainException('Request changed. Please refresh.');
    $conn->commit();
    $_SESSION['flash_success']="Request #$id $action.";
} catch (Throwable $e) {
    $conn->rollback();
    if (!($e instanceof DomainException)) error_log($e->getMessage());
    $_SESSION['flash_error']=$e instanceof DomainException ? $e->getMessage() : 'Unable to update request. Check the database setup.';
}
header('Location: food_requests.php',true,303);
exit;
