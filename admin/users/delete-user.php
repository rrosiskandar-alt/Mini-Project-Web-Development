<?php
require __DIR__.'/common.php';
checkUserPost();
$id = userIdFrom(INPUT_POST);
if ($id === $adminId) userNotice('You cannot delete your account.');

try {
    // Prevent ON DELETE SET NULL from silently unassigning a coordinator.
    $count = userQuery("DELETE FROM users WHERE user_id=? AND role <> 'admin'
        AND NOT EXISTS (SELECT 1 FROM relief_centres WHERE coordinator_id=?)", $id, $id);
    if ($count !== 1) userNotice('Account missing, protected or assigned to a centre.');
    userNotice('User deleted successfully.', true);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1451) userNotice('This user has linked records and cannot be deleted.');
    error_log($e->getMessage());
    userNotice('Unable to delete this account.');
}
