
<?php

require_once __DIR__ . '/../includes/auth.php';

requireRole('donor');

$pageTitle = "FloodCare | Donor Dashboard";

include __DIR__ . '/../includes/header.php';

?>

<section class="section-padding">

    <div class="container">

        <h1>
            Welcome, <?= htmlspecialchars($_SESSION['name']) ?>!
        </h1>

        <p>You are logged in as a donor.</p>

        <a href="<?= BASE_URL ?>food-requests.php"
           class="btn btn-primary">

            Browse Food Requests

        </a>

    </div>

</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
