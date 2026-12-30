
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Manage Users";

$success = "";
$error = "";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        // Add centre
        if ($action === 'add') {

            $name = trim($_POST['centre_name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $contact = trim($_POST['contact_number'] ?? '');
            $hours = trim($_POST['operating_hours'] ?? '');
            $latitude = $_POST['latitude'] ?? '';
            $longitude = $_POST['longitude'] ?? '';
            $type = $_POST['centre_type'] ?? '';

            if (
                $name === '' ||
                $address === '' ||
                !is_numeric($latitude) ||
                !is_numeric($longitude) ||
                !in_array($type, ['Donation Drop-off', 'Food Collection', 'Both'], true)
            ) {
                $error = "Please enter valid centre information.";
            } elseif (
                (float)$latitude < -90 || (float)$latitude > 90 ||
                (float)$longitude < -180 || (float)$longitude > 180
            ) {
                $error = "Please enter valid map coordinates.";
            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO relief_centres
                    (centre_name, address, contact_number,
                     operating_hours, latitude, longitude,
                     centre_type, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')"
                );

                $lat = (float)$latitude;
                $lng = (float)$longitude;

                $stmt->bind_param(
                    "ssssdds",
                    $name,
                    $address,
                    $contact,
                    $hours,
                    $lat,
                    $lng,
                    $type
                );

                $stmt->execute();
                $stmt->close();

                $success = "Relief centre added successfully.";
            }
        }

        // Edit centre
        elseif ($action === 'edit') {

            $id = (int)($_POST['centre_id'] ?? 0);
            $name = trim($_POST['centre_name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $contact = trim($_POST['contact_number'] ?? '');
            $hours = trim($_POST['operating_hours'] ?? '');
            $latitude = $_POST['latitude'] ?? '';
            $longitude = $_POST['longitude'] ?? '';
            $type = $_POST['centre_type'] ?? '';

            if (
                $id <= 0 ||
                $name === '' ||
                $address === '' ||
                !is_numeric($latitude) ||
                !is_numeric($longitude) ||
                !in_array($type, ['Donation Drop-off', 'Food Collection', 'Both'], true)
            ) {
                $error = "Please enter valid centre information.";
            } elseif (
                (float)$latitude < -90 || (float)$latitude > 90 ||
                (float)$longitude < -180 || (float)$longitude > 180
            ) {
                $error = "Please enter valid map coordinates.";
            } else {

                $lat = (float)$latitude;
                $lng = (float)$longitude;

                $stmt = $conn->prepare(
                    "UPDATE relief_centres
                     SET centre_name = ?,
                         address = ?,
                         contact_number = ?,
                         operating_hours = ?,
                         latitude = ?,
                         longitude = ?,
                         centre_type = ?
                     WHERE centre_id = ?"
                );

                $stmt->bind_param(
                    "ssssddsi",
                    $name,
                    $address,
                    $contact,
                    $hours,
                    $lat,
                    $lng,
                    $type,
                    $id
                );

                $stmt->execute();
                $stmt->close();

                $success = "Relief centre updated successfully.";
            }
        }

        // Approve or reject centre
        elseif ($action === 'status') {

            $id = (int)($_POST['centre_id'] ?? 0);
            $status = $_POST['status'] ?? '';

            if (
                $id <= 0 ||
                !in_array($status, ['approved', 'rejected', 'pending'], true)
            ) {
                $error = "Invalid centre status.";
            } else {

                $stmt = $conn->prepare(
                    "UPDATE relief_centres
                     SET status = ?
                     WHERE centre_id = ?"
                );

                $stmt->bind_param("si", $status, $id);
                $stmt->execute();
                $stmt->close();

                $success = "Centre status updated successfully.";
            }
        }

        // Delete centre
        elseif ($action === 'delete') {

            $id = (int)($_POST['centre_id'] ?? 0);

            if ($id <= 0) {
                $error = "Invalid centre selected.";
            } else {

                $stmt = $conn->prepare(
                    "DELETE FROM relief_centres
                     WHERE centre_id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                $success = "Relief centre deleted successfully.";
            }
        }
    }
}

// Get centre being edited
$editCentre = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    // Retrieve user statistics

    $stats = $conn->query(
        "SELECT
            COUNT(*) AS total_users,

            COUNT(CASE WHEN role = 'admin'
                THEN 1 END) AS total_admins,

            COUNT(CASE WHEN role = 'coordinator'
                THEN 1 END) AS total_coordinators,

            COUNT(CASE WHEN role = 'donor'
                THEN 1 END) AS total_donors

        FROM users"
    )->fetch_assoc();

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editCentre = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Get all centres
$result = $conn->query(
    "SELECT * FROM relief_centres
     ORDER BY created_at DESC"
);

include __DIR__ . '/../includes/admin-header.php';

?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Relief Centres</h2>
            <p class="text-muted">
                Manage food donation and collection centres.
            </p>
        </div>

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


    <!-- Add / Edit Form -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5 class="mb-3">
                <?= $editCentre ? 'Edit Relief Centre' : 'Add New Relief Centre' ?>
            </h5>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="<?= $editCentre ? 'edit' : 'add' ?>">

                <?php if ($editCentre): ?>
                    <input type="hidden"
                           name="centre_id"
                           value="<?= (int)$editCentre['centre_id'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Centre Name</label>

                        <input type="text"
                               name="centre_name"
                               class="form-control"
                               value="<?= htmlspecialchars($editCentre['centre_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address</label>

                        <input type="text"
                               name="address"
                               class="form-control"
                               value="<?= htmlspecialchars($editCentre['address'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Contact Number</label>

                        <input type="text"
                               name="contact_number"
                               class="form-control"
                               value="<?= htmlspecialchars($editCentre['contact_number'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Operating Hours</label>

                        <input type="text"
                               name="operating_hours"
                               class="form-control"
                               placeholder="8:00 AM - 5:00 PM"
                               value="<?= htmlspecialchars($editCentre['operating_hours'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>

                        <input type="number"
                               step="any"
                               name="latitude"
                               class="form-control"
                               value="<?= htmlspecialchars($editCentre['latitude'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>

                        <input type="number"
                               step="any"
                               name="longitude"
                               class="form-control"
                               value="<?= htmlspecialchars($editCentre['longitude'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">

                        <label class="form-label">Centre Type</label>

                        <select name="centre_type"
                                class="form-select"
                                required>

                            <option value="">Select Centre Type</option>

                            <?php
                            $types = [
                                'Donation Drop-off',
                                'Food Collection',
                                'Both'
                            ];
                            ?>

                            <?php foreach ($types as $type): ?>

                                <option value="<?= htmlspecialchars($type) ?>"
                                    <?= (($editCentre['centre_type'] ?? '') === $type) ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($type) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="mt-4">

                    <button type="submit"
                            class="btn btn-primary">

                        <?= $editCentre ? 'Update Centre' : 'Add Centre' ?>

                    </button>

                    <?php if ($editCentre): ?>

                        <a href="<?= BASE_URL ?>admin/relief_centres.php"
                           class="btn btn-secondary">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!-- Centre List -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">All Relief Centres</h5>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>ID</th>
                            <th>Centre Name</th>
                            <th>Address</th>
                            <th>Centre Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($centre = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= (int)$centre['centre_id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($centre['centre_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($centre['address']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($centre['centre_type']) ?>
                                    </td>

                                    <td>

                                        <?php
                                        $badge = [
                                            'approved' => 'success',
                                            'pending' => 'warning',
                                            'rejected' => 'danger'
                                        ][$centre['status']] ?? 'secondary';
                                        ?>

                                        <span class="badge bg-<?= $badge ?>">
                                            <?= htmlspecialchars(ucfirst($centre['status'])) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <a href="?edit=<?= (int)$centre['centre_id'] ?>"
                                           class="btn btn-sm btn-warning mb-1">
                                            Edit
                                        </a>

                                        <form method="POST" class="d-inline">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars(csrfToken()) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="status">

                                            <input type="hidden"
                                                   name="centre_id"
                                                   value="<?= (int)$centre['centre_id'] ?>">

                                            <input type="hidden"
                                                   name="status"
                                                   value="<?= $centre['status'] === 'approved' ? 'rejected' : 'approved' ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-info mb-1">

                                                <?= $centre['status'] === 'approved' ? 'Reject' : 'Approve' ?>

                                            </button>

                                        </form>

                                        <form method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this centre?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars(csrfToken()) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <input type="hidden"
                                                   name="centre_id"
                                                   value="<?= (int)$centre['centre_id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger mb-1">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center">
                                    No relief centres found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
