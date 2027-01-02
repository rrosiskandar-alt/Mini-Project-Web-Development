
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';

$coordinatorId = (int) $_SESSION['user_id'];

$pageTitle = "FloodCare | Confirm Food Distribution";

$success = '';
$error = '';

function distributionHtml($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Process distribution confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $donationId = filter_input(
            INPUT_POST,
            'donation_id',
            FILTER_VALIDATE_INT
        );

        $quantityReceived = filter_input(
            INPUT_POST,
            'quantity_received',
            FILTER_VALIDATE_FLOAT
        );

        $remarks = trim($_POST['remarks'] ?? '');

        if (!$donationId ||
            $quantityReceived === false ||
            $quantityReceived === null ||
            $quantityReceived <= 0) {

            $error = "Please enter a valid received quantity.";

        } else {

            try {

                $conn->begin_transaction();

                // Lock the donation record while processing
                $checkSql = "
                    SELECT
                        d.donation_id,
                        d.quantity,

                        dl.collection_status,
                        dl.delivery_status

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

                    FOR UPDATE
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

                    throw new Exception(
                        "Donation not found or it is not available for confirmation."
                    );

                }

                if ($donation['collection_status'] !== 'collected') {

                    throw new Exception(
                        "The food must be collected before distribution confirmation."
                    );

                }

                if (!in_array(
                    $donation['delivery_status'],
                    ['out_for_delivery', 'completed'],
                    true
                )) {

                    throw new Exception(
                        "The food must be marked as out for delivery first."
                    );

                }

                // Calculate the quantity already received
                $sumSql = "
                    SELECT COALESCE(SUM(quantity_received), 0) AS total_received
                    FROM distributions
                    WHERE donation_id = ?
                ";

                $sumStmt = $conn->prepare($sumSql);

                $sumStmt->bind_param("i", $donationId);

                $sumStmt->execute();

                $sumResult = $sumStmt->get_result()->fetch_assoc();

                $sumStmt->close();

                $alreadyReceived = (float)$sumResult['total_received'];

                $donatedQuantity = (float)$donation['quantity'];

                $newTotal = $alreadyReceived + $quantityReceived;

                if ($newTotal > $donatedQuantity + 0.00001) {

                    throw new Exception(
                        "The received quantity cannot exceed the donated quantity."
                    );

                }

                // Insert the distribution record
                $insertSql = "
                    INSERT INTO distributions (
                        donation_id,
                        quantity_received,
                        confirmed_by,
                        remarks
                    )
                    VALUES (?, ?, ?, ?)
                ";

                $insertStmt = $conn->prepare($insertSql);

                $insertStmt->bind_param(
                    "idis",
                    $donationId,
                    $quantityReceived,
                    $coordinatorId,
                    $remarks
                );

                $insertStmt->execute();

                $insertStmt->close();

                // Mark donation as delivered when fully received
                if ($newTotal >= $donatedQuantity - 0.00001) {

                    $statusSql = "
                        UPDATE donations
                        SET status = 'delivered'
                        WHERE donation_id = ?
                        AND status = 'approved'
                    ";

                    $statusStmt = $conn->prepare($statusSql);

                    $statusStmt->bind_param("i", $donationId);

                    $statusStmt->execute();

                    $statusStmt->close();
                }

                $conn->commit();

                $success = "Distribution confirmation saved successfully.";

            } catch (Throwable $e) {

                $conn->rollback();

                if ($e instanceof mysqli_sql_exception) {
                    error_log($e->getMessage());
                    $error = "Unable to save the distribution confirmation.";
                } else {
                    $error = $e->getMessage();
                }
            }
        }
    }
}

// Retrieve donations ready for distribution confirmation
$donations = [];

try {

    $sql = "
        SELECT
            d.donation_id,
            d.quantity,
            d.donation_date,

            u.name AS donor_name,

            fr.food_name,
            fr.unit,

            rc.centre_name,
            rc.district,

            dl.delivery_status,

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
        AND dl.collection_status = 'collected'
        AND dl.delivery_status IN (
            'out_for_delivery',
            'completed'
        )

        ORDER BY d.donation_date DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $coordinatorId);

    $stmt->execute();

    $donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $error = "Unable to load distribution records.";
}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <h1>Confirm Food Distribution</h1>

    <p class="text-muted mb-4">
        Record food quantities received at your assigned relief centres.
    </p>

    <?php if ($success): ?>

        <div class="alert alert-success">
            <?= distributionHtml($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= distributionHtml($error) ?>
        </div>

    <?php endif; ?>

    <div class="alert alert-info">

        <strong>Important:</strong>

        You can only confirm food that has been collected
        and marked as Out for Delivery.

        If a donation arrives in multiple deliveries,
        record each received quantity separately.

    </div>

    <div class="card shadow-sm">

        <div class="card-body">

            <h4 class="mb-3">Pending Distribution Confirmations</h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Donation</th>
                            <th>Donor</th>
                            <th>Food</th>
                            <th>Relief Centre</th>
                            <th>Donated</th>
                            <th>Received</th>
                            <th>Remaining</th>
                            <th>Confirmation</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($donations)): ?>

                        <tr>
                            <td colspan="8" class="text-center py-4">
                                No donations are currently waiting for
                                distribution confirmation.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($donations as $donation): ?>

                        <?php
                        $remaining =
                            (float)$donation['quantity']
                            - (float)$donation['total_received'];
                        ?>

                        <tr>

                            <td>
                                #<?= (int)$donation['donation_id'] ?>
                            </td>

                            <td>
                                <?= distributionHtml($donation['donor_name']) ?>
                            </td>

                            <td>
                                <?= distributionHtml($donation['food_name']) ?>
                            </td>

                            <td>
                                <?= distributionHtml($donation['centre_name']) ?>
                                <br>
                                <small class="text-muted">
                                    <?= distributionHtml($donation['district']) ?>
                                </small>
                            </td>

                            <td>
                                <?= number_format(
                                    (float)$donation['quantity'],
                                    2
                                ) ?>
                                <?= distributionHtml($donation['unit']) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float)$donation['total_received'],
                                    2
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format($remaining, 2) ?>
                                    <?= distributionHtml($donation['unit']) ?>
                                </strong>
                            </td>

                            <td>

                                <form method="POST" class="d-grid gap-2">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= distributionHtml(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="donation_id"
                                           value="<?= (int)$donation['donation_id'] ?>">

                                    <input type="number"
                                           name="quantity_received"
                                           class="form-control form-control-sm"
                                           min="0.01"
                                           max="<?= $remaining ?>"
                                           step="0.01"
                                           placeholder="Received quantity"
                                           required>

                                    <textarea name="remarks"
                                              class="form-control form-control-sm"
                                              rows="2"
                                              placeholder="Remarks"></textarea>

                                    <button type="submit"
                                            class="btn btn-sm btn-success">

                                        Confirm Received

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

    <a href="dashboard.php"
       class="btn btn-outline-secondary mt-4">

        <i class="bi bi-arrow-left"></i>
        Back to Dashboard

    </a>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
