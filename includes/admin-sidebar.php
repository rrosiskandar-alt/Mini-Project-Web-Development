
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

?>

<aside class="admin-sidebar" id="adminSidebar">

    <a href="<?= BASE_URL ?>admin/dashboard.php"
       class="sidebar-brand">

        <i class="bi bi-heart-fill"></i>
        Flood<span>Care</span>

    </a>

    <p class="sidebar-label">ADMIN PANEL</p>

    <nav class="sidebar-menu">

        <!-- Dashboard -->
        <a href="<?= BASE_URL ?>admin/dashboard.php"
           class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">

            <i class="bi bi-grid"></i>
            Dashboard

        </a>

        <!-- Relief Centres -->
        <a href="<?= BASE_URL ?>admin/centres/relief_centres.php"
           class="<?= in_array($currentPage, [
               'relief_centres.php',
               'add_centre.php',
               'edit_centre.php'
           ]) ? 'active' : '' ?>">

            <i class="bi bi-geo-alt"></i>
            Relief Centres

        </a>

        <!-- Donations -->
        <a href="<?= BASE_URL ?>admin/donations/donations.php"
           class="<?= in_array($currentPage, [
               'donations.php',
               'view_donation.php'
           ]) ? 'active' : '' ?>">

            <i class="bi bi-heart"></i>
            Donations

        </a>

        <!-- Food Requests -->
        <a href="<?= BASE_URL ?>admin/requests/food_requests.php"
           class="<?= $currentPage === 'food_requests.php' ? 'active' : '' ?>">

            <i class="bi bi-clipboard-check"></i>
            Food Requests

        </a>

        <!-- Distributions -->
        <a href="<?= BASE_URL ?>admin/distributions.php"
           class="<?= $currentPage === 'distributions.php' ? 'active' : '' ?>">

            <i class="bi bi-truck"></i>
            Distributions

        </a>

        <!-- Manage Users -->

        <a href="<?= BASE_URL ?>admin/users/users.php"
        class="<?= in_array($currentPage, [
            'users.php',
            'add-user.php',
            'edit-user.php'
        ], true) ? 'active' : '' ?>">

            <i class="bi bi-people"></i>
            Manage Users

        </a>

        <!-- Reports -->
        <a href="<?= BASE_URL ?>admin/reports.php"
           class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">

            <i class="bi bi-bar-chart"></i>
            Reports

        </a>

    </nav>

    <div class="sidebar-bottom">

        <a href="<?= BASE_URL ?>index.php"
           class="view-website">

            <i class="bi bi-globe"></i>
            View Website

        </a>

        <form method="POST"
              action="<?= BASE_URL ?>logout.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(csrfToken()) ?>">

            <button type="submit" class="logout-button">

                <i class="bi bi-box-arrow-right"></i>
                Logout

            </button>

        </form>

    </div>

</aside>
