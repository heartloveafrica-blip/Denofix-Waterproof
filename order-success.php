
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

// Get order ID from URL
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$order = null;

if ($orderId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT *
            FROM customer_orders
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$orderId]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $order = null;
    }
}

$pageTitle = "Order Successful";

require_once __DIR__ . "/includes/header.php";
?>

<section class="order-success-section">
    <div class="order-success-container">

        <div class="order-success-card">

            <div class="success-icon">
                ✓
            </div>

            <h1>Thank You for Your Order!</h1>

            <p class="success-message">
                Your order has been received by DenoFix Waterproof.
                We appreciate your business.
            </p>

            <?php if ($order): ?>

                <div class="order-reference">
                    <span>Order Reference</span>

                    <strong>
                        #<?php echo htmlspecialchars((string) $order['id']); ?>
                    </strong>
                </div>

                <?php if (isset($order['total_amount'])): ?>
                    <div class="order-total">
                        <span>Order Total</span>

                        <strong>
                            KSh <?php
                            echo number_format(
                                (float) $order['total_amount'],
                                2
                            );
                            ?>
                        </strong>
                    </div>
                <?php endif; ?>

                <p class="order-status-message">
                    Our team will contact you if we need any additional
                    information about your order.
                </p>

            <?php else: ?>

                <p class="order-status-message">
                    If you have completed your order, please check your
                    order confirmation or contact our team for assistance.
                </p>

            <?php endif; ?>

            <div class="order-success-buttons">

                <a href="shop.php" class="continue-shopping-btn">
                    Continue Shopping
                </a>

                <a
                    href="https://wa.me/254788662850?text=<?php echo urlencode('Hello DenoFix Waterproof, I would like to confirm my order.'); ?>"
                    target="_blank"
                    rel="noopener"
                    class="order-whatsapp-btn"
                >
                    Contact Us on WhatsApp
                </a>

            </div>

            <div class="order-success-contact">
                Need help? Call
                <a href="tel:+254788662850">
                    +254 788 662 850
                </a>
            </div>

        </div>

    </div>
</section>

<style>
.order-success-section {
    padding: 80px 20px;
    background: #f5f8fb;
    min-height: 500px;
}

.order-success-container {
    max-width: 750px;
    margin: auto;
}

.order-success-card {
    background: #ffffff;
    padding: 50px 35px;
    text-align: center;
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.07);
}

.success-icon {
    width: 85px;
    height: 85px;
    margin: 0 auto 25px;
    background: #e5f8ed;
    color: #159447;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    font-weight: bold;
}

.order-success-card h1 {
    color: #172b4d;
    font-size: 32px;
    margin-bottom: 15px;
}

.success-message {
    color: #666;
    line-height: 1.7;
    font-size: 16px;
}

.order-reference,
.order-total {
    background: #f5f8fb;
    padding: 18px;
    border-radius: 8px;
    margin-top: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.order-reference span,
.order-total span {
    color: #555;
}

.order-reference strong {
    color: #087f8c;
    font-size: 22px;
}

.order-total strong {
    color: #172b4d;
    font-size: 20px;
}

.order-status-message {
    color: #666;
    line-height: 1.7;
    margin: 25px 0;
}

.order-success-buttons {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.continue-shopping-btn,
.order-whatsapp-btn {
    display: inline-block;
    padding: 14px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: 700;
    transition: 0.3s;
}

.continue-shopping-btn {
    background: #087f8c;
    color: #ffffff;
}

.continue-shopping-btn:hover {
    background: #05616b;
}

.order-whatsapp-btn {
    background: #25d366;
    color: #ffffff;
}

.order-whatsapp-btn:hover {
    background: #1da851;
}

.order-success-contact {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eeeeee;
    color: #666;
}

.order-success-contact a {
    color: #087f8c;
    font-weight: 700;
    text-decoration: none;
}

@media (max-width: 600px) {
    .order-success-section {
        padding: 40px 15px;
    }

    .order-success-card {
        padding: 35px 20px;
    }

    .order-success-card h1 {
        font-size: 26px;
    }

    .order-reference,
    .order-total {
        flex-direction: column;
        gap: 8px;
    }

    .order-success-buttons {
        flex-direction: column;
    }

    .order-success-buttons a {
        text-align: center;
    }
}
</style>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
