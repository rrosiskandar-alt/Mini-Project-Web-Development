<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'FloodCare | Donations';
function donationHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$money = filter_input(INPUT_GET, 'type') === 'money';
$search = trim((string)filter_input(INPUT_GET, 'search'));
$statuses = $money
    ? ['pending', 'successful', 'failed']
    : ['pending', 'approved', 'rejected', 'delivered', 'cancelled'];
$status = filter_input(INPUT_GET, 'status');
if (!in_array($status, $statuses, true)) $status = '';

$loadFailed = false;
$legacy = false;
$rows = [];
$pending = 0;
$total = 0;
try {
    $conn->query("SET time_zone = '+08:00'");
    if ($money) {
        $sql = "SELECT m.monetary_id AS id, u.name,u.email,m.payment_method AS item,
            m.transaction_reference AS details,m.amount AS quantity,
            m.payment_status AS status,m.created_at AS submitted
            FROM monetary_donations m JOIN users u ON u.user_id=m.donor_id";
    } else {
        $fields = array_column($conn->query('SHOW COLUMNS FROM donations')->fetch_all(MYSQLI_ASSOC), 'Field');
        $legacy = !in_array('food_name', $fields, true) && in_array('request_id', $fields, true);
        if ($legacy) {
            // Older installations keep food and location on the linked request.
            $sql = "SELECT d.donation_id AS id,u.name,u.email,f.food_name AS item,d.notes AS description,
                c.centre_name AS details,d.quantity,f.unit,NULL AS availability,NULL AS expiry,
                0 AS expired,d.status,d.created_at AS submitted
                FROM donations d LEFT JOIN users u ON u.user_id=d.donor_id
                LEFT JOIN food_requests f ON f.request_id=d.request_id
                LEFT JOIN relief_centres c ON c.centre_id=f.centre_id";
        } else {
            $sql = "SELECT d.donation_id AS id,u.name,u.email,d.food_name AS item,d.description,
                d.pickup_location AS details,d.quantity,d.availability,d.expiry_date AS expiry,
                d.expiry_date < CURDATE() AS expired,d.status,d.created_at AS submitted
                FROM donations d LEFT JOIN users u ON u.user_id=d.donor_id";
        }
    }
    $stmt = $conn->prepare("SELECT * FROM ($sql) AS records
        WHERE (?='' OR records.status=?)
        AND LOCATE(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci, CONVERT(CONCAT_WS(' ',name,email,item,details) USING utf8mb4) COLLATE utf8mb4_unicode_ci)>0
        ORDER BY submitted DESC");
    $stmt->bind_param('sss', $status, $status, $search);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    foreach ($rows as $row) {
        if ($row['status'] === 'pending') $pending++;
        if ($money && $row['status'] === 'successful') {
            $total += (int)round((float)$row['quantity'] * 100);
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $loadFailed = true;
}

$colors = ['pending'=>'warning', 'successful'=>'success', 'approved'=>'success',
           'failed'=>'danger', 'rejected'=>'danger', 'delivered'=>'primary'];
include __DIR__ . '/../../includes/admin-header.php';
?>
<div class="page-heading mb-4">
    <h1>Donations</h1>
    <p>Review contributions from FloodCare donors.</p>
</div>
<?php foreach (['flash_success'=>'success','flash_error'=>'danger'] as $key=>$color): ?>
    <?php if (isset($_SESSION[$key])): ?>
        <div role="alert" class="alert alert-<?= $color ?> alert-dismissible fade show">
            <?= donationHtml($_SESSION[$key]) ?>
            <button class="btn-close" aria-label="Close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION[$key]); ?>
    <?php endif; ?>
<?php endforeach; ?>
<nav class="nav nav-pills gap-2 mb-4" aria-label="Donation type">
    <a class="nav-link <?= !$money?'active':'' ?>" href="donations.php">
        <i class="bi bi-basket me-1"></i> Food Donations
    </a>
    <a class="nav-link <?= $money?'active':'' ?>" href="donations.php?type=money">
        <i class="bi bi-wallet2 me-1"></i> Monetary Donations
    </a>
</nav>
<form class="content-card mb-4" method="get">
    <input type="hidden" name="type" value="<?= $money?'money':'food' ?>">
    <div class="row g-3 align-items-end">
        <div class="col-lg-6">
            <label for="search" class="form-label">Search Donations</label>
            <input class="form-control" id="search" name="search" type="search"
                   placeholder="<?= $money?'Donor, email, payment method or reference':'Donor, email, food or location' ?>"
                   value="<?= donationHtml($search) ?>">
        </div>
        <div class="col-lg-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" name="status" id="status">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $option): ?>
                    <option value="<?= $option ?>" <?= $option===$status?'selected':'' ?>><?= ucfirst($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
            <a class="btn btn-outline-secondary" href="donations.php<?= $money?'?type=money':'' ?>">Reset</a>
        </div>
    </div>
</form>
<section class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0"><?= $money?'Monetary':'Food' ?> Donations</h4>
        <div>
            <span class="badge bg-primary rounded-pill"><?= $loadFailed ? '—' : count($rows) ?> results</span>
            <span class="badge text-bg-warning rounded-pill"><?= $loadFailed ? '—' : $pending ?> pending</span>
        </div>
    </div>
    <?php if ($money): ?>
        <p>Successful payments in these results <strong><?= $loadFailed ? '—' : 'RM '.number_format($total/100,2) ?></strong></p>
        <p class="text-muted small">Online banking and QR payments in the demo are simulated.</p>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Donor</th>
                    <th><?= $money?'Method / Reference':'Food / Location' ?></th>
                    <th><?= $money?'Amount':'Quantity' ?></th>
                    <?php if (!$money): ?><th>Expiry</th><?php endif; ?>
                    <th>Submitted</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="text-center py-4" colspan="<?= $money?6:7 ?>"><?php if ($loadFailed): ?>
                    Donations could not be loaded. <a href="">Try again</a>
                <?php elseif ($search !== '' || $status !== ''): ?>
                    No matching donations. Try another search or reset the filters.
                <?php else: ?>
                    No <?= $money ? 'monetary' : 'food' ?> donations yet.
                <?php endif; ?></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong><?= donationHtml($row['name']) ?></strong><br>
                        <small class="text-muted"><?= donationHtml($row['email']) ?></small></td>
                    <td><?= donationHtml($row['item'] ?? '—') ?><br>
                        <small class="text-muted"><?= donationHtml($row['details'] ?? '—') ?></small>
                        <?php if (!$money && $row['description']): ?>
                            <details><summary class="small text-primary">Details</summary><?= donationHtml($row['description']) ?></details>
                        <?php endif; ?>
                    </td>
                    <?php if ($money): ?>
                        <td>RM <?= number_format((float)$row['quantity'],2) ?></td>
                    <?php else: ?>
                        <td><?= donationHtml($row['quantity'].' '.($row['unit'] ?? '')) ?></td>
                        <td><?= donationHtml($row['expiry'] ?? '—') ?>
                            <?php if ($row['expired']): ?><br><span class="badge text-bg-danger">Expired</span><?php endif; ?></td>
                    <?php endif; ?>
                    <td><?= donationHtml(substr($row['submitted'] ?? '',0,10)) ?></td>
                    <td><span class="badge text-bg-<?= $colors[$row['status']] ?? 'secondary' ?>">
                        <?= donationHtml(ucfirst($row['status'] ?? 'Unknown')) ?>
                    </span>
                        <?php if (!$money): ?><br><small><?= donationHtml($row['availability']) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$legacy && $row['status']==='pending' && (!$money || $row['item']==='Cash')): ?>
                            <form class="d-flex gap-1 flex-wrap" method="post" action="update-status.php">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <?php if ($money): ?>
                                    <button class="btn btn-sm btn-outline-success" name="action" value="cash"
                                        onclick="return confirm('Confirm that this cash has been received?')">Confirm cash</button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success" name="action" value="approved"
                                        <?= !$row['expiry'] || $row['expired'] || $row['availability']!=='available' || $row['quantity']<=0 ? 'disabled':'' ?>
                                        onclick="return confirm('Approve this food donation?')">Approve</button>
                                    <button class="btn btn-sm btn-outline-danger" name="action" value="rejected"
                                        onclick="return confirm('Reject this food donation?')">Reject</button>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
