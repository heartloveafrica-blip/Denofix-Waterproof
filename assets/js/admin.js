
/**
 * DenoFix Waterproof
 * Admin Dashboard JavaScript
 */

document.addEventListener("DOMContentLoaded", function () {

    // Toggle admin sidebar on mobile
    const sidebarToggle = document.querySelector(".admin-sidebar-toggle");
    const sidebar = document.querySelector(".admin-sidebar");

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener("click", function () {
            sidebar.classList.toggle("active");
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener("click", function (event) {
        if (
            sidebar &&
            sidebarToggle &&
            !sidebar.contains(event.target) &&
            !sidebarToggle.contains(event.target)
        ) {
            sidebar.classList.remove("active");
        }
    });

    // Confirm before deleting records
    document.querySelectorAll(".confirm-delete").forEach(function (button) {
        button.addEventListener("click", function (event) {
            const message =
                button.dataset.confirm ||
                "Are you sure you want to delete this item?";

            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Automatically hide success and error alerts
    document.querySelectorAll(".admin-alert").forEach(function (alert) {
        const closeButton = alert.querySelector(".alert-close");

        if (closeButton) {
            closeButton.addEventListener("click", function () {
                alert.remove();
            });
        }

        // Hide the alert after 6 seconds
        setTimeout(function () {
            alert.style.opacity = "0";

            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 6000);
    });

    // Preview selected image before upload
    document.querySelectorAll(".admin-image-input").forEach(function (input) {
        input.addEventListener("change", function () {
            const preview = document.querySelector(
                input.dataset.preview || "#imagePreview"
            );

            if (!preview) {
                return;
            }

            const file = input.files[0];

            if (!file) {
                preview.style.display = "none";
                return;
            }

            if (!file.type.startsWith("image/")) {
                alert("Please select a valid image file.");
                input.value = "";
                preview.style.display = "none";
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                preview.src = event.target.result;
                preview.style.display = "block";
            };

            reader.readAsDataURL(file);
        });
    });

    // Toggle password visibility
    document.querySelectorAll(".toggle-password").forEach(function (button) {
        button.addEventListener("click", function () {
            const input = document.querySelector(
                button.dataset.target || "#adminPassword"
            );

            if (!input) {
                return;
            }

            if (input.type === "password") {
                input.type = "text";
                button.textContent = "Hide";
            } else {
                input.type = "password";
                button.textContent = "Show";
            }
        });
    });

    // Select or deselect all table checkboxes
    const selectAll = document.querySelector("#selectAll");

    if (selectAll) {
        selectAll.addEventListener("change", function () {
            document.querySelectorAll(".row-checkbox").forEach(function (checkbox) {
                checkbox.checked = selectAll.checked;
            });
        });
    }

});
