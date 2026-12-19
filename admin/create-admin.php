
<?php
require_once __DIR__ . '/../config/database.php';

$message = '';
$created = false;

// Only allow account creation when the admins table is empty
try {
    $count = (int) $pdo->query(
        "SELECT COUNT(*) FROM admins"
    )->fetchColumn();

    if ($count > 0) {
        $message = 'An administrator already exists. Please use the login page.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (strlen($username) < 3) {
            $message = 'Username must be at least 3 characters.';
        } elseif (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters.';
        } else {
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO admins (username, password)
                 VALUES (?, ?)"
            );

            $stmt->execute([$username, $hashedPassword]);

            $created = true;
            $message = 'Administrator account created successfully.';
        }
    }
} catch (PDOException $e) {
    error_log('Admin creation error: ' . $e->getMessage());
    $message = 'Could not create the administrator account.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create DenoFix Admin</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .box {
            background: white;
            padding: 30px;
            width: 350px;
            max-width: 90%;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,.1);
        }

        h2 {
            margin-top: 0;
            color: #075985;
        }

        input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            margin: 8px 0 16px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #075985;
            color: white;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }

        .message {
            margin-bottom: 15px;
            padding: 12px;
            background: #e0f2fe;
            border-radius: 6px;
        }

        a {
            display: block;
            margin-top: 18px;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="box">
    <h2>Create Admin Account</h2>

    <div class="message">
        <?= htmlspecialchars($message) ?>
    </div>

    <?php if (!$created && strpos($message, 'already exists') === false): ?>
        <form method="POST">
            <label>Admin Username</label>
            <input
                type="text"
                name="username"
                required
                minlength="3"
                autocomplete="username"
            >

            <label>Admin Password</label>
            <input
                type="password"
                name="password"
                required
                minlength="8"
                autocomplete="new-password"
            >

            <button type="submit">Create Administrator</button>
        </form>
    <?php endif; ?>

    <a href="login.php">Go to Admin Login</a>
</div>
</body>
</html>
