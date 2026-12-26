
<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = "FloodCare | About Us";

include __DIR__ . '/includes/header.php';

?>

<!-- About Us Section -->
<section class="container py-5">

    <div class="text-center mb-5">

        <h1 class="fw-bold">About FloodCare</h1>

        <p class="text-muted">
            Connecting communities through food donations
            and assistance.
        </p>

    </div>

    <!-- Introduction -->
    <div class="row align-items-center mb-5">

        <div class="col-lg-6">

            <h2 class="mb-3">Who We Are</h2>

            <p>
                FloodCare is a web-based food donation and
                distribution platform developed to help
                communities facing food shortages.
            </p>

            <p>
                Our platform connects food donors with
                individuals and families who need food
                assistance. It also helps coordinators
                manage food collection and distribution
                more efficiently.
            </p>

        </div>

        <div class="col-lg-6">

            <div class="card shadow-sm border-0">

                <div class="card-body text-center p-5">

                    <i class="bi bi-heart-fill text-danger"
                       style="font-size: 70px;"></i>

                    <h3 class="mt-3">Sharing Food, Sharing Hope</h3>

                    <p class="text-muted">
                        Every contribution can make a difference
                        in someone's life.
                    </p>

                </div>

            </div>

        </div>

    </div>

    <!-- Mission and Vision -->
    <div class="row g-4 mb-5">

        <div class="col-md-6">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body p-4">

                    <i class="bi bi-bullseye fs-1 text-primary"></i>

                    <h3 class="mt-3">Our Mission</h3>

                    <p>
                        To reduce food insecurity by providing
                        an accessible platform that connects
                        food donors, recipients and volunteers
                        to support effective food distribution.
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-6">

            <div class="card h-100 shadow-sm border-0">

                <div class="card-body p-4">

                    <i class="bi bi-eye fs-1 text-success"></i>

                    <h3 class="mt-3">Our Vision</h3>

                    <p>
                        To build a caring community where
                        everyone has access to sufficient food
                        and food waste is reduced through
                        responsible donation and distribution.
                    </p>

                </div>

            </div>

        </div>

    </div>

    <!-- SDG Section -->
    <div class="text-center bg-light rounded p-5 mb-5">

        <i class="bi bi-globe2 text-success"
           style="font-size: 55px;"></i>

        <h2 class="mt-3">Supporting SDG 2: Zero Hunger</h2>

        <p class="mx-auto" style="max-width: 750px;">

            FloodCare supports the United Nations Sustainable
            Development Goal 2 (Zero Hunger), which aims to
            end hunger, achieve food security, improve nutrition
            and promote sustainable agriculture.

        </p>

        <p class="fw-semibold">
            Together, we can help create a world without hunger.
        </p>

    </div>

    <!-- Our Services -->
    <div class="text-center mb-4">

        <h2>What We Do</h2>

        <p class="text-muted">
            Our platform provides several services to support
            food donation and distribution.
        </p>

    </div>

    <div class="row g-4">

        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0 text-center">

                <div class="card-body p-4">

                    <i class="bi bi-box-seam fs-1 text-primary"></i>

                    <h5 class="mt-3">Food Donations</h5>

                    <p class="text-muted">
                        Allow donors to register and manage
                        available food donations.
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0 text-center">

                <div class="card-body p-4">

                    <i class="bi bi-people fs-1 text-success"></i>

                    <h5 class="mt-3">Food Assistance</h5>

                    <p class="text-muted">
                        Help recipients discover available food
                        and submit assistance requests.
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card h-100 shadow-sm border-0 text-center">

                <div class="card-body p-4">

                    <i class="bi bi-truck fs-1 text-warning"></i>

                    <h5 class="mt-3">Food Distribution</h5>

                    <p class="text-muted">
                        Support coordinators and volunteers
                        in managing food collection and delivery.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
