
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function projectEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function projectImageUrl($path): string
{
    $path = trim((string)$path);

    if ($path === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }

    return '../' . ltrim($path, '/');
}

function deleteProjectImage(?string $path, string $uploadDirectory): void
{
    $path = ltrim(trim((string)$path), '/');

    if (strpos($path, 'uploads/projects/') !== 0) {
        return;
    }

    $file = $uploadDirectory . basename($path);

    if (is_file($file)) {
        unlink($file);
    }
}

function uploadProjectImage(array $file, string $uploadDirectory): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload failed. Please try again.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('The image must not exceed 5 MB.');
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

    if (!is_dir($uploadDirectory)) {
        if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new RuntimeException('Could not create the project image folder.');
        }
    }

    $fileName = 'project_' . bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDirectory . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the project image.');
    }

    return 'uploads/projects/' . $fileName;
}

$uploadDirectory = __DIR__ . '/../uploads/projects/';

if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

if (empty($_SESSION['projects_csrf'])) {
    $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

/*
|--------------------------------------------------------------------------
| Handle project actions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['projects_csrf']) ||
        !hash_equals($_SESSION['projects_csrf'], $token)
    ) {
        $error = 'Your security session has expired. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | Add project
        |--------------------------------------------------------------------------
        */

        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $newImagePath = null;

            try {
                if ($name === '' || strlen($name) > 255) {
                    throw new RuntimeException('Enter a project name of up to 255 characters.');
                }

                if (strlen($category) > 100) {
                    throw new RuntimeException('The category must not exceed 100 characters.');
                }

                $newImagePath = uploadProjectImage(
                    $_FILES['image'] ?? [],
                    $uploadDirectory
                );

                $stmt = $pdo->prepare(
                    'INSERT INTO projects (name, description, category, image)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $description,
                    $category,
                    $newImagePath
                ]);

                $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

                header('Location: projects.php?added=1');
                exit;

            } catch (Throwable $e) {
                if ($newImagePath !== null) {
                    deleteProjectImage($newImagePath, $uploadDirectory);
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Project add error: ' . $e->getMessage());
                    $error = 'Could not add the project. Please check your database.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Edit project
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'edit') {
            $projectId = filter_var(
                $_POST['project_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $name = trim($_POST['name'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $newImagePath = null;

            try {
                if (!$projectId) {
                    throw new RuntimeException('Invalid project.');
                }

                if ($name === '' || strlen($name) > 255) {
                    throw new RuntimeException('Enter a valid project name.');
                }

                if (strlen($category) > 100) {
                    throw new RuntimeException('The category must not exceed 100 characters.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, image FROM projects WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$projectId]);
                $existingProject = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$existingProject) {
                    throw new RuntimeException('Project not found.');
                }

                $newImagePath = uploadProjectImage(
                    $_FILES['image'] ?? [],
                    $uploadDirectory
                );

                if ($newImagePath !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE projects
                         SET name = ?, description = ?, category = ?, image = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        $category,
                        $newImagePath,
                        $projectId
                    ]);

                    deleteProjectImage(
                        $existingProject['image'] ?? '',
                        $uploadDirectory
                    );
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE projects
                         SET name = ?, description = ?, category = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        $category,
                        $projectId
                    ]);
                }

                $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

                header('Location: projects.php?edited=1');
                exit;

            } catch (Throwable $e) {
                if ($newImagePath !== null) {
                    deleteProjectImage($newImagePath, $uploadDirectory);
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Project edit error: ' . $e->getMessage());
                    $error = 'Could not update the project.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Delete project
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'delete') {
            $projectId = filter_var(
                $_POST['project_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            try {
                if (!$projectId) {
                    throw new RuntimeException('Invalid project.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, image FROM projects WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$projectId]);
                $project = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$project) {
                    throw new RuntimeException('Project not found.');
                }

                $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
                $stmt->execute([$projectId]);

                deleteProjectImage(
                    $project['image'] ?? '',
                    $uploadDirectory
                );

                $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

                header('Location: projects.php?deleted=1');
                exit;

            } catch (Throwable $e) {
                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Project delete error: ' . $e->getMessage());
                    $error = 'Could not delete this project. It may be linked to an order or another record.';
                }
            }
        } else {
            $error = 'Invalid project action.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
*/

if (isset($_GET['added'])) {
    $message = 'Project added successfully.';
} elseif (isset($_GET['edited'])) {
    $message = 'Project updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Project deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| Load project being edited
|--------------------------------------------------------------------------
*/

$editProject = null;

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, description, category, image
                 FROM projects
                 WHERE id = ?
                 LIMIT 1'
            );

            $stmt->execute([$editId]);
            $editProject = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$editProject) {
                $error = 'The selected project was not found.';
            }
        } catch (PDOException $e) {
            error_log('Project edit loading error: ' . $e->getMessage());
            $error = 'Could not load the selected project.';
        }
    } else {
        $error = 'Invalid project ID.';
    }
}

