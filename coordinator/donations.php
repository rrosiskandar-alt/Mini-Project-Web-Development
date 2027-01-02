
<?php

// ==========================================
// 1. AUTHENTICATION
// ==========================================

require_once __DIR__ . '/../includes/auth.php';

requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';


// Get logged-in coordinator ID.

$coordinatorId = (int) $_SESSION['user_id'];


// Set page title.

$pageTitle = "FloodCare | Incoming Donations";


// Initialise variables.

$search = trim($_GET['search'] ?? '');

$status = $_GET['status'] ?? '';

$error = "";

$loadFailed = false;

$donations = [];


// Allowed donation statuses.

$allowedStatuses = [

    'pending',
    'approved',
    'rejected',
    'delivered',
    'cancelled'

];


// Validate selected status.

if (!in_array($status, $allowedStatuses, true)) {

    $status = '';

}

?>

<?php

// ==========================================
// 2. RETRIEVE INCOMING DONATIONS
// ==========================================

try {

    // Prepare SQL query.

    $sql = "

        SELECT

            d.donation_id,

            d.quantity,

            d.donation_date,

            d.notes,

            d.status,

            d.created_at,

            u.name AS donor_name,

            u.email AS donor_email,

            fr.food_name,

            fr.quantity_required,

            fr.unit,

            fr.priority,

            rc.centre_name,

            rc.district,

            rc.state


        FROM donations d


        INNER JOIN users u

            ON d.donor_id = u.user_id


        INNER JOIN food_requests fr

            ON d.request_id = fr.request_id


        INNER JOIN relief_centres rc

            ON fr.centre_id = rc.centre_id


        WHERE rc.coordinator_id = ?


        AND (? = '' OR d.status = ?)


        AND (

            ? = ''

            OR LOCATE(

                CONVERT(? USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci,

                CONVERT(

                    CONCAT_WS(

                        ' ',

                        d.donation_id,

                        u.name,

                        u.email,

                        fr.food_name,

                        rc.centre_name,

                        d.notes

                    )

                    USING utf8mb4

                )

                COLLATE utf8mb4_unicode_ci

            ) > 0

        )


        ORDER BY d.created_at DESC,
                 d.donation_id DESC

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

        $search

    );


    // Execute query.

    $stmt->execute();


    // Retrieve donation records.

    $result = $stmt->get_result();


    $donations = $result->fetch_all(
        MYSQLI_ASSOC
    );


    // Close statement.

    $stmt->close();


} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $loadFailed = true;

    $error = "Unable to retrieve donation records. Please try again.";

}


// ==========================================
// 3. CALCULATE DONATION STATISTICS
// ==========================================

$totalDonations = count($donations);

$pendingDonations = 0;

$approvedDonations = 0;

$rejectedDonations = 0;

$deliveredDonations = 0;


foreach ($donations as $donation) {

    switch ($donation['status']) {

        case 'pending':

            $pendingDonations++;

            break;


        case 'approved':

            $approvedDonations++;

            break;


        case 'rejected':

            $rejectedDonations++;

            break;


        case 'delivered':

            $deliveredDonations++;

            break;

    }

}


// ==========================================
// 4. DISPLAY STATUS COLOURS
// ==========================================

$statusColours = [

    'pending' => 'warning',

    'approved' => 'success',

    'rejected' => 'danger',

    'delivered' => 'primary',

    'cancelled' => 'secondary'

];


// ==========================================
// 5. ESCAPE DISPLAYED INFORMATION
// ==========================================

function escapeDonation($value) {

    return htmlspecialchars(

        (string) $value,

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );

}


// ==========================================
// 6. INCLUDE HEADER
// ==========================================

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- ==================================
         PAGE HEADING
    =================================== -->

    <div class="mb-4">

        <h1>Incoming Donations</h1>

        <p class="text-muted">

            Monitor food donations submitted
            for your assigned relief centres.

        </p>

    </div>


    <!-- ==================================
         ERROR MESSAGE
    =================================== -->

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-triangle me-2"></i>

            <?= escapeDonation($error) ?>

        </div>

    <?php endif; ?>


    <!-- ==================================
         DONATION STATISTICS
    =================================== -->

    <div class="row g-4 mb-5">


        <!-- Total Donations -->

        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <i class="bi bi-box-seam"></i>

                <h2>

                    <?= $loadFailed
                        ? '—'
                        : number_format($totalDonations) ?>

                </h2>

                <p>Total Donations</p>

            </div>

        </div>


        <!-- Pending Donations -->

        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <i class="bi bi-clock-history"></i>

                <h2>

                    <?= $loadFailed
                        ? '—'
                        : number_format($pendingDonations) ?>

                </h2>

                <p>Pending Donations</p>

            </div>

        </div>


        <!-- Approved Donations -->

        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <i class="bi bi-check-circle"></i>

                <h2>

                    <?= $loadFailed
                        ? '—'
                        : number_format($approvedDonations) ?>

                </h2>

                <p>Approved Donations</p>

            </div>

        </div>


        <!-- Delivered Donations -->

        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <i class="bi bi-truck"></i>

                <h2>

                    <?= $loadFailed
                        ? '—'
                        : number_format($deliveredDonations) ?>

                </h2>

                <p>Delivered Donations</p>

            </div>

        </div>


    </div>

