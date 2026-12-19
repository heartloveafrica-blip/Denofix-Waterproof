
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Manage Customer Orders';

function ordersEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function orderStatusClass($status): string
{
    switch (strtolower((string) $status)) {
        case 'completed':
        case 'paid':
            return 'success';

        case 'cancelled':
        case 'failed':
            return 'danger';

        case 'processing':
            return 'processing';

        default:
            return 'pending';
    }
}

$allowedOrderStatuses = [
    'New',
    'Processing',
    'Completed',
    'Cancelled'
];

$allowedPaymentStatuses = [
    'Pending',
    'Paid',
    'Failed'
];

$message = '';
$error = '';

if (empty($_SESSION['admin_orders_csrf'])) {
    $_SESSION['admin_orders_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| UPDATE ORDER
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['admin_orders_csrf']) ||
        !hash_equals($_SESSION['admin_orders_csrf'], $token)
    ) {
        $error = 'Your session has expired. Please refresh the page.';
    } else {
        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $orderStatus = $_POST['order_status'] ?? '';
        $paymentStatus = $_POST['payment_status'] ?? '';

        if (
            !$orderId ||
            !in_array($orderStatus, $allowedOrderStatuses, true) ||
            !in_array($paymentStatus, $allowedPaymentStatuses, true)
        ) {
            $error = 'Invalid order information. Please try again.';
        } else {
            try {
                $checkStmt = $pdo->prepare(
                    'SELECT id FROM customer_orders WHERE id = ? LIMIT 1'
                );
                $checkStmt->execute([$orderId]);

                if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = 'The selected order could not be found.';
                } else {
                    $updateStmt = $pdo->prepare(
                        'UPDATE customer_orders
                         SET order_status = ?, payment_status = ?
                         WHERE id = ?'
                    );

                    $updateStmt->execute([
                        $orderStatus,
                        $paymentStatus,
                        $orderId
                    ]);

                    $_SESSION['admin_orders_csrf'] = bin2hex(random_bytes(32));

                    header('Location: orders.php?updated=1');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Admin order update error: ' . $e->getMessage());
                $error = 'Unable to update this order. Please try again.';
            }
        }
    }
}

if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $message = 'Order updated successfully.';
}

/*
|--------------------------------------------------------------------------
| SEARCH AND FILTER VALUES
|--------------------------------------------------------------------------
*/

$search = trim((string) ($_GET['search'] ?? ''));
$orderFilter = trim((string) ($_GET['order_status'] ?? ''));
$paymentFilter = trim((string) ($_GET['payment_status'] ?? ''));

if (!in_array($orderFilter, $allowedOrderStatuses, true)) {
    $orderFilter = '';
}

if (!in_array($paymentFilter, $allowedPaymentStatuses, true)) {
    $paymentFilter = '';
}

/*
|--------------------------------------------------------------------------
| LOAD ORDERS
|--------------------------------------------------------------------------
*/

$allOrders = [];
$orders = [];
$orderItems = [];

try {
    $orderStmt = $pdo->query(
        "SELECT
            o.id,
            o.order_number,
            o.total_amount,
            o.payment_status,
            o.order_status,
            o.delivery_name,
            o.delivery_phone,
            o.delivery_address,
            o.customer_notes,
            o.created_at,
            c.full_name AS customer_name,
            c.email AS customer_email,
            c.phone AS customer_phone
         FROM customer_orders o
         LEFT JOIN customer_accounts c
            ON o.customer_id = c.id
         ORDER BY o.created_at DESC"
    );

    $allOrders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Admin orders loading error: ' . $e->getMessage());
    $error = 'Unable to load customer orders. Please check the database connection and order tables.';
}

/*
|--------------------------------------------------------------------------
| SUMMARY STATISTICS
|--------------------------------------------------------------------------
*/

$totalOrders = count($allOrders);
$pendingPayments = 0;
$paidOrders = 0;
$completedOrders = 0;
$totalSales = 0;

