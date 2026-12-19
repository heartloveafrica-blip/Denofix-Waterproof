
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Track Your Order";

$order = null;
$orderItems = [];
$error = "";

function trackEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $orderNumber = trim($_POST["order_number"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($orderNumber === "" || $phone === "") {
        $error = "Please enter your order number and phone number.";
    } else {

        try {
            /*
             * Match the order number and the customer's phone.
             * The phone can match the delivery phone or account phone.
             */
            $sql = "
                SELECT
                    o.id,
                    o.order_number,
                    o.total_amount,
                    o.payment_status,
                    o.order_status,
                    o.created_at,
                    o.delivery_name,
                    o.delivery_phone,
                    o.delivery_address
                FROM customer_orders o
                LEFT JOIN customer_accounts c
                    ON c.id = o.customer_id
                WHERE o.order_number = :order_number
                  AND (
                      o.delivery_phone = :delivery_phone
                      OR c.phone = :account_phone
                  )
                LIMIT 1
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":order_number" => $orderNumber,
                ":delivery_phone" => $phone,
                ":account_phone" => $phone
            ]);

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {

                $itemsSql = "
                    SELECT product_name, unit_price, quantity, subtotal
                    FROM customer_order_items
                    WHERE order_id = :order_id
                ";

                $itemsStmt = $pdo->prepare($itemsSql);
                $itemsStmt->execute([
                    ":order_id" => $order["id"]
                ]);

                $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            } else {
                $error = "We could not find an order matching those details. Please check your order number and phone number.";
            }

        } catch (PDOException $e) {
            $error = "Order tracking is temporarily unavailable. Please try again later.";
        }
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<style>
    .tracking-page {
        max-width: 850px;
        margin: 50px auto;
        padding: 20px;
    }

    .tracking-heading {
        text-align: center;
        margin-bottom: 30px;
    }

    .tracking-heading h1 {
        color: #12345a;
        font-size: 34px;
        margin-bottom: 10px;
    }

    .tracking-heading p {
        color: #64748b;
        line-height: 1.7;
    }

    .tracking-card {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.07);
        margin-bottom: 25px;
    }

    .tracking-form label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
        color: #263445;
    }

    .tracking-form input {
        width: 100%;
        padding: 14px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        margin-bottom: 20px;
        font-size: 15px;
    }

    .tracking-form input:focus {
        outline: none;
        border-color: #1684c7;
        box-shadow: 0 0 0 3px rgba(22,132,199,0.12);
    }

    .tracking-button {
        width: 100%;
        border: none;
        background: #1684c7;
        color: #fff;
        padding: 15px;
        border-radius: 7px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
    }

    .tracking-button:hover {
        background: #106ba3;
    }

    .tracking-error {
        background: #fee2e2;
        color: #991b1b;
        padding: 14px;
        border-radius: 7px;
        margin-bottom: 20px;
    }

    .order-result h2 {
        color: #12345a;
        margin-top: 0;
    }

    .order-details {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        margin: 20px 0;
    }

    .detail-box {
        background: #f5f8fc;
        padding: 15px;
        border-radius: 7px;
    }

    .detail-box small {
        display: block;
        color: #64748b;
        margin-bottom: 6px;
    }

    .detail-box strong {
        color: #12345a;
        overflow-wrap: anywhere;
    }

    .status {
        display: inline-block;
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: bold;
        background: #e0f2fe;
        color: #075985;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .items-table th,
    .items-table td {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }

    .items-table th {
        background: #f5f8fc;
        color: #12345a;
    }

    .tracking-help {
        text-align: center;
        color: #64748b;
        line-height: 1.7;
    }

    @media (max-width: 600px) {
        .tracking-page {
            margin: 25px auto;
            padding: 12px;
        }

        .tracking-card {
            padding: 20px;
        }

        .tracking-heading h1 {
            font-size: 27px;
        }

        .order-details {
            grid-template-columns: 1fr;
        }

        .items-table {
            font-size: 13px;
        }

        .items-table th,
        .items-table td {
            padding: 8px;
        }
    }
</style>

<section class="tracking-page">

    <div class="tracking-heading">
        <h1>Track Your Order</h1>
        <p>
            Enter your order number and the phone number used
            when placing your order to check its progress.
        </p>
    </div>

    <div class="tracking-card">

        <?php if ($error !== ""): ?>
            <div class="tracking-error">
                <?php echo trackEscape($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="tracking-form">

            <label for="order_number">Order Number</label>
            <input
                type="text"
                id="order_number"
                name="order_number"
                placeholder="Example: DF-10001"
                value="<?php echo trackEscape($_POST["order_number"] ?? ""); ?>"
                required
            >

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="Phone number used for your order"
                value="<?php echo trackEscape($_POST["phone"] ?? ""); ?>"
                required
            >

            <button type="submit" class="tracking-button">
                Track Order
            </button>

        </form>

    </div>

    <?php if ($order): ?>

        <div class="tracking-card order-result">

            <h2>Order Details</h2>

            <div class="order-details">

                <div class="detail-box">
                    <small>Order Number</small>
                    <strong>
                        <?php echo trackEscape($order["order_number"]); ?>
                    </strong>
                </div>

                <div class="detail-box">
                    <small>Order Date</small>
                    <strong>
                        <?php echo trackEscape($order["created_at"]); ?>
                    </strong>
                </div>

                <div class="detail-box">
                    <small>Order Status</small>
                    <span class="status">
                        <?php echo trackEscape($order["order_status"]); ?>
                    </span>
                </div>

                <div class="detail-box">
                    <small>Payment Status</small>
                    <span class="status">
                        <?php echo trackEscape($order["payment_status"]); ?>
                    </span>
                </div>

                <div class="detail-box">
                    <small>Total Amount</small>
                    <strong>
                        KSh <?php echo number_format((float)$order["total_amount"], 2); ?>
                    </strong>
                </div>

                <div class="detail-box">
                    <small>Delivery Name</small>
                    <strong>
                        <?php echo trackEscape($order["delivery_name"]); ?>
                    </strong>
                </div>

            </div>

            <?php if (!empty($orderItems)): ?>

                <h3>Items in Your Order</h3>

                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td>
                                    <?php echo trackEscape($item["product_name"]); ?>
                                </td>

                                <td>
                                    <?php echo (int)$item["quantity"]; ?>
                                </td>

                                <td>
                                    KSh <?php echo number_format((float)$item["subtotal"], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <p class="tracking-help">
        Need help with your order?
        <br>
        Contact DenoFix Waterproof on
        <a href="https://wa.me/254788662850" target="_blank">
            WhatsApp
        </a>
        or call
        <a href="tel:+254788662850">
            +254 788 662 850
        </a>.
    </p>

</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
