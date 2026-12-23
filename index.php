
<?php

require_once __DIR__ . '/config/database.php';
// require_once __DIR__ . '/assets/css/style.css';
$pageTitle = "FloodCare | Home";

// Retrieve statistics from database
$totalCentres = $conn->query(
    "SELECT COUNT(*) AS total
     FROM relief_centres
     WHERE status = 'active'"
)->fetch_assoc()['total'];

$totalDonations = $conn->query(
    "SELECT COUNT(*) AS total
     FROM donations
     WHERE status = 'delivered'"
)->fetch_assoc()['total'];

$totalRequests = $conn->query(
    "SELECT COUNT(*) AS total
     FROM food_requests
     WHERE status = 'approved'"
)->fetch_assoc()['total'];

include __DIR__ . '/includes/header.php';

?>

<!-- Hero Section -->
<section class="hero">

    <div class="container">

        <div class="row align-items-center">

            <div class="col-lg-7">

                <span class="hero-label">
                    SDG 2 — ZERO HUNGER
                </span>

                <h1>
                    Delivering Hope.<br>
                    <span>Fighting Hunger.</span>
                </h1>

                <p>
                    Connecting food donors with flood-affected
                    communities to ensure that everyone has
                    access to essential food assistance.
                </p>

                <div class="d-flex flex-wrap gap-3">

                    <a href="food-requests.php"
                       class="btn btn-warning btn-lg">
                        <i class="bi bi-heart"></i>
                        Donate Food
                    </a>

                    <a href="relief-centres.php"
                       class="btn btn-outline-light btn-lg">
                        Explore Relief Centres
                    </a>

                </div>

            </div>

            <div class="col-lg-5 hero-visual">

                <i class="bi bi-box-seam"></i>

                <h3>Every Donation Matters</h3>

                <p>
                    Together, we can make a difference.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- Statistics Section -->
<section class="statistics">

    <div class="container">

        <div class="row g-4">

            <div class="col-md-4">

                <div class="stat-card">

                    <i class="bi bi-geo-alt"></i>

                    <h2><?= (int) $totalCentres ?></h2>

                    <p>Active Relief Centres</p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="stat-card">

                    <i class="bi bi-heart"></i>

                    <h2><?= (int) $totalDonations ?></h2>

                    <p>Delivered Donations</p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="stat-card">

                    <i class="bi bi-box-seam"></i>

                    <h2><?= (int) $totalRequests ?></h2>

                    <p>Active Food Requests</p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- How It Works Section -->
<section class="section-padding">

    <div class="container">

        <div class="section-heading">

            <span>MAKE A DIFFERENCE</span>

            <h2>How It Works</h2>

            <p>
                Helping flood-affected communities
                in three simple steps.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-4">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-search"></i>
                    </div>

                    <h4>Find a Food Request</h4>

                    <p>
                        Browse food requests from
                        flood relief centres.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-heart"></i>
                    </div>

                    <h4>Donate Food</h4>

                    <p>
                        Choose a request and submit
                        your food donation.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-truck"></i>
                    </div>

                    <h4>Deliver Hope</h4>

                    <p>
                        Deliver your donation and
                        track its confirmation.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- SDG Section -->
<section class="sdg-section">

    <div class="container text-center">

        <i class="bi bi-cup-hot"></i>

        <h2>Supporting SDG 2: Zero Hunger</h2>

        <p>
            FloodCare aims to improve access to food
            assistance and reduce food insecurity
            among flood-affected communities.
        </p>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
