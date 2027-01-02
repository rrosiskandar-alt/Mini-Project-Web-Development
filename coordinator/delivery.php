
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';

$coordinatorId = (int) $_SESSION['user_id'];

$pageTitle = "FloodCare | Food Delivery";

$success = '';
$error = '';

function deliveryHtml($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Process delivery updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $donationId = filter_input(
            INPUT_POST,
            'donation_id',
            FILTER_VALIDATE_INT
        );

        $deliveryStatus = $_POST['delivery_status'] ?? '';

        $deliveryDate = trim($_POST['delivery_datetime'] ?? '');

        $deliveryNotes = trim($_POST['delivery_notes'] ?? '');

        $allowedStatuses = [
            'pending',
            'preparing',
            'out_for_delivery',
            'completed'
        ];

        if (!$donationId ||
            !in_array($deliveryStatus, $allowedStatuses, true)) {

            $error = "Please provide valid delivery information.";

        } else {

            try {

                // Confirm ownership and collection status
                $checkSql = "
                    SELECT
                        d.donation_id,
                        dl.collection_status

                    FROM donations d

                    INNER JOIN food_requests fr
                        ON d.request_id = fr.request_id

                    INNER JOIN relief_centres rc
                        ON fr.centre_id = rc.centre_id

                    INNER JOIN donation_logistics dl
                        ON d.donation_id = dl.donation_id

                    WHERE d.donation_id = ?
                    AND d.status = 'approved'
                    AND rc.coordinator_id = ?
                ";

                $checkStmt = $conn->prepare($checkSql);

                $checkStmt->bind_param(
                    "ii",
                    $donationId,
                    $coordinatorId
                );

                $checkStmt->execute();

                $donation = $checkStmt->get_result()->fetch_assoc();

                $checkStmt->close();

                if (!$donation) {

                    $error = "Donation not found or access denied.";

                } elseif (
                    $deliveryStatus !== 'pending'
                    && $donation['collection_status'] !== 'collected'
                ) {

                    $error = "The food must be collected before delivery can begin.";

                } else {

                    $datetimeValue = null;

                    if ($deliveryDate !== '') {

                        $dateObject = DateTime::createFromFormat(
                            'Y-m-d\TH:i',
                            $deliveryDate
                        );

                        if (!$dateObject ||
                            $dateObject->format('Y-m-d\TH:i') !== $deliveryDate) {

                            throw new InvalidArgumentException(
                                "Invalid delivery date and time."
                            );
                        }

                        $datetimeValue = $dateObject->format('Y-m-d H:i:s');
                    }

                    if (
                        in_array(
                            $deliveryStatus,
                            ['out_for_delivery', 'completed'],
                            true
                        )
                        && $datetimeValue === null
                    ) {
                        $datetimeValue = date('Y-m-d H:i:s');
                    }

                    if ($deliveryStatus === 'pending') {
                        $datetimeValue = null;
                    }

                    $updateSql = "
                        INSERT INTO donation_logistics (
                            donation_id,
                            delivery_status,
                            delivery_datetime,
                            delivery_notes,
                            updated_by
                        )
                        VALUES (?, ?, ?, ?, ?)

                        ON DUPLICATE KEY UPDATE
                            delivery_status = VALUES(delivery_status),
                            delivery_datetime = VALUES(delivery_datetime),
                            delivery_notes = VALUES(delivery_notes),
                            updated_by = VALUES(updated_by)
                    ";

                    $updateStmt = $conn->prepare($updateSql);

                    $updateStmt->bind_param(
                        "isssi",
                        $donationId,
                        $deliveryStatus,
                        $datetimeValue,
                        $deliveryNotes,
                        $coordinatorId
                    );

                    $updateStmt->execute();

                    $updateStmt->close();

                    $success = "Delivery information updated successfully.";
                }

            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();

            } catch (mysqli_sql_exception $e) {

                error_log($e->getMessage());

                $error = "Unable to update delivery information.";
            }
        }
    }
}

// Retrieve donation delivery records
$deliveries = [];

try {

    $sql = "
        SELECT
            d.donation_id,
            d.quantity,
            d.donation_date,

            u.name AS donor_name,
            u.phone AS donor_phone,

            fr.food_name,
            fr.unit,

            rc.centre_name,
            rc.district,
            rc.state,
            rc.address,
            rc.latitude,
            rc.longitude,

            dl.collection_status,
            dl.delivery_status,
            dl.delivery_datetime,
            dl.delivery_notes,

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

        INNER JOIN donation_logistics dl
            ON d.donation_id = dl.donation_id

        WHERE d.status = 'approved'
        AND rc.coordinator_id = ?

        ORDER BY d.created_at DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $coordinatorId);

    $stmt->execute();

    $deliveries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $error = "Unable to load delivery information.";
}

