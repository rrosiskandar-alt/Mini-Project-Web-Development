
<?php

// ==========================================
// 1. AUTHENTICATION
// ==========================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Only coordinators can access this page.
requireRole('coordinator');

// Get the logged-in coordinator ID.
$coordinatorId = (int) $_SESSION['user_id'];

// Get coordinator name.
$coordinatorName = $_SESSION['name'];


// ==========================================
// 2. DASHBOARD STATISTICS
// ==========================================

$sql = "
    SELECT

        (
            SELECT COUNT(*)
            FROM relief_centres
            WHERE coordinator_id = ?
        ) AS total_centres,

        (
            SELECT COUNT(*)
            FROM food_requests fr
            INNER JOIN relief_centres rc
                ON fr.centre_id = rc.centre_id
            WHERE rc.coordinator_id = ?
              AND fr.status = 'pending'
        ) AS pending_requests,

        (
            SELECT COUNT(*)
            FROM food_requests fr
            INNER JOIN relief_centres rc
                ON fr.centre_id = rc.centre_id
            WHERE rc.coordinator_id = ?
              AND fr.status = 'approved'
        ) AS approved_requests,

        (
            SELECT COUNT(*)
            FROM donations d
            INNER JOIN food_requests fr
                ON d.request_id = fr.request_id
            INNER JOIN relief_centres rc
                ON fr.centre_id = rc.centre_id
            WHERE rc.coordinator_id = ?
        ) AS total_donations,

        (
            SELECT COUNT(*)
            FROM distributions ds
            INNER JOIN donations d
                ON ds.donation_id = d.donation_id
            INNER JOIN food_requests fr
                ON d.request_id = fr.request_id
            INNER JOIN relief_centres rc
                ON fr.centre_id = rc.centre_id
            WHERE rc.coordinator_id = ?
        ) AS total_distributions
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "iiiii",
    $coordinatorId,
    $coordinatorId,
    $coordinatorId,
    $coordinatorId,
    $coordinatorId
);

$stmt->execute();

$statistics = $stmt->get_result()->fetch_assoc();

$stmt->close();


// ==========================================
// 3. RECENT FOOD REQUESTS
// ==========================================

$requestSql = "
    SELECT
        fr.request_id,
        fr.food_name,
        fr.quantity_required,
        fr.unit,
        fr.priority,
        fr.status,
        fr.created_at,
        rc.centre_name

    FROM food_requests fr

    INNER JOIN relief_centres rc
        ON fr.centre_id = rc.centre_id

    WHERE rc.coordinator_id = ?

    ORDER BY fr.created_at DESC

    LIMIT 5
";

$requestStmt = $conn->prepare($requestSql);

$requestStmt->bind_param("i", $coordinatorId);

$requestStmt->execute();

$recentRequests = $requestStmt->get_result();


// ==========================================
// 4. PAGE HEADER
// ==========================================

$pageTitle = "FloodCare | Coordinator Dashboard";

include __DIR__ . '/../includes/header.php';

?>

<!-- ======================================
     DASHBOARD CONTENT
====================================== -->

<section class="section-padding">

    <div class="container">

        <!-- Welcome Section -->

        <div class="mb-5">

            <h1>Coordinator Dashboard</h1>

            <p class="text-muted">

                Welcome back,
                <strong>
                    <?= htmlspecialchars($coordinatorName) ?>
                </strong>!

            </p>

            <p>
                Monitor your assigned relief centres,
                food requirements and incoming donations.
            </p>

        </div>

        <div class="mt-4">

    
    
            <a href="food_requests.php"
                class="btn btn-success">

            <i class="bi bi-clipboard-list me-2"></i>

            Manage Food Requirements

            </a>


            <a href="donations.php"
                class="btn btn-primary">

            <i class="bi bi-box-seam me-2"></i>

            Manage Incoming Donations

            </a>


        </div>

        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-basket-check fs-1 text-success"></i>

                        <h4 class="mt-3">
                            Approved Donations
                         </h4>

                 <p>
                    View food donations approved by the Admin
                    for your assigned relief centres.
                </p>

                <a href="approved_donations.php"
                    class="btn btn-primary">

                    View Approved Donations

                </a>

            </div>

        </div>

</div>


<!-- Manage Food Collection -->

<div class="col-md-6 col-lg-4">

    <div class="card shadow-sm h-100">

        <div class="card-body">

            <i class="bi bi-basket-check fs-1 text-primary"></i>

            <h4 class="mt-3">
                Manage Food Collection
            </h4>

            <p>
                Schedule and monitor the collection
                of approved food donations.
            </p>

            <a href="collections.php"
               class="btn btn-primary">

                Manage Collection

            </a>

        </div>

    </div>

</div>


<!-- Coordinate Food Delivery -->

