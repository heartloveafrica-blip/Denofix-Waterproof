
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protect this page.
if (empty($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "My Orders | DenoFix Waterproof";

$error = "";
$orders = [];

try {
    $stmt = $pdo->prepare(
        "SELECT order_number, total_amount, payment_status, order_status, created_at
         FROM customer_orders
         WHERE customer_id = ?
         ORDER BY created_at DESC"
    );

    $stmt->execute([$_SESSION["customer_id"]]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Customer orders error: " . $e->getMessage());
    $error = "We could not load your orders right now. Please try again later.";
}

function ordersEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function ordersStatusClass($status) {
    $status = strtolower(trim((string) $status));

    if (in_array($status, ["paid", "completed", "delivered", "confirmed"], true)) {
        return "status-success";
    }

    if (in_array($status, ["pending", "processing", "awaiting payment"], true)) {
        return "status-pending";
    }

    if (in_array($status, ["cancelled", "failed", "rejected"], true)) {
        return "status-danger";
    }

    return "status-neutral";
}

include __DIR__ . "/includes/header.php";
?>

<style>
/* DENOFIX CUSTOMER ORDERS */

.df-orders {
    min-height: 75vh;
    background: #f4f6f9;
    padding: 55px 20px 75px;
}

.df-orders-container {
    width: 100%;
    max-width: 1150px;
    margin: auto;
}

/* HEADING */

.df-orders-heading {
    margin-bottom: 30px;
}

.df-orders-heading span {
    color: #b68b35;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
}

.df-orders-heading h1 {
    color: #071b36;
    font-size: 32px;
    margin: 9px 0;
}

.df-orders-heading p {
    color: #697586;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* SUMMARY */

.df-orders-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 23px 27px;
    background: linear-gradient(120deg, #071b36, #12345b);
    color: #ffffff;
    border-radius: 12px;
    margin-bottom: 27px;
}

.df-orders-summary span {
    display: block;
    color: #e0b95f;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.df-orders-summary strong {
    font-size: 27px;
    color: #ffffff;
}

/* TABLE CARD */

.df-orders-card {
    background: #ffffff;
    border: 1px solid #e8edf2;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 7px 25px rgba(0,0,0,0.04);
}

.df-orders-card-heading {
    padding: 23px 25px;
    border-bottom: 1px solid #edf0f4;
}

.df-orders-card-heading h2 {
    color: #071b36;
    font-size: 19px;
    margin: 0 0 6px;
}

.df-orders-card-heading p {
    color: #7a8492;
    font-size: 13px;
    margin: 0;
}

.df-orders-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.df-orders-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
}

.df-orders-table th {
    padding: 17px 20px;
    background: #f8f9fb;
    color: #697586;
    font-size: 11px;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    font-weight: 800;
}

.df-orders-table td {
    padding: 20px;
    border-bottom: 1px solid #edf0f4;
    color: #34445a;
    font-size: 13px;
}

.df-orders-table tbody tr:last-child td {
    border-bottom: none;
}

.df-orders-table tbody tr:hover {
    background: #fcfcfd;
}

.df-order-number {
    color: #071b36;
    font-weight: 800;
}

.df-order-amount {
    color: #071b36;
    font-weight: 800;
    white-space: nowrap;
}

/* STATUS LABELS */

.df-order-status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    text-transform: capitalize;
    white-space: nowrap;
}

.status-success {
    background: #e8f6ed;
    color: #187342;
}

.status-pending {
    background: #fff5df;
    color: #946616;
}

.status-danger {
    background: #fff0f0;
    color: #b52d2d;
}

.status-neutral {
    background: #eef1f5;
    color: #536174;
}

/* EMPTY STATE */

.df-orders-empty {
    text-align: center;
    padding: 55px 25px;
}

.df-orders-empty-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #f7f0e1;
    color: #a77b28;
    font-size: 32px;
}

.df-orders-empty h2 {
    color: #071b36;
    font-size: 22px;
    margin: 0 0 12px;
}

.df-orders-empty p {
    color: #697586;
    font-size: 14px;
    line-height: 1.8;
    max-width: 450px;
    margin: 0 auto 23px;
}

.df-orders-shop-button {
    display: inline-block;
    padding: 13px 23px;
    border-radius: 7px;
    background: #c49a45;
    color: #071b36;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    transition: 0.25s;
}

.df-orders-shop-button:hover {
    background: #071b36;
    color: #ffffff;
}

/* ERROR */

.df-orders-error {
    padding: 17px 20px;
    background: #fff0f0;
    border: 1px solid #f0c4c4;
    color: #a12626;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 20px;
}

/* BACK LINK */

.df-orders-back {
    margin-top: 25px;
}

.df-orders-back a {
    color: #a77b28;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
}

.df-orders-back a:hover {
    color: #071b36;
}

/* RESPONSIVE */

@media (max-width: 650px) {
    .df-orders {
        padding: 35px 15px 55px;
    }

    .df-orders-heading h1 {
        font-size: 27px;
    }

    .df-orders-summary {
        padding: 22px;
    }

    .df-orders-table-wrapper {
        padding-bottom: 5px;
    }

    .df-orders-empty {
        padding: 40px 20px;
    }
}
</style>

<div class="df-orders">

    <div class="df-orders-container">

        <!-- PAGE HEADING -->

        <div class="df-orders-heading">

            <span>CUSTOMER PORTAL</span>

            <h1>My Orders</h1>

            <p>
                View and track your DenoFix Waterproof product orders.
            </p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="df-orders-error">
                <?php echo ordersEscape($error); ?>
            </div>

        <?php else: ?>

            <!-- ORDER SUMMARY -->

            <div class="df-orders-summary">

                <div>
                    <span>Total Orders</span>
                    <strong><?php echo count($orders); ?></strong>
                </div>

                <div>
                    <span>My Orders</span>
                    <strong>Overview</strong>
                </div>

            </div>

            <!-- ORDERS CARD -->

            <div class="df-orders-card">

                <div class="df-orders-card-heading">

                    <h2>Order History</h2>

                    <p>
                        Your orders are displayed below, newest first.
                    </p>

                </div>

                <?php if (empty($orders)): ?>

                    <div class="df-orders-empty">

                        <div class="df-orders-empty-icon">
                            🛍️
                        </div>

                        <h2>You Have No Orders Yet</h2>

                        <p>
                            When you purchase products from our shop,
                            your orders and payment information will
                            appear here.
                        </p>

                        <a
                            href="shop.php"
                            class="df-orders-shop-button"
                        >
                            Browse Our Shop
                        </a>

                    </div>

                <?php else: ?>

                    <div class="df-orders-table-wrapper">

                        <table class="df-orders-table">

                            <thead>
                                <tr>
                                    <th>Order Number</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th>Order Status</th>
                                    <th>Order Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($orders as $order): ?>

                                    <tr>

                                        <td class="df-order-number">
                                            <?php echo ordersEscape($order["order_number"]); ?>
                                        </td>

                                        <td class="df-order-amount">
                                            KSh <?php echo number_format((float) $order["total_amount"], 2); ?>
                                        </td>

                                        <td>
                                            <span class="df-order-status <?php echo ordersStatusClass($order["payment_status"]); ?>">
                                                <?php echo ordersEscape($order["payment_status"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="df-order-status <?php echo ordersStatusClass($order["order_status"]); ?>">
                                                <?php echo ordersEscape($order["order_status"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            $orderTimestamp = strtotime($order["created_at"]);
                                            echo $orderTimestamp
                                                ? date("d M Y", $orderTimestamp)
                                                : "Not available";
                                            ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- BACK TO DASHBOARD -->

        <div class="df-orders-back">

            <a href="customer-dashboard.php">
                ← Back to My Dashboard
            </a>

        </div>

    </div>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