foreach ($allOrders as $order) {
    if (strtolower((string) $order['payment_status']) === 'pending') {
        $pendingPayments++;
    }

    if (strtolower((string) $order['payment_status']) === 'paid') {
        $paidOrders++;
        $totalSales += (float) $order['total_amount'];
    }

    if (strtolower((string) $order['order_status']) === 'completed') {
        $completedOrders++;
    }
}

/*
|--------------------------------------------------------------------------
| APPLY SEARCH AND FILTERS
|--------------------------------------------------------------------------
*/

foreach ($allOrders as $order) {
    $searchText = strtolower(
        (string) ($order['order_number'] ?? '') . ' ' .
        (string) ($order['customer_name'] ?? '') . ' ' .
        (string) ($order['customer_email'] ?? '') . ' ' .
        (string) ($order['customer_phone'] ?? '') . ' ' .
        (string) ($order['delivery_phone'] ?? '')
    );

    if ($search !== '' && strpos($searchText, strtolower($search)) === false) {
        continue;
    }

    if (
        $orderFilter !== '' &&
        strtolower((string) $order['order_status']) !== strtolower($orderFilter)
    ) {
        continue;
    }

    if (
        $paymentFilter !== '' &&
        strtolower((string) $order['payment_status']) !== strtolower($paymentFilter)
    ) {
        continue;
    }

    $orders[] = $order;
}

/*
|--------------------------------------------------------------------------
| LOAD ORDER ITEMS
|--------------------------------------------------------------------------
*/

