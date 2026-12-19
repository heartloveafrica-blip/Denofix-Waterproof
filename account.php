
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

// Customer must be logged in
$customerId = $_SESSION['customer_id']
    ?? $_SESSION['customer_account_id']
    ?? null;

if (!$customerId) {
    header("Location: customer-login.php?redirect=account.php");
    exit;
}

// Get customer account
$customer = null;

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM customer_accounts
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $customerId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customer = null;
}

// Get customer's orders
$orders = [];

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM customer_orders
        WHERE customer_id = ?
        ORDER BY id DESC
        LIMIT 10
    ");
    $stmt->execute([(int) $customerId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Orders will remain empty if the table uses a different column.
}

$pageTitle = "My Account";

require_once __DIR__ . "/includes/header.php";
?>

<section class="customer-account-section">
    <div class="customer-account-container">

        <div class="account-heading">
            <span>DENOFIX CUSTOMER PORTAL</span>
            <h1>My Account</h1>
            <p>Manage your account and view your orders.</p>
        </div>

        <?php if ($customer): ?>

            <div class="account-profile-card">
                <div class="account-profile-icon">👤</div>

                <div>
                    <h2>
                        <?php
                        echo htmlspecialchars(
                            $customer['name']
                            ?? $customer['full_name']
                            ?? 'Customer'
                        );
                        ?>
                    </h2>

                    <p>
                        <?php
                        echo htmlspecialchars(
                            $customer['email'] ?? ''
                        );
                        ?>
                    </p>

                    <p>
                        <?php
                        echo htmlspecialchars(
                            $customer['phone'] ?? ''
                        );
                        ?>
                    </p>
                </div>
            </div>

        <?php endif; ?>

        <div class="account-menu-grid">

            <a href="my-orders.php" class="account-menu-card">
                <div class="account-menu-icon">📦</div>
                <h3>My Orders</h3>
                <p>View your order history.</p>
            </a>

            <a href="track-order.php" class="account-menu-card">
                <div class="account-menu-icon">🚚</div>
                <h3>Track Order</h3>
                <p>Check the progress of your order.</p>
            </a>

            <a href="shop.php" class="account-menu-card">
                <div class="account-menu-icon">🛍️</div>
                <h3>Shop Products</h3>
                <p>Browse our waterproofing products.</p>
            </a>

            <a href="customer-logout.php" class="account-menu-card">
                <div class="account-menu-icon">🔒</div>
                <h3>Log Out</h3>
                <p>Securely leave your account.</p>
            </a>

        </div>

        <div class="account-orders-section">
            <div class="account-orders-heading">
                <h2>Recent Orders</h2>
                <a href="my-orders.php">View All</a>
            </div>

            <?php if (!empty($orders)): ?>

                <div class="account-orders-table-wrapper">
                    <table class="account-orders-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        #<?php
                                        echo htmlspecialchars(
                                            (string) $order['id']
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $order['created_at']
                                            ?? $order['order_date']
                                            ?? 'N/A'
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        KSh
                                        <?php
                                        echo number_format(
                                            (float) (
                                                $order['total_amount']
                                                ?? $order['total']
                                                ?? 0
                                            ),
                                            2
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <span class="order-status">
                                            <?php
                                            echo htmlspecialchars(
                                                $order['status']
                                                ?? 'Pending'
                                            );
                                            ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a href="order-success.php?id=<?php
                                            echo (int) $order['id'];
                                        ?>">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="account-empty-orders">
                    <h3>No Orders Yet</h3>
                    <p>
                        You haven't placed an order yet.
                        Browse our products to get started.
                    </p>

                    <a href="shop.php" class="account-shop-btn">
                        Browse Products
                    </a>
                </div>

            <?php endif; ?>
        </div>

    </div>
</section>

<style>
.customer-account-section {
    padding: 65px 20px;
    background: #f5f8fb;
}

.customer-account-container {
    max-width: 1150px;
    margin: auto;
}

.account-heading {
    margin-bottom: 30px;
}

.account-heading span {
    color: #087f8c;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 1px;
}

.account-heading h1 {
    color: #172b4d;
    font-size: 36px;
    margin: 10px 0;
}

.account-heading p {
    color: #666;
}

.account-profile-card {
    display: flex;
    align-items: center;
    gap: 20px;
    background: #ffffff;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.account-profile-icon {
    width: 65px;
    height: 65px;
    background: #e5f5f7;
    color: #087f8c;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.account-profile-card h2 {
    color: #172b4d;
    margin: 0 0 8px;
}

.account-profile-card p {
    color: #666;
    margin: 5px 0;
}

.account-menu-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 40px;
}

.account-menu-card {
    display: block;
    background: #ffffff;
    padding: 25px;
    border-radius: 12px;
    text-decoration: none;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: 0.3s;
}

.account-menu-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.09);
}

.account-menu-icon {
    font-size: 30px;
    margin-bottom: 15px;
}

.account-menu-card h3 {
    color: #172b4d;
    margin: 0 0 10px;
}

.account-menu-card p {
    color: #666;
    font-size: 14px;
    line-height: 1.6;
}

.account-orders-section {
    background: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.account-orders-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.account-orders-heading h2 {
    color: #172b4d;
    margin: 0;
}

.account-orders-heading a,
.account-orders-table a {
    color: #087f8c;
    font-weight: 700;
    text-decoration: none;
}

.account-orders-table-wrapper {
    overflow-x: auto;
}

.account-orders-table {
    width: 100%;
    border-collapse: collapse;
}

.account-orders-table th,
.account-orders-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eeeeee;
}

.account-orders-table th {
    color: #172b4d;
    background: #f5f8fb;
}

.account-orders-table td {
    color: #555;
}

.order-status {
    display: inline-block;
    background: #e5f5f7;
    color: #087f8c;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.account-empty-orders {
    text-align: center;
    padding: 35px 15px;
}

.account-empty-orders h3 {
    color: #172b4d;
}

.account-empty-orders p {
    color: #666;
    line-height: 1.7;
}

.account-shop-btn {
    display: inline-block;
    background: #087f8c;
    color: #ffffff;
    padding: 13px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: 700;
    margin-top: 15px;
}

@media (max-width: 900px) {
    .account-menu-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .customer-account-section {
        padding: 35px 15px;
    }

    .account-heading h1 {
        font-size: 28px;
    }

    .account-menu-grid {
        grid-template-columns: 1fr;
    }

    .account-orders-section {
        padding: 20px;
    }

    .account-profile-card {
        align-items: flex-start;
    }
}
</style>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
