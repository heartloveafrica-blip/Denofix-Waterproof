
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

/*
|--------------------------------------------------------------------------
| Only allow deletion through POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: services.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Get service ID
|--------------------------------------------------------------------------
*/

$serviceId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$serviceId) {
    header('Location: services.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Delete service
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();

    /*
     * Find service image before deleting the record
     */

    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);

    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        $pdo->rollBack();
        header('Location: services.php');
        exit;
    }

    /*
     * Delete service media database records if table exists
     */

    $mediaFiles = [];

    $tableCheck = $pdo->query("
        SHOW TABLES LIKE 'service_media'
    ");

    if ($tableCheck->rowCount() > 0) {

        $mediaColumns = $pdo->query("
            SHOW COLUMNS FROM service_media
        ")->fetchAll(PDO::FETCH_COLUMN);

        $serviceIdColumn = in_array('service_id', $mediaColumns, true)
            ? 'service_id'
            : null;

        if ($serviceIdColumn) {

            $mediaStmt = $pdo->prepare("
                SELECT * FROM service_media
                WHERE service_id = ?
            ");

            $mediaStmt->execute([$serviceId]);

            $mediaRecords = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($mediaRecords as $media) {

                foreach (['file_path', 'media_path', 'image', 'video', 'filename'] as $column) {

                    if (!empty($media[$column])) {
                        $mediaFiles[] = $media[$column];
                    }
                }
            }

            $deleteMedia = $pdo->prepare("
                DELETE FROM service_media
                WHERE service_id = ?
            ");

            $deleteMedia->execute([$serviceId]);
        }
    }

    /*
     * Delete service record
     */

    $deleteService = $pdo->prepare("
        DELETE FROM services
        WHERE id = ?
    ");

    $deleteService->execute([$serviceId]);

    $pdo->commit();

    /*
     * Remove associated files after database transaction
     */

    $possibleServiceImages = [
        $service['image'] ?? '',
        $service['image_url'] ?? '',
        $service['service_image'] ?? ''
    ];

    $mediaFiles = array_merge(
        $mediaFiles,
        $possibleServiceImages
    );

    foreach ($mediaFiles as $file) {

        if (!$file) {
            continue;
        }

        $file = str_replace('\\', '/', $file);
        $file = ltrim($file, '/');

        /*
         * Only delete files inside the website uploads directory
         */

        if (strpos($file, 'uploads/') !== 0) {
            continue;
        }

        $fullPath = realpath(__DIR__ . '/../' . $file);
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

    header('Location: services.php?deleted=1');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die('Unable to delete service. Please check the database structure.');
}
?>
