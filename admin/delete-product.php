
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

// Only allow deletion through POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header('Location: products.php?error=invalid');
    exit;
}

try {
    // Find the product first
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php?error=notfound');
        exit;
    }

    // Remove the product image if it is stored locally
    $imageColumn = null;

    foreach (['image', 'image_url', 'product_image', 'photo'] as $column) {
        if (array_key_exists($column, $product)) {
            $imageColumn = $column;
            break;
        }
    }

    if ($imageColumn && !empty($product[$imageColumn])) {
        $imagePath = $product[$imageColumn];

        // Do not delete external images
        if (strpos($imagePath, 'http://') !== 0 &&
            strpos($imagePath, 'https://') !== 0) {

            $imagePath = str_replace('\\', '/', $imagePath);
            $imagePath = ltrim($imagePath, '/');

            // Only allow files inside the products upload folder
            if (strpos($imagePath, 'uploads/products/') === 0) {
                $fullPath = realpath(
                    __DIR__ . '/../' . $imagePath
                );

                $uploadFolder = realpath(
                    __DIR__ . '/../uploads/products'
                );

                if ($fullPath && $uploadFolder &&
                    strpos($fullPath, $uploadFolder . DIRECTORY_SEPARATOR) === 0 &&
                    is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }
    }

    // Delete the product from the database
    $delete = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $delete->execute([$productId]);

    header('Location: products.php?deleted=1');
    exit;

} catch (PDOException $e) {
    error_log('Product deletion error: ' . $e->getMessage());

    header('Location: products.php?error=deletefailed');
    exit;
}
