
<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = "FloodCare | Home";

include __DIR__ . '/includes/header.php';

?>

<!-- Hero Section -->
<section class="container py-5">

    <div class="row align-items-center py-5">

        <div class="col-lg-6">

            <span class="badge bg-success mb-3">
                SDG 2 - ZERO HUNGER
            </span>

            <h1 class="display-4 fw-bold mb-4">
                Together, We Can
                <span class="text-success">End Hunger.</span>
            </h1>

            <p class="lead text-muted mb-4">

                FloodCare connects food donors, recipients
                and volunteers to reduce food waste and
                support communities facing food insecurity.

            </p>

            <div class="d-flex flex-wrap gap-3">

                <a href="register.php"
                   class="btn btn-success btn-lg">

                    <i class="bi bi-person-plus"></i>
                    Get Started

                </a>

                <a href="about.php"
                   class="btn btn-outline-success btn-lg">

                    Learn More

                </a>

            </div>

        </div>

        <div class="col-lg-6 text-center mt-5 mt-lg-0">

            <div class="bg-light rounded-4 p-5">

                <i class="bi bi-heart-fill text-success"
                   style="font-size: 110px;"></i>

                <h3 class="mt-4">
                    Share Food, Spread Hope
                </h3>

                <p class="text-muted">
                    Every donation can make a difference.
                </p>

            </div>

        </div>

    </div>

</section>

<!-- Mission Section -->
<section class="bg-light py-5">

    <div class="container text-center">

        <h2 class="fw-bold mb-3">
            Our Mission
        </h2>

        <p class="text-muted mx-auto"
           style="max-width: 800px;">

            Our mission is to connect people who have
            surplus food with individuals and families
            who need assistance. Through FloodCare,
            we aim to build a caring community where
            everyone has access to food.

        </p>

    </div>

</section>

<!-- Features Section -->
<section class="container py-5">

    <div class="text-center mb-5">

        <h2 class="fw-bold">
            What You Can Do With FloodCare
        </h2>

        <p class="text-muted">
            A platform designed to make food assistance easier.
        </p>

    </div>

    <div class="row g-4">

        <!-- Donor -->
        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body text-center p-4">

                    <i class="bi bi-box-seam text-success"
                       style="font-size: 50px;"></i>

                    <h4 class="mt-3">
                        Donate Food
                    </h4>

                    <p class="text-muted">
                        Register food donations, manage
                        availability and help people in need.
                    </p>

                    <a href="register.php"
                       class="btn btn-outline-success">
                        Become a Donor
                    </a>

                </div>

            </div>

        </div>

        <!-- Recipient -->
        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body text-center p-4">

                    <i class="bi bi-basket text-primary"
                       style="font-size: 50px;"></i>

                    <h4 class="mt-3">
                        Request Food
                    </h4>

                    <p class="text-muted">
                        Browse available food donations
                        and request assistance.
                    </p>

                    <a href="register.php"
                       class="btn btn-outline-primary">
                        Get Assistance
                    </a>

                </div>

            </div>

        </div>

        <!-- Coordinator -->
        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body text-center p-4">

                    <i class="bi bi-truck text-warning"
                       style="font-size: 50px;"></i>

                    <h4 class="mt-3">
                        Coordinate Distribution
                    </h4>

                    <p class="text-muted">
                        Help organise food collection
                        and distribution to communities.
                    </p>

                    <a href="login.php"
                       class="btn btn-outline-warning">
                        Login
                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- SDG Section -->
<section class="bg-success text-white py-5">

    <div class="container text-center">

        <i class="bi bi-globe2"
           style="font-size: 55px;"></i>

        <h2 class="fw-bold mt-3">
            Supporting SDG 2: Zero Hunger
        </h2>

        <p class="mx-auto mt-3"
           style="max-width: 800px;">

            FloodCare supports the United Nations Sustainable
            Development Goal 2 by promoting food security,
            reducing food waste and improving access to
            food assistance.

        </p>

        <a href="about.php"
           class="btn btn-light mt-3">

            Discover Our Mission

        </a>

    </div>

</section>

<!-- Call to Action -->
<section class="container py-5 text-center">

    <h2 class="fw-bold">
        Be Part of the Change
    </h2>

    <p class="text-muted">
        Join FloodCare and help create a community
        where nobody is left behind.
    </p>

    <a href="register.php"
       class="btn btn-success btn-lg mt-3">

        Create Your Account

    </a>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
