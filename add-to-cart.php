
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

// Only allow POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: shop.php");
    exit;
}

// Validate CSRF token.
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    empty($_SESSION["cart_csrf_token"]) ||
    !is_string($_SESSION["cart_csrf_token"]) ||
    !hash_equals($_SESSION["cart_csrf_token"], $token)
) {
    http_response_code(403);
    exit("Invalid request. Please return to the shop and try again.");
}

// Validate product ID and quantity.
$productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);

if (
    $productId === false ||
    $productId === null ||
    $productId < 1 ||
    $quantity === false ||
    $quantity === null ||
    $quantity < 1 ||
    $quantity > 99
) {
    header("Location: shop.php");
    exit;
}

try {
    // Confirm that the product exists.
    $stmt = $pdo->prepare(
        "SELECT id FROM products WHERE id = ? LIMIT 1"
    );

    $stmt->execute([$productId]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        header("Location: shop.php");
        exit;
    }

    // Create cart if it does not exist.
    if (
        !isset($_SESSION["cart"]) ||
        !is_array($_SESSION["cart"])
    ) {
        $_SESSION["cart"] = [];
    }

    // Add quantity to existing cart quantity.
    $currentQuantity = $_SESSION["cart"][$productId] ?? 0;

    if (!is_numeric($currentQuantity)) {
        $currentQuantity = 0;
    }

    $_SESSION["cart"][$productId] = min(
        99,
        max(0, (int) $currentQuantity) + $quantity
    );

    // Return customer to cart.
    header("Location: cart.php?added=1");
    exit;

} catch (PDOException $e) {
    error_log("Add to cart error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to add this product to your cart. Please try again.");
}
