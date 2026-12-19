
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

// Require customer login.
if (empty($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

// Require a cart.
if (empty($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
    header("Location: cart.php");
    exit;
}

// Create CSRF token.
if (empty($_SESSION["checkout_csrf_token"])) {
    $_SESSION["checkout_csrf_token"] = bin2hex(random_bytes(32));
}

function checkoutEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function checkoutPostValue(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? trim($_POST[$key])
        : "";
}

$customerId = (int)$_SESSION["customer_id"];

$errorMessage = "";
$customer = null;
$products = [];
$cart = [];

$deliveryName = "";
$deliveryPhone = "";
$deliveryAddress = "";
$customerNotes = "";

$productIds = [];
$placeholders = "";

$grandTotal = 0;
$totalItems = 0;

// Load customer and cart products.
try {
    $customerStmt = $pdo->prepare(
        "SELECT full_name, email, phone
         FROM customer_accounts
         WHERE id = ?
         LIMIT 1"
    );

    $customerStmt->execute([$customerId]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        session_unset();
        session_destroy();

        header("Location: login.php");
        exit;
    }

    $deliveryName = $customer["full_name"] ?? "";
    $deliveryPhone = $customer["phone"] ?? "";

    // Validate cart entries.
    $invalidCart = false;

    foreach ($_SESSION["cart"] as $id => $quantity) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (
            $id === false ||
            $id === null ||
            $id < 1 ||
            $quantity === false ||
            $quantity === null ||
            $quantity < 1 ||
            $quantity > 99
        ) {
            $invalidCart = true;
            continue;
        }

        $cart[$id] = $quantity;
    }

    if ($invalidCart) {
        $errorMessage = "Some cart quantities are invalid. Please return to your cart and review them.";
    }

    $_SESSION["cart"] = $cart;

    if (empty($cart)) {
        header("Location: cart.php");
        exit;
    }

    $productIds = array_keys($cart);
    $placeholders = implode(
        ",",
        array_fill(0, count($productIds), "?")
    );

    $productStmt = $pdo->prepare(
        "SELECT id, name, price
         FROM products
         WHERE id IN ($placeholders)"
    );

    $productStmt->execute($productIds);
    $products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) !== count($productIds)) {
        $errorMessage = "Some products in your cart are no longer available. Please return to your cart and review your items.";
    }

} catch (Throwable $e) {
    error_log("Checkout loading error: " . $e->getMessage());

    $errorMessage = "We could not load your checkout information. Please try again.";
    $products = [];
}

// Calculate order total.
foreach ($products as $product) {
    $id = (int)$product["id"];
    $quantity = (int)($cart[$id] ?? 0);

    if ($quantity < 1) {
        continue;
    }

    $price = (float)$product["price"];

    if (!is_finite($price) || $price < 0) {
        $errorMessage = "A product has invalid pricing information. Please contact us.";
        break;
    }

    $grandTotal += $price * $quantity;
    $totalItems += $quantity;
}

