
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

if (empty($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

function confirmationEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function confirmationStatusClass($status): string
{
    $status = strtolower(trim((string)$status));

    if (in_array($status, ["pending", "new"], true)) {
        return "df-status-pending";
    }

    if (
        in_array(
            $status,
            ["paid", "confirmed", "completed", "delivered"],
            true
        )
    ) {
        return "df-status-success";
    }

    if (in_array($status, ["cancelled", "failed", "rejected"], true)) {
        return "df-status-danger";
    }

    return "df-status-default";
}

$customerId = (int)$_SESSION["customer_id"];

$orderNumber = isset($_GET["order"]) && is_string($_GET["order"])
    ? trim($_GET["order"])
    : "";

$order = null;
$orderDate = "Not available";
$notFound = false;

if (
    $orderNumber === "" ||
    strlen($orderNumber) > 50
) {
    $notFound = true;
    http_response_code(404);

} else {

    try {
        $stmt = $pdo->prepare(
            "SELECT
                order_number,
                total_amount,
                payment_status,
                order_status,
                created_at,
                delivery_name,
                delivery_phone,
                delivery_address
             FROM customer_orders
             WHERE order_number = ?
             AND customer_id = ?
             LIMIT 1"
        );

        $stmt->execute([$orderNumber, $customerId]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $notFound = true;
            http_response_code(404);
        } else {
            if (!empty($order["created_at"])) {
                $timestamp = strtotime($order["created_at"]);

                if ($timestamp !== false) {
                    $orderDate = date("d M Y, h:i A", $timestamp);
                }
            }
        }

    } catch (PDOException $e) {
        error_log("Order confirmation error: " . $e->getMessage());

        http_response_code(500);
        exit("We could not load your order. Please try again later.");
    }
}

$pageTitle = "Order Confirmation | DenoFix Waterproof";

include __DIR__ . "/includes/header.php";
?>

<style>
.df-confirmation {
    background: #f5f7fb;
    min-height: 75vh;
    padding: 65px 20px 85px;
    color: #17243a;
}

.df-confirmation-container {
    max-width: 850px;
    width: 100%;
    margin: 0 auto;
}

.df-confirmation-card {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 16px;
    box-shadow: 0 15px 50px rgba(16,33,60,.08);
    overflow: hidden;
}

.df-confirmation-top {
    background: #10213c;
    color: #fff;
    text-align: center;
    padding: 45px 25px 40px;
}

.df-confirmation-icon {
    width: 82px;
    height: 82px;
    background: #bd963f;
    color: #10213c;
    border-radius: 50%;
    margin: 0 auto 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 43px;
    font-weight: 900;
    box-shadow: 0 0 0 9px rgba(189,150,63,.13);
}

.df-confirmation-top h1 {
    color: #fff;
    font-size: clamp(26px, 5vw, 36px);
    margin: 0 0 12px;
    font-weight: 850;
}

.df-confirmation-top p {
    color: #d4dce8;
    margin: 0;
    font-size: 14px;
    line-height: 1.7;
}

.df-confirmation-body {
    padding: 35px;
}

.df-confirmation-reference {
    background: #f8f5ed;
    border: 1px solid #eee4cb;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    margin-bottom: 28px;
}

.df-confirmation-reference span {
    display: block;
    color: #88744a;
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 9px;
}

.df-confirmation-reference strong {
    display: block;
    color: #10213c;
    font-size: 22px;
    overflow-wrap: anywhere;
}

.df-confirmation-section-title {
    color: #10213c;
    font-size: 17px;
    font-weight: 850;
    margin: 0 0 18px;
}

.df-confirmation-details {
    border: 1px solid #e9edf3;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 28px;
}

.df-confirmation-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 17px 19px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

.df-confirmation-row:last-child {
    border-bottom: none;
}

.df-confirmation-row > span:first-child {
    color: #718096;
}

.df-confirmation-row > strong {
    color: #10213c;
    text-align: right;
}

.df-confirmation-total {
    background: #f8f9fc;
}

.df-confirmation-total strong {
    font-size: 17px;
    color: #a77d2d;
}

.df-confirmation-status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    text-transform: capitalize;
}

.df-status-pending {
    background: #fff4d9;
    color: #91620d;
}

.df-status-success {
    background: #e6f6eb;
    color: #18743d;
}

.df-status-danger {
    background: #ffeded;
    color: #a52b2b;
}

.df-status-default {
    background: #edf1f6;
    color: #526176;
}

.df-confirmation-address {
    margin-bottom: 28px;
}

.df-confirmation-address p {
    color: #68758a;
    font-size: 13px;
    line-height: 1.8;
    margin: 6px 0;
}

.df-confirmation-note {
    padding: 19px;
    background: #f5f7fb;
    border-left: 4px solid #bd963f;
    border-radius: 6px;
    margin-bottom: 28px;
}

.df-confirmation-note strong {
    display: block;
    color: #10213c;
    font-size: 14px;
    margin-bottom: 7px;
}

.df-confirmation-note p {
    color: #718096;
    font-size: 13px;
    line-height: 1.8;
    margin: 0;
}

.df-confirmation-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.df-confirmation-actions a {
    flex: 1;
    min-width: 180px;
    text-align: center;
    padding: 15px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    transition: .2s;
}

.df-confirmation-account {
    background: #10213c;
    color: #fff;
    border: 1px solid #10213c;
}

.df-confirmation-account:hover {
    background: #1c365d;
}

.df-confirmation-shop {
    background: #bd963f;
    color: #10213c;
    border: 1px solid #bd963f;
}

.df-confirmation-shop:hover {
    background: #a77d2d;
}

.df-confirmation-footer {
    text-align: center;
    margin-top: 22px;
    color: #8390a3;
    font-size: 12px;
}

.df-order-not-found {
    background: #fff;
    border-radius: 14px;
    padding: 45px 25px;
    text-align: center;
    box-shadow: 0 12px 40px rgba(16,33,60,.06);
}

.df-order-not-found h2 {
    color: #10213c;
    margin-top: 0;
}

.df-order-not-found p {
    color: #718096;
    margin-bottom: 22px;
}

.df-order-not-found a {
    display: inline-block;
    background: #bd963f;
    color: #10213c;
    padding: 13px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 800;
}

@media(max-width: 600px) {
    .df-confirmation {
        padding: 40px 13px 60px;
    }

    .df-confirmation-top {
        padding: 35px 18px;
    }

    .df-confirmation-body {
        padding: 22px 17px;
    }

    .df-confirmation-row {
        padding: 15px 12px;
        gap: 10px;
    }

    .df-confirmation-actions {
        flex-direction: column;
    }

    .df-confirmation-actions a {
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<div class="df-confirmation">
    <div class="df-confirmation-container">

        <?php if ($notFound): ?>

            <div class="df-order-not-found">
                <h2>Order Not Found</h2>
                <p>We could not find this order in your account.</p>
                <a href="customer-dashboard.php">Return to My Account</a>
            </div>

        <?php else: ?>

            <?php
            $paymentStatus = (string)($order["payment_status"] ?? "");
            $orderStatus = (string)($order["order_status"] ?? "");
            ?>

            <div class="df-confirmation-card">

                <div class="df-confirmation-top">
                    <div class="df-confirmation-icon">✓</div>

                    <h1>Thank You for Your Order!</h1>

                    <p>
                        Your order has been successfully submitted to
                        DenoFix Waterproof.
                    </p>
                </div>

                <div class="df-confirmation-body">

                    <div class="df-confirmation-reference">
                        <span>Your Order Reference</span>
                        <strong>
                            <?php echo confirmationEscape($order["order_number"]); ?>
                        </strong>
                    </div>

                    <h2 class="df-confirmation-section-title">
                        Order Information
                    </h2>

                    <div class="df-confirmation-details">

                        <div class="df-confirmation-row">
                            <span>Order Number</span>
                            <strong>
                                <?php echo confirmationEscape($order["order_number"]); ?>
                            </strong>
                        </div>

                        <div class="df-confirmation-row">
                            <span>Order Date</span>
                            <strong>
                                <?php echo confirmationEscape($orderDate); ?>
                            </strong>
                        </div>

                        <div class="df-confirmation-row df-confirmation-total">
                            <span>Order Total</span>
                            <strong>
                                KSh <?php echo number_format((float)$order["total_amount"], 2); ?>
                            </strong>
                        </div>

                        <div class="df-confirmation-row">
                            <span>Payment Status</span>
                            <strong>
                                <span class="df-confirmation-status <?php echo confirmationStatusClass($paymentStatus); ?>">
                                    <?php echo confirmationEscape($paymentStatus); ?>
                                </span>
                            </strong>
                        </div>

                        <div class="df-confirmation-row">
                            <span>Order Status</span>
                            <strong>
                                <span class="df-confirmation-status <?php echo confirmationStatusClass($orderStatus); ?>">
                                    <?php echo confirmationEscape($orderStatus); ?>
                                </span>
                            </strong>
                        </div>

                    </div>

                    <div class="df-confirmation-address">
                        <h2 class="df-confirmation-section-title">
                            Delivery Information
                        </h2>

                        <p>
                            <strong>Name:</strong>
                            <?php echo confirmationEscape($order["delivery_name"] ?? "Not provided"); ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?php echo confirmationEscape($order["delivery_phone"] ?? "Not provided"); ?>
                        </p>

                        <p>
                            <strong>Address:</strong>
                            <?php echo nl2br(confirmationEscape($order["delivery_address"] ?? "Not provided")); ?>
                        </p>
                    </div>

                    <div class="df-confirmation-note">
                        <strong>What happens next?</strong>
                        <p>
                            Our team will contact you using the phone number
                            provided to discuss your order and payment arrangements.
                            Your payment is not yet confirmed.
                        </p>
                    </div>

                    <div class="df-confirmation-actions">
                        <a href="customer-dashboard.php" class="df-confirmation-account">
                            Go to My Account
                        </a>

                        <a href="shop.php" class="df-confirmation-shop">
                            Continue Shopping
                        </a>
                    </div>

                </div>
            </div>

            <div class="df-confirmation-footer">
                Thank you for choosing DenoFix Waterproof.
            </div>

        <?php endif; ?>

    </div>
</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
