
<?php
session_start();

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $serviceName = trim($_POST["service_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");

    $imagePath = "";

    if ($serviceName === "") {
        $message = "Please enter the service name.";
        $messageType = "error";
    } else {

        // Upload service image
        if (
            isset($_FILES["service_image"]) &&
            $_FILES["service_image"]["error"] === UPLOAD_ERR_OK
        ) {

            $uploadDirectory = __DIR__ . "/../uploads/services/";

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0755, true);
            }

            $temporaryFile = $_FILES["service_image"]["tmp_name"];
            $fileSize = $_FILES["service_image"]["size"];
            $fileExtension = strtolower(
                pathinfo($_FILES["service_image"]["name"], PATHINFO_EXTENSION)
            );

            $allowedExtensions = ["jpg", "jpeg", "png", "webp"];
            $imageInfo = getimagesize($temporaryFile);

            if (
                in_array($fileExtension, $allowedExtensions) &&
                $imageInfo !== false &&
                $fileSize <= 5 * 1024 * 1024
            ) {

                $newFileName = bin2hex(random_bytes(16))
                    . "." . $fileExtension;

                $destination = $uploadDirectory . $newFileName;

                if (move_uploaded_file($temporaryFile, $destination)) {
                    $imagePath = "uploads/services/" . $newFileName;
                } else {
                    $message = "Unable to upload the service image.";
                    $messageType = "error";
                }

            } else {
                $message = "Please upload a valid JPG, PNG, or WEBP image under 5MB.";
                $messageType = "error";
            }
        }

        // Save service
        if ($message === "") {

            try {

                $sql = "INSERT INTO services
                        (name, description, image, price)
                        VALUES
                        (:name, :description, :image, :price)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ":name" => $serviceName,
                    ":description" => $description,
                    ":image" => $imagePath,
                    ":price" => ($price !== "" && is_numeric($price))
                        ? $price
                        : null
                ]);

                $message = "Service added successfully!";
                $messageType = "success";

            } catch (PDOException $e) {

                $message = "Could not save the service. Please check your services table columns.";
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Service | DenoFix Waterproof</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fa;
            color: #1f2937;
        }

        .admin-container {
            max-width: 850px;
            margin: 35px auto;
            padding: 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0;
            color: #12345a;
            font-size: 28px;
        }

        .back-link {
            background: #12345a;
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .message {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input,
        textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 15px;
            font-family: inherit;
        }

        textarea {
            min-height: 140px;
            resize: vertical;
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: #1684c7;
            box-shadow: 0 0 0 3px rgba(22,132,199,0.12);
        }

        .submit-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 6px;
            background: #1684c7;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #106ba3;
        }

        .help-text {
            color: #6b7280;
            font-size: 13px;
            margin-top: 7px;
        }

        @media (max-width: 600px) {
            .admin-container {
                margin: 15px auto;
                padding: 12px;
            }

            .form-card {
                padding: 20px;
            }

            .page-header h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="admin-container">

    <div class="page-header">
        <h1>Add New Service</h1>

        <a href="dashboard.php" class="back-link">
            Back to Dashboard
        </a>
    </div>

    <div class="form-card">

        <?php if ($message !== ""): ?>
            <div class="message <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label for="service_name">Service Name *</label>

                <input
                    type="text"
                    id="service_name"
                    name="service_name"
                    placeholder="Example: Roof Waterproofing"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Service Description</label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Describe the waterproofing service..."
                ></textarea>
            </div>

            <div class="form-group">
                <label for="price">Starting Price (KSh)</label>

                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0"
                    step="0.01"
                    placeholder="Example: 2500"
                >

                <p class="help-text">
                    Leave blank if the service requires a quotation.
                </p>
            </div>

            <div class="form-group">
                <label for="service_image">Service Image</label>

                <input
                    type="file"
                    id="service_image"
                    name="service_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <p class="help-text">
                    JPG, PNG, or WEBP. Maximum file size: 5MB.
                </p>
            </div>

            <button type="submit" class="submit-button">
                Save Service
            </button>

        </form>

    </div>

</div>

</body>
</html>