// Process order submission.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $errorMessage === "") {

    $token = checkoutPostValue("csrf_token");

    if (
        !is_string($_SESSION["checkout_csrf_token"] ?? null) ||
        !hash_equals($_SESSION["checkout_csrf_token"], $token)
    ) {
        $errorMessage = "Your session has expired. Please refresh the page and try again.";

    } else {

        $deliveryName = checkoutPostValue("delivery_name");
        $deliveryPhone = checkoutPostValue("delivery_phone");
        $deliveryAddress = checkoutPostValue("delivery_address");
        $customerNotes = checkoutPostValue("customer_notes");

        if (
            $deliveryName === "" ||
            $deliveryPhone === "" ||
            $deliveryAddress === ""
        ) {
            $errorMessage = "Please fill in your name, phone number and delivery address.";

        } elseif (
            strlen($deliveryName) > 150 ||
            strlen($deliveryPhone) > 30 ||
            strlen($deliveryAddress) > 1000 ||
            strlen($customerNotes) > 2000
        ) {
            $errorMessage = "Some information is too long. Please check your details.";

        } elseif (
            $grandTotal <= 0 ||
            empty($products) ||
            count($products) !== count($cart)
        ) {
            $errorMessage = "Your order is invalid. Please review your cart.";

        } else {

            try {
                $pdo->beginTransaction();

                // Recheck product availability and prices.
                $verifyStmt = $pdo->prepare(
                    "SELECT id, name, price
                     FROM products
                     WHERE id IN ($placeholders)
                     FOR UPDATE"
                );

                $verifyStmt->execute($productIds);
                $verifiedProducts = $verifyStmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($verifiedProducts) !== count($productIds)) {
                    throw new Exception(
                        "One or more products are no longer available."
                    );
                }

                $verifiedTotal = 0;

                foreach ($verifiedProducts as $product) {
                    $productId = (int)$product["id"];
                    $quantity = (int)($cart[$productId] ?? 0);
                    $price = (float)$product["price"];

                    if (
                        $quantity < 1 ||
                        $quantity > 99 ||
                        !is_finite($price) ||
                        $price < 0
                    ) {
                        throw new Exception("Invalid product information.");
                    }

                    $verifiedTotal += $price * $quantity;
                }

                if ($verifiedTotal <= 0) {
                    throw new Exception("Invalid order total.");
                }

                // Generate a unique order number.
                $orderNumber = "DF-" . date("Ymd") . "-" .
                    strtoupper(bin2hex(random_bytes(4)));

                // Insert main order.
                $orderStmt = $pdo->prepare(
                    "INSERT INTO customer_orders
                    (
                        customer_id,
                        order_number,
                        total_amount,
                        payment_status,
                        order_status,
                        delivery_name,
                        delivery_phone,
                        delivery_address,
                        customer_notes
                    )
                    VALUES (?, ?, ?, 'Pending', 'New', ?, ?, ?, ?)"
                );

                $orderStmt->execute([
                    $customerId,
                    $orderNumber,
                    $verifiedTotal,
                    $deliveryName,
                    $deliveryPhone,
                    $deliveryAddress,
                    $customerNotes
                ]);

                $orderId = (int)$pdo->lastInsertId();

                // Insert order items.
                $itemStmt = $pdo->prepare(
                    "INSERT INTO customer_order_items
                    (
                        order_id,
                        product_id,
                        product_name,
                        unit_price,
                        quantity,
                        subtotal
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                foreach ($verifiedProducts as $product) {
                    $productId = (int)$product["id"];
                    $quantity = (int)$cart[$productId];
                    $price = (float)$product["price"];
                    $subtotal = $price * $quantity;

                    $itemStmt->execute([
                        $orderId,
                        $productId,
                        $product["name"],
                        $price,
                        $quantity,
                        $subtotal
                    ]);
                }

                // Commit successful order.
                $pdo->commit();

                // Clear cart after successful order creation.
                $_SESSION["cart"] = [];

                unset($_SESSION["checkout_csrf_token"]);

                session_regenerate_id(true);

                header(
                    "Location: order-confirmation.php?order=" .
                    urlencode($orderNumber)
                );
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log("Checkout order error: " . $e->getMessage());

                $errorMessage = "We could not submit your order. Please check your details and try again.";
            }
        }
    }
}

$pageTitle = "Checkout | DenoFix Waterproof";

include __DIR__ . "/includes/header.php";
?>

<style>
.df-checkout {
    background: #f5f7fb;
    padding: 65px 20px 85px;
    min-height: 75vh;
    color: #17243a;
}

.df-checkout-container {
    max-width: 1150px;
    width: 100%;
    margin: auto;
}

.df-checkout-heading {
    text-align: center;
    margin-bottom: 40px;
}

