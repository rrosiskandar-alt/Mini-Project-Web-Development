
<?php

require_once __DIR__ . '/../includes/auth.php';

requireRole('coordinator');

$pageTitle = "FloodCare | Coordinator Dashboard";

include __DIR__ . '/../includes/header.php';

?>

<section class="section-padding">

    <div class="container">

        <h1>Coordinator Dashboard</h1>

        <p>
            Welcome, <?= htmlspecialchars($_SESSION['name']) ?>.
        </p>

        <p>Manage relief centre food requirements.</p>

    </div>

</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
