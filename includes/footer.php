
<footer class="footer">

    <div class="container">

        <div class="row g-4">

            <!-- About FloodCare -->
            <div class="col-lg-5">

                <h3>FloodCare</h3>

                <p>
                    A food donation and distribution platform
                    supporting flood-affected communities
                    in Malaysia.
                </p>

                <p>
                    Supporting SDG 2: Zero Hunger.
                </p>

            </div>

            <!-- Quick Links -->
            <div class="col-lg-3">

                <h5>Quick Links</h5>

                <a href="<?= $baseUrl ?>index.php">
                    Home
                </a>

                <a href="<?= $baseUrl ?>about.php">
                    About Us
                </a>

                <?php if (isLoggedIn()): ?>

                    <a href="<?= $baseUrl ?>relief_centres.php">
                        Relief Centres
                    </a>

                    <?php if ($_SESSION['role'] === 'donor'): ?>

                        <a href="<?= $baseUrl ?>donor/add_donation.php">
                            Add Donation
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

            <!-- Mission -->
            <div class="col-lg-4">

                <h5>Our Mission</h5>

                <p>
                    Connecting food donors with communities
                    in need and ensuring that no one is
                    left hungry during floods.
                </p>

            </div>

        </div>

        <hr>

        <p class="text-center mb-0">
            &copy; <?= date("Y") ?> FloodCare.
            All rights reserved.
        </p>

    </div>

</footer>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

<!-- Custom JavaScript -->
<script src="<?= $baseUrl ?>assets/js/script.js"></script>

</body>
</html>
