
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function mediaEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$uploadDir = __DIR__ . '/../uploads/media/';
$uploadUrl = '../uploads/media/';
$maxFileSize = 50 * 1024 * 1024;

$allowedCategories = [
    'General',
    'Homepage',
    'Services',
    'Projects'
];

$allowedExtensions = [
    'jpg', 'jpeg', 'png', 'webp', 'gif',
    'mp4', 'webm', 'ogg'
];

$allowedImageMimes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif'
];

$allowedVideoMimes = [
    'video/mp4',
    'video/webm',
    'video/ogg',
    'application/ogg'
];

if (empty($_SESSION['media_csrf'])) {
    $_SESSION['media_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['media_csrf'];

$message = '';
$error = '';

/*
|--------------------------------------------------------------------------
| Ensure upload directory exists
|--------------------------------------------------------------------------
*/
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $error = 'Could not create the media upload folder.';
    }
}

/*
|--------------------------------------------------------------------------
| Validate and upload media
|--------------------------------------------------------------------------
*/
function uploadWebsiteMedia(
    array $file,
    string $uploadDir,
    int $maxFileSize,
    array $allowedExtensions,
    array $allowedImageMimes,
    array $allowedVideoMimes
): array {

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please select an image or video.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException(
                'The file exceeds the server upload limit. Check your PHP upload settings.'
            );
        }

        throw new RuntimeException('The file upload failed. Please try again.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    if ($file['size'] <= 0 || $file['size'] > $maxFileSize) {
        throw new RuntimeException('File must be larger than zero and no bigger than 50 MB.');
    }

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('This file extension is not allowed.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('File validation is unavailable on this server.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $videoExtensions = ['mp4', 'webm', 'ogg'];

    if (in_array($extension, $imageExtensions, true)) {

        if (!in_array($mime, $allowedImageMimes, true)) {
            throw new RuntimeException('The uploaded file is not a supported image.');
        }

        $imageInfo = getimagesize($file['tmp_name']);

        if ($imageInfo === false) {
            throw new RuntimeException('The image file could not be verified.');
        }

        $mediaType = 'image';

    } elseif (in_array($extension, $videoExtensions, true)) {

        if (!in_array($mime, $allowedVideoMimes, true)) {
            throw new RuntimeException('The uploaded file is not a supported video.');
        }

        $mediaType = 'video';

    } else {
        throw new RuntimeException('Unsupported media format.');
    }

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Could not create the media folder.');
        }
    }

    $filename = bin2hex(random_bytes(20)) . '.' . $extension;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }

    return [
        'filename' => $filename,
        'media_type' => $mediaType
    ];
}

/*
|--------------------------------------------------------------------------
| Delete a safely named media file
|--------------------------------------------------------------------------
*/
function deleteWebsiteMediaFile(string $filename, string $uploadDir): void
{
    $filename = basename($filename);

    if ($filename === '') {
        return;
    }

    $file = $uploadDir . $filename;

    if (is_file($file)) {
        unlink($file);
    }
}

