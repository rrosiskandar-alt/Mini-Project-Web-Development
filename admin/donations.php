
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('admin');

$pageTitle = "FloodCare | Manage Donations";

$foodDonations = [];
$moneyDonations = [];

$foodError = "";
$moneyError = "";

// Get food donations
try {
    $foodSql = "
        SELECT
            d.donation_id,
            d.food_name,
            d.description,
            d.quantity,
            d.expiry_date,
            d.pickup_location,
            d.availability,
            d.status,
            d.created_at,
            u.name AS donor_name,
            u.email AS donor_email
        FROM donations d
        INNER JOIN users u ON d.donor_id = u.user_id
        ORDER BY d.created_at DESC
    ";

    $foodResult = $conn->query($foodSql);

    while ($row = $foodResult->fetch_assoc()) {
        $foodDonations[] = $row;
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $foodError = "Unable to load food donations.";
}


// Get monetary donations
try {
    $moneySql = "
        SELECT
            m.monetary_id,
            m.amount,
            m.payment_method,
            m.transaction_reference,
            m.payment_status,
            m.created_at,
            u.name AS donor_name,
            u.email AS donor_email
        FROM monetary_donations m
        INNER JOIN users u ON m.donor_id = u.user_id
        ORDER BY m.created_at DESC
    ";

    $moneyResult = $conn->query($moneySql);

    while ($row = $moneyResult->fetch_assoc()) {
        $moneyDonations[] = $row;
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $moneyError = "Unable to load monetary donations.";
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

?>

<div class="container-fluid py-4">

    <h2 class="mb-2">Manage Donations</h2>

    <p class="text-muted mb-4">
        Monitor food and monetary contributions submitted by donors.
    </p>


    <!-- Summary Cards -->

    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>
                            <p class="text-muted mb-1">
                                Food Donations
                            </p>

                            <h3 class="mb-0">
                                <?= count($foodDonations) ?>
                            </h3>
                        </div>

                        <i class="bi bi-box-seam fs-1 text-primary"></i>

                    </div>

                </div>
            </div>

        </div>


        <div class="col-md-6">

            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>
                            <p class="text-muted mb-1">
                                Monetary Donations
                            </p>

                            <h3 class="mb-0">
                                <?= count($moneyDonations) ?>
                            </h3>
                        </div>

                        <i class="bi bi-cash-stack fs-1 text-success"></i>

                    </div>

                </div>
            </div>

        </div>

    </div>


    <!-- Food Donations -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0">
                <i class="bi bi-box-seam me-2"></i>
                Food & Groceries Donations
            </h5>

        </div>

        <div class="card-body">

            <?php if ($foodError): ?>

                <p class="text-danger">
                    <?= htmlspecialchars($foodError) ?>
                </p>

            <?php elseif (empty($foodDonations)): ?>

                <p class="text-muted mb-0">
                    No food donations found yet.
                </p>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>ID</th>
                                <th>Donor</th>
                                <th>Food Name</th>
                                <th>Quantity</th>
                                <th>Expiry Date</th>
                                <th>Pickup Location</th>
                                <th>Availability</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($foodDonations as $donation): ?>

                                <tr>

                                    <td>
                                        <?= (int)$donation['donation_id'] ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($donation['donor_name']) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= htmlspecialchars($donation['donor_email']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['food_name']) ?>
                                    </td>

                                    <td>
                                        <?= (int)$donation['quantity'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['expiry_date'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['pickup_location']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(ucfirst($donation['availability'])) ?>
                                    </td>

                                    <td>

                                        <?php
                                        $status = $donation['status'];

                                        $badgeClass = 'bg-warning text-dark';

                                        if ($status === 'approved') {
                                            $badgeClass = 'bg-success';
                                        } elseif ($status === 'rejected') {
                                            $badgeClass = 'bg-danger';
                                        }
                                        ?>

                                        <span class="badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars(ucfirst($status)) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['created_at']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>


    <!-- Monetary Donations -->

    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0">
                <i class="bi bi-cash-stack me-2"></i>
                Monetary Donations
            </h5>

        </div>

        <div class="card-body">

            <?php if ($moneyError): ?>

                <p class="text-danger">
                    <?= htmlspecialchars($moneyError) ?>
                </p>

            <?php elseif (empty($moneyDonations)): ?>

                <p class="text-muted mb-0">
                    No monetary donations found yet.
                </p>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>ID</th>
                                <th>Donor</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Transaction Reference</th>
                                <th>Payment Status</th>
                                <th>Date</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($moneyDonations as $donation): ?>

                                <tr>

                                    <td>
                                        <?= (int)$donation['monetary_id'] ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($donation['donor_name']) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= htmlspecialchars($donation['donor_email']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <strong>
                                            RM <?= number_format((float)$donation['amount'], 2) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['payment_method']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['transaction_reference'] ?? 'N/A') ?>
                                    </td>

                                    <td>

                                        <?php
                                        $paymentStatus = $donation['payment_status'];

                                        $paymentBadge = 'bg-warning text-dark';

                                        if ($paymentStatus === 'successful') {
                                            $paymentBadge = 'bg-success';
                                        } elseif ($paymentStatus === 'failed') {
                                            $paymentBadge = 'bg-danger';
                                        }
                                        ?>

                                        <span class="badge <?= $paymentBadge ?>">
                                            <?= htmlspecialchars(ucfirst($paymentStatus)) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($donation['created_at']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
