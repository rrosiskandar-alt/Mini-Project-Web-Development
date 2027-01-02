
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('coordinator');

require_once __DIR__ . '/../config/database.php';

$coordinatorId = (int) $_SESSION['user_id'];

$pageTitle = "FloodCare | Manage Food Collection";

$success = '';
$error = '';

function collectionHtml($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Process collection updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $donationId = filter_input(
            INPUT_POST,
            'donation_id',
            FILTER_VALIDATE_INT
        );

        $collectionStatus = $_POST['collection_status'] ?? '';

        $collectionDate = trim($_POST['collection_datetime'] ?? '');

        $collectionNotes = trim($_POST['collection_notes'] ?? '');

        $allowedStatuses = [
            'pending',
            'scheduled',
            'collected'
        ];

        if (!$donationId || !in_array(
            $collectionStatus,
            $allowedStatuses,
            true
        )) {
            $error = "Please provide valid collection information.";

        } elseif (
            $collectionStatus === 'scheduled'
            && $collectionDate === ''
        ) {
            $error = "Please select a collection date and time.";

        } else {

            try {

                // Check that this donation belongs to this Coordinator
                $checkSql = "
                    SELECT d.donation_id
                    FROM donations d
                    INNER JOIN food_requests fr
                        ON d.request_id = fr.request_id
                    INNER JOIN relief_centres rc
                        ON fr.centre_id = rc.centre_id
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

                $checkResult = $checkStmt->get_result();

                $validDonation = $checkResult->num_rows > 0;

                $checkStmt->close();

                if (!$validDonation) {

                    $error = "Donation not found or access denied.";

                } else {

                    $datetimeValue = null;

                    if ($collectionDate !== '') {

                        $dateObject = DateTime::createFromFormat(
                            'Y-m-d\TH:i',
                            $collectionDate
                        );

                        if (!$dateObject ||
                            $dateObject->format('Y-m-d\TH:i') !== $collectionDate) {

                            throw new InvalidArgumentException(
                                "Invalid collection date and time."
                            );
                        }

                        $datetimeValue = $dateObject->format('Y-m-d H:i:s');
                    }

                    if ($collectionStatus === 'collected' &&
                        $datetimeValue === null) {

                        $datetimeValue = date('Y-m-d H:i:s');
                    }

                    if ($collectionStatus === 'pending') {
                        $datetimeValue = null;
                    }

                    $updateSql = "
                        INSERT INTO donation_logistics (
                            donation_id,
                            collection_status,
                            collection_datetime,
                            collection_notes,
                            updated_by
                        )
                        VALUES (?, ?, ?, ?, ?)

                        ON DUPLICATE KEY UPDATE
                            collection_status = VALUES(collection_status),
                            collection_datetime = VALUES(collection_datetime),
                            collection_notes = VALUES(collection_notes),
                            updated_by = VALUES(updated_by)
                    ";

                    $updateStmt = $conn->prepare($updateSql);

                    $updateStmt->bind_param(
                        "isssi",
                        $donationId,
                        $collectionStatus,
                        $datetimeValue,
                        $collectionNotes,
                        $coordinatorId
                    );

                    $updateStmt->execute();
                    $updateStmt->close();

                    $success = "Collection information updated successfully.";
                }

            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();

            } catch (mysqli_sql_exception $e) {

                error_log($e->getMessage());

                $error = "Unable to update collection information.";
            }
        }
    }
}

// Retrieve approved donations assigned to this Coordinator
$donations = [];

