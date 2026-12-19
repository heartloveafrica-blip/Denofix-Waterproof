
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function productEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function productImageUrl($path): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }

    return '../' . ltrim($path, '/');
}

$uploadDirectory = __DIR__ . '/../uploads/products/';
$uploadDatabasePath = 'uploads/products/';

if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

if (empty($_SESSION['products_csrf'])) {
    $_SESSION['products_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

$editProduct = null;

/*
|--------------------------------------------------------------------------
| Image upload helper
|--------------------------------------------------------------------------
*/
function uploadProductImage(array $file, string $uploadDirectory): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload failed.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must be 5 MB or smaller.');
    }

    $imageInfo = getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new RuntimeException('Please upload a valid image.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $mime = $imageInfo['mime'] ?? '';

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
    }

    $fileName = 'product_' . bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDirectory . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'uploads/products/' . $fileName;
}

/*
|--------------------------------------------------------------------------
| Delete only locally uploaded product images
|--------------------------------------------------------------------------
*/
function deleteProductImage(?string $path, string $uploadDirectory): void
{
    $path = ltrim(trim((string) $path), '/');

    if ($path === '' || strpos($path, 'uploads/products/') !== 0) {
        return;
    }

    $fileName = basename($path);
    $file = $uploadDirectory . $fileName;

    if (is_file($file)) {
        unlink($file);
    }
}

