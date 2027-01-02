
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';

$coordinatorId = (int) $_SESSION['user_id'];

$pageTitle = "FloodCare | Coordinator Reports";

$error = '';
$reports = [];

// Escape output
function reportHtml($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Validate date filters
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

function validReportDate($date) {

    if ($date === '') {
        return true;
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    return $dateObject &&
        $dateObject->format('Y-m-d') === $date;
}

if (!validReportDate($dateFrom) ||
    !validReportDate($dateTo)) {

    $error = "Please enter valid report dates.";

} elseif (
    $dateFrom !== '' &&
    $dateTo !== '' &&
    $dateFrom > $dateTo
) {

    $error = "The starting date cannot be later than the ending date.";

}

// Retrieve report records
if ($error === '') {

    try {

        $sql = "
            SELECT

                d.donation_id,
                d.quantity,
                d.donation_date,
                d.status AS donation_status,

                u.name AS donor_name,

                fr.food_name,
                fr.unit,

                rc.centre_name,
                rc.district,
                rc.state,

                COALESCE(
                    dl.collection_status,
                    'pending'
                ) AS collection_status,

                COALESCE(
                    dl.delivery_status,
                    'pending'
                ) AS delivery_status,

                COALESCE(
                    (
                        SELECT SUM(ds.quantity_received)
                        FROM distributions ds
                        WHERE ds.donation_id = d.donation_id
                    ),
                    0
                ) AS total_received

            FROM donations d

            INNER JOIN users u
                ON d.donor_id = u.user_id

            INNER JOIN food_requests fr
                ON d.request_id = fr.request_id

            INNER JOIN relief_centres rc
                ON fr.centre_id = rc.centre_id

            LEFT JOIN donation_logistics dl
                ON d.donation_id = dl.donation_id

            WHERE rc.coordinator_id = ?

            AND (
                ? = ''
                OR d.donation_date >= ?
            )

            AND (
                ? = ''
                OR d.donation_date <= ?
            )

            ORDER BY
                d.donation_date DESC,
                d.donation_id DESC
        ";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "issss",
            $coordinatorId,
            $dateFrom,
            $dateFrom,
            $dateTo,
            $dateTo
        );

        $stmt->execute();

        $reports = $stmt->get_result()->fetch_all(
            MYSQLI_ASSOC
        );

        $stmt->close();

    } catch (mysqli_sql_exception $e) {

        error_log($e->getMessage());

        $error = "Unable to generate the Coordinator report.";
    }
}

// Calculate report statistics
$totalRecords = count($reports);

$centreIds = [];

$deliveredCount = 0;
$inProgressCount = 0;
$pendingCount = 0;

foreach ($reports as $report) {

    $centreIds[] = $report['centre_name'];

    if ($report['donation_status'] === 'delivered') {

        $deliveredCount++;

    } elseif (
        $report['donation_status'] === 'approved'
    ) {

        $inProgressCount++;

    } else {

        $pendingCount++;
    }
}

$totalCentres = count(array_unique($centreIds));

// CSV export
if (
    isset($_GET['export']) &&
    $_GET['export'] === 'csv' &&
    $error === ''
) {

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="floodcare_coordinator_report.csv"'
    );

    $output = fopen('php://output', 'w');

    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, [
        'Donation ID',
        'Donor Name',
        'Food Item',
        'Relief Centre',
        'District',
        'State',
        'Donated Quantity',
        'Unit',
        'Quantity Received',
        'Remaining Quantity',
        'Collection Status',
        'Delivery Status',
        'Donation Status',
        'Donation Date'
    ]);

    foreach ($reports as $report) {

        $donated = (float)$report['quantity'];

        $received = (float)$report['total_received'];

        $remaining = max(0, $donated - $received);

        fputcsv($output, [

            $report['donation_id'],

            $report['donor_name'],

            $report['food_name'],

            $report['centre_name'],

            $report['district'],

            $report['state'],

            $donated,

            $report['unit'],

            $received,

            $remaining,

            $report['collection_status'],

            $report['delivery_status'],

            $report['donation_status'],

            $report['donation_date']

        ]);
    }

    fclose($output);

    exit;
}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- Page heading -->

    <div class="mb-4">

        <h1>Coordinator Reports</h1>

        <p class="text-muted">
            Review donation, collection, delivery and
            distribution activities for your assigned
            relief centres.
        </p>

    </div>

    <!-- Error message -->

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= reportHtml($error) ?>
        </div>

    <?php endif; ?>

    <!-- Date filter -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h4 class="mb-3">
                Generate Report
            </h4>

            <form method="GET">

                <div class="row g-3 align-items-end">

                    <div class="col-md-4">

                        <label for="date_from"
                               class="form-label">

                            Starting Date

                        </label>

                        <input
                            type="date"
                            name="date_from"
                            id="date_from"
                            class="form-control"
                            value="<?= reportHtml($dateFrom) ?>"
                        >

                    </div>

                    <div class="col-md-4">

                        <label for="date_to"
                               class="form-label">

                            Ending Date

                        </label>

                        <input
                            type="date"
                            name="date_to"
                            id="date_to"
                            class="form-control"
                            value="<?= reportHtml($dateTo) ?>"
                        >

                    </div>

                    <div class="col-md-4 d-flex gap-2">

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-file-earmark-bar-graph"></i>
                            Generate

                        </button>

                        <a href="reports.php"
                           class="btn btn-outline-secondary">

                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- Summary statistics -->

    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-box-seam fs-2 text-primary"></i>

                    <h6 class="text-muted mt-2">
                        Total Donations
                    </h6>

                    <h3><?= $totalRecords ?></h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-building fs-2 text-info"></i>

                    <h6 class="text-muted mt-2">
                        Relief Centres
                    </h6>

                    <h3><?= $totalCentres ?></h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-truck fs-2 text-success"></i>

                    <h6 class="text-muted mt-2">
                        Delivered Donations
                    </h6>

                    <h3><?= $deliveredCount ?></h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-clock-history fs-2 text-warning"></i>

                    <h6 class="text-muted mt-2">
                        Approved / In Progress
                    </h6>

                    <h3><?= $inProgressCount ?></h3>

                </div>

            </div>

        </div>

    </div>

    <!-- Report table -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-2 mb-3">

                <h4 class="mb-0">
                    Donation Activity Report
                </h4>

                <a
                    href="reports.php?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&export=csv"
                    class="btn btn-success">

                    <i class="bi bi-download"></i>
                    Export CSV

                </a>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>Donation ID</th>

                            <th>Donor</th>

                            <th>Food Item</th>

                            <th>Relief Centre</th>

                            <th>Donated</th>

                            <th>Received</th>

                            <th>Remaining</th>

                            <th>Collection</th>

                            <th>Delivery</th>

                            <th>Donation Status</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($reports)): ?>

                        <tr>

                            <td colspan="10"
                                class="text-center text-muted py-4">

                                No donation records found
                                for the selected date range.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($reports as $report): ?>

                            <?php

                            $donated = (float)$report['quantity'];

                            $received = (float)$report['total_received'];

                            $remaining = max(
                                0,
                                $donated - $received
                            );

                            ?>

                            <tr>

                                <td>
                                    #<?= (int)$report['donation_id'] ?>
                                </td>

                                <td>
                                    <?= reportHtml(
                                        $report['donor_name']
                                    ) ?>
                                </td>

                                <td>
                                    <?= reportHtml(
                                        $report['food_name']
                                    ) ?>
                                </td>

                                <td>

                                    <strong>
                                        <?= reportHtml(
                                            $report['centre_name']
                                        ) ?>
                                    </strong>

                                    <br>

                                    <small class="text-muted">

                                        <?= reportHtml(
                                            $report['district']
                                        ) ?>,

                                        <?= reportHtml(
                                            $report['state']
                                        ) ?>

                                    </small>

                                </td>

                                <td>

                                    <?= number_format($donated, 2) ?>

                                    <?= reportHtml(
                                        $report['unit']
                                    ) ?>

                                </td>

                                <td>

                                    <?= number_format($received, 2) ?>

                                    <?= reportHtml(
                                        $report['unit']
                                    ) ?>

                                </td>

                                <td>

                                    <?= number_format($remaining, 2) ?>

                                    <?= reportHtml(
                                        $report['unit']
                                    ) ?>

                                </td>

                                <td>
                                    <?= reportHtml(
                                        ucfirst(
                                            $report['collection_status']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= reportHtml(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $report['delivery_status']
                                            )
                                        )
                                    ) ?>
                                </td>

                                <td>

                                    <?php

                                    $statusColors = [
                                        'pending' => 'warning',
                                        'approved' => 'primary',
                                        'rejected' => 'danger',
                                        'delivered' => 'success',
                                        'cancelled' => 'secondary'
                                    ];

                                    $status = $report['donation_status'];

                                    $color = $statusColors[$status]
                                        ?? 'secondary';

                                    ?>

                                    <span class="badge bg-<?= $color ?>">

                                        <?= reportHtml(
                                            ucfirst($status)
                                        ) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="text-muted mt-3">

                <small>
                    Report records are restricted to the
                    relief centres assigned to your Coordinator account.
                </small>

            </div>

        </div>

    </div>

    <!-- Back button -->

    <a href="dashboard.php"
       class="btn btn-outline-secondary mt-4">

        <i class="bi bi-arrow-left"></i>
        Back to Dashboard

    </a>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
