
<?php

// ==========================================
// 1. AUTHENTICATION
// ==========================================

require_once __DIR__ . '/../includes/auth.php';

requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';


// Get coordinator ID.

$coordinatorId = (int) $_SESSION['user_id'];


// Page title.

$pageTitle = "FloodCare | Add Food Requirement";


// Error message.

$error = "";


// Store previously entered information.

$old = [];


// ==========================================
// 2. RETRIEVE ASSIGNED RELIEF CENTRES
// ==========================================

$centreSql = "

    SELECT

        centre_id,
        centre_name,
        district,
        state

    FROM relief_centres

    WHERE coordinator_id = ?

    AND status = 'active'

    ORDER BY centre_name ASC

";


$centreStmt = $conn->prepare($centreSql);

$centreStmt->bind_param("i", $coordinatorId);

$centreStmt->execute();

$centres = $centreStmt->get_result();


// ==========================================
// 3. PROCESS FOOD REQUIREMENT FORM
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {

        http_response_code(403);

        exit("Invalid security token. Please reload the page.");

    }


    // Retrieve submitted information.

    $centreId = filter_var(
        $_POST['centre_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $foodName = trim($_POST['food_name'] ?? '');

    $description = trim($_POST['description'] ?? '');

    $quantityRaw = trim($_POST['quantity_required'] ?? '');

    $unit = trim($_POST['unit'] ?? '');

    $priority = $_POST['priority'] ?? '';


    // Store values if the form needs to be displayed again.

    $old = $_POST;


    // ======================================
    // 4. VALIDATE INPUT
    // ======================================

    if (!$centreId || $centreId < 1) {

        $error = "Please select a valid relief centre.";

    } elseif ($foodName === '' || strlen($foodName) > 100) {

        $error = "Food name is required and must not exceed 100 characters.";

    } elseif ($description === '') {

        $error = "Please provide a description.";

    } elseif (!is_numeric($quantityRaw)
        || !is_finite((float) $quantityRaw)
        || (float) $quantityRaw <= 0
        || (float) $quantityRaw > 99999999.99) {

        $error = "Please enter a valid quantity greater than zero.";

    } elseif ($unit === '' || strlen($unit) > 30) {

        $error = "Please enter a valid measurement unit.";

    } elseif (!in_array(
        $priority,
        ['low', 'medium', 'high'],
        true
    )) {

        $error = "Please select a valid priority level.";

    }


    // ======================================
    // 5. VERIFY CENTRE OWNERSHIP
    // ======================================

    if ($error === '') {

        $checkSql = "

            SELECT centre_id

            FROM relief_centres

            WHERE centre_id = ?

            AND coordinator_id = ?

            AND status = 'active'

        ";


        $checkStmt = $conn->prepare($checkSql);

        $checkStmt->bind_param(
            "ii",
            $centreId,
            $coordinatorId
        );

        $checkStmt->execute();

        $validCentre = $checkStmt->get_result()->fetch_assoc();

        $checkStmt->close();


        if (!$validCentre) {

            $error = "You are not authorised to use this relief centre.";

        }

    }


    // ======================================
    // 6. SAVE FOOD REQUIREMENT
    // ======================================

    if ($error === '') {

        try {

            $insertSql = "

                INSERT INTO food_requests

                (

                    centre_id,
                    food_name,
                    description,
                    quantity_required,
                    unit,
                    priority,
                    status

                )

                VALUES (?, ?, ?, ?, ?, ?, 'pending')

            ";


            $insertStmt = $conn->prepare($insertSql);


            $quantity = (float) $quantityRaw;


            $insertStmt->bind_param(

                "issdss",

                $centreId,

                $foodName,

                $description,

                $quantity,

                $unit,

                $priority

            );


            $insertStmt->execute();


            // Close statement.

            $insertStmt->close();


            // Success message.

            $_SESSION['flash_success'] =
                "Food requirement submitted successfully!";


            // Redirect to food requests page.

            header(
                "Location: food_requests.php",
                true,
                303
            );

            exit;


        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $error = "Unable to submit food requirement. Please try again.";

        }

    }

}


// ==========================================
// 7. INCLUDE HEADER
// ==========================================

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- Page Heading -->

    <div class="mb-4">

        <h1>Add Food Requirement</h1>

        <p class="text-muted">

            Submit additional food requirements
            for your assigned relief centre.

        </p>

    </div>


    <!-- Error Message -->

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <!-- Food Requirement Form -->

    <div class="card shadow-sm border-0">

        <div class="card-body p-4">

            <form method="POST">


                <!-- CSRF Token -->

                <input

                    type="hidden"

                    name="csrf_token"

                    value="<?= htmlspecialchars(csrfToken()) ?>"

                >


                <!-- Relief Centre -->

                <div class="mb-3">

                    <label class="form-label">

                        Relief Centre

                    </label>


                    <select

                        name="centre_id"

                        class="form-select"

                        required

                    >

                        <option value="">

                            -- Select Relief Centre --

                        </option>


                        <?php while (
                            $centre = $centres->fetch_assoc()
                        ): ?>

                            <option

                                value="<?= (int) $centre['centre_id'] ?>"

                                <?= (string) (
                                    $old['centre_id'] ?? ''
                                ) === (string) $centre['centre_id']
                                    ? 'selected'
                                    : '' ?>

                            >

                                <?= htmlspecialchars(
                                    $centre['centre_name']
                                ) ?>

                                -

                                <?= htmlspecialchars(
                                    $centre['district']
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <!-- Food Name -->

                <div class="mb-3">

                    <label class="form-label">

                        Food Name

                    </label>


                    <input

                        type="text"

                        name="food_name"

                        class="form-control"

                        maxlength="100"

                        placeholder="Example: Rice"

                        value="<?= htmlspecialchars(
                            $old['food_name'] ?? ''
                        ) ?>"

                        required

                    >

                </div>


                <!-- Description -->

                <div class="mb-3">

                    <label class="form-label">

                        Description

                    </label>


                    <textarea

                        name="description"

                        class="form-control"

                        rows="4"

                        placeholder="Explain why this food is required."

                        required

                    ><?= htmlspecialchars(
                        $old['description'] ?? ''
                    ) ?></textarea>

                </div>


                <!-- Quantity -->

                <div class="mb-3">

                    <label class="form-label">

                        Quantity Required

                    </label>


                    <input

                        type="number"

                        name="quantity_required"

                        class="form-control"

                        min="0.01"

                        max="99999999.99"

                        step="0.01"

                        placeholder="Example: 100"

                        value="<?= htmlspecialchars(
                            $old['quantity_required'] ?? ''
                        ) ?>"

                        required

                    >

                </div>


                <!-- Unit -->

                <div class="mb-3">

                    <label class="form-label">

                        Measurement Unit

                    </label>


                    <select

                        name="unit"

                        class="form-select"

                        required

                    >

                        <option value="">

                            -- Select Unit --

                        </option>


                        <?php

                        $units = [

                            'kg',
                            'packets',
                            'boxes',
                            'bottles',
                            'cans',
                            'litres',
                            'units'

                        ];

                        ?>


                        <?php foreach ($units as $unitOption): ?>

                            <option

                                value="<?= $unitOption ?>"

                                <?= ($old['unit'] ?? '') === $unitOption
                                    ? 'selected'
                                    : '' ?>

                            >

                                <?= ucfirst($unitOption) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- Priority -->

                <div class="mb-4">

                    <label class="form-label">

                        Priority Level

                    </label>


                    <select

                        name="priority"

                        class="form-select"

                        required

                    >

                        <option value="">

                            -- Select Priority --

                        </option>


                        <option value="low"

                            <?= ($old['priority'] ?? '') === 'low'
                                ? 'selected'
                                : '' ?>>

                            Low

                        </option>


                        <option value="medium"

                            <?= ($old['priority'] ?? '') === 'medium'
                                ? 'selected'
                                : '' ?>>

                            Medium

                        </option>


                        <option value="high"

                            <?= ($old['priority'] ?? '') === 'high'
                                ? 'selected'
                                : '' ?>>

                            High

                        </option>

                    </select>

                </div>


                <!-- Buttons -->

                <div class="d-flex gap-2">

                    <button

                        type="submit"

                        class="btn btn-success"

                        <?= $centres->num_rows === 0
                            ? 'disabled'
                            : '' ?>

                    >

                        <i class="bi bi-send"></i>

                        Submit Requirement

                    </button>


                    <a

                        href="food_requests.php"

                        class="btn btn-secondary"

                    >

                        Cancel

                    </a>

                </div>


                <?php if ($centres->num_rows === 0): ?>

                    <div class="alert alert-warning mt-3 mb-0">

                        No active relief centre is currently
                        assigned to your account.

                        Please contact the administrator.

                    </div>

                <?php endif; ?>


            </form>

        </div>

    </div>

</div>


<?php

$centreStmt->close();

$conn->close();

include __DIR__ . '/../includes/footer.php';

?>
