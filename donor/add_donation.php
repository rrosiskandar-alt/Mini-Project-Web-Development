
<?php

require_once __DIR__ . '/../includes/auth.php';
requireRole('donor');

$pageTitle = "FloodCare | Add Donation";

include __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <!-- Page Heading -->
    <div class="text-center mb-5">

        <span class="badge bg-success mb-3">
            Support Our Community
        </span>

        <h2 class="fw-bold">Make a Donation</h2>

        <p class="text-muted">
            Every contribution makes a difference.
            Choose how you would like to help people in need.
        </p>

    </div>

    <div class="row justify-content-center g-4">

        <!-- Monetary Donation -->
        <div class="col-md-5">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body p-4 text-center">

                    <div class="mb-4">

                        <i class="bi bi-wallet2 text-success"
                           style="font-size: 65px;"></i>

                    </div>

                    <h4 class="fw-bold">
                        Monetary Donation
                    </h4>

                    <p class="text-muted">
                        Contribute money to support food
                        assistance programmes and community
                        relief efforts.
                    </p>

                    <ul class="list-unstyled text-start mb-4">

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            Simulated online banking
                        </li>

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            QR payment demonstration
                        </li>

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            Cash donation option
                        </li>

                    </ul>

                    <a href="monetary_donation.php"
                       class="btn btn-success w-100">

                        Donate Money
                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                </div>

            </div>

        </div>

        <!-- Food Donation -->
        <div class="col-md-5">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body p-4 text-center">

                    <div class="mb-4">

                        <i class="bi bi-basket2-fill text-primary"
                           style="font-size: 65px;"></i>

                    </div>

                    <h4 class="fw-bold">
                        Food & Groceries
                    </h4>

                    <p class="text-muted">
                        Donate food and essential groceries
                        directly to nearby relief centres
                        for people who need assistance.
                    </p>

                    <ul class="list-unstyled text-start mb-4">

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-primary me-2"></i>
                            Donate rice and dry food
                        </li>

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-primary me-2"></i>
                            Donate canned food and groceries
                        </li>

                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-primary me-2"></i>
                            Select nearby relief centres
                        </li>

                    </ul>

                    <a href="food_donation.php"
                       class="btn btn-primary w-100">

                        Donate Food
                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>

    <!-- Information -->
    <div class="alert alert-light border mt-5 text-center">

        <i class="bi bi-info-circle text-primary me-2"></i>

        Your donations will be recorded in FloodCare
        so you can monitor your contribution history.

        <br>

        <small class="text-muted">
            Monetary payments in this university demonstration
            use simulated transactions and do not transfer real money.
        </small>

    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
