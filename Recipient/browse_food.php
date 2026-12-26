
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('recipient');

$pageTitle = "FloodCare | Browse Food";

$search = trim($_GET['search'] ?? '');
$foodDonations = [];

try {

    $sql = "
        SELECT
            d.donation_id,
            d.food_name,
            d.description,
            d.quantity,
            d.expiry_date,
            d.pickup_location,
            u.name AS donor_name
        FROM donations d
        INNER JOIN users u ON d.donor_id = u.user_id
        WHERE d.availability = 'available'
        AND d.status = 'approved'
        AND d.quantity > 0
        AND (d.expiry_date IS NULL OR d.expiry_date >= CURDATE())
    ";

    if ($search !== '') {
        $sql .= "
            AND (
                d.food_name LIKE ?
                OR d.pickup_location LIKE ?
            )
        ";
    }

    $sql .= " ORDER BY d.created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($search !== '') {
        $keyword = "%{$search}%";
        $stmt->bind_param("ss", $keyword, $keyword);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $foodDonations[] = $row;
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());
    $error = "Unable to load available food donations.";

}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <div class="mb-4">

        <h2 class="fw-bold">Browse Available Food</h2>

        <p class="text-muted">
            Find food and groceries donated by our generous donors.
        </p>

    </div>


    <!-- Search Form -->

    <form method="GET" class="mb-4">

        <div class="input-group">

            <input type="text"
                   name="search"
                   class="form-control"
                   placeholder="Search food name or pickup location..."
                   value="<?= htmlspecialchars($search) ?>">

            <button type="submit" class="btn btn-primary">

                <i class="bi bi-search"></i>
                Search

            </button>

            <a href="browse_food.php" class="btn btn-outline-secondary">
                Reset
            </a>

        </div>

    </form>


    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php elseif (empty($foodDonations)): ?>

        <div class="alert alert-info">

            <i class="bi bi-info-circle me-2"></i>

            No available food donations found.

        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($foodDonations as $food): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="card h-100 shadow-sm border-0">

                        <div class="card-body">

                            <div class="mb-3">

                                <span class="badge bg-success">
                                    Available
                                </span>

                            </div>

                            <h5 class="card-title fw-bold">

                                <?= htmlspecialchars($food['food_name']) ?>

                            </h5>

                            <p class="text-muted">

                                <?= htmlspecialchars(
                                    $food['description'] ?? 'No description provided.'
                                ) ?>

                            </p>

                            <hr>

                            <p class="mb-2">

                                <i class="bi bi-box-seam me-2"></i>

                                Quantity:
                                <strong>
                                    <?= (int)$food['quantity'] ?>
                                </strong>

                            </p>

                            <p class="mb-2">

                                <i class="bi bi-calendar me-2"></i>

                                Expiry Date:

                                <?= htmlspecialchars(
                                    $food['expiry_date'] ?? 'Not specified'
                                ) ?>

                            </p>

                            <p class="mb-2">

                                <i class="bi bi-person me-2"></i>

                                Donor:
                                <?= htmlspecialchars($food['donor_name']) ?>

                            </p>

                            <p class="mb-3">

                                <i class="bi bi-geo-alt me-2"></i>

                                <?= htmlspecialchars($food['pickup_location']) ?>

                            </p>

                            <a href="request_food.php?id=<?= (int)$food['donation_id'] ?>"
                               class="btn btn-primary w-100">

                                <i class="bi bi-hand-index-thumb me-2"></i>
                                Request Food

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
