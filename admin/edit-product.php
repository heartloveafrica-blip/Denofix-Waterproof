
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Edit Product';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| Get product ID
|--------------------------------------------------------------------------
*/

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId) {
    header('Location: products.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Load product
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php');
        exit;
    }

} catch (PDOException $e) {
    die('Unable to load product. Please check your products table.');
}

/*
|--------------------------------------------------------------------------
| Read common database column names
|--------------------------------------------------------------------------
*/

function editProductField(
    array $product,
    array $possibleNames,
    string $default = ''
): string {
    foreach ($possibleNames as $name) {
        if (array_key_exists($name, $product)) {
            return (string) $product[$name];
        }
    }

    return $default;
}

$name = editProductField($product, ['name', 'title', 'product_name']);
$description = editProductField($product, ['description', 'details', 'content']);
$price = editProductField($product, ['price', 'selling_price']);
$stock = editProductField($product, ['stock', 'quantity', 'stock_quantity'], '0');
$status = editProductField($product, ['status'], 'active');
$image = editProductField($product, ['image', 'image_url', 'product_image']);

/*
|--------------------------------------------------------------------------
| Save product changes
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $stock = trim($_POST['stock'] ?? '0');
    $status = trim($_POST['status'] ?? 'active');

    $allowedStatuses = ['active', 'inactive', 'published', 'draft'];

    if ($name === '') {
        $error = 'Product name is required.';
    } elseif (!is_numeric($price) || (float) $price < 0) {
        $error = 'Please enter a valid product price.';
    } elseif (!ctype_digit($stock)) {
        $error = 'Stock must be a whole number.';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = 'Invalid product status.';
    } else {

        try {

            $columns = $pdo->query("SHOW COLUMNS FROM products")
                           ->fetchAll(PDO::FETCH_COLUMN);

            $updates = [];
            $values = [];

            /*
             * Product name
             */

            $nameColumn = null;

            foreach (['name', 'title', 'product_name'] as $column) {
                if (in_array($column, $columns, true)) {
                    $nameColumn = $column;
                    break;
                }
            }

            if (!$nameColumn) {
                throw new RuntimeException('Product name column was not found.');
            }

            $updates[] = "`$nameColumn` = ?";
            $values[] = $name;

            /*
             * Optional product fields
             */

            $fields = [
                'description' => ['description', 'details', 'content'],
                'price' => ['price', 'selling_price'],
                'stock' => ['stock', 'quantity', 'stock_quantity'],
                'status' => ['status']
            ];

            foreach ($fields as $valueName => $possibleColumns) {

                foreach ($possibleColumns as $column) {

                    if (in_array($column, $columns, true)) {
                        $updates[] = "`$column` = ?";
                        $values[] = $$valueName;
                        break;
                    }
                }
            }

            /*
             * Optional image upload
             */

            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] === UPLOAD_ERR_OK
            ) {

                $file = $_FILES['image'];

                if ($file['size'] > 5 * 1024 * 1024) {
                    throw new RuntimeException('Image must be 5 MB or smaller.');
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $allowedImages = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedImages[$mime])) {
                    throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
                }

                $uploadDirectory = __DIR__ . '/../uploads/products/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                $newImage = bin2hex(random_bytes(16))
                          . '.' . $allowedImages[$mime];

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $uploadDirectory . $newImage
                )) {
                    throw new RuntimeException('Image upload failed.');
                }

                $imageColumn = null;

                foreach (['image', 'image_url', 'product_image'] as $column) {
                    if (in_array($column, $columns, true)) {
                        $imageColumn = $column;
                        break;
                    }
                }

                if ($imageColumn) {
                    $updates[] = "`$imageColumn` = ?";
                    $values[] = 'uploads/products/' . $newImage;
                    $image = 'uploads/products/' . $newImage;
                }
            }

            $values[] = $productId;

            $sql = "UPDATE products SET "
                 . implode(', ', $updates)
                 . " WHERE id = ?";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            $success = 'Product updated successfully.';

            /*
             * Reload product after saving
             */

            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            $name = editProductField($product, ['name', 'title', 'product_name']);
            $description = editProductField($product, ['description', 'details', 'content']);
            $price = editProductField($product, ['price', 'selling_price']);
            $stock = editProductField($product, ['stock', 'quantity', 'stock_quantity'], '0');
            $status = editProductField($product, ['status'], 'active');
            $image = editProductField($product, ['image', 'image_url', 'product_image']);

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

function editProductEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Product | DenoFix Waterproof</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .edit-product-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
        }

        .edit-product-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.08);
        }

        .edit-product-card label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        .edit-product-card input,
        .edit-product-card textarea,
        .edit-product-card select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .edit-product-card textarea {
            min-height: 150px;
            resize: vertical;
        }

        .edit-product-card button {
            margin-top: 22px;
            padding: 12px 22px;
            background: #087f5b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .edit-product-card button:hover {
            background: #066747;
        }

        .product-current-image {
            max-width: 250px;
            max-height: 180px;
            display: block;
            margin-top: 12px;
            border-radius: 8px;
            object-fit: cover;
        }

        .product-message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .product-success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .product-error {
            background: #f8d7da;
            color: #842029;
        }

        .product-back {
            display: inline-block;
            margin-bottom: 20px;
            color: #087f5b;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="edit-product-container">

    <a href="products.php" class="product-back">
        ← Back to Products
    </a>

    <div class="edit-product-card">

        <h1>Edit Product</h1>

        <?php if ($success): ?>
            <div class="product-message product-success">
                <?= editProductEscape($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="product-message product-error">
                <?= editProductEscape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label for="name">Product Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= editProductEscape($name) ?>"
                required
            >

            <label for="description">Product Description</label>

            <textarea
                id="description"
                name="description"
            ><?= editProductEscape($description) ?></textarea>

            <label for="price">Price (KES)</label>

            <input
                type="number"
                id="price"
                name="price"
                min="0"
                step="0.01"
                value="<?= editProductEscape($price) ?>"
                required
            >

            <label for="stock">Stock Quantity</label>

            <input
                type="number"
                id="stock"
                name="stock"
                min="0"
                step="1"
                value="<?= editProductEscape($stock) ?>"
            >

            <label for="status">Product Status</label>

            <select id="status" name="status">

                <?php foreach (['active', 'inactive', 'published', 'draft'] as $option): ?>

                    <option
                        value="<?= editProductEscape($option) ?>"
                        <?= $status === $option ? 'selected' : '' ?>
                    >
                        <?= ucfirst($option) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="image">Change Product Image</label>

            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
            >

            <?php if ($image): ?>

                <p>Current product image:</p>

                <img
                    src="../<?= editProductEscape(ltrim($image, '/')) ?>"
                    alt="Current product image"
                    class="product-current-image"
                >

            <?php endif; ?>

            <button type="submit">
                Save Product Changes
            </button>

        </form>

    </div>

</div>

<script src="../assets/js/admin.js"></script>

</body>
</html>
