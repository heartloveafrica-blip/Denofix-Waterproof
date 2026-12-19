
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Website Settings | DenoFix Admin';

function settingsEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Default website settings */
$defaults = [
    'site_name' => 'DenoFix Waterproof',
    'site_phone' => '0788662850',
    'site_whatsapp' => '254788662850',
    'site_email' => '',
    'site_address' => 'Kenya',
    'site_description' => 'Professional waterproofing services and products in Kenya.'
];

$success = '';
$error = '';

/* Ensure the CSRF token exists */
if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

/* Insert missing default settings */
try {
    $insert = $pdo->prepare("
        INSERT IGNORE INTO site_settings (setting_key, setting_value)
        VALUES (?, ?)
    ");

    foreach ($defaults as $key => $value) {
        $insert->execute([$key, $value]);
    }
} catch (PDOException $e) {
    error_log('Settings defaults error: ' . $e->getMessage());
    $error = 'Unable to initialize website settings.';
}

/* Load existing settings */
$currentSettings = $defaults;

try {
    $stmt = $pdo->query("
        SELECT setting_key, setting_value
        FROM site_settings
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['setting_key'], $defaults)) {
            $currentSettings[$row['setting_key']] = $row['setting_value'] ?? '';
        }
    }
} catch (PDOException $e) {
    error_log('Settings loading error: ' . $e->getMessage());
    $error = 'Unable to load website settings.';
}

