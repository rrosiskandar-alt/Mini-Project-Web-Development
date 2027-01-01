
<?php

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Admin Dashboard";

// Retrieve statistics

$totalCentres = $conn->query(
    "SELECT COUNT(*) AS total FROM relief_centres"
)->fetch_assoc()['total'];

$totalRequests = $conn->query(
    "SELECT COUNT(*) AS total FROM food_requests"
)->fetch_assoc()['total'];

$totalDonations = $conn->query(
    "SELECT COUNT(*) AS total FROM donations"
)->fetch_assoc()['total'];

$totalUsers = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()['total'];

include __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-heading">

    <h1>Dashboard</h1>

    <p>
        Welcome back,
        <?= htmlspecialchars($_SESSION['name']) ?>.
    </p>

</div>

<!-- Statistics -->

<div class="row g-4 mb-4">

    <div class="col-xl-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon icon-blue">

                <i class="bi bi-geo-alt"></i>

            </div>

            <h2><?= (int) $totalCentres ?></h2>

            <p>Relief Centres</p>

        </div>

    </div>

    <div class="col-xl-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon icon-orange">

                <i class="bi bi-box-seam"></i>

            </div>

            <h2><?= (int) $totalRequests ?></h2>

            <p>Food Requests</p>

        </div>

    </div>

    <div class="col-xl-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon icon-green">

                <i class="bi bi-heart"></i>

            </div>

            <h2><?= (int) $totalDonations ?></h2>

            <p>Total Donations</p>

        </div>

    </div>

    <div class="col-xl-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon icon-purple">

                <i class="bi bi-people"></i>

            </div>

            <h2><?= (int) $totalUsers ?></h2>

            <p>Registered Users</p>

        </div>

    </div>

</div>

<!-- Quick Actions -->

<div class="content-card mb-4">

    <h4>Quick Actions</h4>

    <div class="d-flex flex-wrap gap-3 mt-3">

        <a href="centres/add-centre.php"
           class="btn btn-primary">

            <i class="bi bi-plus-circle"></i>
            Add Relief Centre

        </a>

        <a href="centres/relief_centres.php"
           class="btn btn-outline-primary">

            <i class="bi bi-geo-alt"></i>
            Manage Relief Centres

        </a>

    </div>

</div>

<!-- System Overview -->

<div class="content-card">

    <h4>System Overview</h4>

    <p class="text-muted mb-0">

        Manage relief centres, food requests,
        donations and food distribution through
        the FloodCare administration panel.

    </p>

</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