try {

    $sql = "
        SELECT
            d.donation_id,
            d.quantity,
            d.donation_date,

            u.name AS donor_name,
            u.email AS donor_email,

            fr.food_name,
            fr.unit,

            rc.centre_name,
            rc.district,

            dl.collection_status,
            dl.collection_datetime,
            dl.collection_notes

        FROM donations d

        INNER JOIN users u
            ON d.donor_id = u.user_id

        INNER JOIN food_requests fr
            ON d.request_id = fr.request_id

        INNER JOIN relief_centres rc
            ON fr.centre_id = rc.centre_id

        LEFT JOIN donation_logistics dl
            ON d.donation_id = dl.donation_id

        WHERE d.status = 'approved'
        AND rc.coordinator_id = ?

        ORDER BY d.created_at DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $coordinatorId);

    $stmt->execute();

    $donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $error = "Unable to load collection records.";
}

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <h1>Manage Food Collection</h1>

    <p class="text-muted mb-4">
        Schedule and monitor the collection of approved food donations.
    </p>

    <?php if ($success): ?>

        <div class="alert alert-success">
            <?= collectionHtml($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= collectionHtml($error) ?>
        </div>

    <?php endif; ?>

    <div class="card shadow-sm">

        <div class="card-body">

            <h4 class="mb-3">Approved Donations</h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Donation</th>
                            <th>Donor</th>
                            <th>Food</th>
                            <th>Relief Centre</th>
                            <th>Collection Status</th>
                            <th>Update Collection</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($donations)): ?>

                        <tr>
                            <td colspan="6" class="text-center py-4">
                                No approved donations available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($donations as $donation): ?>

                        <tr>

                            <td>
                                #<?= (int)$donation['donation_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= collectionHtml($donation['donor_name']) ?>
                                </strong>
                                <br>
                                <small class="text-muted">
                                    <?= collectionHtml($donation['donor_email']) ?>
                                </small>
                            </td>

                            <td>
                                <?= collectionHtml($donation['food_name']) ?>
                                <br>
                                <?= collectionHtml(
                                    $donation['quantity'] . ' ' . $donation['unit']
                                ) ?>
                            </td>

                            <td>
                                <?= collectionHtml($donation['centre_name']) ?>
                                <br>
                                <small class="text-muted">
                                    <?= collectionHtml($donation['district']) ?>
                                </small>
                            </td>

                            <td>

                                <?php
                                $currentStatus =
                                    $donation['collection_status'] ?? 'pending';

                                $collectionColors = [
                                    'pending' => 'secondary',
                                    'scheduled' => 'warning',
                                    'collected' => 'success'
                                ];
                                ?>

                                <span class="badge bg-<?= $collectionColors[$currentStatus] ?>">
                                    <?= ucfirst($currentStatus) ?>
                                </span>

                                <?php if ($donation['collection_datetime']): ?>

                                    <br>
                                    <small class="text-muted">
                                        <?= collectionHtml(
                                            $donation['collection_datetime']
                                        ) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td>

                                <form method="POST" class="d-grid gap-2">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= collectionHtml(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="donation_id"
                                           value="<?= (int)$donation['donation_id'] ?>">

                                    <select name="collection_status"
                                            class="form-select form-select-sm"
                                            required>

                                        <option value="pending"
                                            <?= $currentStatus === 'pending' ? 'selected' : '' ?>>
                                            Pending
                                        </option>

                                        <option value="scheduled"
                                            <?= $currentStatus === 'scheduled' ? 'selected' : '' ?>>
                                            Scheduled
                                        </option>

                                        <option value="collected"
                                            <?= $currentStatus === 'collected' ? 'selected' : '' ?>>
                                            Collected
                                        </option>

                                    </select>

                                    <input type="datetime-local"
                                           name="collection_datetime"
                                           class="form-control form-control-sm"
                                           value="<?= $donation['collection_datetime']
                                               ? date(
                                                   'Y-m-d\TH:i',
                                                   strtotime($donation['collection_datetime'])
                                               )
                                               : '' ?>">

                                    <textarea name="collection_notes"
                                              class="form-control form-control-sm"
                                              rows="2"
                                              placeholder="Collection remarks"><?= collectionHtml(
                                                  $donation['collection_notes']
                                              ) ?></textarea>

                                    <button type="submit"
                                            class="btn btn-sm btn-primary">

                                        Save Collection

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