if (!empty($orders)) {
    try {
        $orderIds = array_map('intval', array_column($orders, 'id'));
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $itemsStmt = $pdo->prepare(
            "SELECT order_id, product_name, unit_price, quantity, subtotal
             FROM customer_order_items
             WHERE order_id IN ($placeholders)
             ORDER BY order_id DESC"
        );

        $itemsStmt->execute($orderIds);

        foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $orderItems[(int) $item['order_id']][] = $item;
        }

    } catch (PDOException $e) {
        error_log('Admin order items error: ' . $e->getMessage());
        $error = 'Orders loaded, but their product details could not be loaded.';
    }
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= ordersEscape($pageTitle) ?> | DenoFix Waterproof</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #26364a;
            font-family: Arial, sans-serif;
        }

        .orders-page {
            width: 100%;
            max-width: 1500px;
            margin: auto;
            padding: 30px;
        }

        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            padding: 28px;
            margin-bottom: 25px;
            border-radius: 12px;
            background: linear-gradient(120deg, #0b2038, #173b5d);
            color: white;
        }

        .orders-header h1 {
            margin: 0 0 9px;
            font-size: 27px;
        }

        .orders-header p {
            margin: 0;
            color: #d4dfeb;
            line-height: 1.6;
        }

        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .header-button {
            display: inline-block;
            padding: 12px 17px;
            border-radius: 7px;
            background: #d1aa4e;
            color: #102943;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .header-button:hover {
            background: #edce83;
        }

        .header-button.light {
            background: white;
        }

        .orders-message,
        .orders-error {
            padding: 14px 17px;
            margin-bottom: 20px;
            border-radius: 8px;
            line-height: 1.5;
        }

        .orders-message {
            background: #e7f6ec;
            color: #176b36;
            border: 1px solid #bce5c9;
        }

        .orders-error {
            background: #fff0f0;
            color: #a32222;
            border: 1px solid #f2caca;
        }

        .orders-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            padding: 22px;
            border: 1px solid #e1e6ed;
            border-radius: 10px;
            background: white;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .025);
        }

        .summary-card span {
            display: block;
            margin-bottom: 10px;
            color: #758397;
            font-size: 13px;
        }

        .summary-card strong {
            color: #102943;
            font-size: 26px;
        }

        .summary-card.sales strong {
            color: #a77c20;
            font-size: 23px;
        }

        .orders-section-title {
            margin: 30px 0 17px;
            color: #102943;
            font-size: 21px;
        }

        .filter-panel {
            padding: 22px;
            margin-bottom: 23px;
            border: 1px solid #e1e6ed;
            border-radius: 10px;
            background: white;
        }

        .filter-panel h2 {
            margin: 0 0 17px;
            color: #102943;
            font-size: 17px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto auto;
            align-items: end;
            gap: 12px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #526176;
            font-size: 13px;
            font-weight: bold;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            min-height: 43px;
            padding: 11px;
            border: 1px solid #cfd8e3;
            border-radius: 7px;
            background: white;
            color: #26364a;
            font-size: 13px;
        }

        .filter-button,
        .clear-button {
            display: inline-flex;
            min-height: 43px;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .filter-button {
            background: #102943;
            color: white;
        }

        .clear-button {
            background: #edf0f4;
            color: #405168;
        }

        .filter-button:hover {
            background: #c49a38;
            color: #102943;
        }

        .clear-button:hover {
            background: #dce2e9;
        }

        .results-line {
            margin: 0 0 15px;
            color: #758397;
            font-size: 13px;
        }

        .admin-order-card {
            padding: 24px;
            margin-bottom: 22px;
            border: 1px solid #dce3eb;
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .035);
        }

        .order-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 15px;
            padding-bottom: 18px;
            border-bottom: 1px solid #dce3eb;
        }

        .order-top h2 {
            margin: 0 0 8px;
            color: #102943;
            font-size: 19px;
        }

        .order-date {
            color: #8491a1;
            font-size: 13px;
        }

        .order-total {
            color: #a77c20;
            font-size: 22px;
            font-weight: 800;
        }

        .status-row {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 13px;
        }

        .status {
            display: inline-block;
            padding: 7px 11px;
            border: 1px solid transparent;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status.success {
            background: #e3f7e9;
            color: #176b36;
            border-color: #bce5c9;
        }

        .status.pending {
            background: #fff3d8;
            color: #946400;
            border-color: #f1dfb4;
        }

        .status.processing {
            background: #e5f1ff;
            color: #155a9b;
            border-color: #c7def8;
        }

        .status.danger {
            background: #ffe7e7;
            color: #a32222;
            border-color: #f2caca;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
            padding: 22px 0;
        }

        .details-column {
            min-width: 0;
        }

        .details-column h3,
        .items-section h3 {
            margin: 0 0 14px;
            color: #102943;
            font-size: 16px;
        }

        .details-column p {
            margin: 9px 0;
            color: #657487;
            font-size: 14px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .details-column strong {
            color: #26364a;
        }

        .items-section {
            margin-top: 5px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #d5dde7;
            border-radius: 8px;
        }

        .order-items-table {
            width: 100%;
            min-width: 520px;
            border-collapse: collapse;
        }

        .order-items-table th,
        .order-items-table td {
            padding: 13px;
            border: 1px solid #d5dde7;
            text-align: left;
            font-size: 13px;
        }

        .order-items-table th {
            background: #eef2f6;
            color: #405168;
            font-weight: bold;
        }

        .order-items-table td {
            color: #657487;
            background: white;
        }

        .order-items-table tbody tr:nth-child(even) td {
            background: #fafbfd;
        }

        .no-items {
            padding: 14px;
            border: 1px solid #e1e6ed;
            border-radius: 7px;
            background: #f7f9fb;
            color: #758397;
            font-size: 13px;
        }

        .order-update {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 15px;
            padding: 19px;
            margin-top: 22px;
            border: 1px solid #e0e6ed;
            border-radius: 9px;
            background: #f5f7fa;
        }

        .form-group {
            flex: 1;
            min-width: 180px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #26364a;
            font-size: 13px;
            font-weight: bold;
        }

        .form-group select {
            width: 100%;
            min-height: 43px;
            padding: 11px;
            border: 1px solid #cfd8e3;
            border-radius: 7px;
            background: white;
            color: #26364a;
        }

        .update-button {
            min-height: 43px;
            padding: 12px 21px;
            border: none;
            border-radius: 7px;
            background: #102943;
            color: white;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .update-button:hover {
            background: #c49a38;
            color: #102943;
        }

        .empty-orders {
            padding: 45px 20px;
            border: 1px solid #e1e6ed;
            border-radius: 12px;
            background: white;
            text-align: center;
        }

        .empty-orders h2 {
            color: #102943;
        }

        .empty-orders p {
            color: #758397;
            line-height: 1.6;
        }

        .orders-footer {
            margin-top: 40px;
            padding: 22px 0;
            border-top: 1px solid #e1e6ed;
            color: #8793a1;
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 1000px) {
            .filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-search {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 650px) {
            .orders-page {
                padding: 15px;
            }

            .orders-header {
                padding: 22px 18px;
            }

            .orders-header h1 {
                font-size: 22px;
            }

            .header-actions {
                width: 100%;
            }

            .header-button {
                flex: 1;
                text-align: center;
            }

            .orders-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .summary-card {
                padding: 16px;
            }

            .summary-card strong {
                font-size: 22px;
            }

            .summary-card.sales strong {
                font-size: 18px;
            }

            .filter-panel {
                padding: 16px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-search {
                grid-column: auto;
            }

            .filter-button,
            .clear-button {
                width: 100%;
            }

            .admin-order-card {
                padding: 17px;
            }

            .order-details {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .order-update {
                align-items: stretch;
                flex-direction: column;
            }

            .form-group {
                width: 100%;
            }

            .update-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="orders-page">

    <header class="orders-header">
        <div>
            <h1>Customer Orders</h1>
            <p>
                Welcome, <?= ordersEscape($adminName) ?>.
                Manage customer purchases, delivery details and payment information.
            </p>
        </div>

        <div class="header-actions">
            <a href="index.php" class="header-button light">Back to Dashboard</a>
            <a href="logout.php" class="header-button">Logout</a>
        </div>
    </header>

    <?php if ($message !== ''): ?>
        <div class="orders-message">
            <?= ordersEscape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="orders-error">
            <?= ordersEscape($error) ?>
        </div>
    <?php endif; ?>

    <section class="orders-summary">

        <div class="summary-card">
            <span>Total Orders</span>
            <strong><?= $totalOrders ?></strong>
        </div>

        <div class="summary-card">
            <span>Pending Payments</span>
            <strong><?= $pendingPayments ?></strong>
        </div>

        <div class="summary-card">
            <span>Paid Orders</span>
            <strong><?= $paidOrders ?></strong>
        </div>

        <div class="summary-card">
            <span>Completed Orders</span>
            <strong><?= $completedOrders ?></strong>
        </div>

        <div class="summary-card sales">
            <span>Recorded Paid Sales</span>
            <strong>KSh <?= number_format($totalSales, 2) ?></strong>
        </div>

    </section>

    <section class="filter-panel">

        <h2>Search and Filter Orders</h2>

        <form method="GET" action="orders.php" class="filter-form">

            <div class="filter-group filter-search">
                <label for="search">Search Orders</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Order number, customer, email or phone..."
                    value="<?= ordersEscape($search) ?>"
                >
            </div>

            <div class="filter-group">
                <label for="order_status">Order Status</label>
                <select name="order_status" id="order_status">
                    <option value="">All Order Statuses</option>

                    <?php foreach ($allowedOrderStatuses as $status): ?>
                        <option
                            value="<?= ordersEscape($status) ?>"
                            <?= $orderFilter === $status ? 'selected' : '' ?>
                        >
                            <?= ordersEscape($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="payment_status">Payment Status</label>
                <select name="payment_status" id="payment_status">
                    <option value="">All Payment Statuses</option>

                    <?php foreach ($allowedPaymentStatuses as $status): ?>
                        <option
                            value="<?= ordersEscape($status) ?>"
                            <?= $paymentFilter === $status ? 'selected' : '' ?>
                        >
                            <?= ordersEscape($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="filter-button">Search</button>

            <a href="orders.php" class="clear-button">Clear Filters</a>

        </form>

    </section>

    <h2 class="orders-section-title">Order History</h2>

    <p class="results-line">
        Showing <?= count($orders) ?> of <?= $totalOrders ?> orders.
    </p>

    <?php if (empty($orders)): ?>

        <div class="empty-orders">
            <h2>No Orders Found</h2>
            <p>
                <?php if ($search !== '' || $orderFilter !== '' || $paymentFilter !== ''): ?>
                    No orders match your search or selected filters. Try changing your filters.
                <?php else: ?>
                    Customer orders will appear here after checkout.
                <?php endif; ?>
            </p>
        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <?php
            $orderId = (int) $order['id'];
            $items = $orderItems[$orderId] ?? [];
            ?>

            <article class="admin-order-card">

                <div class="order-top">

                    <div>
                        <h2>
                            Order #<?= ordersEscape($order['order_number']) ?>
                        </h2>

                        <div class="order-date">
                            <?= ordersEscape($order['created_at']) ?>
                        </div>

                        <div class="status-row">

                            <span class="status <?= orderStatusClass($order['order_status']) ?>">
                                Order: <?= ordersEscape($order['order_status']) ?>
                            </span>

                            <span class="status <?= orderStatusClass($order['payment_status']) ?>">
                                Payment: <?= ordersEscape($order['payment_status']) ?>
                            </span>

                        </div>
                    </div>

                    <div class="order-total">
                        KSh <?= number_format((float) $order['total_amount'], 2) ?>
                    </div>

                </div>

                <div class="order-details">

                    <div class="details-column">

                        <h3>Customer Details</h3>

                        <p>
                            <strong>Name:</strong>
                            <?= ordersEscape($order['customer_name'] ?? 'Unavailable') ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <?= ordersEscape($order['customer_email'] ?? 'Unavailable') ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?= ordersEscape($order['customer_phone'] ?? 'Unavailable') ?>
                        </p>

                    </div>

                    <div class="details-column">

                        <h3>Delivery Details</h3>

                        <p>
                            <strong>Name:</strong>
                            <?= ordersEscape($order['delivery_name'] ?? 'Not provided') ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?= ordersEscape($order['delivery_phone'] ?? 'Not provided') ?>
                        </p>

                        <p>
                            <strong>Address:</strong><br>
                            <?= nl2br(ordersEscape($order['delivery_address'] ?? 'Not provided')) ?>
                        </p>

                        <p>
                            <strong>Instructions:</strong><br>
                            <?= nl2br(ordersEscape($order['customer_notes'] ?? 'None')) ?>
                        </p>

                    </div>

                </div>

                <div class="items-section">

                    <h3>Products Ordered</h3>

                    <?php if (empty($items)): ?>

                        <div class="no-items">
                            No product details were found for this order.
                        </div>

                    <?php else: ?>

                        <div class="table-wrapper">

                            <table class="order-items-table">

                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Unit Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($items as $item): ?>

                                        <tr>
                                            <td>
                                                <?= ordersEscape($item['product_name']) ?>
                                            </td>

                                            <td>
                                                KSh <?= number_format((float) $item['unit_price'], 2) ?>
                                            </td>

                                            <td>
                                                <?= (int) $item['quantity'] ?>
                                            </td>

                                            <td>
                                                KSh <?= number_format((float) $item['subtotal'], 2) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

                <form method="POST" action="orders.php" class="order-update">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= ordersEscape($_SESSION['admin_orders_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="order_id"
                        value="<?= $orderId ?>"
                    >

                    <div class="form-group">

                        <label for="order-status-<?= $orderId ?>">
                            Order Status
                        </label>

                        <select
                            id="order-status-<?= $orderId ?>"
                            name="order_status"
                            required
                        >
                            <?php foreach ($allowedOrderStatuses as $status): ?>

                                <option
                                    value="<?= ordersEscape($status) ?>"
                                    <?= strtolower((string) $order['order_status']) === strtolower($status) ? 'selected' : '' ?>
                                >
                                    <?= ordersEscape($status) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>

                    </div>

                    <div class="form-group">

                        <label for="payment-status-<?= $orderId ?>">
                            Payment Status
                        </label>

                        <select
                            id="payment-status-<?= $orderId ?>"
                            name="payment_status"
                            required
                        >
                            <?php foreach ($allowedPaymentStatuses as $status): ?>

                                <option
                                    value="<?= ordersEscape($status) ?>"
                                    <?= strtolower((string) $order['payment_status']) === strtolower($status) ? 'selected' : '' ?>
                                >
                                    <?= ordersEscape($status) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>

                    </div>

                    <button type="submit" class="update-button">
                        Update Order
                    </button>

                </form>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

    <footer class="orders-footer">
        &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Portal.
    </footer>

</div>

</body>
</html>
