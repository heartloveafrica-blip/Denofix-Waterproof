
<?php
session_start();

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $projectName = trim($_POST["project_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $completionDate = $_POST["completion_date"] ?? "";

    $imagePath = "";

    if ($projectName === "") {
        $message = "Please enter the project name.";
        $messageType = "error";
    } else {

        // Handle project image upload
        if (
            isset($_FILES["project_image"]) &&
            $_FILES["project_image"]["error"] === UPLOAD_ERR_OK
        ) {

            $uploadDirectory = __DIR__ . "/../uploads/projects/";

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0755, true);
            }

            $fileName = $_FILES["project_image"]["name"];
            $fileSize = $_FILES["project_image"]["size"];
            $temporaryFile = $_FILES["project_image"]["tmp_name"];

            $fileExtension = strtolower(
                pathinfo($fileName, PATHINFO_EXTENSION)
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
                    $imagePath = "uploads/projects/" . $newFileName;
                } else {
                    $message = "Unable to upload the project image.";
                    $messageType = "error";
                }

            } else {
                $message = "Upload a valid JPG, PNG, or WEBP image under 5MB.";
                $messageType = "error";
            }
        }

        // Save project into database
        if ($message === "") {

            try {

                $sql = "INSERT INTO projects
                        (title, description, image, location, completion_date)
                        VALUES
                        (:title, :description, :image, :location, :completion_date)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ":title" => $projectName,
                    ":description" => $description,
                    ":image" => $imagePath,
                    ":location" => $location,
                    ":completion_date" => $completionDate ?: null
                ]);

                $message = "Project added successfully!";
                $messageType = "success";

            } catch (PDOException $e) {

                $message = "Could not save the project. Please check your projects table.";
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

    <title>Add Project | DenoFix Admin</title>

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
        <h1>Add New Project</h1>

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
                <label for="project_name">Project Name *</label>

                <input
                    type="text"
                    id="project_name"
                    name="project_name"
                    placeholder="Example: Roof Waterproofing - Nairobi"
                    required
                >
            </div>

            <div class="form-group">
                <label for="location">Project Location</label>

                <input
                    type="text"
                    id="location"
                    name="location"
                    placeholder="Example: Nairobi, Kenya"
                >
            </div>

            <div class="form-group">
                <label for="description">Project Description</label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Describe the waterproofing work completed..."
                ></textarea>
            </div>

            <div class="form-group">
                <label for="completion_date">Completion Date</label>

                <input
                    type="date"
                    id="completion_date"
                    name="completion_date"
                >
            </div>

            <div class="form-group">
                <label for="project_image">Project Image</label>

                <input
                    type="file"
                    id="project_image"
                    name="project_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <p class="help-text">
                    JPG, PNG, or WEBP. Maximum file size: 5MB.
                </p>
            </div>

            <button type="submit" class="submit-button">
                Save Project
            </button>

        </form>

    </div>

</div>

</body>
</html>