// Retrieve assigned relief centres with valid map coordinates
$centres = [];

try {

    $mapSql = "
        SELECT
            centre_id,
            centre_name,
            district,
            state,
            address,
            latitude,
            longitude

        FROM relief_centres

        WHERE coordinator_id = ?
        AND status = 'active'
        AND latitude IS NOT NULL
        AND longitude IS NOT NULL
        AND latitude BETWEEN -90 AND 90
        AND longitude BETWEEN -180 AND 180
    ";

    $mapStmt = $conn->prepare($mapSql);

    $mapStmt->bind_param("i", $coordinatorId);

    $mapStmt->execute();

    $centres = $mapStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $mapStmt->close();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $error = "Unable to load relief-centre map locations.";
}

include __DIR__ . '/../includes/header.php';

?>

<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>

    #deliveryMap {
        height: 450px;
        width: 100%;
        border-radius: 12px;
        z-index: 1;
    }

</style>

<div class="container py-5">

    <h1>Coordinate Food Delivery</h1>

    <p class="text-muted mb-4">
        Monitor food delivery progress and view your assigned
        relief centres on the interactive map.
    </p>

    <?php if ($success): ?>

        <div class="alert alert-success">
            <?= deliveryHtml($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= deliveryHtml($error) ?>
        </div>

    <?php endif; ?>

    <!-- Delivery records -->

    <div class="card shadow-sm mb-5">

        <div class="card-body">

            <h4 class="mb-3">Delivery Records</h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Donation</th>
                            <th>Food</th>
                            <th>Donor</th>
                            <th>Relief Centre</th>
                            <th>Collection</th>
                            <th>Delivery Status</th>
                            <th>Update</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($deliveries)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-4">
                                No approved donations are currently available
                                for delivery coordination.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($deliveries as $delivery): ?>

                        <?php
                        $deliveryStatus =
                            $delivery['delivery_status'] ?? 'pending';

                        $deliveryColors = [
                            'pending' => 'secondary',
                            'preparing' => 'warning',
                            'out_for_delivery' => 'primary',
                            'completed' => 'success'
                        ];
                        ?>

                        <tr>

                            <td>
                                #<?= (int)$delivery['donation_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= deliveryHtml($delivery['food_name']) ?>
                                </strong>
                                <br>
                                <?= deliveryHtml(
                                    $delivery['quantity'] . ' ' . $delivery['unit']
                                ) ?>
                                <br>
                                <small class="text-muted">
                                    Received:
                                    <?= number_format(
                                        (float)$delivery['total_received'],
                                        2
                                    ) ?>
                                </small>
                            </td>

                            <td>
                                <?= deliveryHtml($delivery['donor_name']) ?>

                                <?php if ($delivery['donor_phone']): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= deliveryHtml($delivery['donor_phone']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?= deliveryHtml($delivery['centre_name']) ?>
                                </strong>
                                <br>
                                <small class="text-muted">
                                    <?= deliveryHtml($delivery['district']) ?>,
                                    <?= deliveryHtml($delivery['state']) ?>
                                </small>
                            </td>

                            <td>
                                <span class="badge bg-success">
                                    <?= ucfirst(
                                        deliveryHtml(
                                            $delivery['collection_status']
                                        )
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge bg-<?= $deliveryColors[$deliveryStatus] ?>">
                                    <?= deliveryHtml(
                                        ucwords(str_replace('_', ' ', $deliveryStatus))
                                    ) ?>
                                </span>

                                <?php if ($delivery['delivery_datetime']): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= deliveryHtml(
                                            $delivery['delivery_datetime']
                                        ) ?>
                                    </small>
                                <?php endif; ?>

                            </td>

                            <td>

                                <form method="POST" class="d-grid gap-2">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= deliveryHtml(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="donation_id"
                                           value="<?= (int)$delivery['donation_id'] ?>">

                                    <select name="delivery_status"
                                            class="form-select form-select-sm"
                                            required>

                                        <option value="pending"
                                            <?= $deliveryStatus === 'pending' ? 'selected' : '' ?>>
                                            Pending
                                        </option>

                                        <option value="preparing"
                                            <?= $deliveryStatus === 'preparing' ? 'selected' : '' ?>
                                            <?= $delivery['collection_status'] !== 'collected' ? 'disabled' : '' ?>>
                                            Preparing
                                        </option>

                                        <option value="out_for_delivery"
                                            <?= $deliveryStatus === 'out_for_delivery' ? 'selected' : '' ?>
                                            <?= $delivery['collection_status'] !== 'collected' ? 'disabled' : '' ?>>
                                            Out for Delivery
                                        </option>

                                        <option value="completed"
                                            <?= $deliveryStatus === 'completed' ? 'selected' : '' ?>
                                            <?= $delivery['collection_status'] !== 'collected' ? 'disabled' : '' ?>>
                                            Completed
                                        </option>

                                    </select>

                                    <input type="datetime-local"
                                           name="delivery_datetime"
                                           class="form-control form-control-sm"
                                           value="<?= $delivery['delivery_datetime']
                                               ? date(
                                                   'Y-m-d\TH:i',
                                                   strtotime($delivery['delivery_datetime'])
                                               )
                                               : '' ?>">

                                    <textarea name="delivery_notes"
                                              class="form-control form-control-sm"
                                              rows="2"
                                              placeholder="Delivery remarks"><?= deliveryHtml(
                                                  $delivery['delivery_notes']
                                              ) ?></textarea>

                                    <button type="submit"
                                            class="btn btn-sm btn-primary">

                                        Update Delivery

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Interactive map -->

    <div class="card shadow-sm">

        <div class="card-body">

            <h4 class="mb-2">
                <i class="bi bi-geo-alt"></i>
                Relief Centre Locations
            </h4>

            <p class="text-muted">
                Locations are based on the latitude and longitude
                stored in your FloodCare database.
            </p>

            <?php if (empty($centres)): ?>

                <div class="alert alert-warning">
                    No assigned active relief centres with valid
                    map coordinates were found.
                </div>

            <?php else: ?>

                <div id="deliveryMap"></div>

            <?php endif; ?>

            <h5 class="mt-4 mb-3">Assigned Relief Centres</h5>

            <div class="row g-3">

                <?php foreach ($centres as $centre): ?>

                    <div class="col-md-6">

                        <div class="card h-100">

                            <div class="card-body">

                                <h5>
                                    <?= deliveryHtml($centre['centre_name']) ?>
                                </h5>

                                <p>
                                    <?= deliveryHtml($centre['address']) ?>
                                </p>

                                <p class="text-muted">
                                    <?= deliveryHtml($centre['district']) ?>,
                                    <?= deliveryHtml($centre['state']) ?>
                                </p>

                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        onclick="showCentre(
                                            <?= (float)$centre['latitude'] ?>,
                                            <?= (float)$centre['longitude'] ?>
                                        )">

                                    <i class="bi bi-geo-alt"></i>
                                    View on Map

                                </button>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </div>

    <a href="dashboard.php"
       class="btn btn-outline-secondary mt-4">

        <i class="bi bi-arrow-left"></i>
        Back to Dashboard

    </a>

</div>

<?php if (!empty($centres)): ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const centres = <?= json_encode(
    $centres,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

// Create map
const map = L.map('deliveryMap');

// Add OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);

// Add centre markers
const markers = [];

centres.forEach(function(centre) {

    const latitude = parseFloat(centre.latitude);
    const longitude = parseFloat(centre.longitude);

    const marker = L.marker([
        latitude,
        longitude
    ]).addTo(map);

    marker.bindPopup(
        '<strong>' + escapeHTML(centre.centre_name) + '</strong><br>' +
        escapeHTML(centre.address) + '<br>' +
        escapeHTML(centre.district) + ', ' +
        escapeHTML(centre.state)
    );

    markers.push(marker);

});

// Automatically adjust map to show all centres
const markerGroup = L.featureGroup(markers);

map.fitBounds(markerGroup.getBounds().pad(0.15));

// Show a selected centre
function showCentre(latitude, longitude) {

    map.setView([latitude, longitude], 16);

    markers.forEach(function(marker) {

        const position = marker.getLatLng();

        if (
            position.lat === latitude &&
            position.lng === longitude
        ) {
            marker.openPopup();
        }

    });

}

// Protect popup content
function escapeHTML(value) {

    return String(value ?? '').replace(/[&<>"']/g, function(char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });

}

</script>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