/*
|--------------------------------------------------------------------------
| Load all projects
|--------------------------------------------------------------------------
*/

$projects = [];

try {
    $stmt = $pdo->query(
        'SELECT id, name, description, category, image
         FROM projects
         ORDER BY id DESC'
    );

    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Projects loading error: ' . $e->getMessage());
    $error = 'Could not load projects. Please check your projects table.';
}

$totalProjects = count($projects);
$projectsWithPhotos = count(array_filter(
    $projects,
    fn($project) => !empty($project['image'])
));

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects | DenoFix Waterproof</title>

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

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 255px;
            flex-shrink: 0;
            background: #0b2038;
            color: #fff;
            padding: 25px 16px;
        }

        .brand {
            padding: 0 12px 25px;
            border-bottom: 1px solid rgba(255,255,255,.12);
            margin-bottom: 22px;
        }

        .brand strong {
            display: block;
            color: #fff;
            font-size: 21px;
            letter-spacing: .5px;
        }

        .brand span {
            display: block;
            margin-top: 6px;
            color: #d1aa4e;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .sidebar-label {
            margin: 20px 12px 10px;
            color: #91a4b9;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: block;
            padding: 12px 13px;
            margin: 4px 0;
            border-radius: 7px;
            color: #dce5ef;
            text-decoration: none;
            font-size: 13px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1b3d5d;
            color: #e7c36e;
        }

        .sidebar a.logout {
            margin-top: 25px;
            color: #ffb5b5;
        }

        .main-area {
            min-width: 0;
            flex: 1;
        }

        .topbar {
            min-height: 72px;
            padding: 15px 30px;
            background: #fff;
            border-bottom: 1px solid #e8edf2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .topbar h2 {
            margin: 0;
            color: #102943;
            font-size: 18px;
        }

        .topbar span {
            color: #758397;
            font-size: 13px;
        }

        .mobile-menu {
            display: none;
            border: 0;
            background: #0b2038;
            color: #fff;
            padding: 9px 12px;
            border-radius: 6px;
            cursor: pointer;
        }

        .projects-page {
            max-width: 1450px;
            margin: auto;
            padding: 30px;
        }

        .projects-header {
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

        .projects-header h1 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .projects-header p {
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

        .projects-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            padding: 22px;
            border: 1px solid #e9edf2;
            border-radius: 10px;
            background: white;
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

        .projects-card {
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #e9edf2;
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,.035);
        }

        .projects-card h2 {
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

        .project-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .project-form label {
            display: block;
            margin-bottom: 8px;
            color: #26364a;
            font-size: 13px;
            font-weight: bold;
        }

        .project-form input,
        .project-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dee8;
            border-radius: 7px;
            background: white;
            font: inherit;
            font-size: 14px;
        }

        .project-form textarea {
            min-height: 120px;
            resize: vertical;
        }

        .project-form input:focus,
        .project-form textarea:focus {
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

        .project-button {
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

        .project-button:hover {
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

        .current-image {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 12px;
            color: #758397;
            font-size: 12px;
        }

        .current-image img {
            width: 85px;
            height: 65px;
            border-radius: 7px;
            object-fit: cover;
        }

        .projects-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .projects-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .projects-table th,
        .projects-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9edf2;
            text-align: left;
            vertical-align: middle;
            font-size: 13px;
        }

        .projects-table th {
            background: #f5f7fa;
            color: #526176;
            font-weight: bold;
        }

        .projects-table td {
            color: #647487;
        }

        .project-thumb {
            width: 85px;
            height: 65px;
            border-radius: 7px;
            object-fit: cover;
            background: #f0f2f5;
        }

        .project-name {
            color: #102943;
            font-weight: bold;
        }

        .project-description {
            max-width: 270px;
            margin-top: 5px;
            color: #8995a4;
            line-height: 1.5;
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

        .empty-projects {
            padding: 35px 15px;
            color: #8290a0;
            text-align: center;
        }

        .projects-footer {
            margin-top: 35px;
            padding: 20px 0;
            border-top: 1px solid #e1e6ed;
            color: #8793a1;
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .admin-layout {
                display: block;
            }

            .sidebar {
                display: none;
                width: 100%;
            }

            .sidebar.open {
                display: block;
            }

            .mobile-menu {
                display: inline-block;
            }

            .topbar {
                padding: 14px 18px;
            }

            .projects-page {
                padding: 20px;
            }
        }

        @media (max-width: 600px) {
            .projects-page {
                padding: 14px;
            }

            .projects-header {
                padding: 22px 18px;
            }

            .projects-header h1 {
                font-size: 22px;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions a {
                flex: 1;
                text-align: center;
            }

            .projects-card {
                padding: 18px;
            }

            .project-form {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions .project-button,
            .form-actions .cancel-button {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <aside class="sidebar" id="adminSidebar">
        <div class="brand">
            <strong>DenoFix</strong>
            <span>FLOORING & WATERPROOFING</span>
        </div>

        <div class="sidebar-label">Main Menu</div>

        <a href="index.php">Dashboard</a>

        <div class="sidebar-label">Website Management</div>

        <a href="services.php">Services</a>
        <a href="projects.php" class="active">Projects Portfolio</a>
        <a href="products.php">Products</a>
        <a href="media.php">Media Library</a>

        <div class="sidebar-label">Customer Management</div>

        <a href="reviews.php">Customer Reviews</a>
        <a href="quotes.php">Quote Requests</a>
        <a href="orders.php">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="messages.php">Contact Messages</a>

        <div class="sidebar-label">Settings</div>

        <a href="settings.php">Website Settings</a>
        <a href="../index.php" target="_blank" rel="noopener">View Website</a>
        <a href="logout.php" class="logout">Logout</a>
    </aside>

    <div class="main-area">

        <div class="topbar">
            <div>
                <button type="button" class="mobile-menu" onclick="toggleAdminMenu()">
                    Menu
                </button>
                <h2>Projects Management</h2>
            </div>

            <span>Welcome, <?= projectEscape($adminName) ?></span>
        </div>

        <div class="projects-page">

            <header class="projects-header">
                <div>
                    <h1>Projects Portfolio</h1>
                    <p>Manage completed waterproofing and flooring projects.</p>
                </div>

                <div class="header-actions">
                    <a href="../projects.php" target="_blank" rel="noopener">
                        View Portfolio
                    </a>
                </div>
            </header>

            <?php if ($message !== ''): ?>
                <div class="notice success">
                    <?= projectEscape($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="notice error">
                    <?= projectEscape($error) ?>
                </div>
            <?php endif; ?>

            <div class="projects-summary">
                <div class="summary-card">
                    <span>Total Projects</span>
                    <strong><?= $totalProjects ?></strong>
                </div>

                <div class="summary-card">
                    <span>Projects With Photos</span>
                    <strong><?= $projectsWithPhotos ?></strong>
                </div>
            </div>

            <section class="projects-card" id="project-form">

                <h2><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h2>

                <p class="section-description">
                    <?= $editProject
                        ? 'Update the project details. Leave the image field empty to keep the existing photo.'
                        : 'Add a completed project to showcase your waterproofing and flooring work.' ?>
                </p>

                <form method="POST" enctype="multipart/form-data" class="project-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= projectEscape($_SESSION['projects_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editProject ? 'edit' : 'add' ?>"
                    >

                    <?php if ($editProject): ?>
                        <input
                            type="hidden"
                            name="project_id"
                            value="<?= (int)$editProject['id'] ?>"
                        >
                    <?php endif; ?>

                    <div class="form-group full">
                        <label for="name">Project Name *</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="255"
                            placeholder="Example: Roof Waterproofing - Nairobi"
                            value="<?= projectEscape($editProject['name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="category">Project Category</label>
                        <input
                            type="text"
                            id="category"
                            name="category"
                            maxlength="100"
                            placeholder="Example: Roof Waterproofing"
                            value="<?= projectEscape($editProject['category'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="image">Project Photo</label>
                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >
                        <span class="form-help">
                            JPG, PNG or WEBP. Maximum size: 5 MB.
                        </span>

                        <?php if ($editProject && !empty($editProject['image'])): ?>
                            <div class="current-image">
                                <img
                                    src="<?= projectEscape(projectImageUrl($editProject['image'])) ?>"
                                    alt="Current project photo"
                                >
                                <span>Current project photo</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group full">
                        <label for="description">Project Description</label>
                        <textarea
                            id="description"
                            name="description"
                            placeholder="Describe the work completed, materials used and results..."
                        ><?= projectEscape($editProject['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group full">
                        <div class="form-actions">
                            <button type="submit" class="project-button">
                                <?= $editProject ? 'Save Project Changes' : '+ Add Project' ?>
                            </button>

                            <?php if ($editProject): ?>
                                <a href="projects.php" class="cancel-button">
                                    Cancel Editing
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                </form>
            </section>

            <section class="projects-card">

                <h2>All Projects</h2>

                <p class="section-description">
                    Manage the projects saved in your DenoFix portfolio.
                </p>

                <div class="projects-table-wrap">

                    <table class="projects-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Photo</th>
                                <th>Project Details</th>
                                <th>Category</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($projects)): ?>

                            <tr>
                                <td colspan="5">
                                    <div class="empty-projects">
                                        <h3>No Projects Yet</h3>
                                        <p>Add your first completed project using the form above.</p>
                                    </div>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($projects as $project): ?>
                                <tr>
                                    <td><?= (int)$project['id'] ?></td>

                                    <td>
                                        <?php if (!empty($project['image'])): ?>
                                            <img
                                                class="project-thumb"
                                                src="<?= projectEscape(projectImageUrl($project['image'])) ?>"
                                                alt="<?= projectEscape($project['name']) ?>"
                                            >
                                        <?php else: ?>
                                            No photo
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="project-name">
                                            <?= projectEscape($project['name']) ?>
                                        </div>

                                        <div class="project-description">
                                            <?php
                                            $description = (string)($project['description'] ?? '');
                                            echo projectEscape(
                                                strlen($description) > 120
                                                    ? substr($description, 0, 120) . '...'
                                                    : $description
                                            );
                                            ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= projectEscape($project['category'] ?: '—') ?>
                                    </td>

                                    <td>
                                        <div class="action-buttons">

                                            <a
                                                href="projects.php?edit=<?= (int)$project['id'] ?>#project-form"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this project permanently?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= projectEscape($_SESSION['projects_csrf']) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="project_id"
                                                    value="<?= (int)$project['id'] ?>"
                                                >

                                                <button type="submit" class="delete-button">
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

            <footer class="projects-footer">
                &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Portal.
            </footer>

        </div>
    </div>
</div>

<script>
function toggleAdminMenu() {
    document.getElementById('adminSidebar').classList.toggle('open');
}
</script>

</body>
</html>
