<?php
require __DIR__.'/common.php';
$pageTitle='FloodCare | Food Requests';
$search=trim((string)filter_input(INPUT_GET,'search'));
$statuses=['pending','approved','rejected','fulfilled'];
$status=filter_input(INPUT_GET,'status');
if (!in_array($status,$statuses,true)) $status='';
$rows=[];
$failed=false;
$pending=0;
try {
    // Original centre requests have no recipient or donor stock reference.
    $fields = array_column(requestQuery("SHOW COLUMNS FROM food_requests")->fetch_all(MYSQLI_ASSOC), 'Field');
    if (!in_array('donation_id', $fields, true) && !in_array('recipient_id', $fields, true)) {
        $rows = requestQuery("SELECT r.request_id,r.status,r.created_at,r.unit,
            r.quantity_required AS qty,r.description AS message,r.food_name AS food,
            COALESCE(c.centre_name,CONCAT('Centre #',r.centre_id)) AS location,
            NULL AS donation_id,NULL AS recipient,NULL AS email,NULL AS reviewed_at,
            NULL AS reviewer,NULL AS rejection_reason,0 AS ready,NULL AS remaining
            FROM food_requests r
            LEFT JOIN relief_centres c ON c.centre_id=r.centre_id
            WHERE (?='' OR r.status=?) AND LOCATE(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                CONVERT(CONCAT_WS(' ',r.food_name,r.description,c.centre_name,r.request_id)
                USING utf8mb4) COLLATE utf8mb4_unicode_ci)>0
            ORDER BY r.status='pending' DESC,r.request_id DESC",
            $status,$status,$search)->fetch_all(MYSQLI_ASSOC);
    } else {
        $rows=requestQuery("SELECT r.request_id,r.status,r.created_at,r.reviewed_at,r.rejection_reason,
            r.donation_id,COALESCE(r.requested_quantity,r.quantity_required) qty,r.unit,
            COALESCE(r.message,r.description) message,u.name recipient,u.email,a.name reviewer,
            COALESCE(d.food_name,r.food_name) food,COALESCE(d.pickup_location,c.centre_name) location,
            d.quantity-COALESCE(s.used_qty,0) remaining,
            (d.status='approved' AND d.availability='available' AND d.expiry_date>=CURDATE()) ready
            FROM food_requests r
            LEFT JOIN users u ON u.user_id=r.recipient_id
            LEFT JOIN users a ON a.user_id=r.reviewed_by
            LEFT JOIN donations d ON d.donation_id=r.donation_id
            LEFT JOIN relief_centres c ON c.centre_id=r.centre_id
            LEFT JOIN (SELECT donation_id,SUM(requested_quantity) used_qty FROM food_requests
                WHERE status IN ('approved','fulfilled') GROUP BY donation_id) s ON s.donation_id=r.donation_id
            WHERE (?='' OR r.status=?) AND LOCATE(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                CONVERT(CONCAT_WS(' ',u.name,u.email,d.food_name,r.food_name,c.centre_name,d.pickup_location,r.message,r.description,r.request_id)
                USING utf8mb4) COLLATE utf8mb4_unicode_ci)>0
            ORDER BY r.status='pending' DESC,r.request_id DESC",$status,$status,$search)->fetch_all(MYSQLI_ASSOC);
    }
    foreach ($rows as $row) if ($row['status']==='pending') $pending++;
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $failed=true;
}
$colors=['pending'=>'warning','approved'=>'success','rejected'=>'danger','fulfilled'=>'primary'];
include __DIR__.'/../../includes/admin-header.php';
?>
<div class="page-heading">
    <h1>Food Requests</h1>
    <p>Review recipient requests and reserve food for collection.</p>
</div>
<?php foreach (['flash_success'=>'success','flash_error'=>'danger'] as $key=>$color): ?>
    <?php if (isset($_SESSION[$key])): ?>
        <div role="alert" class="alert alert-<?= $color ?> alert-dismissible fade show">
            <?= requestHtml($_SESSION[$key]) ?>
            <button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION[$key]); ?>
    <?php endif; ?>