/*
|--------------------------------------------------------------------------
| Handle product actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['products_csrf']) ||
        !hash_equals($_SESSION['products_csrf'], $token)
    ) {
        $error = 'Your security session has expired. Refresh the page and try again.';
    } else {

        $action = $_POST['action'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | Add product
        |--------------------------------------------------------------------------
        */
        if ($action === 'add') {

            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = trim($_POST['price'] ?? '');

            $uploadedPath = null;

            try {
                if ($name === '' || strlen($name) > 255) {
                    throw new RuntimeException('Enter a product name of up to 255 characters.');
                }

                if ($price === '' || !is_numeric($price) || (float) $price < 0) {
                    throw new RuntimeException('Enter a valid product price.');
                }

                $imagePath = uploadProductImage(
                    $_FILES['image'] ?? [],
                    $uploadDirectory
                );

                $stmt = $pdo->prepare(
                    'INSERT INTO products (name, description, price, image)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $description,
                    (float) $price,
                    $imagePath
                ]);

                $uploadedPath = $imagePath;

                $_SESSION['products_csrf'] = bin2hex(random_bytes(32));

                header('Location: products.php?added=1');
                exit;

            } catch (Throwable $e) {
                if ($uploadedPath !== null) {
                    deleteProductImage($uploadedPath, $uploadDirectory);
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Product add error: ' . $e->getMessage());
                    $error = 'Could not add the product. Please check your database.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Edit product
        |--------------------------------------------------------------------------
        */
        elseif ($action === 'edit') {

            $productId = filter_var(
                $_POST['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = trim($_POST['price'] ?? '');

            $newImagePath = null;

            try {
                if (!$productId) {
                    throw new RuntimeException('Invalid product.');
                }

                if ($name === '' || strlen($name) > 255) {
                    throw new RuntimeException('Enter a valid product name.');
                }

                if ($price === '' || !is_numeric($price) || (float) $price < 0) {
                    throw new RuntimeException('Enter a valid product price.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, image FROM products WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$productId]);

                $existingProduct = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$existingProduct) {
                    throw new RuntimeException('Product not found.');
                }

                $newImagePath = uploadProductImage(
                    $_FILES['image'] ?? [],
                    $uploadDirectory
                );

                if ($newImagePath !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET name = ?, description = ?, price = ?, image = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        (float) $price,
                        $newImagePath,
                        $productId
                    ]);

                    deleteProductImage(
                        $existingProduct['image'] ?? '',
                        $uploadDirectory
                    );
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET name = ?, description = ?, price = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        (float) $price,
                        $productId
                    ]);
                }

                $_SESSION['products_csrf'] = bin2hex(random_bytes(32));

                header('Location: products.php?edited=1');
                exit;

            } catch (Throwable $e) {
                if ($newImagePath !== null) {
                    deleteProductImage($newImagePath, $uploadDirectory);
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Product edit error: ' . $e->getMessage());
                    $error = 'Could not update the product.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Delete product
        |--------------------------------------------------------------------------
        */
        elseif ($action === 'delete') {

            $productId = filter_var(
                $_POST['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            try {
                if (!$productId) {
                    throw new RuntimeException('Invalid product.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, image FROM products WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$productId]);

                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new RuntimeException('Product not found.');
                }

                $stmt = $pdo->prepare(
                    'DELETE FROM products WHERE id = ?'
                );
                $stmt->execute([$productId]);

                deleteProductImage(
                    $product['image'] ?? '',
                    $uploadDirectory
                );

                $_SESSION['products_csrf'] = bin2hex(random_bytes(32));

                header('Location: products.php?deleted=1');
                exit;

            } catch (Throwable $e) {
                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Product delete error: ' . $e->getMessage());
                    $error = 'Could not delete this product. It may already be linked to an order.';
                }
            }
        }

        else {
            $error = 'Invalid product action.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Notification messages
|--------------------------------------------------------------------------
*/
if (isset($_GET['added'])) {
    $message = 'Product added successfully.';
} elseif (isset($_GET['edited'])) {
    $message = 'Product updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Product deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| Load product for editing
|--------------------------------------------------------------------------
*/
if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, description, price, image
                 FROM products
                 WHERE id = ?
                 LIMIT 1'
            );

            $stmt->execute([$editId]);
            $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$editProduct) {
                $error = 'The selected product was not found.';
            }

        } catch (PDOException $e) {
            error_log('Product edit loading error: ' . $e->getMessage());
            $error = 'Could not load this product.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load all products
|--------------------------------------------------------------------------
*/
$products = [];

try {
    $stmt = $pdo->query(
        'SELECT id, name, description, price, image
         FROM products
         ORDER BY id DESC'
    );

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Products loading error: ' . $e->getMessage());
    $error = 'Could not load products. Please check your products table.';
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Products | DenoFix Waterproof</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #25364b;
            font-family: Arial, sans-serif;
        }

        .products-page {
            max-width: 1400px;
            margin: auto;
            padding: 30px;
        }

        .products-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 27px;
            margin-bottom: 25px;
            border-radius: 12px;
            background: linear-gradient(120deg, #0b2038, #173b5d);
            color: white;
        }

        .products-header h1 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .products-header p {
            margin: 0;
            color: #d2deea;
            line-height: 1.5;
        }

        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .header-actions a {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 7px;
            background: #d1aa4e;
            color: #102943;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .header-actions a.light {
            background: white;
        }

        .notice {
            padding: 14px 17px;
            margin-bottom: 20px;
            border-radius: 8px;
            line-height: 1.5;
        }

        .success {
            background: #e5f7eb;
            color: #176b36;
        }

        .error {
            background: #fff0f0;
            color: #a32222;
        }

        .products-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            padding: 22px;
            border-radius: 10px;
            background: white;
            border: 1px solid #e9edf2;
        }

        .summary-card span {
            display: block;
            margin-bottom: 9px;
            color: #758397;
            font-size: 13px;
        }

        .summary-card strong {
            color: #102943;
            font-size: 28px;
        }

        .products-card {
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #e9edf2;
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,.035);
        }

        .products-card h2 {
            margin: 0 0 8px;
            color: #102943;
            font-size: 21px;
        }

        .section-description {
            margin: 0 0 22px;
            color: #8290a0;
            font-size: 13px;
            line-height: 1.5;
        }

        .product-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .product-form label {
            display: block;
            margin-bottom: 8px;
            color: #26364a;
            font-size: 13px;
            font-weight: bold;
        }

        .product-form input,
        .product-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dee8;
            border-radius: 7px;
            background: #fff;
            font: inherit;
            font-size: 14px;
        }

        .product-form textarea {
            min-height: 110px;
            resize: vertical;
        }

        .product-form input:focus,
        .product-form textarea:focus {
            outline: none;
            border-color: #c69b45;
            box-shadow: 0 0 0 3px rgba(198,155,69,.12);
        }

        .form-help {
            display: block;
            margin-top: 7px;
            color: #8995a4;
            font-size: 12px;
        }

        .product-button {
            display: inline-block;
            padding: 13px 20px;
            border: 0;
            border-radius: 7px;
            background: #c69b45;
            color: #102943;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .product-button:hover {
            background: #e2bd69;
        }

        .cancel-button {
            display: inline-block;
            padding: 13px 18px;
            border-radius: 7px;
            background: #e9edf2;
            color: #35465a;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .form-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .products-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .products-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .products-table th,
        .products-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9edf2;
            text-align: left;
            vertical-align: middle;
            font-size: 13px;
        }

        .products-table th {
            background: #f5f7fa;
            color: #526176;
            font-weight: bold;
        }

        .products-table td {
            color: #647487;
        }

        .product-thumb {
            width: 72px;
            height: 65px;
            border-radius: 7px;
            object-fit: cover;
            background: #f0f2f5;
        }

        .product-name {
            color: #102943;
            font-weight: bold;
        }

        .product-description {
            max-width: 260px;
            margin-top: 5px;
            color: #8995a4;
            line-height: 1.4;
        }

        .product-price {
            color: #a77c20 !important;
            font-weight: bold;
            white-space: nowrap;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .action-buttons a,
        .action-buttons button {
            display: inline-block;
            padding: 8px 11px;
            border: 0;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .edit-button {
            background: #205b8d;
        }

        .delete-button {
            background: #c53d3d;
        }

        .empty-products {
            padding: 35px 15px;
            color: #8290a0;
            text-align: center;
        }

        .current-image {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 10px;
            color: #758397;
            font-size: 12px;
        }

        .current-image img {
            width: 75px;
            height: 65px;
            border-radius: 6px;
            object-fit: cover;
        }

        .products-footer {
            margin-top: 35px;
            padding: 20px 0;
            border-top: 1px solid #e1e6ed;
            color: #8793a1;
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            .products-page {
                padding: 15px;
            }

            .products-header {
                padding: 22px 18px;
            }

            .products-header h1 {
                font-size: 22px;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions a {
                flex: 1;
                text-align: center;
            }

            .products-card {
                padding: 18px;
            }

            .product-form {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions .product-button,
            .form-actions .cancel-button {
                text-align: center;
                flex: 1;
            }
        }
    </style>
</head>

<body>

<div class="products-page">

    <header class="products-header">
        <div>
            <h1>Materials Shop</h1>
            <p>
                Welcome, <?= productEscape($adminName) ?>.
                Add, update and manage products displayed in your online shop.
            </p>
        </div>

        <div class="header-actions">
            <a href="index.php" class="light">Admin Dashboard</a>
            <a href="../shop.php" target="_blank" rel="noopener">View Shop</a>
        </div>
    </header>

    <?php if ($message !== ''): ?>
        <div class="notice success">
            <?= productEscape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice error">
            <?= productEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="products-summary">
        <div class="summary-card">
            <span>Total Products</span>
            <strong><?= count($products) ?></strong>
        </div>

        <div class="summary-card">
            <span>Product Images</span>
            <strong>
                <?= count(array_filter($products, fn($product) => !empty($product['image']))) ?>
            </strong>
        </div>
    </div>

    <section class="products-card" id="product-form">

        <h2>
            <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
        </h2>

        <p class="section-description">
            <?= $editProduct
                ? 'Update the product information below. Leave the image field empty to keep the current image.'
                : 'Enter the product details and upload a product image for your shop.' ?>
        </p>

        <form
            method="POST"
            enctype="multipart/form-data"
            class="product-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= productEscape($_SESSION['products_csrf']) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editProduct ? 'edit' : 'add' ?>"
            >

            <?php if ($editProduct): ?>
                <input
                    type="hidden"
                    name="product_id"
                    value="<?= (int) $editProduct['id'] ?>"
                >
            <?php endif; ?>

            <div class="form-group full">
                <label for="name">Product Name *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="255"
                    value="<?= productEscape($editProduct['name'] ?? '') ?>"
                    placeholder="Example: Waterproofing Membrane"
                    required
                >
            </div>

            <div class="form-group">
                <label for="price">Price (KSh) *</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0"
                    step="0.01"
                    value="<?= productEscape($editProduct['price'] ?? '') ?>"
                    placeholder="Example: 2500"
                    required
                >
            </div>

            <div class="form-group">
                <label for="image">Product Image</label>
                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <span class="form-help">JPG, PNG or WEBP. Maximum size: 5 MB.</span>

                <?php if ($editProduct && !empty($editProduct['image'])): ?>
                    <div class="current-image">
                        <img
                            src="<?= productEscape(productImageUrl($editProduct['image'])) ?>"
                            alt="Current product image"
                        >
                        <span>Current product image</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group full">
                <label for="description">Product Description</label>
                <textarea
                    id="description"
                    name="description"
                    placeholder="Describe the product, its uses and benefits..."
                ><?= productEscape($editProduct['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group full">
                <div class="form-actions">
                    <button type="submit" class="product-button">
                        <?= $editProduct ? 'Save Product Changes' : '+ Add Product' ?>
                    </button>

                    <?php if ($editProduct): ?>
                        <a href="products.php" class="cancel-button">
                            Cancel Editing
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </form>
    </section>

    <section class="products-card">

        <h2>All Products</h2>

        <p class="section-description">
            These are the products currently saved in your Materials Shop.
        </p>

        <div class="products-table-wrap">

            <table class="products-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Details</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($products)): ?>

                    <tr>
                        <td colspan="5">
                            <div class="empty-products">
                                <h3>No Products Yet</h3>
                                <p>Add your first product using the form above.</p>
                            </div>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($products as $product): ?>

                        <tr>
                            <td><?= (int) $product['id'] ?></td>

                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <img
                                        class="product-thumb"
                                        src="<?= productEscape(productImageUrl($product['image'])) ?>"
                                        alt="<?= productEscape($product['name']) ?>"
                                    >
                                <?php else: ?>
                                    No image
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="product-name">
                                    <?= productEscape($product['name']) ?>
                                </div>

                                <div class="product-description">
                                    <?= productEscape(
                                        mb_strimwidth(
                                            (string) $product['description'],
                                            0,
                                            110,
                                            '...'
                                        )
                                    ) ?>
                                </div>
                            </td>

                            <td class="product-price">
                                KSh <?= number_format((float) $product['price'], 2) ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <a
                                        href="products.php?edit=<?= (int) $product['id'] ?>#product-form"
                                        class="edit-button"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this product? This cannot be undone.');"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= productEscape($_SESSION['products_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int) $product['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-button"
                                        >
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </section>

    <footer class="products-footer">
        &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Portal.
    </footer>

</div>

</body>
</html>
