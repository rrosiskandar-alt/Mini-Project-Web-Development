
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Manage Food Requests";

$error = "";
$success = "";

// Approve or reject request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf($_POST['csrf_token'] ?? '');

    $request_id = filter_input(
        INPUT_POST,
        'request_id',
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    if (!$request_id || !in_array($action, ['approved', 'rejected'], true)) {

        $error = "Invalid request.";

    } else {

        $stmt = $conn->prepare("
            UPDATE food_requests
            SET status = ?
            WHERE request_id = ?
              AND status = 'pending'
        ");

        $stmt->bind_param("si", $action, $request_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $success = "Food request updated successfully!";
        } else {
            $error = "Request not found or already processed.";
        }

        $stmt->close();
    }
}

// Retrieve food requests
$stmt = $conn->prepare("
    SELECT
        fr.request_id,
        fr.requested_quantity,
        fr.message,
        fr.status,
        fr.request_date,
        d.food_name,
        d.quantity AS available_quantity,
        d.pickup_location,
        u.name AS recipient_name,
        u.email AS recipient_email
    FROM food_requests fr
    INNER JOIN donations d
        ON fr.donation_id = d.donation_id
    INNER JOIN users u
        ON fr.recipient_id = u.user_id
    ORDER BY fr.request_date DESC
");

$stmt->execute();
$requests = $stmt->get_result();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

?>

<div class="container-fluid py-4">

    <h1 class="mb-4">Manage Food Requests</h1>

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

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th>Recipient</th>
                            <th>Food</th>
                            <th>Requested Quantity</th>
                            <th>Available Quantity</th>
                            <th>Pickup Location</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($requests->num_rows > 0): ?>

                        <?php while ($request = $requests->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($request['recipient_name']) ?>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($request['recipient_email']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($request['food_name']) ?>
                                </td>

                                <td>
                                    <?= (int)$request['requested_quantity'] ?>
                                </td>

                                <td>
                                    <?= (int)$request['available_quantity'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($request['pickup_location']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($request['message'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($request['request_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucwords(str_replace('_', ' ', $request['status']))
                                    ) ?>
                                </td>

                                <td>

                                    <?php if ($request['status'] === 'pending'): ?>

                                        <form method="POST" class="d-flex gap-2">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars(csrfToken()) ?>">

                                            <input type="hidden"
                                                   name="request_id"
                                                   value="<?= (int)$request['request_id'] ?>">

                                            <button type="submit"
                                                    name="action"
                                                    value="approved"
                                                    class="btn btn-success btn-sm">
                                                Approve
                                            </button>

                                            <button type="submit"
                                                    name="action"
                                                    value="rejected"
                                                    class="btn btn-danger btn-sm">
                                                Reject
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            Processed
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center">
                                No food requests found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
