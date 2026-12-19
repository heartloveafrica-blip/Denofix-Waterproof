
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$message = '';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    http_response_code(400);
    exit('Invalid order ID.');
}

/*
|--------------------------------------------------------------------------
| Update order status
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Security token expired. Refresh the page and try again.";
    } else {
        $newStatus = trim($_POST['status'] ?? '');

        $allowedStatuses = [
            'pending',
            'processing',
            'paid',
            'shipped',
            'completed',
            'cancelled'
        ];

        if (!in_array($newStatus, $allowedStatuses, true)) {
            $error = "Invalid order status.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE customer_orders
                    SET status = ?
                    WHERE id = ?
                ");

                $stmt->execute([$newStatus, $orderId]);

                $message = "Order status updated successfully.";
            } catch (PDOException $e) {
                $error = "Could not update the order status. Check your customer_orders table.";
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load order
|--------------------------------------------------------------------------
*/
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
    exit('Unable to load order. Please check your database structure.');
}

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

/*
|--------------------------------------------------------------------------
| Load order items
|--------------------------------------------------------------------------
*/
$orderItems = [];

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM customer_order_items
        WHERE order_id = ?
    ");

    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orderItems = [];
}

/*
|--------------------------------------------------------------------------
| Customer information
|--------------------------------------------------------------------------
*/
$customerName = $order['customer_name']
    ?? $order['name']
    ?? 'Customer';

$customerEmail = $order['customer_email']
    ?? $order['email']
    ?? '';

$customerPhone = $order['customer_phone']
    ?? $order['phone']
    ?? '';

$orderNumber = $order['order_number']
    ?? $order['order_ref']
    ?? ('ORD-' . $order['id']);

$orderTotal = $order['total']
    ?? $order['total_amount']
    ?? 0;

$orderStatus = $order['status'] ?? 'pending';

$orderDate = $order['created_at']
    ?? $order['order_date']
    ?? '';

$shippingAddress = $order['shipping_address']
    ?? $order['address']
    ?? '';

/*
|--------------------------------------------------------------------------
| Item column alternatives
|--------------------------------------------------------------------------
*/
function orderItemValue(array $item, array $possibleNames, $fallback = '') 
{
    foreach ($possibleNames as $name) {
        if (isset($item[$name]) && $item[$name] !== '') {
            return $item[$name];
        }
    }

    return $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Details | DenoFix Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .order-details-page {
            max-width: 1100px;
            margin: 25px auto;
            padding: 20px;
        }

        .order-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 22px;
            box-shadow: 0 3px 12px rgba(0,0,0,.06);
        }

        .order-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .order-info-grid p {
            margin: 8px 0;
            overflow-wrap: anywhere;
        }

        .order-items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .order-items-table th,
        .order-items-table td {
            padding: 13px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        .order-items-table th {
            background: #f3f4f6;
        }

        .order-status-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .order-status-form select {
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }

        .order-status-form button {
            padding: 10px 18px;
            background: #0f766e;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .notice {
            padding: 13px;
            border-radius: 6px;
            margin: 15px 0;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 18px;
            text-decoration: none;
            color: #2563eb;
        }

        @media (max-width: 650px) {
            .order-info-grid {
                grid-template-columns: 1fr;
            }

            .order-card {
                padding: 16px;
            }

            .order-items-table {
                min-width: 600px;
            }

            .order-items-wrap {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="order-details-page">

    <a class="back-link" href="orders.php">
        &larr; Back to Orders
    </a>

    <h1>Order Details</h1>

    <?php if ($message): ?>
        <div class="notice success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="order-card">
        <h2>
            Order <?= htmlspecialchars((string)$orderNumber) ?>
        </h2>

        <div class="order-info-grid">

            <div>
                <h3>Customer Information</h3>

                <p>
                    <strong>Name:</strong>
                    <?= htmlspecialchars((string)$customerName) ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?= htmlspecialchars((string)$customerEmail) ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?= htmlspecialchars((string)$customerPhone) ?>
                </p>

                <p>
                    <strong>Delivery Address:</strong>
                    <?= htmlspecialchars((string)$shippingAddress) ?>
                </p>
            </div>

            <div>
                <h3>Order Information</h3>

                <p>
                    <strong>Order ID:</strong>
                    <?= (int)$order['id'] ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= htmlspecialchars((string)$orderDate) ?>
                </p>

                <p>
                    <strong>Total:</strong>
                    KES <?= number_format((float)$orderTotal, 2) ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?= htmlspecialchars(ucfirst((string)$orderStatus)) ?>
                </p>
            </div>

        </div>
    </div>

    <div class="order-card">
        <h2>Update Order Status</h2>

        <form method="POST" class="order-status-form">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <select name="status" required>
                <?php
                $statuses = [
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'paid' => 'Paid',
                    'shipped' => 'Shipped',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled'
                ];
                ?>

                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>"
                        <?= $orderStatus === $value ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">
                Save Status
            </button>

        </form>
    </div>

    <div class="order-card">
        <h2>Products in This Order</h2>

        <div class="order-items-wrap">
            <table class="order-items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($orderItems)): ?>
                    <tr>
                        <td colspan="4">
                            No order items were found.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($orderItems as $item): ?>

                        <?php
                        $itemName = orderItemValue(
                            $item,
                            ['product_name', 'name', 'title'],
                            'Product'
                        );

                        $quantity = (int)orderItemValue(
                            $item,
                            ['quantity', 'qty'],
                            1
                        );

                        $unitPrice = (float)orderItemValue(
                            $item,
                            ['price', 'unit_price'],
                            0
                        );

                        $subtotal = (float)orderItemValue(
                            $item,
                            ['subtotal', 'total'],
                            $quantity * $unitPrice
                        );
                        ?>

                        <tr>
                            <td><?= htmlspecialchars((string)$itemName) ?></td>

                            <td><?= $quantity ?></td>

                            <td>
                                KES <?= number_format($unitPrice, 2) ?>
                            </td>

                            <td>
                                KES <?= number_format($subtotal, 2) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="../assets/js/admin.js"></script>

</body>
</html>
