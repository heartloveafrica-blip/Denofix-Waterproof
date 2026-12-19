
<?php
require_once __DIR__ . "/config/database.php";

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT id, name, description, price, image
    FROM products
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$productId]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = $product
    ? $product['name']
    : "Product Details";

require_once __DIR__ . "/includes/header.php";
?>

<section class="product-details-section">
    <div class="product-details-container">

        <?php if ($product): ?>

            <div class="product-details-grid">

                <div class="product-details-image">
                    <?php if (!empty($product['image'])): ?>
                        <img
                            src="<?php echo htmlspecialchars($product['image']); ?>"
                            alt="<?php echo htmlspecialchars($product['name']); ?>"
                        >
                    <?php else: ?>
                        <div class="product-image-placeholder">
                            Product image unavailable
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-details-info">

                    <span class="product-category-label">
                        DenoFix Waterproof Products
                    </span>

                    <h1>
                        <?php echo htmlspecialchars($product['name']); ?>
                    </h1>

                    <div class="product-details-price">
                        KSh <?php echo number_format((float) $product['price'], 2); ?>
                    </div>

                    <div class="product-details-description">
                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $product['description'] ?? 'Contact us for more information about this product.'
                            )
                        );
                        ?>
                    </div>

                    <div class="product-details-buttons">

                        <a
                            href="cart.php?action=add&id=<?php echo (int) $product['id']; ?>"
                            class="product-add-cart-btn"
                        >
                            Add to Cart
                        </a>

                        <a
                            href="https://wa.me/254788662850?text=<?php echo urlencode('Hello DenoFix Waterproof, I am interested in ' . $product['name']); ?>"
                            target="_blank"
                            rel="noopener"
                            class="product-whatsapp-btn"
                        >
                            Order on WhatsApp
                        </a>

                    </div>

                    <div class="product-details-contact">
                        <p>
                            Need help with this product?
                        </p>

                        <a href="tel:+254788662850">
                            Call +254 788 662 850
                        </a>
                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="product-not-found">
                <h1>Product Not Found</h1>

                <p>
                    This product may have been removed or is currently unavailable.
                </p>

                <a href="shop.php" class="product-back-btn">
                    Return to Shop
                </a>
            </div>

        <?php endif; ?>

    </div>
</section>

<style>
.product-details-section {
    padding: 70px 20px;
    background: #f7f9fc;
}

.product-details-container {
    max-width: 1150px;
    margin: auto;
}

.product-details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 50px;
    align-items: start;
    background: #ffffff;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.07);
}

.product-details-image img {
    width: 100%;
    height: 430px;
    object-fit: contain;
    background: #f4f6f8;
    border-radius: 12px;
}

.product-image-placeholder {
    height: 430px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f3f5;
    border-radius: 12px;
    color: #777;
}

.product-category-label {
    display: inline-block;
    color: #087f8c;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 12px;
}

.product-details-info h1 {
    font-size: 34px;
    color: #172b4d;
    margin: 0 0 18px;
}

.product-details-price {
    font-size: 28px;
    font-weight: 800;
    color: #087f8c;
    margin-bottom: 25px;
}

.product-details-description {
    color: #555;
    font-size: 16px;
    line-height: 1.8;
    margin-bottom: 30px;
}

.product-details-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.product-add-cart-btn,
.product-whatsapp-btn,
.product-back-btn {
    display: inline-block;
    padding: 14px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: 700;
    transition: 0.3s;
}

.product-add-cart-btn {
    background: #087f8c;
    color: #ffffff;
}

.product-add-cart-btn:hover {
    background: #05616b;
}

.product-whatsapp-btn {
    background: #25d366;
    color: #ffffff;
}

.product-whatsapp-btn:hover {
    background: #1da851;
}

.product-details-contact {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eeeeee;
}

.product-details-contact p {
    color: #666;
    margin-bottom: 8px;
}

.product-details-contact a {
    color: #087f8c;
    font-weight: 700;
    text-decoration: none;
}

.product-not-found {
    text-align: center;
    background: #ffffff;
    padding: 60px 20px;
    border-radius: 12px;
}

.product-not-found h1 {
    color: #172b4d;
}

.product-not-found p {
    color: #666;
    margin-bottom: 25px;
}

.product-back-btn {
    background: #087f8c;
    color: #ffffff;
}

@media (max-width: 768px) {
    .product-details-section {
        padding: 35px 15px;
    }

    .product-details-grid {
        grid-template-columns: 1fr;
        gap: 25px;
        padding: 20px;
    }

    .product-details-image img,
    .product-image-placeholder {
        height: 280px;
    }

    .product-details-info h1 {
        font-size: 27px;
    }

    .product-details-price {
        font-size: 24px;
    }

    .product-details-buttons {
        flex-direction: column;
    }

    .product-details-buttons a {
        text-align: center;
    }
}
</style>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
