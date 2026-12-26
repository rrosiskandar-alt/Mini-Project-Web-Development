
<?php

require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? "FloodCare";
$baseUrl = BASE_URL;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet"
          href="<?= $baseUrl ?>assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">

    <div class="container">

        <!-- Logo -->
        <a class="navbar-brand" href="<?= $baseUrl ?>index.php">
            <i class="bi bi-heart-fill"></i>
            Flood<span>Care</span>
        </a>

        <!-- Mobile Menu -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <!-- Navigation -->
            <ul class="navbar-nav mx-auto">

                <li class="nav-item">
                    <a class="nav-link" href="<?= $baseUrl ?>index.php">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= $baseUrl ?>about.php">
                        About Us
                    </a>
                </li>

                <?php if (isLoggedIn()): ?>

                    <li class="nav-item">
                        <a class="nav-link"
                           href="<?= $baseUrl ?>relief_centres.php">
                            Relief Centres
                        </a>
                    </li>

                    <?php if ($_SESSION['role'] === 'donor'): ?>

                        <li class="nav-item">
                            <a class="nav-link"
                               href="<?= $baseUrl ?>donor/add_donation.php">
                                Add Donation
                            </a>
                        </li>

                    <?php endif; ?>

                <?php endif; ?>

            </ul>

            <!-- User Account -->
            <div class="d-flex flex-wrap align-items-center gap-2">

                <?php if (isLoggedIn()): ?>

                    <span class="me-2">
                        <i class="bi bi-person-circle"></i>
                        <?= htmlspecialchars($_SESSION['name']) ?>
                    </span>

                    <a href="<?= $baseUrl . $_SESSION['role'] ?>/dashboard.php"
                       class="btn btn-primary">
                        Dashboard
                    </a>

                    <form method="POST"
                          action="<?= $baseUrl ?>logout.php"
                          class="m-0">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(csrfToken()) ?>">

                        <button type="submit"
                                class="btn btn-outline-danger">
                            Logout
                        </button>

                    </form>

                <?php else: ?>

                    <a href="<?= $baseUrl ?>login.php"
                       class="btn btn-outline-primary">
                        Login
                    </a>

                    <a href="<?= $baseUrl ?>register.php"
                       class="btn btn-primary">
                        Get Started
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>
