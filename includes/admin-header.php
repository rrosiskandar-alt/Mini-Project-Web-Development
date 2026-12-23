
<?php

require_once __DIR__ . '/auth.php';

requireRole('admin');

$pageTitle = $pageTitle ?? "FloodCare | Admin";
$baseUrl = BASE_URL;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/admin.css">

</head>

<body>

<div class="admin-layout">

    <?php include __DIR__ . '/admin-sidebar.php'; ?>

    <div class="admin-main">

        <header class="admin-topbar">

            <div class="d-flex align-items-center gap-3">

                <button class="btn d-lg-none"
                        id="sidebarToggle"
                        aria-label="Toggle sidebar">

                    <i class="bi bi-list fs-3"></i>

                </button>

                <span>Admin Panel</span>

            </div>

            <div class="admin-profile">

                <i class="bi bi-person-circle"></i>

                <?= htmlspecialchars($_SESSION['name']) ?>

            </div>

        </header>

        <main class="admin-content">
