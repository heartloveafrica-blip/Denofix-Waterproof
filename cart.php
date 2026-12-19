
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Shopping Cart | DenoFix Waterproof";

if (empty($_SESSION["cart_csrf_token"])) {
    $_SESSION["cart_csrf_token"] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

function cartEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function cartImageUrl($image): string
{
    $image = trim(str_replace("\\", "/", (string)$image));

    if ($image === "") {
        return "";
    }

    if (preg_match('~^https?://~i', $image)) {
        return $image;
    }

    $image = ltrim($image, "/");

    if (strpos($image, "..") !== false) {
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

$message = "";
$messageType = "success";
$loadError = "";

/*
|--------------------------------------------------------------------------
| PROCESS CART ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["cart_csrf_token"], $token)
    ) {
        $message = "Your session has expired. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";
        $productId = filter_input(
            INPUT_POST,
            "product_id",
            FILTER_VALIDATE_INT
        );

        if (!$productId || $productId < 1) {

            $message = "Invalid product selection.";
            $messageType = "error";

        } elseif ($action === "remove") {

            if (isset($_SESSION["cart"][$productId])) {

                unset($_SESSION["cart"][$productId]);

                $message = "Product removed from your cart.";

            } else {

                $message = "That product is no longer in your cart.";
                $messageType = "error";
            }

        } elseif ($action === "update") {

            $quantity = filter_input(
                INPUT_POST,
                "quantity",
                FILTER_VALIDATE_INT
            );

            if (
                $quantity === false ||
                $quantity === null ||
                $quantity < 1 ||
                $quantity > 99
            ) {

                $message = "Please enter a quantity between 1 and 99.";
                $messageType = "error";

            } elseif (isset($_SESSION["cart"][$productId])) {

                $_SESSION["cart"][$productId] = $quantity;

                $message = "Your shopping cart has been updated.";

            } else {

                $message = "That product is no longer in your cart.";
                $messageType = "error";
            }

        } else {

            $message = "Invalid cart action.";
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| VALIDATE CART CONTENTS
|--------------------------------------------------------------------------
*/

$cart = [];

foreach ($_SESSION["cart"] as $id => $quantity) {

    $id = filter_var($id, FILTER_VALIDATE_INT);
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if (
        $id !== false &&
        $id !== null &&
        $id > 0 &&
        $quantity !== false &&
        $quantity !== null &&
        $quantity >= 1 &&
        $quantity <= 99
    ) {
        $cart[$id] = $quantity;
    }
}

$_SESSION["cart"] = $cart;

$products = [];
$grandTotal = 0;
$totalItems = 0;

/*
|--------------------------------------------------------------------------
| LOAD PRODUCTS FROM DATABASE
|--------------------------------------------------------------------------
*/

if (!empty($cart)) {

    try {

        $ids = array_keys($cart);

        $placeholders = implode(
            ",",
            array_fill(0, count($ids), "?")
        );

        $stmt = $pdo->prepare("
            SELECT id, name, description, price, image
            FROM products
            WHERE id IN ($placeholders)
        ");

        $stmt->execute($ids);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Remove products deleted from the database.
         */
        $foundIds = [];

        foreach ($products as $product) {
            $foundIds[] = (int)$product["id"];
        }

        foreach ($cart as $id => $quantity) {

            if (!in_array((int)$id, $foundIds, true)) {
                unset($cart[$id]);
            }
        }

        $_SESSION["cart"] = $cart;

        /*
         * Calculate totals using current database prices.
         */
        foreach ($products as $product) {

            $id = (int)$product["id"];
            $quantity = (int)($cart[$id] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            $price = max(0, (float)$product["price"]);

            $subtotal = $price * $quantity;

            $grandTotal += $subtotal;
            $totalItems += $quantity;
        }

    } catch (PDOException $e) {

        error_log("DenoFix cart database error: " . $e->getMessage());

        $loadError = "We could not load your shopping cart. Please try again.";
        $products = [];
    }
}

/*
|--------------------------------------------------------------------------
| PAGE HEADER
|--------------------------------------------------------------------------
*/

include __DIR__ . "/includes/header.php";

?>

<style>
.cart-section {
    background: #f5f7fb;
    min-height: 75vh;
    padding: 65px 20px 85px;
    color: #17243a;
}

.cart-container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
}

.cart-heading {
    text-align: center;
    margin-bottom: 38px;
}

.cart-heading .eyebrow {
    color: #bd963f;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.cart-heading h1 {
    color: #10213c;
    font-size: clamp(30px, 5vw, 43px);
    font-weight: 850;
    margin: 0 0 12px;
}

.cart-heading p {
    color: #68758a;
    font-size: 15px;
    margin: 0;
}

.cart-message {
    padding: 15px 18px;
    border-radius: 9px;
    margin-bottom: 25px;
    font-size: 14px;
    font-weight: 600;
}

.cart-message.success {
    background: #eaf7ef;
    color: #17683a;
    border: 1px solid #c6e9d1;
}

.cart-message.error {
    background: #fff0f0;
    color: #a52b2b;
    border: 1px solid #f1cccc;
}

.cart-error-panel {
    background: #fff;
    border: 1px solid #f1cccc;
    padding: 35px 25px;
    border-radius: 13px;
    text-align: center;
}

.cart-error-panel h2 {
    color: #10213c;
    margin-top: 0;
}

.cart-error-panel p {
    color: #718096;
    line-height: 1.7;
}

.cart-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 12px 40px rgba(16, 33, 60, .07);
    overflow: hidden;
    border: 1px solid #e9edf3;
}

.cart-card-heading {
    padding: 23px 28px;
    background: #10213c;
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.cart-card-heading h2 {
    margin: 0;
    font-size: 19px;
    font-weight: 750;
}

.cart-item-count {
    background: rgba(204, 168, 89, .16);
    color: #e8c77f;
    padding: 7px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
}

.cart-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.cart-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

.cart-table th {
    text-align: left;
    padding: 18px 20px;
    background: #f8f9fc;
    color: #69758a;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .8px;
    font-weight: 800;
    border-bottom: 1px solid #e9edf3;
}

.cart-table td {
    padding: 20px;
    border-bottom: 1px solid #edf0f5;
    vertical-align: middle;
    font-size: 14px;
    color: #26364e;
}

.cart-table tr:last-child td {
    border-bottom: none;
}

.cart-product {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 220px;
}

.cart-product img,
.cart-product-placeholder {
    width: 75px;
    height: 75px;
    border-radius: 9px;
    object-fit: cover;
    background: #f0f2f6;
    flex-shrink: 0;
}

.cart-product-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9ba6b7;
    font-size: 11px;
    text-align: center;
}

.cart-product strong {
    color: #10213c;
    font-size: 14px;
    line-height: 1.5;
}

.cart-price {
    font-weight: 700;
    white-space: nowrap;
}

.cart-quantity-form {
    display: flex;
    align-items: center;
    gap: 7px;
}

.cart-quantity-form input {
    width: 65px;
    height: 38px;
    padding: 5px;
    border: 1px solid #dce2eb;
    border-radius: 7px;
    text-align: center;
    font-size: 14px;
}

.cart-quantity-form button {
    height: 38px;
    padding: 0 12px;
    border: 0;
    border-radius: 7px;
    background: #10213c;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}

.cart-quantity-form button:hover {
    background: #bd963f;
    color: #10213c;
}

.remove-cart-button {
    border: 1px solid #f0d1d1;
    background: #fff6f6;
    color: #b52f2f;
    padding: 9px 13px;
    border-radius: 7px;
    font-weight: 700;
    cursor: pointer;
}

.remove-cart-button:hover {
    background: #b52f2f;
    color: #fff;
}

.cart-total-area {
    display: flex;
    justify-content: flex-end;
    padding: 28px;
    background: #fafbfd;
    border-top: 1px solid #e9edf3;
}

.cart-summary {
    width: 100%;
    max-width: 390px;
}

.cart-summary h3 {
    margin: 0 0 20px;
    color: #10213c;
    font-size: 15px;
}

.cart-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #e8edf3;
    color: #69758a;
    font-size: 14px;
}

.cart-summary-row.total {
    border: none;
    color: #10213c;
    font-size: 20px;
    font-weight: 850;
    padding-top: 20px;
}

.cart-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.cart-actions a {
    flex: 1;
    min-width: 145px;
    text-align: center;
    text-decoration: none;
    padding: 14px 17px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 800;
    transition: .2s;
}

.cart-continue {
    color: #10213c;
    border: 1px solid #10213c;
    background: #fff;
}

.cart-continue:hover {
    background: #10213c;
    color: #fff;
}

.cart-checkout {
    background: #bd963f;
    color: #10213c;
    border: 1px solid #bd963f;
}

.cart-checkout:hover {
    background: #a77d2d;
    border-color: #a77d2d;
}

.empty-cart {
    background: #fff;
    padding: 65px 25px;
    text-align: center;
    border-radius: 15px;
    box-shadow: 0 12px 40px rgba(16, 33, 60, .07);
}

.empty-cart-icon {
    width: 85px;
    height: 85px;
    border-radius: 50%;
    background: #f5f0e4;
    color: #bd963f;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    font-size: 35px;
}

.empty-cart h2 {
    color: #10213c;
    font-size: 25px;
    margin: 0 0 10px;
}

.empty-cart p {
    color: #758196;
    margin: 0 0 25px;
}

.empty-cart a {
    display: inline-block;
    background: #bd963f;
    color: #10213c;
    padding: 14px 25px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 800;
}

.empty-cart a:hover {
    background: #a77d2d;
}

.cart-security-note {
    margin-top: 22px;
    color: #78859a;
    font-size: 12px;
    text-align: center;
}

@media (max-width: 650px) {
    .cart-section {
        padding: 42px 13px 60px;
    }

    .cart-heading {
        margin-bottom: 27px;
    }

    .cart-card-heading {
        padding: 18px;
    }

    .cart-card-heading h2 {
        font-size: 16px;
    }

    .cart-total-area {
        padding: 20px 16px;
    }

    .cart-summary {
        max-width: none;
    }

    .cart-actions {
        flex-direction: column;
    }

    .cart-actions a {
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<section class="cart-section">

    <div class="cart-container">

        <div class="cart-heading">

            <div class="eyebrow">
                DenoFix Waterproof Shop
            </div>

            <h1>My Shopping Cart</h1>

            <p>
                Review your selected products before proceeding to checkout.
            </p>

        </div>

        <?php if (isset($_GET["added"])): ?>

            <div class="cart-message success">
                Product added to your cart successfully.
            </div>

        <?php endif; ?>

        <?php if ($message !== ""): ?>

            <div class="cart-message <?= cartEscape($messageType) ?>">
                <?= cartEscape($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($loadError !== ""): ?>

            <div class="cart-error-panel">

                <h2>Shopping Cart Temporarily Unavailable</h2>

                <p><?= cartEscape($loadError) ?></p>

                <a href="cart.php" class="cart-continue">
                    Try Again
                </a>

            </div>

        <?php elseif (empty($products) || empty($cart)): ?>

            <div class="empty-cart">

                <div class="empty-cart-icon">
                    🛒
                </div>

                <h2>Your cart is empty</h2>

                <p>
                    You have not added any products yet.
                    Explore our shop to find what you need.
                </p>

                <a href="shop.php">
                    Browse Products
                </a>

            </div>

        <?php else: ?>

            <div class="cart-card">

                <div class="cart-card-heading">

                    <h2>Cart Items</h2>

                    <span class="cart-item-count">
                        <?= $totalItems ?>
                        <?= $totalItems === 1 ? "Item" : "Items" ?>
                    </span>

                </div>

                <div class="cart-table-wrapper">

                    <table class="cart-table">

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($products as $product): ?>

                                <?php

                                $id = (int)$product["id"];

                                $quantity = (int)($cart[$id] ?? 0);

                                if ($quantity < 1) {
                                    continue;
                                }

                                $price = max(
                                    0,
                                    (float)$product["price"]
                                );

                                $subtotal = $price * $quantity;

                                $image = cartImageUrl(
                                    $product["image"] ?? ""
                                );

                                ?>

                                <tr>

                                    <td>

                                        <div class="cart-product">

                                            <?php if ($image !== ""): ?>

                                                <img
                                                    src="<?= cartEscape($image) ?>"
                                                    alt="<?= cartEscape($product["name"]) ?>"
                                                    loading="lazy"
                                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                                >

                                                <div
                                                    class="cart-product-placeholder"
                                                    style="display:none;"
                                                >
                                                    No image
                                                </div>

                                            <?php else: ?>

                                                <div class="cart-product-placeholder">
                                                    No image
                                                </div>

                                            <?php endif; ?>

                                            <strong>
                                                <?= cartEscape($product["name"]) ?>
                                            </strong>

                                        </div>

                                    </td>

                                    <td class="cart-price">

                                        KSh <?= number_format($price, 2) ?>

                                    </td>

                                    <td>

                                        <form
                                            method="POST"
                                            action="cart.php"
                                            class="cart-quantity-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= cartEscape($_SESSION["cart_csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= $id ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update"
                                            >

                                            <input
                                                type="number"
                                                name="quantity"
                                                value="<?= $quantity ?>"
                                                min="1"
                                                max="99"
                                                required
                                                aria-label="Quantity for <?= cartEscape($product["name"]) ?>"
                                            >

                                            <button type="submit">
                                                Update
                                            </button>

                                        </form>

                                    </td>

                                    <td class="cart-price">

                                        KSh <?= number_format($subtotal, 2) ?>

                                    </td>

                                    <td>

                                        <form
                                            method="POST"
                                            action="cart.php"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= cartEscape($_SESSION["cart_csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= $id ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="remove"
                                            >

                                            <button
                                                type="submit"
                                                class="remove-cart-button"
                                            >
                                                Remove
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- ORDER SUMMARY -->
                <div class="cart-total-area">

                    <div class="cart-summary">

                        <h3>Order Summary</h3>

                        <div class="cart-summary-row">

                            <span>Total items</span>

                            <strong><?= $totalItems ?></strong>

                        </div>

                        <div class="cart-summary-row">

                            <span>Subtotal</span>

                            <strong>
                                KSh <?= number_format($grandTotal, 2) ?>
                            </strong>

                        </div>

                        <div class="cart-summary-row total">

                            <span>Grand Total</span>

                            <span>
                                KSh <?= number_format($grandTotal, 2) ?>
                            </span>

                        </div>

                        <div class="cart-actions">

                            <a
                                href="shop.php"
                                class="cart-continue"
                            >
                                Continue Shopping
                            </a>

                            <a
                                href="checkout.php"
                                class="cart-checkout"
                            >
                                Proceed to Checkout →
                            </a>

                        </div>

                    </div>

                </div>

            </div>

            <div class="cart-security-note">

                Please review your products and quantities before proceeding to checkout.

            </div>

        <?php endif; ?>

    </div>

</section>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
