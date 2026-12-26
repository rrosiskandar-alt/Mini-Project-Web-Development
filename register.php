
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    redirectDashboard();
}

$pageTitle = "FloodCare | Register";

$error = "";
$name = "";
$email = "";
$phone = "";
$role = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Server-side validation
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request. Please try again.";

    } elseif (empty($name) || empty($email) || empty($password)) {

        $error = "Please fill in all required fields.";

    } elseif (strlen($name) > 100 || strlen($email) > 150) {

        $error = "Name or email is too long.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif ($phone !== '' &&
              !preg_match('/^[0-9+() -]{7,20}$/', $phone)) {

        $error = "Please enter a valid phone number.";

    } elseif (!in_array($role, ['donor', 'recipient'], true)) {

        $error = "Please select a valid account role.";

    } elseif (strlen($password) < 8 || strlen($password) > 72) {

        $error = "Password must contain 8 to 72 bytes.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        // Secure the password
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Insert user into database
        $stmt = $conn->prepare(
            "INSERT INTO users
            (name, email, phone, password, role)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sssss",
            $name,
            $email,
            $phone,
            $hashedPassword,
            $role
        );

        try {

            $stmt->execute();

            $_SESSION['flash_success'] =
                "Registration successful! Please login.";

            header("Location: " . BASE_URL . "login.php");
            exit;

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() === 1062) {
                $error = "This email is already registered.";
            } else {
                error_log($e->getMessage());
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

include __DIR__ . '/includes/header.php';

?>

<section class="auth-section">

    <div class="auth-card">

        <div class="auth-heading">

            <i class="bi bi-person-plus"></i>

            <h2>Create an Account</h2>

            <p>Start making a difference today.</p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="register.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(csrfToken()) ?>">

            <div class="mb-3">

                <label for="name" class="form-label">
                    Full Name
                </label>

                <input type="text"
                       id="name"
                       name="name"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($name) ?>"
                       placeholder="Enter your full name"
                       required>

            </div>

            <div class="mb-3">

                <label for="email" class="form-label">
                    Email Address
                </label>

                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       maxlength="150"
                       value="<?= htmlspecialchars($email) ?>"
                       placeholder="Enter your email"
                       required>

            </div>

            <div class="mb-3">

                <label for="phone" class="form-label">
                    Phone Number (Optional)
                </label>

                <input type="tel"
                       id="phone"
                       name="phone"
                       class="form-control"
                       maxlength="20"
                       value="<?= htmlspecialchars($phone) ?>"
                       placeholder="Enter your phone number">

            </div>

            <!-- Account Role Selection -->
            <div class="mb-3">

                <label for="role" class="form-label">
                    Register As
                </label>

                <select id="role"
                        name="role"
                        class="form-select"
                        required>

                    <option value="">Select your role</option>

                    <option value="donor"
                        <?= $role === 'donor' ? 'selected' : '' ?>>
                        Donor - I want to donate food
                    </option>

                    <option value="recipient"
                        <?= $role === 'recipient' ? 'selected' : '' ?>>
                        Recipient - I need food assistance
                    </option>

                </select>

            </div>

            <div class="mb-3">

                <label for="password" class="form-label">
                    Password
                </label>

                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       placeholder="Minimum 8 characters"
                       required>

            </div>

            <div class="mb-4">

                <label for="confirm_password" class="form-label">
                    Confirm Password
                </label>

                <input type="password"
                       id="confirm_password"
                       name="confirm_password"
                       class="form-control"
                       autocomplete="new-password"
                       placeholder="Confirm your password"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-primary w-100">

                Create Account

            </button>

        </form>

        <p class="auth-bottom">

            Already have an account?
            <a href="login.php">Login</a>

        </p>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
