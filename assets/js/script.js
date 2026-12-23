
document.addEventListener("DOMContentLoaded", function () {

    console.log("FloodCare is ready!");

    const navLinks = document.querySelectorAll(".nav-link");

    navLinks.forEach(function (link) {

        if (link.href === window.location.href) {

            link.classList.add("active");
            link.setAttribute("aria-current", "page");

        }

    });

});
