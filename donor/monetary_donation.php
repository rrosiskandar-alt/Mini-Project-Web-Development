
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('donor');

$pageTitle = "FloodCare | Monetary Donation";

$success = "";
$error = "";

$amount = "";
$paymentMethod = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf($_POST['csrf_token'] ?? '');

    $amount = trim($_POST['amount'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';

    $validMethods = [
        'Online Banking',
        'QR Payment',
        'Cash'
    ];

    if (!is_numeric($amount) || (float)$amount <= 0) {

        $error = "Please enter a valid donation amount.";

    } elseif (!in_array($paymentMethod, $validMethods, true)) {

        $error = "Please select a valid payment method.";

    } else {

        $donorId = $_SESSION['user_id'];
        $amount = (float)$amount;

        // Cash remains pending; online and QR are simulated.
        $paymentStatus = ($paymentMethod === 'Cash')
            ? 'pending'
            : 'successful';

        $reference = 'TEST-' . strtoupper(bin2hex(random_bytes(5)));

        try {

            $stmt = $conn->prepare("
                INSERT INTO monetary_donations
                (donor_id, amount, payment_method,
                 transaction_reference, payment_status)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "idsss",
                $donorId,
                $amount,
                $paymentMethod,
                $reference,
                $paymentStatus
            );

            $stmt->execute();

            if ($paymentStatus === 'successful') {
                $success = "Your simulated donation was recorded successfully. Reference: " . $reference;
            } else {
                $success = "Your cash donation was recorded and is pending verification. Reference: " . $reference;
            }

            $amount = "";
            $paymentMethod = "";

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());
            $error = "Unable to record your donation. Please try again.";

        }
    }
}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-7">

            <div class="mb-4">

                <a href="add_donation.php"
                   class="text-decoration-none">

                    <i class="bi bi-arrow-left"></i>
                    Back to Add Donation

                </a>

            </div>

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">

                        <i class="bi bi-cash-stack display-3 text-success"></i>

                        <h2 class="mt-3">Monetary Donation</h2>

                        <p class="text-muted">
                            Support communities affected by floods through monetary contributions.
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

                    <div class="alert alert-info">

                        <strong>Project Demonstration Only</strong>

                        <p class="mb-0">
                            This is a simulated payment system.
                            No real money will be transferred.
                        </p>

                    </div>

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(csrfToken()) ?>">

                        <div class="mb-3">

                            <label class="form-label">
                                Donation Amount (RM)
                            </label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   min="1"
                                   max="99999999"
                                   step="0.01"
                                   placeholder="Enter amount"
                                   value="<?= htmlspecialchars((string)$amount) ?>"
                                   required>

                        </div>

                        <div class="mb-4">

                            <label class="form-label">
                                Payment Method
                            </label>

                            <select name="payment_method"
                                    class="form-select"
                                    required>

                                <option value="">
                                    Select payment method
                                </option>

                                <option value="Online Banking"
                                    <?= $paymentMethod === 'Online Banking' ? 'selected' : '' ?>>
                                    Online Banking (Simulated)
                                </option>

                                <option value="QR Payment"
                                    <?= $paymentMethod === 'QR Payment' ? 'selected' : '' ?>>
                                    QR Payment (Simulated)
                                </option>

                                <option value="Cash"
                                    <?= $paymentMethod === 'Cash' ? 'selected' : '' ?>>
                                    Cash (Pending Verification)
                                </option>

                            </select>

                        </div>

                        <button type="submit"
                                class="btn btn-success w-100">

                            <i class="bi bi-heart-fill me-2"></i>
                            Submit Donation

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
