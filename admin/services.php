
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['services_csrf'])) {
    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

function serviceAdminEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function serviceAdminImageUrl($path): string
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

$uploadDirectory = __DIR__ . '/../uploads/services/';

function uploadServiceImage(string $uploadDirectory): ?string
{
    if (!isset($_FILES['image']) ||
        $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must not exceed 5 MB.');
    }

    $imageInfo = getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new RuntimeException('Please select a valid image.');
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
            throw new RuntimeException('Could not create the services upload folder.');
        }
    }

    $filename = 'service_' . bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . $filename)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'uploads/services/' . $filename;
}

function deleteServiceImage(?string $path, string $uploadDirectory): void
{
    $path = ltrim(trim((string)$path), '/');

    if ($path === '' || strpos($path, 'uploads/services/') !== 0) {
        return;
    }

    $filename = basename($path);
    $file = $uploadDirectory . $filename;

    if (is_file($file)) {
        unlink($file);
    }
}

/* Handle form submissions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['services_csrf']) ||
        !hash_equals($_SESSION['services_csrf'], $token)
    ) {
        $error = 'Your security session has expired. Refresh and try again.';
    } else {

        /* Delete service */
        if (isset($_POST['delete_service'])) {

            $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);

            try {
                if (!$deleteId) {
                    throw new RuntimeException('Invalid service selected.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, image FROM services WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$deleteId]);
                $service = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$service) {
                    throw new RuntimeException('The selected service was not found.');
                }

                $stmt = $pdo->prepare('DELETE FROM services WHERE id = ?');
                $stmt->execute([$deleteId]);

                deleteServiceImage($service['image'] ?? '', $uploadDirectory);

                $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

                header('Location: services.php?deleted=1');
                exit;

            } catch (Throwable $e) {
                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Service deletion error: ' . $e->getMessage());
                    $error = 'Unable to delete this service. It may be linked to other records.';
                }
            }

        } else {

            /* Add or edit service */
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $featured = (string)($_POST['featured'] ?? '1');
            $newImagePath = null;

            try {
                if ($name === '') {
                    throw new RuntimeException('Please enter the service name.');
                }

                if (strlen($name) > 255) {
                    throw new RuntimeException('Service name must not exceed 255 characters.');
                }

                if (!in_array($featured, ['0', '1'], true)) {
                    throw new RuntimeException('Please select a valid display option.');
                }

                $newImagePath = uploadServiceImage($uploadDirectory);

                if ($id) {

                    $stmt = $pdo->prepare(
                        'SELECT id, image FROM services WHERE id = ? LIMIT 1'
                    );
                    $stmt->execute([$id]);
                    $existingService = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$existingService) {
                        throw new RuntimeException('The selected service was not found.');
                    }

                    $imagePath = $newImagePath ?? $existingService['image'];

                    $stmt = $pdo->prepare(
                        'UPDATE services
                         SET name = ?, description = ?, image = ?, featured = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        $imagePath,
                        (int)$featured,
                        $id
                    ]);

                    if ($newImagePath !== null) {
                        deleteServiceImage($existingService['image'] ?? '', $uploadDirectory);
                    }

                    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

                    header('Location: services.php?updated=1');
                    exit;

                } else {

                    $stmt = $pdo->prepare(
                        'INSERT INTO services (name, description, image, featured)
                         VALUES (?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $name,
                        $description,
                        $newImagePath,
                        (int)$featured
                    ]);

                    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

                    header('Location: services.php?added=1');
                    exit;
                }

            } catch (Throwable $e) {

                if ($newImagePath !== null) {
                    deleteServiceImage($newImagePath, $uploadDirectory);
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Service save error: ' . $e->getMessage());
                    $error = 'Could not save the service. Please check the database.';
                }
            }
        }
    }
}

/* Notifications */
if (isset($_GET['added'])) {
    $message = 'Service added successfully.';
} elseif (isset($_GET['updated'])) {
    $message = 'Service updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Service deleted successfully.';
}

