
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// If already logged in, go to the admin dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

// Create CSRF token.
if (empty($_SESSION['admin_login_token'])) {
    $_SESSION['admin_login_token'] = bin2hex(random_bytes(32));
}

function adminLoginEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['admin_login_token']) ||
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['admin_login_token'], $csrfToken)
    ) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id, username, password
                 FROM admins
                 WHERE username = ?
                 LIMIT 1"
            );

            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['admin_username'] = $admin['username'];

                // Generate a new token after successful login.
                $_SESSION['admin_login_token'] = bin2hex(random_bytes(32));

                header('Location: index.php');
                exit;
            }

            $error = 'Invalid username or password.';

        } catch (PDOException $e) {
            error_log('Admin login error: ' . $e->getMessage());
            $error = 'Unable to complete login. Please check your database connection.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | DenoFix Waterproof</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(205, 164, 52, .15), transparent 35%),
                linear-gradient(135deg, #071a30, #102b49 60%, #071a30);
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            padding: 42px 35px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 25px 70px rgba(0, 0, 0, .3);
        }

        .brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-mark {
            width: 65px;
            height: 65px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            background: #102b49;
            color: #d6ae4b;
            font-size: 25px;
            font-weight: 800;
        }

        .brand h1 {
            margin: 0;
            color: #102b49;
            font-size: 25px;
        }

        .brand p {
            margin: 8px 0 0;
            color: #b28a2e;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .subtitle {
            margin: 0 0 25px;
            color: #64748b;
            text-align: center;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #172b43;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #d8e0e9;
            border-radius: 8px;
            outline: none;
            background: #f8fafc;
            color: #172b43;
            font-size: 15px;
        }

        input:focus {
            border-color: #c49a38;
            box-shadow: 0 0 0 3px rgba(196, 154, 56, .13);
            background: #fff;
        }

        button {
            width: 100%;
            padding: 15px;
            margin-top: 8px;
            border: none;
            border-radius: 8px;
            background: #102b49;
            color: #fff;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        button:hover {
            background: #c49a38;
            color: #102b49;
        }

        .error {
            padding: 13px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 14px;
            line-height: 1.5;
        }

        .back-link {
            display: block;
            margin-top: 25px;
            color: #102b49;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            color: #b28a2e;
        }

        .security-note {
            margin-top: 27px;
            padding-top: 18px;
            border-top: 1px solid #e8edf2;
            color: #94a3b8;
            text-align: center;
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 32px 23px;
            }

            .brand h1 {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="brand">
        <div class="brand-mark">DF</div>

        <h1>DenoFix Waterproof</h1>

        <p>FLOORING &amp; WATERPROOFING</p>
    </div>

    <p class="subtitle">Administrator Portal</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= adminLoginEscape($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= adminLoginEscape($_SESSION['admin_login_token']) ?>"
        >

        <div class="form-group">
            <label for="username">Administrator Username</label>

            <input
                type="text"
                id="username"
                name="username"
                value="<?= adminLoginEscape($username) ?>"
                placeholder="Enter your username"
                autocomplete="username"
                maxlength="100"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit">Sign In to Dashboard</button>

    </form>

    <a class="back-link" href="../index.php">
        &larr; Back to Website
    </a>

    <div class="security-note">
        Secure Administrator Access<br>
        &copy; <?= date('Y') ?> DenoFix Waterproof
    </div>

</div>

</body>
</html>
