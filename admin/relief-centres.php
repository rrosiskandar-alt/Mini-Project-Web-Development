
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Relief Centres";

$success = $_SESSION['flash_success'] ?? "";
unset($_SESSION['flash_success']);
$error = $_SESSION['flash_error'] ?? "";
unset($_SESSION['flash_error']);



// Retrieve search and filter values

$search = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? 'all';

if (!in_array($filterStatus, ['all', 'active', 'inactive'], true)) {
    $filterStatus = 'all';
}

$keyword = "%" . $search . "%";

// Retrieve filtered relief centres

$stmt = $conn->prepare(
    "SELECT relief_centres.*,
            users.name AS coordinator_name

     FROM relief_centres

     LEFT JOIN users
     ON relief_centres.coordinator_id = users.user_id

     WHERE (
         relief_centres.centre_name LIKE ?
         OR relief_centres.state LIKE ?
         OR relief_centres.district LIKE ?
     )

     AND (
         ? = 'all'
         OR relief_centres.status = ?
     )

     ORDER BY relief_centres.centre_id DESC"
);

$stmt->bind_param(
    "sssss",
    $keyword,
    $keyword,
    $keyword,
    $filterStatus,
    $filterStatus
);

$stmt->execute();

$centres = $stmt->get_result();


// Retrieve statistics

$stats = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'active') AS active,
        SUM(status = 'inactive') AS inactive,
        SUM(victim_count) AS victims
     FROM relief_centres"
)->fetch_assoc();

include __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-heading d-flex
            justify-content-between
            align-items-center flex-wrap gap-3">

    <div>

        <h1>Relief Centres</h1>

        <p>Manage registered flood relief centres.</p>

    </div>

    <a href="add-centre.php" class="btn btn-primary">

        <i class="bi bi-plus-circle"></i>
        Add Relief Centre

    </a>

</div>

<?php if ($success !== ''): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($success) ?>

    </div>

<?php endif; ?>
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>

<!-- Statistics -->

<div class="row g-3 mb-4">

    <div class="col-lg-3 col-sm-6">

        <div class="dashboard-card">

            <h2><?= (int) $stats['total'] ?></h2>
            <p>Total Centres</p>

        </div>

    </div>

    <div class="col-lg-3 col-sm-6">

        <div class="dashboard-card">

            <h2 class="text-success">
                <?= (int) $stats['active'] ?>
            </h2>

            <p>Active Centres</p>

        </div>

    </div>

    <div class="col-lg-3 col-sm-6">

        <div class="dashboard-card">

            <h2 class="text-secondary">
                <?= (int) $stats['inactive'] ?>
            </h2>

            <p>Inactive Centres</p>

        </div>

    </div>

    <div class="col-lg-3 col-sm-6">

        <div class="dashboard-card">

            <h2><?= (int) $stats['victims'] ?></h2>
            <p>Total Registered Victims</p>

        </div>

    </div>

</div>

<!-- Relief Centres Table -->

<div class="content-card">

    <h4 class="mb-4">Registered Relief Centres</h4>

    <form method="GET"
        action="relief-centres.php"
        class="row g-3 mb-4">

        <!-- Search -->

        <div class="col-md-6">

            <input type="text"
                name="search"
                class="form-control"
                placeholder="Search by centre, state or district..."
                value="<?= htmlspecialchars($search) ?>">

        </div>

        <!-- Status Filter -->

        <div class="col-md-3">

            <select name="status" class="form-select">

                <option value="all"
                    <?= $filterStatus === 'all'
                        ? 'selected' : '' ?>>

                    All Status

                </option>

                <option value="active"
                    <?= $filterStatus === 'active'
                        ? 'selected' : '' ?>>

                    Active

                </option>

                <option value="inactive"
                    <?= $filterStatus === 'inactive'
                        ? 'selected' : '' ?>>

                    Inactive

                </option>

            </select>

        </div>

        <!-- Search and Reset Buttons -->

        <div class="col-md-3 d-flex gap-2">

            <button type="submit"
                    class="btn btn-primary">

                <i class="bi bi-search"></i>
                Search

            </button>

            <a href="relief-centres.php"
            class="btn btn-outline-secondary">

                Reset

            </a>

        </div>

    </form>


    <div class="table-responsive">

        <table class="table align-middle">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Centre Name</th>
                    <th>Location</th>
                    <th>Coordinator</th>
                    <th>Victims</th>
                    <th>Status</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if ($centres->num_rows > 0): ?>

                    <?php while (
                        $centre = $centres->fetch_assoc()
                    ): ?>

                        <tr>

                            <td>
                                <?= (int) $centre['centre_id'] ?>
                            </td>

                            <td class="fw-semibold">

                                <?= htmlspecialchars(
                                    $centre['centre_name']
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $centre['district']
                                ) ?>,

                                <?= htmlspecialchars(
                                    $centre['state']
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $centre['coordinator_name']
                                    ?? 'Not Assigned'
                                ) ?>

                            </td>

                            <td>

                                <?= (int) $centre['victim_count'] ?>

                            </td>

                            <td>

                                <?php if (
                                    $centre['status'] === 'active'
                                ): ?>

                                    <span class="badge text-bg-success">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>
                            
                            <td>

                                <div class="d-flex gap-2">

                                    <!-- Edit Button -->

                                    <a href="edit-centre.php?id=<?= (int) $centre['centre_id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Edit Relief Centre">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    <!-- Activate / Deactivate Button -->

                                    <form method="POST"
                                        action="toggle-centre.php"
                                        class="m-0"
                                        onsubmit="return confirm('Are you sure you want to change the status of this relief centre?');">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(csrfToken()) ?>">

                                        <input type="hidden"
                                            name="centre_id"
                                            value="<?= (int) $centre['centre_id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm <?= $centre['status'] === 'active'
                                                    ? 'btn-outline-danger'
                                                    : 'btn-outline-success' ?>"
                                                title="<?= $centre['status'] === 'active'
                                                    ? 'Deactivate'
                                                    : 'Reactivate' ?>">

                                            <i class="bi bi-power"></i>

                                        </button>

                                    </form>

                                </div>

                            </td>


                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7"
                            class="text-center py-5 text-muted">

                            <i class="bi bi-inbox fs-1"></i>

                            <p class="mt-3">
                                No relief centres registered yet.
                            </p>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
