
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

/*
|--------------------------------------------------------------------------
| Only allow deletion through POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: projects.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Get project ID
|--------------------------------------------------------------------------
*/

$projectId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$projectId) {
    header('Location: projects.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Delete project
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();

    /*
     * Find project before deleting it
     */

    $stmt = $pdo->prepare("
        SELECT *
        FROM projects
        WHERE id = ?
    ");

    $stmt->execute([$projectId]);

    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        $pdo->rollBack();
        header('Location: projects.php');
        exit;
    }

    /*
     * Delete project record
     */

    $delete = $pdo->prepare("
        DELETE FROM projects
        WHERE id = ?
    ");

    $delete->execute([$projectId]);

    $pdo->commit();

    /*
     * Remove project image, if present
     */

    $imagePaths = [
        $project['image'] ?? '',
        $project['image_url'] ?? '',
        $project['featured_image'] ?? ''
    ];

    foreach ($imagePaths as $imagePath) {

        if (empty($imagePath)) {
            continue;
        }

        $imagePath = str_replace('\\', '/', $imagePath);
        $imagePath = ltrim($imagePath, '/');

        /*
         * Only remove files stored inside uploads/
         */

        if (strpos($imagePath, 'uploads/') !== 0) {
            continue;
        }

        $fullPath = realpath(__DIR__ . '/../' . $imagePath);
        $uploadsPath = realpath(__DIR__ . '/../uploads');

        if (
            $fullPath &&
            $uploadsPath &&
            strpos($fullPath, $uploadsPath . DIRECTORY_SEPARATOR) === 0 &&
            is_file($fullPath)
        ) {
            @unlink($fullPath);
        }
    }

    header('Location: projects.php?deleted=1');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die('Unable to delete project. Please check the database structure.');
}
?>