/* Load selected service */
$editService = null;

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, description, image, featured
                 FROM services WHERE id = ? LIMIT 1'
            );
            $stmt->execute([$editId]);
            $editService = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$editService) {
                $error = 'The selected service could not be found.';
            }
        } catch (PDOException $e) {
            error_log('Service edit loading error: ' . $e->getMessage());
            $error = 'Could not load the selected service.';
        }
    } else {
        $error = 'Invalid service ID.';
    }
}

/* Load services */
$services = [];

try {
    $stmt = $pdo->query(
        'SELECT id, name, description, image, featured
         FROM services ORDER BY id DESC'
    );
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Services loading error: ' . $e->getMessage());
    $error = 'Could not load services. Please check your database table.';
}

$featuredCount = 0;

foreach ($services as $service) {
    if ((int)$service['featured'] === 1) {
        $featuredCount++;
    }
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Services | DenoFix Waterproof</title>

<style>
*{box-sizing:border-box}
body{margin:0;background:#f3f5f8;color:#26364a;font-family:Arial,sans-serif}
a{text-decoration:none}

.sidebar{
    position:fixed;top:0;left:0;bottom:0;width:255px;
    padding:25px 16px;overflow-y:auto;background:#0b2038;color:#fff;
    z-index:1000;transition:transform .25s
}
.brand{padding:5px 12px 25px;border-bottom:1px solid #30445a;margin-bottom:20px}
.brand h2{margin:0;color:#e0bd63;font-size:21px}
.brand p{margin:7px 0 0;color:#b9c7d7;font-size:11px;letter-spacing:2px}
.nav-label{padding:12px;color:#8fa2b8;font-size:10px;font-weight:bold;letter-spacing:1.5px}
.nav-menu{display:flex;flex-direction:column;gap:5px}
.nav-menu a{display:flex;gap:13px;padding:12px;border-radius:7px;color:#d5dfeb;font-size:13px}
.nav-menu a:hover,.nav-menu a.active{background:#193b5c;color:#e0bd63}
.nav-icon{width:22px;text-align:center;font-size:17px}
.sidebar-bottom{margin-top:25px;padding-top:15px;border-top:1px solid #30445a}
.admin-main{margin-left:255px;min-height:100vh}
.topbar{height:75px;padding:15px 30px;background:#fff;border-bottom:1px solid #e8edf2;display:flex;align-items:center;justify-content:space-between}
.topbar h1{margin:0;color:#102943;font-size:20px}
.admin-user{display:flex;align-items:center;gap:12px;color:#607087;font-size:13px}
.avatar{width:38px;height:38px;border-radius:50%;background:#f7efd9;color:#967020;display:grid;place-items:center;font-weight:bold}
.menu-toggle{display:none;border:0;background:#0b2038;color:white;padding:9px 12px;border-radius:6px;font-size:20px}
.page-content{max-width:1500px;margin:auto;padding:30px}
.page-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:18px;padding:27px;margin-bottom:25px;border-radius:12px;background:linear-gradient(120deg,#0b2038,#173b5d);color:white}
.page-header h2{margin:0 0 8px;font-size:25px}
.page-header p{margin:0;color:#d2deea;line-height:1.5}
.header-actions{display:flex;gap:10px;flex-wrap:wrap}
.header-actions a{padding:11px 16px;border-radius:7px;background:#d1aa4e;color:#102943;font-size:13px;font-weight:bold}
.header-actions a.light{background:white}
.notice{padding:14px 17px;margin-bottom:20px;border-radius:8px;line-height:1.5}
.success{background:#e5f7eb;color:#176b36}
.error{background:#fff0f0;color:#a32222}
.summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:24px}
.summary-card{padding:22px;border:1px solid #e9edf2;border-radius:10px;background:white}
.summary-card span{display:block;margin-bottom:9px;color:#758397;font-size:13px}
.summary-card strong{color:#102943;font-size:28px}
.panel{padding:25px;margin-bottom:25px;border:1px solid #e9edf2;border-radius:12px;background:white;box-shadow:0 4px 15px rgba(0,0,0,.035)}
.panel h2{margin:0 0 8px;color:#102943;font-size:21px}
.panel-description{margin:0 0 22px;color:#8290a0;font-size:13px;line-height:1.5}
.service-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.form-group.full{grid-column:1/-1}
.service-form label{display:block;margin-bottom:8px;color:#26364a;font-size:13px;font-weight:bold}
.service-form input,.service-form textarea,.service-form select{width:100%;padding:12px;border:1px solid #d6dee8;border-radius:7px;background:white;font:inherit;font-size:14px}
.service-form textarea{min-height:120px;resize:vertical}
.service-form input:focus,.service-form textarea:focus,.service-form select:focus{outline:none;border-color:#c69b45;box-shadow:0 0 0 3px rgba(198,155,69,.12)}
.help{display:block;margin-top:7px;color:#8995a4;font-size:12px}
.current-image{display:flex;align-items:center;gap:12px;margin-top:12px;color:#758397;font-size:12px}
.current-image img{width:100px;height:75px;border-radius:7px;object-fit:cover}
.form-actions{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.submit-button{padding:13px 20px;border:0;border-radius:7px;background:#c69b45;color:#102943;font-weight:bold;cursor:pointer}
.cancel-button{padding:13px 18px;border-radius:7px;background:#e9edf2;color:#35465a;font-size:13px;font-weight:bold}
.table-scroll{width:100%;overflow-x:auto}
.services-table{width:100%;min-width:900px;border-collapse:collapse}
.services-table th,.services-table td{padding:14px 12px;border-bottom:1px solid #e9edf2;text-align:left;vertical-align:middle;font-size:13px}
.services-table th{background:#f5f7fa;color:#526176}
.services-table td{color:#647487}
.service-thumb{width:85px;height:65px;border-radius:7px;object-fit:cover;background:#f0f2f5}
.service-name{color:#102943;font-weight:bold}
.service-description{max-width:300px;line-height:1.5;color:#8290a0}
.featured-label,.hidden-label{display:inline-block;padding:6px 10px;border-radius:20px;font-size:11px;font-weight:bold}
.featured-label{color:#166534;background:#dcfce7}
.hidden-label{color:#475569;background:#f1f5f9}
.action-buttons{display:flex;flex-wrap:wrap;gap:7px}
.action-buttons a,.action-buttons button{padding:8px 11px;border:0;border-radius:5px;color:white;font-size:12px;font-weight:bold;cursor:pointer}
.edit-button{background:#205b8d}
.delete-button{background:#c53d3d}
.empty-services{padding:35px 15px;color:#8290a0;text-align:center}
.page-footer{margin-top:35px;padding:20px 0;border-top:1px solid #e1e6ed;color:#8793a1;text-align:center;font-size:13px}
.overlay{display:none}

@media(max-width:1100px){.summary-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:750px){
    .sidebar{transform:translateX(-100%)}
    .sidebar.open{transform:translateX(0)}
    .admin-main{margin-left:0}
    .menu-toggle{display:block}
    .topbar{padding:13px 16px}
    .overlay.show{display:block;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999}
    .page-content{padding:18px 14px}
    .page-header{padding:22px 18px}
}
@media(max-width:600px){
    .summary-grid{grid-template-columns:1fr 1fr;gap:10px}
    .summary-card{padding:16px}
    .service-form{grid-template-columns:1fr}
    .form-group.full{grid-column:auto}
    .panel{padding:18px}
    .header-actions{width:100%}
    .header-actions a{flex:1;text-align:center}
    .form-actions .submit-button,.form-actions .cancel-button{flex:1;text-align:center}
    .admin-user .user-name{display:none}
}
</style>
</head>

<body>

<div class="overlay" id="overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <h2>DenoFix</h2>
        <p>WATERPROOF ADMIN</p>
    </div>

    <div class="nav-label">Main Menu</div>
    <nav class="nav-menu">
        <a href="index.php"><span class="nav-icon">⌂</span>Dashboard</a>
    </nav>

    <div class="nav-label">Website Management</div>
    <nav class="nav-menu">
        <a href="services.php" class="active"><span class="nav-icon">▧</span>Services</a>
        <a href="projects.php"><span class="nav-icon">▣</span>Projects</a>
        <a href="products.php"><span class="nav-icon">▤</span>Products</a>
        <a href="media.php"><span class="nav-icon">▧</span>Media Library</a>
        <a href="reviews.php"><span class="nav-icon">★</span>Customer Reviews</a>
        <a href="quotes.php"><span class="nav-icon">✉</span>Quote Requests</a>
    </nav>

    <div class="nav-label">Customer Management</div>
    <nav class="nav-menu">
        <a href="orders.php"><span class="nav-icon">🛒</span>Orders</a>
        <a href="customers.php"><span class="nav-icon">♙</span>Customers</a>
        <a href="messages.php"><span class="nav-icon">✉</span>Contact Messages</a>
    </nav>

    <div class="nav-label">Configuration</div>
    <nav class="nav-menu">
        <a href="settings.php"><span class="nav-icon">⚙</span>Website Settings</a>
        <a href="../index.php" target="_blank" rel="noopener"><span class="nav-icon">↗</span>View Website</a>
    </nav>

    <div class="sidebar-bottom">
        <nav class="nav-menu">
            <a href="logout.php"><span class="nav-icon">⇥</span>Logout</a>
        </nav>
    </div>
</aside>

<main class="admin-main">

    <header class="topbar">
        <div style="display:flex;align-items:center;gap:14px">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu">☰</button>
            <h1>Services Management</h1>
        </div>

        <div class="admin-user">
            <div class="avatar"><?= strtoupper(substr((string)$adminName,0,1)) ?></div>
            <span class="user-name"><?= serviceAdminEscape($adminName) ?></span>
        </div>
    </header>

    <div class="page-content">

        <section class="page-header">
            <div>
                <h2>Manage Services</h2>
                <p>Add, edit and manage your waterproofing and flooring services.</p>
            </div>
            <div class="header-actions">
                <a href="../services.php" target="_blank" rel="noopener" class="light">View Website</a>
                <a href="index.php">Dashboard</a>
            </div>
        </section>

        <?php if ($message !== ''): ?>
            <div class="notice success"><?= serviceAdminEscape($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= serviceAdminEscape($error) ?></div>
        <?php endif; ?>

        <div class="summary-grid">
            <div class="summary-card">
                <span>Total Services</span>
                <strong><?= count($services) ?></strong>
            </div>
            <div class="summary-card">
                <span>Featured Services</span>
                <strong><?= $featuredCount ?></strong>
            </div>
            <div class="summary-card">
                <span>Not Featured</span>
                <strong><?= count($services)-$featuredCount ?></strong>
            </div>
        </div>

        <section class="panel" id="service-form">
            <h2><?= $editService ? 'Edit Service' : 'Add New Service' ?></h2>
            <p class="panel-description">
                <?= $editService
                    ? 'Update the service details. Leave the image empty to keep the existing image.'
                    : 'Add a service for customers to view on your website.' ?>
            </p>

            <form method="POST" action="services.php" enctype="multipart/form-data" class="service-form">

                <input type="hidden" name="csrf_token" value="<?= serviceAdminEscape($_SESSION['services_csrf']) ?>">

                <?php if ($editService): ?>
                    <input type="hidden" name="id" value="<?= (int)$editService['id'] ?>">
                <?php endif; ?>

                <div class="form-group full">
                    <label for="name">Service Name *</label>
                    <input type="text" id="name" name="name" maxlength="255"
                           placeholder="Example: Roof Waterproofing"
                           value="<?= serviceAdminEscape($editService['name'] ?? '') ?>" required>
                </div>

                <div class="form-group full">
                    <label for="description">Service Description</label>
                    <textarea id="description" name="description"
                              placeholder="Describe the service and its benefits..."><?= serviceAdminEscape($editService['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Service Image</label>
                    <input type="file" id="image" name="image"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <span class="help">JPG, PNG or WEBP. Maximum 5 MB.</span>

                    <?php if ($editService && !empty($editService['image'])): ?>
                        <div class="current-image">
                            <img src="<?= serviceAdminEscape(serviceAdminImageUrl($editService['image'])) ?>" alt="Current service image">
                            <span>Current service image</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="featured">Website Display</label>
                    <select id="featured" name="featured">
                        <option value="1" <?= (int)($editService['featured'] ?? 1) === 1 ? 'selected' : '' ?>>
                            Featured on Website
                        </option>
                        <option value="0" <?= (int)($editService['featured'] ?? 1) === 0 ? 'selected' : '' ?>>
                            Not Featured
                        </option>
                    </select>
                    <span class="help">Controls whether this service appears in your featured services section.</span>
                </div>

                <div class="form-group full">
                    <div class="form-actions">
                        <button type="submit" class="submit-button">
                            <?= $editService ? 'Save Service Changes' : '+ Add Service' ?>
                        </button>

                        <?php if ($editService): ?>
                            <a href="services.php" class="cancel-button">Cancel Editing</a>
                        <?php endif; ?>
                    </div>
                </div>

            </form>
        </section>

        <section class="panel">
            <h2>All Services</h2>
            <p class="panel-description">View and manage services saved in your database.</p>

            <div class="table-scroll">
                <table class="services-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Service Name</th>
                            <th>Description</th>
                            <th>Website Display</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-services">
                                    <h3>No Services Yet</h3>
                                    <p>Add your first service using the form above.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td><?= (int)$service['id'] ?></td>

                                <td>
                                    <?php if (!empty($service['image'])): ?>
                                        <img class="service-thumb"
                                             src="<?= serviceAdminEscape(serviceAdminImageUrl($service['image'])) ?>"
                                             alt="<?= serviceAdminEscape($service['name']) ?>">
                                    <?php else: ?>
                                        No image
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="service-name"><?= serviceAdminEscape($service['name']) ?></div>
                                </td>

                                <td>
                                    <div class="service-description">
                                        <?= serviceAdminEscape(
                                            strlen((string)($service['description'] ?? '')) > 130
                                                ? substr((string)$service['description'], 0, 130) . '...'
                                                : ($service['description'] ?? 'No description')
                                        ) ?>
                                    </div>
                                </td>

                                <td>
                                    <?php if ((int)$service['featured'] === 1): ?>
                                        <span class="featured-label">Featured</span>
                                    <?php else: ?>
                                        <span class="hidden-label">Not Featured</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <a href="services.php?edit=<?= (int)$service['id'] ?>#service-form"
                                           class="edit-button">Edit</a>

                                        <form method="POST" action="services.php"
                                              onsubmit="return confirm('Are you sure you want to delete this service permanently?');">
                                            <input type="hidden" name="csrf_token" value="<?= serviceAdminEscape($_SESSION['services_csrf']) ?>">
                                            <input type="hidden" name="delete_id" value="<?= (int)$service['id'] ?>">
                                            <button type="submit" name="delete_service" value="1" class="delete-button">Delete</button>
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

        <footer class="page-footer">
            &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Portal.
        </footer>

    </div>
</main>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

function closeSidebar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
}

menuToggle.addEventListener('click', function () {
    sidebar.classList.toggle('open');
    overlay.classList.toggle('show');
});

overlay.addEventListener('click', closeSidebar);

window.addEventListener('resize', function () {
    if (window.innerWidth > 750) {
        closeSidebar();
    }
});
</script>

</body>
</html>
