
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Only allow users who have authenticated through Google
if (empty($_SESSION['google_new_user'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$pageTitle = "FloodCare | Select Role";
$error = "";

$googleUser = $_SESSION['google_new_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request. Please try again.";

    } else {

        $role = $_POST['role'] ?? '';

        if (!in_array($role, ['donor', 'recipient'], true)) {

            $error = "Please select a valid account role.";

        } else {

            $name = $googleUser['name'];
            $email = $googleUser['email'];

            // Generate a random password for Google users
            $randomPassword = bin2hex(random_bytes(32));

            $hashedPassword = password_hash(
                $randomPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (name, email, password, role)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashedPassword,
                $role
            );

            try {

                $stmt->execute();

                $userId = $conn->insert_id;

                unset($_SESSION['google_new_user']);

                session_regenerate_id(true);

                $_SESSION['user_id'] = $userId;
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;

                redirectDashboard();

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() === 1062) {
                    $error = "This email is already registered. Please login.";
                } else {
                    error_log($e->getMessage());
                    $error = "Account creation failed. Please try again.";
                }
            }
        }
    }
}

include __DIR__ . '/includes/header.php';

?>

<section class="auth-section">

    <div class="auth-card">

        <div class="auth-heading">

            <i class="bi bi-person-check"></i>

            <h2>Select Your Role</h2>

            <p>Welcome to FloodCare, <?= htmlspecialchars($googleUser['name']) ?>!</p>

            <p>Please select how you want to use FloodCare.</p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="google_select_role.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(csrfToken()) ?>">

            <div class="mb-4">

                <label for="role" class="form-label">
                    Register As
                </label>

                <select id="role"
                        name="role"
                        class="form-select"
                        required>

                    <option value="">Select your role</option>

                    <option value="donor">
                        Donor - I want to donate food
                    </option>

                    <option value="recipient">
                        Recipient - I need food assistance
                    </option>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-primary w-100">

                Continue

            </button>

        </form>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
