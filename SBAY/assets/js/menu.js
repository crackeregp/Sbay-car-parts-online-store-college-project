document.addEventListener("DOMContentLoaded", function () {
    const menuToggle = document.querySelector(".menu-toggle");
    const nav = document.querySelector(".top-nav") || document.querySelector("nav");

    if (!menuToggle || !nav) {
        return;
    }

    menuToggle.addEventListener("click", function () {
        nav.classList.toggle("open");
    });

    nav.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", function () {
            nav.classList.remove("open");
        });
    });

    document.addEventListener("click", function (event) {
        const clickedInsideHeader = event.target.closest(".site-header");
        if (!clickedInsideHeader) {
            nav.classList.remove("open");
        }
    });
});
