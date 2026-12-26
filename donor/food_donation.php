
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('donor');

$pageTitle = "FloodCare | Food Donation";

$success = "";
$error = "";

$foodName = "";
$description = "";
$quantity = "";
$expiryDate = "";
$selectedCentre = "";

// Get approved relief centres
$centres = [];

try {
    $centreResult = $conn->query("
        SELECT centre_id, centre_name, address,
               latitude, longitude
        FROM relief_centres
        WHERE status = 'approved'
        ORDER BY centre_name ASC
    ");

    while ($row = $centreResult->fetch_assoc()) {
        $centres[] = $row;
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = "Unable to load relief centres.";
}


// Process food donation form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf($_POST['csrf_token'] ?? '');

    $foodName = trim($_POST['food_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $expiryDate = trim($_POST['expiry_date'] ?? '');
    $selectedCentre = trim($_POST['centre_id'] ?? '');

    if ($foodName === '' || $quantity === '' ||
        $expiryDate === '' || $selectedCentre === '') {

        $error = "Please complete all required fields.";

    } elseif (!ctype_digit($quantity) || (int)$quantity < 1) {

        $error = "Please enter a valid quantity.";

    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryDate) ||
              !checkdate(
                  (int)substr($expiryDate, 5, 2),
                  (int)substr($expiryDate, 8, 2),
                  (int)substr($expiryDate, 0, 4)
              ) || $expiryDate < date('Y-m-d')) {

        $error = "Please select a valid expiry date.";

    } else {

        try {

            // Verify that the selected centre is approved
            $centreStmt = $conn->prepare("
                SELECT centre_name, address
                FROM relief_centres
                WHERE centre_id = ?
                AND status = 'approved'
            ");

            $centreId = (int)$selectedCentre;

            $centreStmt->bind_param("i", $centreId);
            $centreStmt->execute();

            $centre = $centreStmt->get_result()->fetch_assoc();

            if (!$centre) {

                $error = "Please select a valid approved relief centre.";

            } else {

                $pickupLocation = $centre['centre_name'] . ' - ' . $centre['address'];

                $donorId = (int)$_SESSION['user_id'];
                $foodQuantity = (int)$quantity;

                $availability = 'available';
                $status = 'pending';

                $stmt = $conn->prepare("
                    INSERT INTO donations
                    (
                        donor_id,
                        food_name,
                        description,
                        quantity,
                        expiry_date,
                        pickup_location,
                        availability,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ississss",
                    $donorId,
                    $foodName,
                    $description,
                    $foodQuantity,
                    $expiryDate,
                    $pickupLocation,
                    $availability,
                    $status
                );

                $stmt->execute();

                $success = "Your food donation has been submitted successfully! It is now pending admin approval.";

                $foodName = "";
                $description = "";
                $quantity = "";
                $expiryDate = "";
                $selectedCentre = "";
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());
            $error = "Unable to submit your food donation. Please try again.";

        }
    }
}


// Prepare map locations
$mapCentres = [];

foreach ($centres as $centre) {

    if ($centre['latitude'] !== null &&
        $centre['longitude'] !== null) {

        $mapCentres[] = [
            'id' => (int)$centre['centre_id'],
            'name' => $centre['centre_name'],
            'address' => $centre['address'],
            'lat' => (float)$centre['latitude'],
            'lng' => (float)$centre['longitude']
        ];
    }
}

include __DIR__ . '/../includes/header.php';

?>

<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="container py-5">

    <div class="mb-4">

        <a href="add_donation.php"
           class="text-decoration-none">

            <i class="bi bi-arrow-left"></i>
            Back to Add Donation

        </a>

    </div>


    <div class="row justify-content-center">

        <div class="col-lg-9">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">

                        <i class="bi bi-box-seam display-3 text-primary"></i>

                        <h2 class="mt-3">Food & Groceries Donation</h2>

                        <p class="text-muted">
                            Donate food and groceries to support communities affected by floods.
                        </p>

                    </div>


                    <?php if ($success): ?>

                        <div class="alert alert-success">
                            <?= htmlspecialchars($success) ?>
                        </div>

                    <?php endif; ?>


                    <?php if ($error): ?>

                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>

                    <?php endif; ?>


                    <?php if (empty($centres)): ?>

                        <div class="alert alert-warning">
                            No approved relief centres are available yet.
                            Please try again later.
                        </div>

                    <?php else: ?>


                        <form method="POST">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars(csrfToken()) ?>">


                            <h5 class="mb-3">Food Information</h5>


                            <div class="mb-3">

                                <label class="form-label">
                                    Food Name *
                                </label>

                                <input type="text"
                                       name="food_name"
                                       class="form-control"
                                       placeholder="Example: Rice, Canned Food, Cooking Oil"
                                       maxlength="150"
                                       value="<?= htmlspecialchars($foodName) ?>"
                                       required>

                            </div>


                            <div class="mb-3">

                                <label class="form-label">
                                    Description
                                </label>

                                <textarea name="description"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Describe your food donation"><?= htmlspecialchars($description) ?></textarea>

                            </div>


                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label class="form-label">
                                        Quantity *
                                    </label>

                                    <input type="number"
                                           name="quantity"
                                           class="form-control"
                                           min="1"
                                           placeholder="Enter quantity"
                                           value="<?= htmlspecialchars($quantity) ?>"
                                           required>

                                </div>


                                <div class="col-md-6 mb-3">

                                    <label class="form-label">
                                        Expiry Date *
                                    </label>

                                    <input type="date"
                                           name="expiry_date"
                                           class="form-control"
                                           min="<?= date('Y-m-d') ?>"
                                           value="<?= htmlspecialchars($expiryDate) ?>"
                                           required>

                                </div>

                            </div>


                            <hr class="my-4">


                            <h5 class="mb-3">
                                <i class="bi bi-geo-alt me-2"></i>
                                Select Relief Centre
                            </h5>

                            <p class="text-muted">
                                Select an approved relief centre where you intend to deliver your food donation.
                            </p>


                            <div class="mb-3">

                                <label class="form-label">
                                    Available Relief Centres *
                                </label>

                                <select name="centre_id"
                                        id="centreSelect"
                                        class="form-select"
                                        required>

                                    <option value="">
                                        Select a relief centre
                                    </option>

                                    <?php foreach ($centres as $centre): ?>

                                        <option
                                            value="<?= (int)$centre['centre_id'] ?>"
                                            <?= (string)$selectedCentre === (string)$centre['centre_id'] ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($centre['centre_name']) ?>
                                            - <?= htmlspecialchars($centre['address']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <label class="form-label">
                                Relief Centre Map
                            </label>

                            <div id="centreMap"
                                 style="height: 400px; width: 100%; border-radius: 10px;">

                            </div>

                            <small class="text-muted d-block mt-2">
                                Select a relief centre to view its location on the map.
                            </small>


                            <div class="alert alert-info mt-4">

                                <i class="bi bi-info-circle me-2"></i>

                                Your donation will be submitted as
                                <strong>Pending Approval</strong>
                                until an administrator reviews it.

                            </div>


                            <button type="submit"
                                    class="btn btn-primary w-100 mt-2">

                                <i class="bi bi-heart-fill me-2"></i>
                                Submit Food Donation

                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>


<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const mapCentres = <?= json_encode(
    $mapCentres,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const centreSelect = document.getElementById('centreSelect');

if (document.getElementById('centreMap')) {

    const map = L.map('centreMap').setView([4.2105, 101.9758], 6);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const markers = {};

    mapCentres.forEach(function(centre) {

        const marker = L.marker([centre.lat, centre.lng]).addTo(map);

        marker.bindPopup(
            '<strong>' + escapeHTML(centre.name) + '</strong><br>' +
            escapeHTML(centre.address)
        );

        markers[centre.id] = marker;

        marker.on('click', function() {
            centreSelect.value = centre.id;
        });

    });

    centreSelect.addEventListener('change', function() {

        const marker = markers[this.value];

        if (marker) {
            map.setView(marker.getLatLng(), 15);
            marker.openPopup();
        }

    });

    // Show selected centre after page reload
    if (centreSelect.value && markers[centreSelect.value]) {

        const marker = markers[centreSelect.value];

        map.setView(marker.getLatLng(), 15);
        marker.openPopup();

    } else if (mapCentres.length > 0) {

        const bounds = L.latLngBounds(
            mapCentres.map(function(centre) {
                return [centre.lat, centre.lng];
            })
        );

        map.fitBounds(bounds, {padding: [30, 30]});
    }

    setTimeout(function() {
        map.invalidateSize();
    }, 200);

}

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, function(character) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[character];

    });

}

</script>


<?php include __DIR__ . '/../includes/footer.php'; ?>
