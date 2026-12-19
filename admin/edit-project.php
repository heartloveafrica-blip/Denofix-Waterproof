
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Edit Project';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| Get project ID
|--------------------------------------------------------------------------
*/

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId) {
    header('Location: projects.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Check project table
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);

    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        header('Location: projects.php');
        exit;
    }

} catch (PDOException $e) {
    die('Unable to load project. Please check your projects table.');
}

/*
|--------------------------------------------------------------------------
| Helper to safely read existing database columns
|--------------------------------------------------------------------------
*/

function projectField(array $project, array $possibleNames, string $default = ''): string
{
    foreach ($possibleNames as $name) {
        if (array_key_exists($name, $project)) {
            return (string) $project[$name];
        }
    }

    return $default;
}

$title = projectField($project, ['title', 'name', 'project_name']);
$description = projectField($project, ['description', 'details', 'content']);
$location = projectField($project, ['location', 'address']);
$image = projectField($project, ['image', 'image_url', 'featured_image']);
$status = projectField($project, ['status'], 'published');

/*
|--------------------------------------------------------------------------
| Update project
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $status = trim($_POST['status'] ?? 'published');

    $allowedStatuses = ['published', 'draft', 'active', 'inactive'];

    if ($title === '') {
        $error = 'Project title is required.';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = 'Invalid project status.';
    } else {

        try {

            $columns = $pdo->query("SHOW COLUMNS FROM projects")
                           ->fetchAll(PDO::FETCH_COLUMN);

            $updates = [];
            $values = [];

            $titleColumn = null;

            foreach (['title', 'name', 'project_name'] as $column) {
                if (in_array($column, $columns, true)) {
                    $titleColumn = $column;
                    break;
                }
            }

            if (!$titleColumn) {
                throw new RuntimeException('Project title column not found.');
            }

            $updates[] = "`$titleColumn` = ?";
            $values[] = $title;

            foreach ([
                'description' => ['description', 'details', 'content'],
                'location' => ['location', 'address'],
                'status' => ['status']
            ] as $value => $possibleColumns) {

                foreach ($possibleColumns as $column) {
                    if (in_array($column, $columns, true)) {
                        $updates[] = "`$column` = ?";
                        $values[] = $$value;
                        break;
                    }
                }
            }

            /*
             * Upload a new project image if selected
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

                $uploadDirectory = __DIR__ . '/../uploads/projects/';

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

                foreach (['image', 'image_url', 'featured_image'] as $column) {
                    if (in_array($column, $columns, true)) {
                        $imageColumn = $column;
                        break;
                    }
                }

                if ($imageColumn) {
                    $updates[] = "`$imageColumn` = ?";
                    $values[] = 'uploads/projects/' . $newImage;
                    $image = 'uploads/projects/' . $newImage;
                }
            }

            $values[] = $projectId;

            $sql = "UPDATE projects SET "
                 . implode(', ', $updates)
                 . " WHERE id = ?";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            $success = 'Project updated successfully.';

            /*
             * Reload saved project
             */

            $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);

            $title = projectField($project, ['title', 'name', 'project_name']);
            $description = projectField($project, ['description', 'details', 'content']);
            $location = projectField($project, ['location', 'address']);
            $image = projectField($project, ['image', 'image_url', 'featured_image']);
            $status = projectField($project, ['status'], 'published');

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

function editProjectEscape($value): string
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

    <title>Edit Project | DenoFix Waterproof</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .edit-project-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
        }

        .edit-project-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.08);
        }

        .edit-project-card label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        .edit-project-card input,
        .edit-project-card textarea,
        .edit-project-card select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .edit-project-card textarea {
            min-height: 150px;
            resize: vertical;
        }

        .edit-project-card button {
            margin-top: 22px;
            padding: 12px 22px;
            background: #087f5b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .edit-project-card button:hover {
            background: #066747;
        }

        .project-current-image {
            max-width: 250px;
            max-height: 180px;
            display: block;
            margin-top: 12px;
            border-radius: 8px;
            object-fit: cover;
        }

        .project-message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .project-success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .project-error {
            background: #f8d7da;
            color: #842029;
        }

        .project-back {
            display: inline-block;
            margin-bottom: 20px;
            color: #087f5b;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="edit-project-container">

    <a href="projects.php" class="project-back">
        ← Back to Projects
    </a>

    <div class="edit-project-card">

        <h1>Edit Project</h1>

        <?php if ($success): ?>
            <div class="project-message project-success">
                <?= editProjectEscape($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="project-message project-error">
                <?= editProjectEscape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label for="title">Project Title</label>

            <input
                type="text"
                id="title"
                name="title"
                value="<?= editProjectEscape($title) ?>"
                required
            >

            <label for="description">Project Description</label>

            <textarea
                id="description"
                name="description"
            ><?= editProjectEscape($description) ?></textarea>

            <label for="location">Project Location</label>

            <input
                type="text"
                id="location"
                name="location"
                value="<?= editProjectEscape($location) ?>"
            >

            <label for="status">Project Status</label>

            <select id="status" name="status">

                <?php foreach (['published', 'draft', 'active', 'inactive'] as $option): ?>

                    <option
                        value="<?= editProjectEscape($option) ?>"
                        <?= $status === $option ? 'selected' : '' ?>
                    >
                        <?= ucfirst($option) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="image">Change Project Image</label>

            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
            >

            <?php if ($image): ?>

                <p>Current project image:</p>

                <img
                    src="../<?= editProjectEscape(ltrim($image, '/')) ?>"
                    alt="Current project image"
                    class="project-current-image"
                >

            <?php endif; ?>

            <button type="submit">
                Save Project Changes
            </button>

        </form>

    </div>

</div>

<script src="../assets/js/admin.js"></script>

</body>
</html>
