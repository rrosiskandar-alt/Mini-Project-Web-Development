
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('recipient');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | My Requests";

$recipient_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT
        fr.request_id,
        fr.requested_quantity,
        fr.message,
        fr.status,
        fr.request_date,
        d.food_name,
        d.pickup_location
    FROM food_requests fr
    INNER JOIN donations d
        ON fr.donation_id = d.donation_id
    WHERE fr.recipient_id = ?
    ORDER BY fr.request_date DESC
");

$stmt->bind_param("i", $recipient_id);
$stmt->execute();

$requests = $stmt->get_result();

include __DIR__ . '/../includes/header.php';

?>

<section class="container py-5">

    <h1 class="mb-4">My Food Requests</h1>

    <?php if ($requests->num_rows > 0): ?>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead class="table-dark">
                    <tr>
                        <th>Food</th>
                        <th>Quantity</th>
                        <th>Pickup Location</th>
                        <th>Request Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($request = $requests->fetch_assoc()): ?>

                        <?php
                        $statusClass = 'secondary';

                        switch ($request['status']) {
                            case 'pending':
                                $statusClass = 'warning';
                                break;
                            case 'approved':
                                $statusClass = 'success';
                                break;
                            case 'rejected':
                                $statusClass = 'danger';
                                break;
                            case 'ready_for_collection':
                                $statusClass = 'info';
                                break;
                            case 'completed':
                                $statusClass = 'primary';
                                break;
                            case 'cancelled':
                                $statusClass = 'secondary';
                                break;
                        }
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($request['food_name']) ?>
                            </td>

                            <td>
                                <?= (int)$request['requested_quantity'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($request['pickup_location']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($request['request_date']) ?>
                            </td>

                            <td>
                                <span class="badge text-bg-<?= $statusClass ?>">
                                    <?= htmlspecialchars(
                                        ucwords(str_replace('_', ' ', $request['status']))
                                    ) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="alert alert-info">
            You have not submitted any food requests yet.
        </div>

    <?php endif; ?>

    <a href="<?= BASE_URL ?>recipient/browse_food.php"
       class="btn btn-primary mt-3">
        Browse More Food
    </a>

</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
