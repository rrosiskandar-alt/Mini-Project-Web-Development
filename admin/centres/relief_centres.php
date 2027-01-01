<?php

require_once __DIR__ . '/../../includes/auth.php';

requireRole('admin');

require_once __DIR__ . '/../../config/database.php';

$pageTitle = "FloodCare | Relief Centres";


// Escape output to prevent XSS
function escapeCentre($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// Retrieve success and error messages
$success = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);


// Get search and filter values
$search = trim(
    (string) filter_input(INPUT_GET, 'search')
);

$status = filter_input(INPUT_GET, 'status');


// Validate status filter
if (!in_array($status, ['active', 'inactive'], true)) {
    $status = '';
}


// Retrieve relief centres and coordinator information
$sql = "
    SELECT
        c.centre_id,
        c.centre_name,
        c.state,
        c.district,
        c.address,
        c.victim_count,
        c.status,
        c.created_at,
        u.name AS coordinator_name

    FROM relief_centres c

    LEFT JOIN users u
        ON c.coordinator_id = u.user_id

    WHERE (? = '' OR c.status = ?)

    AND CONCAT_WS(
        ' ',
        c.centre_name,
        c.state,
        c.district,
        c.address,
        u.name
    ) LIKE ?

    ORDER BY c.created_at DESC,
             c.centre_id DESC
";


// Prepare search keyword
$keyword = '%' . $search . '%';

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sss",
    $status,
    $status,
    $keyword
);

$stmt->execute();

$centres = $stmt->get_result();

$totalCentres = $centres->num_rows;

$stmt->close();


// Include admin layout
include __DIR__ . '/../../includes/admin-header.php';

?>


<!-- Page Heading -->

<div class="page-heading d-flex
            justify-content-between
            align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h1>Relief Centres</h1>

        <p class="text-muted mb-0">
            Manage flood relief centres and coordinator assignments.
        </p>

    </div>

    <a href="add-centre.php"
       class="btn btn-primary">

        <i class="bi bi-plus-circle"></i>
        Add Relief Centre

    </a>

</div>


<!-- Success Message -->

<?php if ($success !== ''): ?>

    <div class="alert alert-success
                alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        <?= escapeCentre($success) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


<!-- Error Message -->

<?php if ($error !== ''): ?>

    <div class="alert alert-danger
                alert-dismissible fade show"
         role="alert">

        <i class="bi bi-exclamation-triangle-fill me-2"></i>

        <?= escapeCentre($error) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


<!-- Search and Filter -->

<div class="content-card mb-4">

    <form method="GET"
          action="relief_centres.php">

        <div class="row g-3 align-items-end">


            <!-- Search -->

            <div class="col-md-6">

                <label for="search"
                       class="form-label">

                    Search Relief Centre

                </label>

                <div class="input-group">

                    <span class="input-group-text">

                        <i class="bi bi-search"></i>

                    </span>

                    <input type="search"
                           id="search"
                           name="search"
                           class="form-control"
                           placeholder="Search name, location or coordinator"
                           value="<?= escapeCentre($search) ?>">

                </div>

            </div>


            <!-- Status Filter -->

            <div class="col-md-3">

                <label for="status"
                       class="form-label">

                    Status

                </label>

                <select name="status"
                        id="status"
                        class="form-select">

                    <option value="">
                        All Statuses
                    </option>

                    <option value="active"
                        <?= $status === 'active'
                            ? 'selected' : '' ?>>

                        Active

                    </option>

                    <option value="inactive"
                        <?= $status === 'inactive'
                            ? 'selected' : '' ?>>

                        Inactive

                    </option>

                </select>

            </div>


            <!-- Search and Reset Buttons -->

            <div class="col-md-3">

                <div class="d-flex gap-2">

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-search"></i>
                        Search

                    </button>

                    <a href="relief_centres.php"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-clockwise"></i>
                        Reset

                    </a>

                </div>

            </div>

        </div>

    </form>

</div>


<!-- Relief Centres Table -->

