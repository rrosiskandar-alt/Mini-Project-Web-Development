
        </main>

        <footer class="admin-footer">

            &copy; <?= date("Y") ?> FloodCare.
            All rights reserved.

        </footer>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

<script>

    const sidebarToggle =
        document.getElementById("sidebarToggle");

    const adminSidebar =
        document.getElementById("adminSidebar");

    sidebarToggle.addEventListener("click", function () {

        adminSidebar.classList.toggle("show");

    });

</script>

</body>
</html>
