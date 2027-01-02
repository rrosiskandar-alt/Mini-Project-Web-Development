
<?php

// ==========================================
// 1. AUTHENTICATION
// ==========================================

require_once __DIR__ . '/../includes/auth.php';

requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';


// Get the logged-in coordinator ID.

$coordinatorId = (int) $_SESSION['user_id'];


// Set page title.

$pageTitle = "FloodCare | Manage Food Requirements";

?>

<?php

// ==========================================
// 2. RETRIEVE FOOD REQUIREMENTS
// ==========================================


// Get search keyword.

$search = trim($_GET['search'] ?? '');


// Get status filter.

$status = $_GET['status'] ?? '';


// Allowed statuses.

$allowedStatuses = [
    'pending',
    'approved',
    'rejected',
    'fulfilled'
];


// Validate status.

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}


// Prepare search keyword.

$keyword = '%' . $search . '%';


// SQL query.

$sql = "

    SELECT

        fr.request_id,
        fr.food_name,
        fr.description,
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

    AND fr.centre_id IS NOT NULL

    AND (? = '' OR fr.status = ?)

    AND (
        ? = ''
        OR CONCAT_WS(
            ' ',
            fr.food_name,
            fr.description,
            rc.centre_name,
            fr.request_id
        ) LIKE ?
    )

    ORDER BY fr.created_at DESC

";


// Prepare statement.

$stmt = $conn->prepare($sql);


// Bind parameters.

$stmt->bind_param(

    "issss",

    $coordinatorId,

    $status,
    $status,

    $search,
    $keyword

);


// Execute query.

$stmt->execute();


// Retrieve results.

$requests = $stmt->get_result();

?>

<?php

// ==========================================
// 3. FLASH MESSAGES
// ==========================================

$success = $_SESSION['flash_success'] ?? '';

$error = $_SESSION['flash_error'] ?? '';

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);


// Function to escape displayed information.

function escapeRequest($value)
{

    return htmlspecialchars(

        (string) $value,

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );

}


// Status badge colours.

$statusColours = [

    'pending' => 'warning',

    'approved' => 'success',

    'rejected' => 'danger',

    'fulfilled' => 'primary'

];


// Include website header.

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- ==================================
         PAGE HEADING
    =================================== -->

    <div class="d-flex justify-content-between
                align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1>Manage Food Requirements</h1>

            <p class="text-muted">

                View and monitor food requirements
                submitted for your relief centres.

            </p>

        </div>


        <a href="add_food_request.php"
           class="btn btn-success">

            <i class="bi bi-plus-circle me-2"></i>

            Add Food Requirement

        </a>

    </div>


    <!-- ==================================
         SUCCESS MESSAGE
    =================================== -->

    <?php if ($success !== ''): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= escapeRequest($success) ?>

        </div>

    <?php endif; ?>


    <!-- ==================================
         ERROR MESSAGE
    =================================== -->

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">

            <?= escapeRequest($error) ?>

        </div>

    <?php endif; ?>


    <!-- ==================================
         SEARCH AND FILTER
    =================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row g-3 align-items-end">


                    <!-- Search -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Search Food Requirements

                        </label>


                        <input

                            type="search"

                            name="search"

                            class="form-control"

                            placeholder="Search food or relief centre"

                            value="<?= escapeRequest($search) ?>"

                        >

                    </div>


                    <!-- Status Filter -->

                    <div class="col-md-3">

                        <label class="form-label">

                            Filter by Status

                        </label>


                        <select

                            name="status"

                            class="form-select"

                        >

                            <option value="">

                                All Statuses

                            </option>


                            <?php foreach (
                                $allowedStatuses as $option
                            ): ?>

                                <option

                                    value="<?= $option ?>"

                                    <?= $status === $option
                                        ? 'selected'
                                        : '' ?>

                                >

                                    <?= ucfirst($option) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Search Button -->

                    <div class="col-md-3 d-flex gap-2">

                        <button

                            type="submit"

                            class="btn btn-primary"

                        >

                            <i class="bi bi-search"></i>

                            Search

                        </button>


                        <a

                            href="food_requests.php"

                            class="btn btn-outline-secondary"

                        >

                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- ==================================
         FOOD REQUIREMENTS TABLE
    =================================== -->

    <div class="card shadow-sm border-0">

        <div class="card-body">


            <h4 class="mb-4">

                <i class="bi bi-clipboard-list me-2"></i>

                Food Requirement Records

            </h4>


            <div class="table-responsive">

                <table class="table table-hover align-middle">


                    <!-- TABLE HEADER -->

                    <thead class="table-light">

                        <tr>

                            <th>Request ID</th>

                            <th>Relief Centre</th>

                            <th>Food Name</th>

                            <th>Quantity</th>

                            <th>Priority</th>

                            <th>Status</th>

                            <th>Date Submitted</th>

                        </tr>

                    </thead>


                    <!-- TABLE BODY -->

                    <tbody>


                        <?php if ($requests->num_rows > 0): ?>


                            <?php while (
                                $request = $requests->fetch_assoc()
                            ): ?>


                                <tr>


                                    <!-- Request ID -->

                                    <td>

                                        #<?= (int) $request['request_id'] ?>

                                    </td>


                                    <!-- Relief Centre -->

                                    <td>

                                        <?= escapeRequest(
                                            $request['centre_name']
                                        ) ?>

                                    </td>


                                    <!-- Food Name -->

                                    <td>

                                        <strong>

                                            <?= escapeRequest(
                                                $request['food_name']
                                            ) ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?= escapeRequest(
                                                $request['description']
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- Quantity -->

                                    <td>

                                        <?= number_format(
                                            (float) $request['quantity_required'],
                                            2
                                        ) ?>

                                        <?= escapeRequest(
                                            $request['unit']
                                        ) ?>

                                    </td>


                                    <!-- Priority -->

                                    <td>

                                        <?php

                                        $priorityColour = [

                                            'low' => 'success',

                                            'medium' => 'warning',

                                            'high' => 'danger'

                                        ];

                                        $priority = $request['priority'];

                                        ?>


                                        <span class="badge text-bg-<?=

                                            $priorityColour[$priority]
                                                ?? 'secondary'

                                        ?>">

                                            <?= escapeRequest(
                                                ucfirst($priority)
                                            ) ?>

                                        </span>

                                    </td>


                                    <!-- Status -->

                                    <td>

                                        <?php

                                        $currentStatus = $request['status'];

                                        ?>


                                        <span class="badge text-bg-<?=

                                            $statusColours[$currentStatus]
                                                ?? 'secondary'

                                        ?>">

                                            <?= escapeRequest(
                                                ucfirst($currentStatus)
                                            ) ?>

                                        </span>

                                    </td>


                                    <!-- Date -->

                                    <td>

                                        <?= escapeRequest(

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
                                    class="text-center py-5">

                                    <i class="bi bi-inbox fs-1
                                              text-muted">
                                    </i>


                                    <p class="text-muted mt-3">

                                        No food requirements found.

                                    </p>

                                    <a href="add_food_request.php"
                                       class="btn btn-sm btn-success">

                                        Add Your First Requirement

                                    </a>

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<?php

// Close database resources.

$stmt->close();

$conn->close();

include __DIR__ . '/../includes/footer.php';

?>