<div class="content-card">

    <div class="d-flex
                justify-content-between
                align-items-center
                flex-wrap gap-2 mb-4">

        <h4 class="mb-0">

            <i class="bi bi-geo-alt me-2"></i>
            Relief Centre List

        </h4>

        <span class="badge bg-primary rounded-pill">

            <?= $totalCentres ?> Centres

        </span>

    </div>


    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead class="table-light">

                <tr>

                    <th>No.</th>
                    <th>Centre Name</th>
                    <th>Location</th>
                    <th>Coordinator</th>
                    <th>Victims</th>
                    <th>Status</th>
                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php if ($totalCentres > 0): ?>

                    <?php $number = 1; ?>

                    <?php while (
                        $centre = $centres->fetch_assoc()
                    ): ?>

                        <?php

                        $centreId = (int) $centre['centre_id'];

                        $isActive =
                            $centre['status'] === 'active';

                        ?>

                        <tr>

                            <!-- Number -->

                            <td>
                                <?= $number++ ?>
                            </td>


                            <!-- Centre Name -->

                            <td>

                                <strong>

                                    <?= escapeCentre(
                                        $centre['centre_name']
                                    ) ?>

                                </strong>

                            </td>


                            <!-- Location -->

                            <td>

                                <?= escapeCentre(
                                    ucwords(strtolower(trim($centre['district'])))
                                ) ?>,

                                <?= escapeCentre(
                                    ucwords(strtolower(trim($centre['state'])))
                                ) ?>

                                <br>

                                <small class="text-muted">

                                    <?= escapeCentre(
                                        $centre['address']
                                    ) ?>

                                </small>

                            </td>


                            <!-- Coordinator -->

                            <td>

                                <?php if (
                                    !empty($centre['coordinator_name'])
                                ): ?>

                                    <?= escapeCentre(
                                        $centre['coordinator_name']
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-muted">

                                        Unassigned

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- Victim Count -->

                            <td>

                                <i class="bi bi-people-fill
                                          text-primary me-1">
                                </i>

                                <?= number_format(
                                    (int) $centre['victim_count']
                                ) ?>

                            </td>


                            <!-- Status -->

                            <td>

                                <?php if ($isActive): ?>

                                    <span class="badge bg-success">

                                        Active

                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">

                                        Inactive

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- Action Buttons -->

                            <td>

                                <div class="d-flex align-items-center gap-2 flex-nowrap">

                                    <!-- Edit Button -->

                                    <a href="edit-centre.php?id=<?= $centreId ?>"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Edit Centre"
                                    aria-label="Edit Centre">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>


                                    <!-- Update Status Button -->

                                    <form method="POST"
                                        action="update-status.php"
                                        class="m-0"
                                        onsubmit="return confirm('Are you sure you want to change this centre status?');">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= csrfToken() ?>">

                                        <input type="hidden"
                                            name="centre_id"
                                            value="<?= $centreId ?>">

                                        <input type="hidden"
                                            name="status"
                                            value="<?= $isActive
                                                ? 'inactive'
                                                : 'active' ?>">

                                        <button type="submit"
                                                class="btn btn-sm <?= $isActive
                                                    ? 'btn-outline-warning'
                                                    : 'btn-outline-success' ?>"
                                                title="<?= $isActive
                                                    ? 'Deactivate Centre'
                                                    : 'Activate Centre' ?>"
                                                aria-label="<?= $isActive
                                                    ? 'Deactivate Centre'
                                                    : 'Activate Centre' ?>">

                                            <i class="bi <?= $isActive
                                                ? 'bi-pause-circle'
                                                : 'bi-play-circle' ?>">
                                            </i>

                                        </button>

                                    </form>


                                    <!-- Delete Button -->

                                    <form method="POST"
                                        action="delete-centre.php"
                                        class="m-0"
                                        onsubmit="return confirm('Are you sure you want to permanently delete this relief centre?');">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= csrfToken() ?>">

                                        <input type="hidden"
                                            name="centre_id"
                                            value="<?= $centreId ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Centre"
                                                aria-label="Delete Centre">

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>


                <?php else: ?>

                    <!-- Empty State -->

                    <tr>

                        <td colspan="7"
                            class="text-center py-5">

                            <i class="bi bi-geo-alt
                                      fs-1 text-muted">
                            </i>

                            <h5 class="mt-3">

                                No Relief Centres Found

                            </h5>

                            <p class="text-muted">

                                Try another search or add a new relief centre.

                            </p>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php

include __DIR__ . '/../../includes/admin-footer.php';

?>