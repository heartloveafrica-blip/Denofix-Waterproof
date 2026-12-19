
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Waterproofing Materials Shop | DenoFix Waterproof";

$products = [];
$loadError = "";

if (empty($_SESSION["cart_csrf_token"])) {
    $_SESSION["cart_csrf_token"] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function shopEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

/**
 * Resolve product image paths.
 * Supports:
 * - uploads/products/image.jpg
 * - image.jpg
 * - products/image.jpg
 * - externally hosted HTTP/HTTPS images
 */
function shopImageUrl($image): string
{
    $image = trim(str_replace("\\", "/", (string)$image));

    if ($image === "") {
        return "";
    }

    if (preg_match('~^https?://~i', $image)) {
        return $image;
    }

    $image = ltrim($image, "/");

    if (
        strpos($image, "../") !== false ||
        strpos($image, "..\\") !== false
    ) {
        return "";
    }

    if (strpos($image, "uploads/products/") === 0) {
        $path = $image;
    } elseif (strpos($image, "products/") === 0) {
        $path = "uploads/" . $image;
    } else {
        $path = "uploads/products/" . basename($image);
    }

    $parts = explode("/", $path);

    foreach ($parts as &$part) {
        $part = rawurlencode($part);
    }

    return implode("/", $parts);
}

/*
|--------------------------------------------------------------------------
| LOAD PRODUCTS
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->query("
        SELECT id, name, description, price, image
        FROM products
        ORDER BY id DESC
    ");

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("DenoFix shop loading error: " . $e->getMessage());

    $loadError = "We are currently unable to load our products. Please try again shortly.";
}

include __DIR__ . "/includes/header.php";

?>

<style>
.df-shop {
    background: #f7f8fa;
    color: #14243b;
}

/* HERO */

.df-shop-hero {
    position: relative;
    overflow: hidden;
    padding: 100px 20px;
    background:
        radial-gradient(circle at 85% 20%, rgba(198,155,67,.22), transparent 30%),
        linear-gradient(125deg, #07172d, #1b3553);
    color: #ffffff;
}

.df-shop-hero::after {
    content: "";
    position: absolute;
    width: 380px;
    height: 380px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: -100px;
    bottom: -220px;
    box-shadow:
        0 0 0 35px rgba(255,255,255,.025),
        0 0 0 70px rgba(255,255,255,.02);
}

.df-shop-hero-inner {
    max-width: 1180px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

.df-shop-eyebrow {
    display: inline-block;
    color: #e6c779;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 18px;
}

.df-shop-hero h1 {
    max-width: 750px;
    color: #ffffff;
    font-size: clamp(36px, 5vw, 57px);
    line-height: 1.12;
    margin: 0 0 22px;
    font-weight: 850;
}

.df-shop-hero p {
    max-width: 650px;
    color: #d1dbe7;
    font-size: 17px;
    line-height: 1.8;
    margin: 0 0 30px;
}

.df-shop-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
}

.df-shop-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 15px 23px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    transition: all .3s ease;
}

.df-shop-btn-gold {
    background: #c69b43;
    color: #10223a;
}

.df-shop-btn-gold:hover {
    background: #e3bd70;
    transform: translateY(-3px);
}

.df-shop-btn-outline {
    border: 1px solid rgba(255,255,255,.5);
    color: #ffffff;
}

.df-shop-btn-outline:hover {
    background: #ffffff;
    color: #14243b;
}

/* TRUST STRIP */

.df-shop-trust {
    background: #ffffff;
    border-bottom: 1px solid #e9edf2;
}

.df-shop-trust-inner {
    max-width: 1180px;
    margin: 0 auto;
    padding: 23px 20px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.df-shop-trust-item {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #526174;
    font-size: 13px;
    font-weight: 700;
}

.df-shop-trust-icon {
    color: #bd923e;
    font-size: 22px;
}

/* PRODUCTS SECTION */

.df-shop-products {
    padding: 75px 20px 85px;
}

.df-shop-container {
    max-width: 1180px;
    margin: 0 auto;
}

.df-shop-heading {
    text-align: center;
    margin-bottom: 35px;
}

.df-shop-heading span {
    color: #bd923e;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2.5px;
    text-transform: uppercase;
}

.df-shop-heading h2 {
    color: #14243b;
    font-size: clamp(28px, 4vw, 38px);
    margin: 12px 0;
    font-weight: 850;
}

.df-shop-heading p {
    color: #718096;
    font-size: 15px;
    line-height: 1.8;
    margin: 0;
}

.df-shop-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.df-shop-count {
    color: #64748b;
    font-size: 14px;
    font-weight: 650;
}

.df-shop-search {
    width: 100%;
    max-width: 340px;
    padding: 13px 16px;
    border: 1px solid #dce2e9;
    border-radius: 7px;
    background: #ffffff;
    color: #14243b;
    font-size: 14px;
    outline: none;
}

.df-shop-search:focus {
    border-color: #c69b43;
    box-shadow: 0 0 0 3px rgba(198,155,67,.12);
}

/* PRODUCT GRID */

.df-shop-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 25px;
}

.df-shop-product {
    background: #ffffff;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 8px 25px rgba(20,36,59,.045);
    transition: transform .3s ease, box-shadow .3s ease;
    animation: dfShopAppear .6s ease both;
}

.df-shop-product:hover {
    transform: translateY(-7px);
    box-shadow: 0 18px 40px rgba(20,36,59,.11);
}

@keyframes dfShopAppear {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.df-shop-image-wrap {
    height: 245px;
    background: #edf1f5;
    position: relative;
    overflow: hidden;
}

.df-shop-product-image {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    transition: transform .5s ease;
}

.df-shop-product:hover .df-shop-product-image {
    transform: scale(1.06);
}

.df-shop-no-image {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background:
        radial-gradient(circle at 75% 20%, rgba(198,155,67,.15), transparent 35%),
        linear-gradient(145deg, #203957, #10223a);
    color: #ffffff;
    text-align: center;
}

.df-shop-no-image span {
    font-size: 48px;
    color: #d6b466;
    margin-bottom: 12px;
}

.df-shop-no-image strong {
    font-size: 12px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #e6c779;
}

.df-shop-product-content {
    padding: 23px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.df-shop-product-content h3 {
    color: #14243b;
    font-size: 19px;
    font-weight: 800;
    line-height: 1.4;
    margin: 0 0 12px;
}

.df-shop-product-description {
    color: #718096;
    font-size: 13px;
    line-height: 1.8;
    margin: 0 0 20px;
    flex: 1;
}

.df-shop-price {
    color: #b78b35;
    font-size: 22px;
    font-weight: 850;
    margin-bottom: 19px;
}

.df-shop-quantity-label {
    display: block;
    color: #526174;
    font-size: 12px;
    font-weight: 750;
    margin-bottom: 7px;
}

.df-shop-quantity {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce2e9;
    border-radius: 6px;
    color: #14243b;
    background: #ffffff;
    margin-bottom: 14px;
    font-size: 14px;
}

.df-shop-quantity:focus {
    outline: none;
    border-color: #c69b43;
}

.df-shop-add-button {
    width: 100%;
    border: none;
    border-radius: 6px;
    padding: 14px 18px;
    background: #14243b;
    color: #ffffff;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: background .3s ease, transform .3s ease;
}

.df-shop-add-button:hover {
    background: #c69b43;
    color: #14243b;
    transform: translateY(-2px);
}

/* EMPTY AND ERROR STATES */

.df-shop-empty,
.df-shop-error {
    background: #ffffff;
    border: 1px solid #e8edf2;
    border-radius: 14px;
    padding: 60px 25px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(20,36,59,.05);
}

.df-shop-empty-icon {
    width: 85px;
    height: 85px;
    margin: 0 auto 22px;
    border-radius: 50%;
    background: #f7f2e6;
    color: #bd923e;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 37px;
}

.df-shop-empty h2,
.df-shop-error h2 {
    color: #14243b;
    font-size: 25px;
    margin: 0 0 12px;
}

.df-shop-empty p,
.df-shop-error p {
    color: #718096;
    line-height: 1.8;
    margin: 0 auto 25px;
    max-width: 480px;
}

.df-shop-empty-actions {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
}

.df-shop-no-results {
    display: none;
    text-align: center;
    color: #64748b;
    padding: 35px 15px;
    background: #ffffff;
    border-radius: 10px;
    margin-top: 20px;
}

/* CART LINK */

.df-shop-cart-link {
    display: flex;
    justify-content: center;
    margin-top: 45px;
}

.df-shop-cart-link a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 16px 28px;
    background: #c69b43;
    color: #14243b;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 850;
    text-decoration: none;
    transition: all .3s ease;
}

.df-shop-cart-link a:hover {
    background: #14243b;
    color: #ffffff;
    transform: translateY(-3px);
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .df-shop-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .df-shop-hero {
        padding: 70px 20px;
    }

    .df-shop-trust-inner {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .df-shop-trust-item {
        justify-content: flex-start;
    }

    .df-shop-products {
        padding: 55px 15px 65px;
    }

    .df-shop-grid {
        grid-template-columns: 1fr;
    }

    .df-shop-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .df-shop-search {
        max-width: none;
    }

    .df-shop-image-wrap {
        height: 230px;
    }

    .df-shop-hero-actions {
        flex-direction: column;
    }

    .df-shop-btn {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .df-shop *,
    .df-shop *::before,
    .df-shop *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>

<div class="df-shop">

    <!-- HERO -->
    <section class="df-shop-hero">

        <div class="df-shop-hero-inner">

            <span class="df-shop-eyebrow">
                DenoFix Waterproof Materials Shop
            </span>

            <h1>
                Quality Materials for Lasting Protection
            </h1>

            <p>
                Discover waterproofing materials and professional
                products selected to help protect, improve and
                maintain your property.
            </p>

            <div class="df-shop-hero-actions">

                <a href="#available-products"
                   class="df-shop-btn df-shop-btn-gold">
                    Explore Products &darr;
                </a>

                <a href="https://wa.me/254788662850"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="df-shop-btn df-shop-btn-outline">
                    Enquire on WhatsApp
                </a>

            </div>

        </div>

    </section>

    <!-- TRUST STRIP -->
    <section class="df-shop-trust">

        <div class="df-shop-trust-inner">

            <div class="df-shop-trust-item">
                <span class="df-shop-trust-icon">&#10003;</span>
                Quality Materials
            </div>

            <div class="df-shop-trust-item">
                <span class="df-shop-trust-icon">&#9670;</span>
                Professional Solutions
            </div>

            <div class="df-shop-trust-item">
                <span class="df-shop-trust-icon">&#9733;</span>
                Customer Support
            </div>

        </div>

    </section>

    <!-- PRODUCTS -->
    <section class="df-shop-products" id="available-products">

        <div class="df-shop-container">

            <div class="df-shop-heading">

                <span>Explore Our Collection</span>

                <h2>Our Waterproofing Products</h2>

                <p>
                    Browse available materials, check prices and
                    add your selected products to your shopping cart.
                </p>

            </div>

            <?php if ($loadError !== ""): ?>

                <div class="df-shop-error">

                    <h2>Products Temporarily Unavailable</h2>

                    <p>
                        <?= shopEscape($loadError) ?>
                    </p>

                    <a href="shop.php"
                       class="df-shop-btn df-shop-btn-gold">
                        Try Again
                    </a>

                </div>

            <?php elseif (!empty($products)): ?>

                <div class="df-shop-toolbar">

                    <div class="df-shop-count">

                        Showing
                        <strong><?= count($products) ?></strong>
                        available product(s)

                    </div>

                    <input
                        type="search"
                        id="dfProductSearch"
                        class="df-shop-search"
                        placeholder="Search products..."
                        aria-label="Search products"
                    >

                </div>

                <div class="df-shop-grid" id="dfShopGrid">

                    <?php foreach ($products as $product): ?>

                        <?php
                        $productId = (int)$product["id"];
                        $productImage = shopImageUrl($product["image"] ?? "");
                        ?>

                        <article
                            class="df-shop-product"
                            data-search="<?= shopEscape(
                                ($product["name"] ?? "") . " " .
                                ($product["description"] ?? "")
                            ) ?>"
                        >

                            <!-- PRODUCT IMAGE -->
                            <div class="df-shop-image-wrap">

                                <?php if ($productImage !== ""): ?>

                                    <img
                                        src="<?= shopEscape($productImage) ?>"
                                        alt="<?= shopEscape($product["name"]) ?>"
                                        class="df-shop-product-image"
                                        loading="lazy"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                    >

                                    <div
                                        class="df-shop-no-image"
                                        style="display:none;"
                                    >
                                        <span>&#9670;</span>
                                        <strong>DenoFix Waterproof</strong>
                                    </div>

                                <?php else: ?>

                                    <div class="df-shop-no-image">
                                        <span>&#9670;</span>
                                        <strong>DenoFix Waterproof</strong>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- PRODUCT INFORMATION -->
                            <div class="df-shop-product-content">

                                <h3>
                                    <?= shopEscape($product["name"]) ?>
                                </h3>

                                <p class="df-shop-product-description">
                                    <?php
                                    $description = trim(
                                        (string)($product["description"] ?? "")
                                    );

                                    echo $description !== ""
                                        ? nl2br(shopEscape($description))
                                        : "Contact us for more information about this product.";
                                    ?>
                                </p>

                                <div class="df-shop-price">
                                    KSh <?= number_format(
                                        (float)$product["price"],
                                        2
                                    ) ?>
                                </div>

                                <!-- ADD TO CART -->
                                <form method="POST" action="add-to-cart.php">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= shopEscape($_SESSION["cart_csrf_token"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <label
                                        for="quantity-<?= $productId ?>"
                                        class="df-shop-quantity-label"
                                    >
                                        Select Quantity
                                    </label>

                                    <input
                                        type="number"
                                        id="quantity-<?= $productId ?>"
                                        name="quantity"
                                        value="1"
                                        min="1"
                                        max="99"
                                        required
                                        class="df-shop-quantity"
                                    >

                                    <button
                                        type="submit"
                                        class="df-shop-add-button"
                                    >
                                        Add to Shopping Cart +
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <div class="df-shop-no-results" id="dfNoResults">

                    <h3>No matching products found</h3>

                    <p>
                        Try searching with another product name.
                    </p>

                </div>

            <?php else: ?>

                <div class="df-shop-empty">

                    <div class="df-shop-empty-icon">
                        &#9670;
                    </div>

                    <h2>Our Product Collection Is Coming Soon</h2>

                    <p>
                        We are preparing our waterproofing materials
                        collection. In the meantime, contact our team
                        for product information, availability and quotations.
                    </p>

                    <div class="df-shop-empty-actions">

                        <a href="contact.php"
                           class="df-shop-btn df-shop-btn-gold">
                            Contact Us
                        </a>

                        <a href="https://wa.me/254788662850"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="df-shop-btn"
                           style="background:#168b52;color:#fff;">
                            WhatsApp Enquiry
                        </a>

                    </div>

                </div>

            <?php endif; ?>

            <!-- CART LINK -->
            <div class="df-shop-cart-link">

                <a href="cart.php">
                    View Shopping Cart &rarr;
                </a>

            </div>

        </div>

    </section>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("dfProductSearch");
    const productCards = document.querySelectorAll(".df-shop-product");
    const noResults = document.getElementById("dfNoResults");

    if (!searchInput) {
        return;
    }

    searchInput.addEventListener("input", function () {

        const searchTerm = this.value.toLowerCase().trim();

        let visibleProducts = 0;

        productCards.forEach(function (card) {

            const productText = (
                card.getAttribute("data-search") || ""
            ).toLowerCase();

            const matches = productText.includes(searchTerm);

            card.style.display = matches ? "flex" : "none";

            if (matches) {
                visibleProducts++;
            }

        });

        if (noResults) {
            noResults.style.display =
                visibleProducts === 0 ? "block" : "none";
        }

    });

});
</script>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
