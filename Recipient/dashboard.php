
<?php

require_once __DIR__ . '/../includes/auth.php';

requireRole('recipient');

require_once __DIR__ . '/../config/database.php';

$pageTitle = "FloodCare | Recipient Dashboard";

include __DIR__ . '/../includes/header.php';

?>

<section class="container py-5">

    <div class="page-heading mb-4">

        <h1>Recipient Dashboard</h1>

        <p>
            Welcome,
            <?= htmlspecialchars($_SESSION['name']) ?>!
        </p>

        <p>
            Browse available food donations and request
            assistance through FloodCare.
        </p>

    </div>

    <div class="row g-4">

        <!-- Browse Food -->

        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-search fs-1"></i>

                    <h4 class="mt-3">Browse Food</h4>

                    <p>
                        View available food donations
                        from registered donors.
                    </p>

                    <a href="<?= BASE_URL ?>recipient/browse_food.php"
                       class="btn btn-primary">

                        Browse Food

                    </a>

                </div>

            </div>

        </div>


        <!-- My Requests -->

        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <i class="bi bi-clipboard-check fs-1"></i>

                    <h4 class="mt-3">My Requests</h4>

                    <p>
                        Track the status of your food requests.
                    </p>

                    <a href="<?= BASE_URL ?>recipient/my_requests.php"
                       class="btn btn-primary">

                        View My Requests

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
