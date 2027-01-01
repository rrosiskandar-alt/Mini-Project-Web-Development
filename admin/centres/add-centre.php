<?php

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

require_once __DIR__ . '/../../config/database.php';

$pageTitle = "FloodCare | Add Relief Centre";

$error = "";

$centreName = "";
$state = "";
$district = "";
$address = "";
$latitude = "";
$longitude = "";
$victimCount = "0";
$coordinatorId = "";
$status = "active";

// Retrieve available coordinators

$coordinators = $conn->query(
    "SELECT user_id, name
     FROM users
     WHERE role = 'coordinator'
     ORDER BY name ASC"
);

$states = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan',
    'Pahang', 'Perak', 'Perlis', 'Pulau Pinang', 'Sabah', 'Sarawak',
    'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'
];

// Process submitted form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($_POST as $field) {
        if (!is_string($field)) {
            http_response_code(400);
            exit('Invalid form data.');
        }
    }

    $centreName = trim($_POST['centre_name'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $district = ucwords(strtolower(preg_replace('/\s+/', ' ', $district)), " -");
    $address = trim($_POST['address'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');
    $victimCount = trim($_POST['victim_count'] ?? '');
    $coordinatorId = trim($_POST['coordinator_id'] ?? '');
    $status = $_POST['status'] ?? 'active';

    // Validate form

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request. Please try again.";

    } elseif (
        $centreName === '' ||
        $state === '' ||
        $district === '' ||
        $address === ''
    ) {

        $error = "Please fill in all required fields.";

    } elseif (!in_array($state, $states, true)) {
        $error = "Please select a valid state or federal territory.";
    } elseif (
        strlen($centreName) > 150 ||
        strlen($state) > 100 ||
        strlen($district) > 100
    ) {

        $error = "The entered information is too long.";

    } elseif (
        filter_var(
            $victimCount,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 2147483647
            ]]
        ) === false
    ) {

        $error = "Please enter a valid number of victims.";

    } elseif (
        ($latitude === '') !== ($longitude === '')
    ) {

        $error = "Please provide both latitude and longitude.";

    } elseif (
        $latitude !== '' &&
        (!is_numeric($latitude) ||
         $latitude < -90 ||
         $latitude > 90)
    ) {

        $error = "Invalid latitude.";

    } elseif (
        $longitude !== '' &&
        (!is_numeric($longitude) ||
         $longitude < -180 ||
         $longitude > 180)
    ) {

        $error = "Invalid longitude.";

    } elseif (!in_array(
        $status,
        ['active', 'inactive'],
        true
    )) {

        $error = "Invalid relief centre status.";

    }

    // Validate assigned coordinator

    if ($error === '' && $coordinatorId !== '') {

        $validId = filter_var(
            $coordinatorId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($validId === false) {

            $error = "Invalid coordinator.";

        } else {

            $check = $conn->prepare(
                "SELECT user_id FROM users
                 WHERE user_id = ?
                 AND role = 'coordinator'"
            );

            $check->bind_param("i", $validId);
            $check->execute();

            if ($check->get_result()->num_rows === 0) {

                $error = "Invalid coordinator.";

            }

            $check->close();
        }
    }

    // Insert into database

    if ($error === '') {

        $lat = $latitude === '' ? null : (float) $latitude;
        $lng = $longitude === '' ? null : (float) $longitude;

        $assignedCoordinator = $coordinatorId === ''
            ? null
            : (int) $coordinatorId;

        $victims = (int) $victimCount;

        try {

            $stmt = $conn->prepare(
                "INSERT INTO relief_centres
                (
                    coordinator_id,
                    centre_name,
                    state,
                    district,
                    address,
                    latitude,
                    longitude,
                    victim_count,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "issssddis",
                $assignedCoordinator,
                $centreName,
                $state,
                $district,
                $address,
                $lat,
                $lng,
                $victims,
                $status
            );

            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_success'] =
                "Relief centre added successfully!";

            header("Location: relief_centres.php", true, 303);
            exit;

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $error = "Unable to save relief centre.";

        }
    }
}

include __DIR__ . '/../../includes/admin-header.php';

?>

<div class="page-heading">

    <h1>Add Relief Centre</h1>

    <p>Register a new flood relief centre.</p>

</div>

<div class="content-card">

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="add-centre.php">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars(csrfToken()) ?>">

        <!-- General Information -->

        <h5 class="form-section-title">

            <i class="bi bi-building"></i>
            General Information

        </h5>

        <div class="mb-3">

            <label class="form-label">
                Relief Centre Name *
            </label>

            <input type="text"
                   name="centre_name"
                   class="form-control"
                   maxlength="150"
                   value="<?= htmlspecialchars($centreName) ?>"
                   placeholder="Enter relief centre name"
                   required>

        </div>

        <div class="row">

            <div class="col-md-6 mb-3">

                <label for="state" class="form-label">State / Federal Territory *</label>
                <select id="state" name="state" class="form-select" required>
                    <option value="">Select state or federal territory</option>
                    <?php foreach ($states as $option): ?>
                        <option value="<?= htmlspecialchars($option) ?>"
                            <?= $state === $option ? 'selected' : '' ?>>
                            <?= htmlspecialchars($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    District *
                </label>

                <input type="text"
                       name="district"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($district) ?>"
                       placeholder="e.g. Kuantan"
                       required>

            </div>

        </div>

        <div class="mb-4">

            <label class="form-label">
                Full Address *
            </label>

            <textarea name="address"
                      class="form-control"
                      rows="3"
                      placeholder="Enter full address"
                      required><?= htmlspecialchars($address) ?></textarea>

        </div>

        <!-- Location Information -->

        <h5 class="form-section-title">

            <i class="bi bi-geo-alt"></i>
            Location Information

        </h5>

        <div class="row">

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Latitude
                </label>

                <input type="number"
                       name="latitude"
                       class="form-control"
                       step="0.0000001"
                       min="-90"
                       max="90"
                       value="<?= htmlspecialchars($latitude) ?>"
                       placeholder="e.g. 3.8000000">

            </div>

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Longitude
                </label>

                <input type="number"
                       name="longitude"
                       class="form-control"
                       step="0.0000001"
                       min="-180"
                       max="180"
                       value="<?= htmlspecialchars($longitude) ?>"
                       placeholder="e.g. 103.3000000">

            </div>

        </div>

        <p class="form-text mb-4">

            Coordinates will be used to display
            the relief centre on the map.

        </p>

        <!-- Relief Centre Details -->

        <h5 class="form-section-title">

            <i class="bi bi-people"></i>
            Relief Centre Details

        </h5>

        <div class="mb-3">

            <label class="form-label">
                Assigned Coordinator
            </label>

            <select name="coordinator_id"
                    class="form-select">

                <option value="">
                    -- Select Coordinator --
                </option>

                <?php while (
                    $coordinator = $coordinators->fetch_assoc()
                ): ?>

                    <option
                        value="<?= (int) $coordinator['user_id'] ?>"
                        <?= (string) $coordinator['user_id'] ===
                            $coordinatorId ? 'selected' : '' ?>>

                        <?= htmlspecialchars($coordinator['name']) ?>

                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="row">

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Number of Flood Victims *
                </label>

                <input type="number"
                       name="victim_count"
                       class="form-control"
                       min="0"
                       max="2147483647"
                       value="<?= htmlspecialchars($victimCount) ?>"
                       required>

            </div>

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Status
                </label>

                <select name="status"
                        class="form-select">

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

        </div>

        <hr>

        <div class="d-flex justify-content-end gap-2">

            <a href="relief_centres.php"
               class="btn btn-outline-secondary">

                Cancel

            </a>

            <button type="submit"
                    class="btn btn-primary">

                <i class="bi bi-check-circle"></i>
                Save

            </button>

        </div>

    </form>

</div>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
