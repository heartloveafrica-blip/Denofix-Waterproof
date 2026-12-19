
/**
 * DenoFix Waterproof
 * Shopping Cart JavaScript
 */

document.addEventListener("DOMContentLoaded", function () {
    const cartItems = document.querySelectorAll(".cart-item");

    // Update cart totals
    function updateCartTotals() {
        let cartTotal = 0;

        cartItems.forEach(function (item) {
            const priceElement = item.querySelector(".cart-item-price");
            const quantityInput = item.querySelector(".cart-item-quantity");
            const subtotalElement = item.querySelector(".cart-item-subtotal");

            if (!priceElement || !quantityInput || !subtotalElement) {
                return;
            }

            const price = parseFloat(priceElement.dataset.price) || 0;
            const quantity = Math.max(
                1,
                parseInt(quantityInput.value, 10) || 1
            );

            quantityInput.value = quantity;

            const subtotal = price * quantity;

            subtotalElement.textContent =
                "KSh " + subtotal.toLocaleString("en-KE", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

            cartTotal += subtotal;
        });

        const totalElement = document.querySelector(".cart-total");

        if (totalElement) {
            totalElement.textContent =
                "KSh " + cartTotal.toLocaleString("en-KE", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
        }
    }

    // Increase and decrease quantity
    document.querySelectorAll(".quantity-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            const item = button.closest(".cart-item");

            if (!item) {
                return;
            }

            const input = item.querySelector(".cart-item-quantity");

            if (!input) {
                return;
            }

            let quantity = parseInt(input.value, 10) || 1;

            if (button.classList.contains("quantity-plus")) {
                quantity++;
            }

            if (button.classList.contains("quantity-minus")) {
                quantity = Math.max(1, quantity - 1);
            }

            input.value = quantity;

            updateCartTotals();
        });
    });

    // Update totals when quantity is typed manually
    document.querySelectorAll(".cart-item-quantity").forEach(function (input) {
        input.addEventListener("input", updateCartTotals);
    });

    // Remove cart item from the page
    document.querySelectorAll(".remove-cart-item").forEach(function (button) {
        button.addEventListener("click", function () {
            const item = button.closest(".cart-item");

            if (!item) {
                return;
            }

            const confirmed = confirm(
                "Are you sure you want to remove this product from your cart?"
            );

            if (confirmed) {
                item.remove();

                updateCartTotals();

                const remainingItems =
                    document.querySelectorAll(".cart-item");

                if (remainingItems.length === 0) {
                    const emptyMessage =
                        document.querySelector(".cart-empty-message");

                    if (emptyMessage) {
                        emptyMessage.style.display = "block";
                    }
                }
            }
        });
    });

    // Initial calculation
    updateCartTotals();
});