<?php endforeach; ?>
<form method="get" class="content-card mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-lg-6">
            <label for="search" class="form-label">Search Food Requests</label>
            <input class="form-control" id="search" name="search" type="search"
                value="<?= requestHtml($search) ?>" placeholder="ID, recipient, food, location or message">
        </div>
        <div class="col-lg-3">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $option): ?>
                    <option value="<?= $option ?>" <?= $option===$status?'selected':'' ?>><?= ucfirst($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
            <a class="btn btn-outline-secondary" href="food_requests.php">Reset</a>
        </div>
    </div>
</form>
<section class="content-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="mb-0">Request List</h4>
        <div>
            <span class="badge rounded-pill bg-primary"><?= $failed?'—':count($rows) ?> results</span>
            <span class="badge rounded-pill text-bg-warning"><?= $failed?'—':$pending ?> pending</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light"><tr>
                <th>Request</th><th>Recipient</th><th>Food / Pickup</th><th>Requested</th>
                <th>Available</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">
                    <?= $failed?'Could not load requests. Check the database setup.':(($search!=='' || $status!=='')?'No matching requests.':'No food requests yet.') ?>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $id=(int)$r['request_id'];
                $available=$r['ready']?max(0,(float)$r['remaining']):0;
            ?>
                <tr>
                    <th scope="row">#<?= $id ?><br><small class="text-muted fw-normal"><?= requestHtml($r['created_at']) ?></small></th>
                    <td><?= requestHtml($r['recipient']??'Centre request') ?><br><small><?= requestHtml($r['email']) ?></small></td>
                    <td><strong><?= requestHtml($r['food']) ?></strong><br><?= requestHtml($r['location']) ?>
                        <?php if ($r['message']): ?><details><summary class="small text-primary">Message</summary><?= requestHtml($r['message']) ?></details><?php endif; ?>
                    </td>
                    <td><?= requestHtml($r['qty'].($r['unit'] ? ' — Unit: '.$r['unit'] : '')) ?></td>
                    <td><?= $r['donation_id']?$available:'—' ?></td>
                    <td><span class="badge text-bg-<?= $colors[$r['status']]??'secondary' ?>"><?= requestHtml(ucfirst($r['status']??'Unknown')) ?></span>
                        <?php if ($r['reviewed_at']): ?><details><summary class="small">Decision</summary>
                            <?= requestHtml($r['reviewer'].' · '.$r['reviewed_at']) ?><br><?= requestHtml($r['rejection_reason']) ?>
                        </details><?php endif; ?>
                    </td>
                    <td>
                    <?php if (!$r['donation_id']): ?><small class="text-muted">Centre request · Read only</small>
                    <?php elseif ($r['status']==='pending'): ?>
                        <form method="post" action="update-status.php" class="d-flex flex-wrap gap-2">
                            <input type="hidden" name="request_id" value="<?= $id ?>">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <button class="btn btn-sm btn-outline-success" name="action" value="approved"
                                <?= $available<$r['qty']?'disabled':'' ?>
                                onclick="return confirm('Approve request #<?= $id ?> and reserve this quantity?')">Approve</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse"
                                data-bs-target="#reason<?= $id ?>" aria-controls="reason<?= $id ?>" aria-expanded="false">Reject</button>
                            <div class="collapse w-100" id="reason<?= $id ?>">
                                <label class="small" for="why<?= $id ?>">Reason required</label>
                                <textarea id="why<?= $id ?>" class="form-control mb-2" maxlength="255" name="reason"></textarea>
                                <button name="action" value="rejected" class="btn btn-sm btn-danger">Confirm rejection</button>
                            </div>
                        </form>
                        <?php if ($available<$r['qty']): ?><small class="text-muted">Insufficient or unavailable stock</small><?php endif; ?>
                    <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__.'/../../includes/admin-footer.php'; ?>
