
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
 * Use your existing admin authentication.
 * This prevents customers from accessing this page.
 */
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/database.php";

$pageTitle = "Add Product | DenoFix Waterproof";

$successMessage = "";
$errorMessage = "";

$productName = "";
$productDescription = "";
$productPrice = "";
$featured = 0;

/* Create a CSRF token */
if (empty($_SESSION["add_product_csrf"])) {
    $_SESSION["add_product_csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["add_product_csrf"]) ||
        !hash_equals($_SESSION["add_product_csrf"], $token)
    ) {
        $errorMessage = "Invalid request. Please refresh the page.";
    } else {

        $productName = trim($_POST["name"] ?? "");
        $productDescription = trim($_POST["description"] ?? "");
        $productPrice = trim($_POST["price"] ?? "");
        $featured = isset($_POST["featured"]) ? 1 : 0;

        if ($productName === "") {
            $errorMessage = "Please enter the product name.";
        } elseif (strlen($productName) > 255) {
            $errorMessage = "Product name is too long.";
        } elseif (
            $productPrice === "" ||
            !is_numeric($productPrice) ||
            (float) $productPrice < 0
        ) {
            $errorMessage = "Please enter a valid product price.";
        } elseif ((float) $productPrice > 99999999.99) {
            $errorMessage = "The product price is too high.";
        }

        $imagePath = null;

        /*
         * Handle product image upload.
         */
        if (
            $errorMessage === "" &&
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                $errorMessage = "The image upload failed.";
            } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
                $errorMessage = "Image must not exceed 5 MB.";
            } else {

                $temporaryFile = $_FILES["image"]["tmp_name"];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($temporaryFile);

                $allowedImages = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/webp" => "webp"
                ];

                if (!array_key_exists($mimeType, $allowedImages)) {
                    $errorMessage = "Upload a JPG, PNG or WEBP image.";
                } else {

                    $uploadDirectory = __DIR__ . "/../uploads/products/";

                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)
                    ) {
                        $errorMessage = "Could not create the upload folder.";
                    } else {

                        $fileName = bin2hex(random_bytes(16))
                            . "." . $allowedImages[$mimeType];

                        $destination = $uploadDirectory . $fileName;

                        if (
                            move_uploaded_file(
                                $temporaryFile,
                                $destination
                            )
                        ) {
                            $imagePath = "uploads/products/" . $fileName;
                        } else {
                            $errorMessage = "Could not save the product image.";
                        }
                    }
                }
            }
        }

        /*
         * Save product to database.
         */
        if ($errorMessage === "") {

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                    (name, description, price, image, featured)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $productName,
                    $productDescription,
                    (float) $productPrice,
                    $imagePath,
                    $featured
                ]);

                $successMessage = "Product added successfully!";

                $productName = "";
                $productDescription = "";
                $productPrice = "";
                $featured = 0;

                $_SESSION["add_product_csrf"] =
                    bin2hex(random_bytes(32));

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errorMessage = "Could not save the product. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fa;
            color: #263449;
        }

        .admin-page-header {
            background: #12345a;
            color: #fff;
            padding: 22px 30px;
        }

        .admin-page-header h1 {
            margin: 0;
            font-size: 25px;
        }

        .admin-page-header p {
            margin: 8px 0 0;
            color: #d8e5f3;
        }

        .add-product-container {
            max-width: 900px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .add-product-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        }

        .add-product-card h2 {
            color: #12345a;
            margin-top: 0;
        }

        .add-product-form label {
            display: block;
            font-weight: 600;
            margin: 18px 0 8px;
        }

        .add-product-form input[type="text"],
        .add-product-form input[type="number"],
        .add-product-form textarea,
        .add-product-form input[type="file"] {
            width: 100%;
            padding: 13px;
            border: 1px solid #d5dce5;
            border-radius: 7px;
            font: inherit;
            background: #fff;
        }

        .add-product-form textarea {
            resize: vertical;
        }

        .add-product-form input:focus,
        .add-product-form textarea:focus {
            outline: none;
            border-color: #0879c9;
        }

        .featured-option {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }

        .featured-option label {
            margin: 0;
        }

        .featured-option input {
            width: 18px;
            height: 18px;
        }

        .image-help {
            color: #64748b;
            font-size: 13px;
            margin-top: 8px;
        }

        .add-product-button {
            display: block;
            width: 100%;
            margin-top: 25px;
            padding: 15px;
            background: #0879c9;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .add-product-button:hover {
            background: #075d9b;
        }

        .product-success {
            padding: 14px;
            background: #e3f7e9;
            color: #176b36;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .product-error {
            padding: 14px;
            background: #ffe7e7;
            color: #a32222;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .admin-back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #0879c9;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .add-product-card {
                padding: 20px;
            }

            .add-product-container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .admin-page-header {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header class="admin-page-header">
    <h1>DenoFix Waterproof</h1>
    <p>Admin Panel — Add Product</p>
</header>

<main class="add-product-container">

    <a href="dashboard.php" class="admin-back-link">
        &larr; Back to Admin Dashboard
    </a>

    <div class="add-product-card">

        <h2>Add New Product</h2>

        <p>
            Enter the product information below.
            Products will appear in your Materials Shop.
        </p>

        <?php if ($successMessage !== ""): ?>
            <div class="product-success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ""): ?>
            <div class="product-error">
                <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="add-product.php"
            enctype="multipart/form-data"
            class="add-product-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION["add_product_csrf"]
                ); ?>"
            >

            <label for="name">Product Name</label>

            <input
                type="text"
                id="name"
                name="name"
                maxlength="255"
                value="<?php echo htmlspecialchars($productName); ?>"
                placeholder="Enter product name"
                required
            >

            <label for="description">Product Description</label>

            <textarea
                id="description"
                name="description"
                rows="5"
                placeholder="Describe the product..."
            ><?php echo htmlspecialchars($productDescription); ?></textarea>

            <label for="price">Price (KSh)</label>

            <input
                type="number"
                id="price"
                name="price"
                min="0"
                max="99999999.99"
                step="0.01"
                value="<?php echo htmlspecialchars($productPrice); ?>"
                placeholder="Enter product price"
                required
            >

            <label for="image">Product Image</label>

            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <p class="image-help">
                Accepted formats: JPG, PNG and WEBP.
                Maximum file size: 5 MB.
            </p>

            <div class="featured-option">

                <input
                    type="checkbox"
                    id="featured"
                    name="featured"
                    value="1"
                    <?php echo $featured ? "checked" : ""; ?>
                >

                <label for="featured">
                    Mark this product as featured
                </label>

            </div>

            <button type="submit" class="add-product-button">
                Save Product
            </button>

        </form>

    </div>

</main>

</body>
</html>