<div class="col-md-6 col-lg-4">

    <div class="card shadow-sm h-100">

        <div class="card-body">

            <i class="bi bi-truck fs-1 text-success"></i>

            <h4 class="mt-3">
                Coordinate Food Delivery
            </h4>

            <p>
                Update delivery progress and view
                assigned relief-centre locations.
            </p>

            <a href="delivery.php"
               class="btn btn-primary">

                Manage Delivery

            </a>

        </div>

    </div>

</div>


<!-- Confirm Food Distribution -->

<div class="col-md-6 col-lg-4">

    <div class="card shadow-sm h-100">

        <div class="card-body">

            <i class="bi bi-clipboard-check fs-1 text-warning"></i>

            <h4 class="mt-3">
                Confirm Food Distribution
            </h4>

            <p>
                Record received food quantities
                and confirm distribution.
            </p>

            <a href="update_distribution.php"
               class="btn btn-primary">

                Confirm Distribution

            </a>

        </div>

    </div>

</div>


<!-- Coordinator Reports -->

<div class="col-md-6 col-lg-4">

    <div class="card shadow-sm h-100">

        <div class="card-body">

            <i class="bi bi-file-earmark-bar-graph
                      fs-1 text-primary"></i>

            <h4 class="mt-3">
                Coordinator Reports
            </h4>

            <p>
                Generate reports covering food donations,
                collection activities, delivery progress
                and distribution records.
            </p>

            <a href="reports.php"
               class="btn btn-primary">

                View Reports

            </a>

        </div>

    </div>

</div>


        <!-- =================================
             STATISTICS CARDS
        ================================== -->

        <div class="row g-4 mb-5">

            <!-- Total Relief Centres -->

            <div class="col-md-6 col-lg-4">

                <div class="stat-card">

                    <i class="bi bi-building"></i>

                    <h2>
                        <?= number_format(
                            (int) $statistics['total_centres']
                        ) ?>
                    </h2>

                    <p>Total Relief Centres</p>

                </div>

            </div>


            <!-- Pending Requests -->

            <div class="col-md-6 col-lg-4">

                <div class="stat-card">

                    <i class="bi bi-clock-history"></i>

                    <h2>
                        <?= number_format(
                            (int) $statistics['pending_requests']
                        ) ?>
                    </h2>

                    <p>Pending Food Requests</p>

                </div>

            </div>


            <!-- Approved Requests -->

            <div class="col-md-6 col-lg-4">

                <div class="stat-card">

                    <i class="bi bi-check-circle"></i>

                    <h2>
                        <?= number_format(
                            (int) $statistics['approved_requests']
                        ) ?>
                    </h2>

                    <p>Approved Food Requests</p>

                </div>

            </div>


            <!-- Total Donations -->

            <div class="col-md-6 col-lg-4">

                <div class="stat-card">

                    <i class="bi bi-box-seam"></i>

                    <h2>
                        <?= number_format(
                            (int) $statistics['total_donations']
                        ) ?>
                    </h2>

                    <p>Total Donations</p>

                </div>

            </div>


            <!-- Confirmed Distributions -->

            <div class="col-md-6 col-lg-4">

                <div class="stat-card">

                    <i class="bi bi-truck"></i>

                    <h2>
                        <?= number_format(
                            (int) $statistics['total_distributions']
                        ) ?>
                    </h2>

                    <p>Confirmed Distributions</p>

                </div>

            </div>

        </div>


        <!-- =================================
             RECENT FOOD REQUESTS
        ================================== -->

        <div class="content-card">

            <div class="d-flex
                        justify-content-between
                        align-items-center
                        flex-wrap gap-3 mb-4">

                <h4 class="mb-0">

                    <i class="bi bi-clipboard-list me-2"></i>

                    Recent Food Requests

                </h4>

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>No.</th>

                            <th>Relief Centre</th>

                            <th>Food Item</th>

                            <th>Quantity</th>

                            <th>Priority</th>

                            <th>Status</th>

                            <th>Date</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($recentRequests->num_rows > 0): ?>

                            <?php $number = 1; ?>

                            <?php while (
                                $request = $recentRequests->fetch_assoc()
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $number++ ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $request['centre_name']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $request['food_name']
                                        ) ?>
                                    </td>

                                    <td>

                                        <?= number_format(
                                            (float) $request['quantity_required'],
                                            2
                                        ) ?>

                                        <?= htmlspecialchars(
                                            $request['unit']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            ucfirst($request['priority'])
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-secondary">

                                            <?= htmlspecialchars(
                                                ucfirst($request['status'])
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y',
                                                strtotime(
                                                    $request['created_at']
                                                )
                                            )
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td colspan="7"
                                    class="text-center py-4">

                                    <i class="bi bi-inbox fs-1
                                              text-muted">
                                    </i>

                                    <p class="text-muted mt-2 mb-0">

                                        No food requests found.

                                    </p>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</section>


<?php

// Close database result and statement.

$requestStmt->close();

$conn->close();

include __DIR__ . '/../includes/footer.php';

?>
