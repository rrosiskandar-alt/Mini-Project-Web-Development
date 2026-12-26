
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('recipient');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Request Food";

$error = "";
$success = "";

$donation_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$donation_id) {
    exit("Invalid donation ID.");
}

// Get selected donation
$stmt = $conn->prepare("
    SELECT *
    FROM donations
    WHERE donation_id = ?
      AND availability = 'available'
      AND status = 'approved'
      AND quantity > 0
      AND (expiry_date IS NULL OR expiry_date >= CURDATE())
");

$stmt->bind_param("i", $donation_id);
$stmt->execute();

$donation = $stmt->get_result()->fetch_assoc();

if (!$donation) {
    exit("This food donation is no longer available.");
}

// Process request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf($_POST['csrf_token'] ?? '');

    $requested_quantity = filter_input(
        INPUT_POST,
        'requested_quantity',
        FILTER_VALIDATE_INT
    );

    $message = trim($_POST['message'] ?? '');

    if (!$requested_quantity || $requested_quantity < 1) {
        $error = "Please enter a valid quantity.";

    } elseif ($requested_quantity > $donation['quantity']) {
        $error = "Requested quantity exceeds available food.";

    } else {

        $recipient_id = $_SESSION['user_id'];

        $insert = $conn->prepare("
            INSERT INTO food_requests
            (donation_id, recipient_id, requested_quantity, message)
            VALUES (?, ?, ?, ?)
        ");

        $insert->bind_param(
            "iiis",
            $donation_id,
            $recipient_id,
            $requested_quantity,
            $message
        );

        if ($insert->execute()) {
            $success = "Your food request has been submitted successfully!";
        } else {
            $error = "Unable to submit your request.";
        }

        $insert->close();
    }
}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <h1 class="mb-4">Request Food</h1>

    <?php if ($success): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>

        <a href="<?= BASE_URL ?>recipient/browse_food.php"
           class="btn btn-primary">
            Back to Browse Food
        </a>

    <?php else: ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">

            <div class="card-body">

                <h4>
                    <?= htmlspecialchars($donation['food_name']) ?>
                </h4>

                <p>
                    <?= htmlspecialchars($donation['description'] ?? '') ?>
                </p>

                <p>
                    <strong>Available Quantity:</strong>
                    <?= (int)$donation['quantity'] ?>
                </p>

                <p>
                    <strong>Pickup Location:</strong>
                    <?= htmlspecialchars($donation['pickup_location']) ?>
                </p>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(csrfToken()) ?>">

                    <div class="mb-3">

                        <label class="form-label">
                            Requested Quantity
                        </label>

                        <input type="number"
                               name="requested_quantity"
                               class="form-control"
                               min="1"
                               max="<?= (int)$donation['quantity'] ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Message (Optional)
                        </label>

                        <textarea name="message"
                                  class="form-control"
                                  rows="3"></textarea>

                    </div>

                    <button type="submit"
                            class="btn btn-success">
                        Submit Request
                    </button>

                    <a href="<?= BASE_URL ?>recipient/browse_food.php"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                </form>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