.df-checkout-eyebrow {
    color: #bd963f;
    font-size: 12px;
    letter-spacing: 2px;
    font-weight: 800;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.df-checkout-heading h1 {
    color: #10213c;
    font-size: clamp(30px, 5vw, 43px);
    font-weight: 850;
    margin: 0 0 12px;
}

.df-checkout-heading p {
    color: #718096;
    margin: 0;
    font-size: 15px;
}

.df-checkout-error {
    background: #fff0f0;
    color: #a52b2b;
    border: 1px solid #f1cccc;
    border-radius: 9px;
    padding: 16px 19px;
    margin-bottom: 25px;
    font-weight: 600;
    font-size: 14px;
}

.df-checkout-layout {
    display: grid;
    grid-template-columns: 1.4fr .8fr;
    gap: 25px;
    align-items: start;
}

.df-checkout-panel {
    background: #fff;
    border-radius: 14px;
    border: 1px solid #e9edf3;
    box-shadow: 0 12px 40px rgba(16,33,60,.06);
    overflow: hidden;
}

.df-checkout-panel-heading {
    background: #10213c;
    color: #fff;
    padding: 23px 26px;
}

.df-checkout-panel-heading h2 {
    font-size: 19px;
    font-weight: 800;
    margin: 0;
}

.df-checkout-form {
    padding: 28px;
}

.df-checkout-form label {
    display: block;
    color: #24334a;
    font-size: 13px;
    font-weight: 750;
    margin: 0 0 9px;
}

.df-checkout-form input,
.df-checkout-form textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 14px 15px;
    border: 1px solid #dce2eb;
    border-radius: 8px;
    margin-bottom: 21px;
    font-family: inherit;
    font-size: 14px;
    color: #17243a;
    background: #fff;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.df-checkout-form input:focus,
.df-checkout-form textarea:focus {
    border-color: #bd963f;
    box-shadow: 0 0 0 3px rgba(189,150,63,.12);
}

.df-checkout-form textarea {
    resize: vertical;
    min-height: 110px;
}

.df-checkout-form .df-notes {
    min-height: 85px;
}

.df-checkout-submit {
    display: block;
    width: 100%;
    border: 0;
    border-radius: 8px;
    padding: 16px 20px;
    background: #bd963f;
    color: #10213c;
    font-size: 14px;
    font-weight: 850;
    cursor: pointer;
    transition: .2s;
}

.df-checkout-submit:hover {
    background: #a77d2d;
    transform: translateY(-1px);
}

.df-checkout-summary-body {
    padding: 25px;
}

.df-checkout-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

.df-checkout-item span {
    color: #65738a;
    line-height: 1.6;
}

.df-checkout-item strong {
    color: #10213c;
    white-space: nowrap;
}

.df-checkout-total {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding-top: 22px;
    margin-top: 8px;
    color: #10213c;
    font-size: 18px;
    font-weight: 850;
}

.df-checkout-total strong {
    color: #a77d2d;
}

.df-checkout-payment-note {
    margin: 22px 0;
    padding: 15px;
    background: #f8f5ed;
    border: 1px solid #eee4cb;
    border-radius: 8px;
    color: #74623d;
    font-size: 12px;
    line-height: 1.7;
}

.df-checkout-back {
    display: block;
    text-align: center;
    text-decoration: none;
    padding: 13px;
    border: 1px solid #10213c;
    border-radius: 8px;
    color: #10213c;
    font-weight: 750;
    font-size: 13px;
    transition: .2s;
}

.df-checkout-back:hover {
    background: #10213c;
    color: #fff;
}

.df-checkout-trust {
    margin-top: 25px;
    text-align: center;
    color: #7b8799;
    font-size: 12px;
}

@media(max-width: 800px) {
    .df-checkout-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 550px) {
    .df-checkout {
        padding: 42px 13px 60px;
    }

    .df-checkout-form {
        padding: 20px;
    }

    .df-checkout-panel-heading {
        padding: 19px 20px;
    }

    .df-checkout-summary-body {
        padding: 20px;
    }
}
</style>

<div class="df-checkout">
    <div class="df-checkout-container">

        <div class="df-checkout-heading">
            <div class="df-checkout-eyebrow">
                DenoFix Waterproof Shop
            </div>
            <h1>Secure Checkout</h1>
            <p>Provide your delivery details to submit your order.</p>
        </div>

        <?php if ($errorMessage !== ""): ?>
            <div class="df-checkout-error">
                <?php echo checkoutEscape($errorMessage); ?>
            </div>
        <?php endif; ?>

        <?php if (
            !empty($products) &&
            count($products) === count($cart) &&
            $errorMessage === ""
        ): ?>

            <div class="df-checkout-layout">

                <div class="df-checkout-panel">

                    <div class="df-checkout-panel-heading">
                        <h2>Delivery Information</h2>
                    </div>

                    <form method="POST" action="checkout.php" class="df-checkout-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo checkoutEscape($_SESSION["checkout_csrf_token"]); ?>"
                        >

                        <label for="delivery_name">Full Name *</label>
                        <input
                            type="text"
                            id="delivery_name"
                            name="delivery_name"
                            value="<?php echo checkoutEscape($deliveryName); ?>"
                            maxlength="150"
                            autocomplete="name"
                            required
                        >

                        <label for="delivery_phone">Phone Number *</label>
                        <input
                            type="tel"
                            id="delivery_phone"
                            name="delivery_phone"
                            value="<?php echo checkoutEscape($deliveryPhone); ?>"
                            maxlength="30"
                            autocomplete="tel"
                            required
                        >

                        <label for="delivery_address">Delivery Address *</label>
                        <textarea
                            id="delivery_address"
                            name="delivery_address"
                            maxlength="1000"
                            placeholder="Enter your county, town, estate, building and delivery location..."
                            required
                        ><?php echo checkoutEscape($deliveryAddress); ?></textarea>

                        <label for="customer_notes">
                            Additional Instructions (Optional)
                        </label>

                        <textarea
                            id="customer_notes"
                            name="customer_notes"
                            class="df-notes"
                            maxlength="2000"
                            placeholder="Any additional delivery instructions..."
                        ><?php echo checkoutEscape($customerNotes); ?></textarea>

                        <button type="submit" class="df-checkout-submit">
                            Place My Order
                        </button>

                    </form>
                </div>

                <div class="df-checkout-panel">

                    <div class="df-checkout-panel-heading">
                        <h2>Order Summary</h2>
                    </div>

                    <div class="df-checkout-summary-body">

                        <?php foreach ($products as $product): ?>
                            <?php
                            $productId = (int)$product["id"];
                            $quantity = (int)($cart[$productId] ?? 0);
                            $subtotal = (float)$product["price"] * $quantity;
                            ?>

                            <div class="df-checkout-item">
                                <span>
                                    <?php echo checkoutEscape($product["name"]); ?>
                                    × <?php echo $quantity; ?>
                                </span>

                                <strong>
                                    KSh <?php echo number_format($subtotal, 2); ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>

                        <div class="df-checkout-item">
                            <span>Total Items</span>
                            <strong><?php echo $totalItems; ?></strong>
                        </div>

                        <div class="df-checkout-total">
                            <span>Total</span>
                            <strong>
                                KSh <?php echo number_format($grandTotal, 2); ?>
                            </strong>
                        </div>

                        <div class="df-checkout-payment-note">
                            <strong>Payment information</strong><br>
                            Your order will be submitted with pending payment
                            status. Payment confirmation will be handled separately.
                        </div>

                        <a href="cart.php" class="df-checkout-back">
                            ← Return to Shopping Cart
                        </a>

                    </div>
                </div>

            </div>

            <div class="df-checkout-trust">
                DenoFix Waterproof · Flooring & Waterproofing Solutions
            </div>

        <?php else: ?>

            <div class="df-checkout-panel" style="padding:35px;text-align:center;">
                <h2>Checkout is unavailable</h2>
                <p>
                    Please return to your shopping cart and review your products.
                </p>
                <a href="cart.php" class="df-checkout-back">
                    Return to Cart
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
