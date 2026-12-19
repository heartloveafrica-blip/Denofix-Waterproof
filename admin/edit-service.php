
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

function editServiceEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: services.php');
    exit;
}

$error = '';

/*
|--------------------------------------------------------------------------
| Load existing service
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("
        SELECT id, name, description, price, status
        FROM services
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        header('Location: services.php');
        exit;
    }

} catch (PDOException $e) {
    die('Could not load service. Please check your services table.');
}

/*
|--------------------------------------------------------------------------
| Update service
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priceInput = trim($_POST['price'] ?? '');
    $status = $_POST['status'] ?? 'active';

    $allowedStatuses = ['active', 'inactive'];

    if ($name === '') {
        $error = 'Please enter the service name.';

    } elseif ($priceInput !== '' && !is_numeric($priceInput)) {
        $error = 'Please enter a valid price.';

    } elseif ($priceInput !== '' && (float)$priceInput < 0) {
        $error = 'Price cannot be negative.';

    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = 'Please select a valid status.';

    } else {

        $price = $priceInput === '' ? 0 : (float)$priceInput;

        try {

            $update = $pdo->prepare("
                UPDATE services
                SET name = :name,
                    description = :description,
                    price = :price,
                    status = :status
                WHERE id = :id
            ");

            $update->execute([
                ':name' => $name,
                ':description' => $description,
                ':price' => $price,
                ':status' => $status,
                ':id' => $id
            ]);

            header('Location: services.php?updated=1');
            exit;

        } catch (PDOException $e) {
            $error = 'Could not update the service. Check your database columns.';
        }
    }

    // Keep submitted values in the form if validation fails.
    $service['name'] = $name;
    $service['description'] = $description;
    $service['price'] = $priceInput;
    $service['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Service | DenoFix Waterproof</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .edit-service-container {
            max-width: 750px;
            margin: 35px auto;
            padding: 20px;
        }

        .edit-service-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .edit-service-card h1 {
            color: #17324d;
            margin-top: 0;
        }

        .edit-service-card label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        .edit-service-card input,
        .edit-service-card textarea,
        .edit-service-card select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .edit-service-card textarea {
            min-height: 160px;
            resize: vertical;
        }

        .form-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .save-button,
        .cancel-button {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        .save-button {
            background: #087f5b;
            color: #fff;
        }

        .cancel-button {
            background: #e9ecef;
            color: #333;
        }

        .error-message {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
    </style>
</head>

<body>

<div class="edit-service-container">

    <div class="edit-service-card">

        <h1>Edit Service</h1>

        <p>Update the information for this DenoFix Waterproof service.</p>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= editServiceEscape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="name">Service Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= editServiceEscape($service['name']) ?>"
                required
            >

            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                placeholder="Describe this waterproofing service..."
            ><?= editServiceEscape($service['description'] ?? '') ?></textarea>

            <label for="price">Price (KSh)</label>

            <input
                type="number"
                id="price"
                name="price"
                min="0"
                step="0.01"
                value="<?= editServiceEscape($service['price'] ?? '0') ?>"
            >

            <label for="status">Status</label>

            <select id="status" name="status" required>
                <option value="active"
                    <?= ($service['status'] ?? '') === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="inactive"
                    <?= ($service['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
            </select>

            <div class="form-buttons">

                <button type="submit" class="save-button">
                    Save Changes
                </button>

                <a href="services.php" class="cancel-button">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<script src="../assets/js/admin.js"></script>

</body>
</html>
