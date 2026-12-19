
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const mainNavigation = document.getElementById("mainNavigation");

    if (menuToggle && mainNavigation) {
        menuToggle.addEventListener("click", function () {
            mainNavigation.classList.toggle("active");
        });
    }


document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const navigation = document.getElementById("mainNavigation");

    if (menuToggle && navigation) {
        menuToggle.addEventListener("click", function () {
            navigation.classList.toggle("active");
        });
    }


if ("serviceWorker" in navigator) {
    window.addEventListener("load", function () {
        navigator.serviceWorker.register(
            "/denofix-waterproof/service-worker.js"
        )
        .then(function () {
            console.log("DenoFix service worker registered.");
        })
        .catch(function (error) {
            console.log("Service worker registration failed:", error);
        });
    });
}