/* Save submitted settings */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['settings_csrf'], $token)
    ) {
        $error = 'Security verification failed. Please refresh and try again.';
    } else {
        $submitted = [
            'site_name' => trim($_POST['site_name'] ?? ''),
            'site_phone' => trim($_POST['site_phone'] ?? ''),
            'site_whatsapp' => trim($_POST['site_whatsapp'] ?? ''),
            'site_email' => trim($_POST['site_email'] ?? ''),
            'site_address' => trim($_POST['site_address'] ?? ''),
            'site_description' => trim($_POST['site_description'] ?? '')
        ];

        /* Keep submitted values visible if validation fails */
        $currentSettings = array_merge($currentSettings, $submitted);

        if ($submitted['site_name'] === '') {
            $error = 'Website or company name is required.';
        } elseif (strlen($submitted['site_name']) > 150) {
            $error = 'Company name must not exceed 150 characters.';
        } elseif (
            $submitted['site_email'] !== '' &&
            !filter_var($submitted['site_email'], FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Please enter a valid business email address.';
        } elseif (strlen($submitted['site_phone']) > 30) {
            $error = 'Business phone number is too long.';
        } elseif (strlen($submitted['site_whatsapp']) > 30) {
            $error = 'WhatsApp number is too long.';
        } elseif (strlen($submitted['site_address']) > 255) {
            $error = 'Business address is too long.';
        } else {
            try {
                $pdo->beginTransaction();

                $update = $pdo->prepare("
                    UPDATE site_settings
                    SET setting_value = ?
                    WHERE setting_key = ?
                ");

                foreach ($submitted as $key => $value) {
                    $update->execute([$value, $key]);
                }

                $pdo->commit();

                /* Refresh the token after a successful save */
                $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));

                header('Location: settings.php?saved=1');
                exit;

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Settings saving error: ' . $e->getMessage());
                $error = 'Unable to save settings. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved'])) {
    $success = 'Website settings have been saved successfully.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= settingsEscape($pageTitle) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f5f9;
            color: #172033;
            font-family: Arial, Helvetica, sans-serif;
        }

        .settings-page {
            max-width: 1200px;
            margin: auto;
            padding: 30px;
        }

        .settings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .settings-header h1 {
            margin: 0 0 8px;
            color: #14233e;
            font-size: 29px;
        }

        .settings-header p {
            margin: 0;
            color: #718096;
            font-size: 14px;
        }

        .header-links {
            display: flex;
            gap: 10px;
        }

        .header-links a {
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 7px;
            background: #14233e;
            color: #fff;
            font-size: 13px;
            font-weight: bold;
        }

        .header-links a.gold {
            background: #d4a638;
            color: #14233e;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert.success {
            background: #e7f7ef;
            border: 1px solid #bce8ce;
            color: #176b43;
        }

        .alert.error {
            background: #fff0f0;
            border: 1px solid #f2c4c4;
            color: #a32626;
        }

        .settings-card {
            background: #fff;
            border: 1px solid #e8edf3;
            border-radius: 13px;
            box-shadow: 0 5px 22px rgba(20, 35, 62, .05);
            overflow: hidden;
        }

        .card-heading {
            padding: 23px 26px;
            border-bottom: 1px solid #edf0f4;
            background: #fff;
        }

        .card-heading h2 {
            color: #14233e;
            margin: 0 0 7px;
            font-size: 19px;
        }

        .card-heading p {
            color: #718096;
            margin: 0;
            font-size: 13px;
        }

        .settings-form {
            padding: 26px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            color: #344054;
            font-size: 13px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            font-family: inherit;
            font-size: 14px;
            color: #172033;
            outline: none;
            background: #fff;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #d4a638;
            box-shadow: 0 0 0 3px rgba(212, 166, 56, .12);
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
            line-height: 1.6;
        }

        .form-group small {
            color: #8792a4;
            font-size: 12px;
            line-height: 1.5;
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            border-top: 1px solid #edf0f4;
            margin-top: 27px;
            padding-top: 23px;
        }

        .form-footer p {
            margin: 0;
            color: #8792a4;
            font-size: 12px;
        }

        .save-button {
            border: none;
            border-radius: 7px;
            padding: 13px 23px;
            background: #d4a638;
            color: #14233e;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-button:hover {
            background: #c3982e;
        }

        @media (max-width: 650px) {
            .settings-page {
                padding: 16px;
            }

            .settings-header h1 {
                font-size: 24px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .settings-form {
                padding: 19px;
            }

            .card-heading {
                padding: 19px;
            }

            .form-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .save-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="settings-page">

    <div class="settings-header">
        <div>
            <h1>Website Settings</h1>
            <p>Manage your DenoFix Waterproof business information.</p>
        </div>

        <div class="header-links">
            <a href="index.php">Dashboard</a>
            <a href="../index.php" class="gold">View Website</a>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert success">
            <?= settingsEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= settingsEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="settings-card">

        <div class="card-heading">
            <h2>Business Information</h2>
            <p>Update the information associated with your website and business.</p>
        </div>

        <form method="POST" action="settings.php" class="settings-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= settingsEscape($_SESSION['settings_csrf']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="site_name">Website / Company Name *</label>

                    <input
                        type="text"
                        id="site_name"
                        name="site_name"
                        maxlength="150"
                        required
                        value="<?= settingsEscape($currentSettings['site_name']) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="site_phone">Business Phone</label>

                    <input
                        type="text"
                        id="site_phone"
                        name="site_phone"
                        maxlength="30"
                        value="<?= settingsEscape($currentSettings['site_phone']) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="site_whatsapp">WhatsApp Number</label>

                    <input
                        type="text"
                        id="site_whatsapp"
                        name="site_whatsapp"
                        maxlength="30"
                        value="<?= settingsEscape($currentSettings['site_whatsapp']) ?>"
                    >

                    <small>
                        Enter your international number without the plus sign.
                        Example: 254788662850.
                    </small>
                </div>

                <div class="form-group">
                    <label for="site_email">Business Email</label>

                    <input
                        type="email"
                        id="site_email"
                        name="site_email"
                        value="<?= settingsEscape($currentSettings['site_email']) ?>"
                    >
                </div>

                <div class="form-group full">
                    <label for="site_address">Business Address</label>

                    <input
                        type="text"
                        id="site_address"
                        name="site_address"
                        maxlength="255"
                        value="<?= settingsEscape($currentSettings['site_address']) ?>"
                    >
                </div>

                <div class="form-group full">
                    <label for="site_description">Website Description</label>

                    <textarea
                        id="site_description"
                        name="site_description"
                    ><?= settingsEscape($currentSettings['site_description']) ?></textarea>

                    <small>
                        A short description of your company and the services you provide.
                    </small>
                </div>

            </div>

            <div class="form-footer">
                <p>* Required field. Your changes are saved to the website settings database.</p>

                <button type="submit" class="save-button">
                    Save Website Settings
                </button>
            </div>

        </form>

    </div>

</div>

</body>
</html>