/*
|--------------------------------------------------------------------------
| Handle upload and delete actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['media_csrf']) ||
        !hash_equals($_SESSION['media_csrf'], $token)
    ) {
        $error = 'Your security session has expired. Refresh the page and try again.';

    } else {

        /*
        |--------------------------------------------------------------------------
        | Upload media
        |--------------------------------------------------------------------------
        */
        if (isset($_POST['upload_media'])) {

            $uploadedFile = null;

            try {
                if ($error !== '') {
                    throw new RuntimeException($error);
                }

                $title = trim($_POST['title'] ?? '');
                $category = trim($_POST['category'] ?? 'General');

                if ($title !== '' && strlen($title) > 255) {
                    throw new RuntimeException('Media title must not exceed 255 characters.');
                }

                if (!in_array($category, $allowedCategories, true)) {
                    throw new RuntimeException('Please select a valid media category.');
                }

                $uploadedFile = uploadWebsiteMedia(
                    $_FILES['media_file'] ?? [],
                    $uploadDir,
                    $maxFileSize,
                    $allowedExtensions,
                    $allowedImageMimes,
                    $allowedVideoMimes
                );

                if ($title === '') {
                    $title = pathinfo(
                        $_FILES['media_file']['name'],
                        PATHINFO_FILENAME
                    );
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO website_media
                        (title, category, media_type, filename)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $title,
                    $category,
                    $uploadedFile['media_type'],
                    $uploadedFile['filename']
                ]);

                $_SESSION['media_csrf'] = bin2hex(random_bytes(32));

                header('Location: media.php?uploaded=1');
                exit;

            } catch (Throwable $e) {

                if ($uploadedFile !== null) {
                    deleteWebsiteMediaFile(
                        $uploadedFile['filename'],
                        $uploadDir
                    );
                }

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Media upload error: ' . $e->getMessage());
                    $error = 'Could not save media to the database.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Delete media
        |--------------------------------------------------------------------------
        */
        elseif (isset($_POST['delete_media'])) {

            $mediaId = filter_var(
                $_POST['media_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            try {
                if (!$mediaId || $mediaId < 1) {
                    throw new RuntimeException('Invalid media item selected.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, filename
                     FROM website_media
                     WHERE id = ?
                     LIMIT 1'
                );

                $stmt->execute([$mediaId]);
                $media = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$media) {
                    throw new RuntimeException('The media record was not found.');
                }

                $deleteStmt = $pdo->prepare(
                    'DELETE FROM website_media WHERE id = ?'
                );

                $deleteStmt->execute([$mediaId]);

                deleteWebsiteMediaFile(
                    $media['filename'],
                    $uploadDir
                );

                $_SESSION['media_csrf'] = bin2hex(random_bytes(32));

                header('Location: media.php?deleted=1');
                exit;

            } catch (Throwable $e) {

                if ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Media deletion error: ' . $e->getMessage());
                    $error = 'Could not delete this media item.';
                }
            }
        }

        else {
            $error = 'Invalid media action.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
*/
if (isset($_GET['uploaded'])) {
    $message = 'Media uploaded successfully.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Media deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| Load media records
|--------------------------------------------------------------------------
*/
$mediaItems = [];

try {
    $stmt = $pdo->query(
        'SELECT id, title, category, media_type, filename, created_at
         FROM website_media
         ORDER BY id DESC'
    );

    $mediaItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Media loading error: ' . $e->getMessage());
    $error = 'Could not load media from the database. Check the website_media table.';
}

$imageCount = 0;
$videoCount = 0;

foreach ($mediaItems as $item) {
    if ($item['media_type'] === 'video') {
        $videoCount++;
    } else {
        $imageCount++;
    }
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Media Management | DenoFix Waterproof</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #26364a;
            font-family: Arial, sans-serif;
        }

        .media-page {
            max-width: 1400px;
            margin: auto;
            padding: 30px;
        }

        .media-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            padding: 27px;
            margin-bottom: 25px;
            border-radius: 12px;
            background: linear-gradient(120deg, #0b2038, #173b5d);
            color: white;
        }

        .media-header h1 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .media-header p {
            margin: 0;
            color: #d2deea;
            line-height: 1.5;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .header-actions a {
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

        .failure {
            background: #fff0f0;
            color: #a32222;
        }

        .media-summary {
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

        .media-panel {
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #e9edf2;
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,.035);
        }

        .media-panel h2 {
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

        .media-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .media-form label {
            display: block;
            margin-bottom: 8px;
            color: #26364a;
            font-size: 13px;
            font-weight: bold;
        }

        .media-form input,
        .media-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dee8;
            border-radius: 7px;
            background: white;
            font: inherit;
            font-size: 14px;
        }

        .media-form input:focus,
        .media-form select:focus {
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

        .upload-button {
            padding: 13px 20px;
            border: 0;
            border-radius: 7px;
            background: #c69b45;
            color: #102943;
            font-weight: bold;
            cursor: pointer;
        }

        .upload-button:hover {
            background: #e2bd69;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .media-card {
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: white;
        }

        .media-preview {
            display: block;
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #101827;
        }

        .media-info {
            padding: 17px;
        }

        .media-info h3 {
            margin: 0 0 12px;
            color: #102943;
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .media-meta {
            margin-bottom: 15px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.8;
        }

        .media-type {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #e9f1fb;
            color: #205b8d;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .media-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .open-file {
            color: #205b8d;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .delete-button {
            padding: 9px 13px;
            border: 0;
            border-radius: 6px;
            background: #c53d3d;
            color: white;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .empty-message {
            padding: 35px 15px;
            color: #8290a0;
            text-align: center;
        }

        .media-footer {
            margin-top: 35px;
            padding: 20px 0;
            border-top: 1px solid #e1e6ed;
            color: #8793a1;
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 950px) {
            .media-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .media-page {
                padding: 15px;
            }

            .media-header {
                padding: 22px 18px;
            }

            .media-header h1 {
                font-size: 22px;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions a {
                flex: 1;
                text-align: center;
            }

            .media-panel {
                padding: 18px;
            }

            .media-form,
            .media-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="media-page">

    <header class="media-header">
        <div>
            <h1>Media Management</h1>
            <p>
                Welcome, <?= mediaEscape($adminName) ?>.
                Upload and manage DenoFix website images and videos.
            </p>
        </div>

        <div class="header-actions">
            <a href="index.php" class="light">Admin Dashboard</a>
            <a href="../index.php" target="_blank" rel="noopener">View Website</a>
        </div>
    </header>

    <?php if ($message !== ''): ?>
        <div class="notice success">
            <?= mediaEscape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice failure">
            <?= mediaEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="media-summary">

        <div class="summary-card">
            <span>Total Media Files</span>
            <strong><?= count($mediaItems) ?></strong>
        </div>

        <div class="summary-card">
            <span>Images</span>
            <strong><?= $imageCount ?></strong>
        </div>

        <div class="summary-card">
            <span>Videos</span>
            <strong><?= $videoCount ?></strong>
        </div>

    </div>

    <section class="media-panel">

        <h2>Upload New Media</h2>

        <p class="section-description">
            Upload photos and videos for your website. Select a category to organize each file.
        </p>

        <form
            class="media-form"
            method="POST"
            action="media.php"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= mediaEscape($csrfToken) ?>"
            >

            <div class="form-group">
                <label for="title">Media Title</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="255"
                    placeholder="Example: Roof Waterproofing Project"
                >
            </div>

            <div class="form-group">
                <label for="category">Media Category</label>

                <select id="category" name="category">
                    <?php foreach ($allowedCategories as $category): ?>
                        <option value="<?= mediaEscape($category) ?>">
                            <?= mediaEscape($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full">
                <label for="media_file">Choose Image or Video *</label>

                <input
                    type="file"
                    id="media_file"
                    name="media_file"
                    accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.ogg"
                    required
                >

                <span class="form-help">
                    JPG, PNG, WEBP, GIF, MP4, WEBM or OGG. Maximum size: 50 MB.
                </span>
            </div>

            <div class="form-group full">
                <button
                    type="submit"
                    name="upload_media"
                    value="1"
                    class="upload-button"
                >
                    + Upload Media
                </button>
            </div>

        </form>

    </section>

    <section class="media-panel">

        <h2>Uploaded Media</h2>

        <p class="section-description">
            View your uploaded images and videos. You can open or delete each file.
        </p>

        <?php if (empty($mediaItems)): ?>

            <div class="empty-message">
                <h3>No Media Uploaded Yet</h3>
                <p>Upload your first image or video using the form above.</p>
            </div>

        <?php else: ?>

            <div class="media-grid">

                <?php foreach ($mediaItems as $item): ?>

                    <?php
                    $filename = basename((string)$item['filename']);
                    $mediaPath = $uploadUrl . rawurlencode($filename);
                    ?>

                    <article class="media-card">

                        <?php if ($item['media_type'] === 'video'): ?>

                            <video
                                class="media-preview"
                                controls
                                preload="metadata"
                            >
                                <source
                                    src="<?= mediaEscape($mediaPath) ?>"
                                >
                                Your browser does not support video playback.
                            </video>

                        <?php else: ?>

                            <img
                                class="media-preview"
                                src="<?= mediaEscape($mediaPath) ?>"
                                alt="<?= mediaEscape($item['title']) ?>"
                                loading="lazy"
                            >

                        <?php endif; ?>

                        <div class="media-info">

                            <h3><?= mediaEscape($item['title']) ?></h3>

                            <div class="media-meta">

                                <span class="media-type">
                                    <?= mediaEscape($item['media_type']) ?>
                                </span>

                                <br>

                                Category:
                                <?= mediaEscape($item['category']) ?>

                                <br>

                                Uploaded:
                                <?= mediaEscape($item['created_at']) ?>

                            </div>

                            <div class="media-actions">

                                <a
                                    class="open-file"
                                    href="<?= mediaEscape($mediaPath) ?>"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Open File
                                </a>

                                <form
                                    method="POST"
                                    action="media.php"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this media file?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= mediaEscape($_SESSION['media_csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="media_id"
                                        value="<?= (int)$item['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_media"
                                        value="1"
                                        class="delete-button"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <footer class="media-footer">
        &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Portal.
    </footer>

</div>

</body>
</html>
