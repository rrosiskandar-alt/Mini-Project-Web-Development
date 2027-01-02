
<?php

// 1. Check login and Coordinator access
require_once __DIR__ . '/../includes/auth.php';

requireRole('coordinator');

// 2. Connect to the database
require_once __DIR__ . '/../config/database.php';

// 3. Get the logged-in Coordinator ID
$coordinatorId = (int) $_SESSION['user_id'];

// 4. Page information
$pageTitle = "FloodCare | Approved Food Donations";

// 5. Get search input
$search = trim($_GET['search'] ?? '');

$donations = [];
$loadFailed = false;

// 6. Retrieve approved donations belonging to this Coordinator
try {

    $sql = "
        SELECT
            d.donation_id,
            d.quantity,
            d.donation_date,
            d.notes,
            d.status,

            u.name AS donor_name,
            u.email AS donor_email,

            fr.food_name,
            fr.unit,

            rc.centre_id,
            rc.centre_name,
            rc.district,
            rc.state,
            rc.address,
            rc.latitude,
            rc.longitude

        FROM donations d

        INNER JOIN users u
            ON d.donor_id = u.user_id

        INNER JOIN food_requests fr
            ON d.request_id = fr.request_id

        INNER JOIN relief_centres rc
            ON fr.centre_id = rc.centre_id

        WHERE rc.coordinator_id = ?
        AND d.status = 'approved'

        AND (
            ? = ''
            OR LOCATE(
                LOWER(?),
                LOWER(
                    CONCAT_WS(
                        ' ',
                        d.donation_id,
                        u.name,
                        u.email,
                        fr.food_name,
                        rc.centre_name,
                        rc.district,
                        rc.state,
                        d.notes
                    )
                )
            ) > 0
        )

        ORDER BY d.donation_date DESC, d.donation_id DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "iss",
        $coordinatorId,
        $search,
        $search
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $donations = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $loadFailed = true;
}

// 7. Calculate statistics
$totalDonations = count($donations);

$centreIds = [];

foreach ($donations as $donation) {
    $centreIds[] = $donation['centre_id'];
}

$totalCentres = count(array_unique($centreIds));

// 8. Include the common website header
include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- Page heading -->
    <div class="mb-4">

        <h1>Approved Food Donations</h1>

        <p class="text-muted">
            View food donations approved by the Admin
            for your assigned relief centres.
        </p>

    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-basket fs-2 text-primary"></i>

                    <h6 class="text-muted mt-2">
                        Relief Centres Receiving Donations
                    </h6>

                    <h3>
                        <?= $loadFailed ? '—' : $totalCentres ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-box-seam fs-2 text-success"></i>

                    <h6 class="text-muted mt-2">
                        Total Approved Quantity
                    </h6>

                    <h3>
                        <?= $loadFailed
                            ? '—'
                            : number_format($totalQuantity, 2) ?>
                    </h3>

                    <small class="text-muted">
                        Units may differ between food items.
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- Search form -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row g-3 align-items-end">

                    <div class="col-md-9">

                        <label for="search" class="form-label">
                            Search Approved Donations
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Search donor, food or relief centre"
                            value="<?= htmlspecialchars($search) ?>"
                        >

                    </div>

                    <div class="col-md-3 d-flex gap-2">

                        <button type="submit"
                                class="btn btn-primary">
                            <i class="bi bi-search"></i>
                            Search
                        </button>

                        <a href="approved_donations.php"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- Donation table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between
                        align-items-center mb-3">

                <h4 class="mb-0">
                    Approved Donation Records
                </h4>

                <span class="badge bg-success">
                    <?= $loadFailed ? '—' : $totalDonations ?>
                    Records
                </span>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Donation ID</th>
                            <th>Donor</th>
                            <th>Food Item</th>
                            <th>Relief Centre</th>
                            <th>Quantity</th>
                            <th>Donation Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($loadFailed): ?>

                            <tr>
                                <td colspan="7"
                                    class="text-center text-danger py-4">

                                    Approved donations could not be loaded.
                                    Please try again.

                                </td>
                            </tr>

                        <?php elseif (empty($donations)): ?>

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">

                                    <?php if ($search !== ''): ?>

                                        No matching approved donations found.

                                    <?php else: ?>

                                        No approved food donations are
                                        currently available.

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($donations as $donation): ?>

                                <tr>

                                    <td>
                                        #<?= (int) $donation['donation_id'] ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= htmlspecialchars(
                                                $donation['donor_name']
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= htmlspecialchars(
                                                $donation['donor_email']
                                            ) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $donation['food_name']
                                        ) ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= htmlspecialchars(
                                                $donation['centre_name']
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= htmlspecialchars(
                                                $donation['district']
                                            ) ?>,
                                            <?= htmlspecialchars(
                                                $donation['state']
                                            ) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float) $donation['quantity'],
                                            2
                                        ) ?>

                                        <?= htmlspecialchars(
                                            $donation['unit']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $donation['donation_date']
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            Approved
                                        </span>
                                    </td>

                                </tr>

                                <?php if (!empty($donation['notes'])): ?>

                                    <tr class="table-light">

                                        <td colspan="7">

                                            <small>
                                                <strong>Donor Notes:</strong>

                                                <?= htmlspecialchars(
                                                    $donation['notes']
                                                ) ?>
                                            </small>

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Navigation -->
    <div class="mt-4">

        <a href="dashboard.php"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left"></i>
            Back to Dashboard

        </a>

    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