</div>

    <!-- ==================================
         SEARCH AND FILTER
    =================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row g-3 align-items-end">


                    <!-- Search -->

                    <div class="col-md-6">

                        <label for="search" class="form-label">

                            Search Donations

                        </label>


                        <input

                            type="search"

                            id="search"

                            name="search"

                            class="form-control"

                            placeholder="Search donor, food or centre"

                            value="<?= escapeDonation($search) ?>"

                        >

                    </div>


                    <!-- Status Filter -->

                    <div class="col-md-3">

                        <label for="status" class="form-label">

                            Donation Status

                        </label>


                        <select

                            name="status"

                            id="status"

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


                    <!-- Buttons -->

                    <div class="col-md-3 d-flex gap-2">

                        <button

                            type="submit"

                            class="btn btn-primary"

                        >

                            <i class="bi bi-search"></i>

                            Search

                        </button>


                        <a

                            href="donations.php"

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
         DONATION RECORDS TABLE
    =================================== -->

    <div class="card shadow-sm border-0">

        <div class="card-body">


            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-2 mb-4">


                <h4 class="mb-0">

                    <i class="bi bi-basket me-2"></i>

                    Donation Records

                </h4>


                <span class="badge bg-primary rounded-pill">

                    <?= $loadFailed
                        ? '—'
                        : count($donations) . ' Records' ?>

                </span>


            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle">


                    <!-- Table Header -->

                    <thead class="table-light">

                        <tr>

                            <th>Donation ID</th>

                            <th>Donor</th>

                            <th>Relief Centre</th>

                            <th>Food Item</th>

                            <th>Quantity</th>

                            <th>Donation Date</th>

                            <th>Status</th>

                        </tr>

                    </thead>


                    <!-- Table Body -->

                    <tbody>


                        <?php if ($loadFailed): ?>


                            <tr>

                                <td colspan="7"
                                    class="text-center py-5">

                                    Unable to load donation records.

                                    Please try again.

                                </td>

                            </tr>


                        <?php elseif (!empty($donations)): ?>


                            <?php foreach (
                                $donations as $donation
                            ): ?>


                                <tr>


                                    <!-- Donation ID -->

                                    <td>

                                        <strong>

                                            #<?= (int)
                                                $donation['donation_id'] ?>

                                        </strong>

                                    </td>


                                    <!-- Donor Information -->

                                    <td>

                                        <strong>

                                            <?= escapeDonation(
                                                $donation['donor_name']
                                            ) ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?= escapeDonation(
                                                $donation['donor_email']
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- Relief Centre -->

                                    <td>

                                        <?= escapeDonation(
                                            $donation['centre_name']
                                        ) ?>

                                        <br>

                                        <small class="text-muted">

                                            <?= escapeDonation(
                                                $donation['district']
                                            ) ?>,

                                            <?= escapeDonation(
                                                $donation['state']
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- Food Item -->

                                    <td>

                                        <strong>

                                            <?= escapeDonation(
                                                $donation['food_name']
                                            ) ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            Priority:

                                            <?= escapeDonation(
                                                ucfirst(
                                                    $donation['priority']
                                                )
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- Quantity -->

                                    <td>

                                        <?= number_format(
                                            (float) $donation['quantity'],
                                            2
                                        ) ?>

                                        <?= escapeDonation(
                                            $donation['unit']
                                        ) ?>

                                    </td>


                                    <!-- Donation Date -->

                                    <td>

                                        <?= escapeDonation(

                                            date(

                                                'd M Y',

                                                strtotime(
                                                    $donation['donation_date']
                                                )

                                            )

                                        ) ?>

                                    </td>


                                    <!-- Donation Status -->

                                    <td>

                                        <?php

                                        $currentStatus =
                                            $donation['status'];

                                        $badgeColour =
                                            $statusColours[$currentStatus]
                                            ?? 'secondary';

                                        ?>


                                        <span class="badge text-bg-<?=
                                            $badgeColour
                                        ?>">

                                            <?= escapeDonation(
                                                ucfirst($currentStatus)
                                            ) ?>

                                        </span>


                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>


                            <!-- Empty State -->

                            <tr>

                                <td colspan="7"
                                    class="text-center py-5">

                                    <i class="bi bi-inbox fs-1
                                              text-muted">
                                    </i>


                                    <h5 class="mt-3">

                                        No Donations Found

                                    </h5>


                                    <p class="text-muted">

                                        There are currently no
                                        matching donations
                                        for your relief centres.

                                    </p>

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

// Close database connection.

$conn->close();


// Include website footer.

include __DIR__ . '/../includes/footer.php';

?>
