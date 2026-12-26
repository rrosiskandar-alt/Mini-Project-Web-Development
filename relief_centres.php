
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Only Donors and Recipients can access this page
if (!isLoggedIn()) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

if (!in_array($_SESSION['role'], ['donor', 'recipient'], true)) {
    http_response_code(403);
    exit("Access denied.");
}

$pageTitle = "FloodCare | Relief Centres";

// Retrieve approved relief centres
$sql = "SELECT centre_id, centre_name, address, contact_number,
               operating_hours, latitude, longitude, centre_type
        FROM relief_centres
        WHERE status = 'approved'
        AND latitude IS NOT NULL
        AND longitude IS NOT NULL";

$result = $conn->query($sql);

$centres = [];

while ($row = $result->fetch_assoc()) {
    $centres[] = $row;
}

include __DIR__ . '/includes/header.php';

?>

<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
    #reliefMap {
        height: 500px;
        width: 100%;
        border-radius: 12px;
        z-index: 1;
    }

    .centre-card {
        border-radius: 12px;
    }
</style>

<div class="container py-5">

    <h1 class="mb-2">Relief Centres</h1>

    <p class="text-muted mb-4">
        Find nearby food donation and collection centres
        through the FloodCare interactive map.
    </p>

    <div class="alert alert-info">
        <?php if ($_SESSION['role'] === 'donor'): ?>
            Find a relief centre where you can deliver food donations.
        <?php else: ?>
            Find a relief centre where you can collect food assistance.
        <?php endif; ?>
    </div>

    <div id="reliefMap"></div>

    <h3 class="mt-5 mb-3">Available Centres</h3>

    <div class="row g-3">

        <?php if (count($centres) > 0): ?>

            <?php foreach ($centres as $centre): ?>

                <div class="col-md-6">

                    <div class="card centre-card shadow-sm h-100">

                        <div class="card-body">

                            <h5>
                                <?= htmlspecialchars($centre['centre_name']) ?>
                            </h5>

                            <p>
                                <?= htmlspecialchars($centre['address']) ?>
                            </p>

                            <p>
                                <strong>Centre Type:</strong>
                                <?= htmlspecialchars($centre['centre_type']) ?>
                            </p>

                            <p>
                                <strong>Operating Hours:</strong>
                                <?= htmlspecialchars($centre['operating_hours'] ?? 'Not provided') ?>
                            </p>

                            <button
                                class="btn btn-primary btn-sm"
                                onclick="showCentre(
                                    <?= (float)$centre['latitude'] ?>,
                                    <?= (float)$centre['longitude'] ?>
                                )">
                                View on Map
                            </button>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No approved relief centres are available yet.</p>

        <?php endif; ?>

    </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const centres = <?= json_encode(
    $centres,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

// Initialise map
const map = L.map('reliefMap').setView([3.8077, 103.3260], 12);

// OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);

// Add markers
centres.forEach(function(centre) {

    const marker = L.marker([
        parseFloat(centre.latitude),
        parseFloat(centre.longitude)
    ]).addTo(map);

    marker.bindPopup(`
        <strong>${escapeHTML(centre.centre_name)}</strong><br>
        ${escapeHTML(centre.address)}<br>
        <strong>Type:</strong> ${escapeHTML(centre.centre_type)}
    `);

});

function showCentre(latitude, longitude) {

    map.setView([latitude, longitude], 16);

}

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

<?php include __DIR__ . '/includes/footer.php'; ?>
