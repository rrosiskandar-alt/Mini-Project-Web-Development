
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    redirectDashboard();
}

$pageTitle = "FloodCare | Login";

$error = "";
$email = "";

$success = $_SESSION['flash_success'] ?? "";
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request. Please try again.";

    } elseif (empty($email) || empty($password)) {

        $error = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify(
            $password,
            $user['password']
        )) {

            // Prevent session fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            unset($_SESSION['csrf_token']);

            redirectDashboard();

        } else {

            $error = "Invalid email or password.";

        }
    }
}

include __DIR__ . '/includes/header.php';

?>

<section class="auth-section">

    <div class="auth-card">

        <div class="auth-heading">

            <i class="bi bi-person-circle"></i>

            <h2>Welcome Back</h2>

            <p>Login to your FloodCare account.</p>

        </div>

        <?php if ($success !== ""): ?>

            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(csrfToken()) ?>">

            <div class="mb-3">

                <label for="email" class="form-label">
                    Email Address
                </label>

                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       value="<?= htmlspecialchars($email) ?>"
                       autocomplete="email"
                       placeholder="Enter your email"
                       required>

            </div>

            <div class="mb-4">

                <label for="password" class="form-label">
                    Password
                </label>

                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       autocomplete="current-password"
                       placeholder="Enter your password"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-primary w-100">

                Login

            </button>

        </form>


<div class="text-center mt-3">
    <p>OR</p>

    <a href="google_login.php"
       class="btn btn-outline-dark w-100">
        <i class="bi bi-google"></i>
        Continue with Google
    </a>
</div>


        <p class="auth-bottom">

            Don't have an account?
            <a href="register.php">Register</a>

        </p>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
