
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Create Customer Account | DenoFix Waterproof";

$error = "";
$fullName = "";
$email = "";
$phone = "";

if (empty($_SESSION["register_token"])) {
    $_SESSION["register_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $fullName = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $phone = trim($_POST["phone"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["register_token"], $token)
    ) {
        $error = "Invalid form request. Please refresh and try again.";

    } elseif ($fullName === "" || $email === "" || $phone === "") {
        $error = "Please complete all required fields.";

    } elseif (strlen($fullName) > 150) {
        $error = "Your name is too long.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($email) > 190) {
        $error = "Your email address is too long.";

    } elseif (strlen($phone) > 30) {
        $error = "Please enter a valid phone number.";

    } elseif (strlen($password) < 8) {
        $error = "Your password must be at least 8 characters.";

    } elseif ($password !== $confirmPassword) {
        $error = "The passwords do not match.";

    } else {

        try {
            $check = $pdo->prepare(
                "SELECT id
                 FROM customer_accounts
                 WHERE email = ?
                 LIMIT 1"
            );

            $check->execute([$email]);

            if ($check->fetch(PDO::FETCH_ASSOC)) {

                $error = "An account with this email already exists.";

            } else {

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert = $pdo->prepare(
                    "INSERT INTO customer_accounts
                    (full_name, email, phone, password_hash)
                    VALUES (?, ?, ?, ?)"
                );

                $insert->execute([
                    $fullName,
                    $email,
                    $phone,
                    $passwordHash
                ]);

                session_regenerate_id(true);

                $_SESSION["register_token"] = bin2hex(random_bytes(32));

                header("Location: login.php?registered=1");
                exit;
            }

        } catch (PDOException $e) {
            error_log("Customer registration error: " . $e->getMessage());
            $error = "We could not create your account. Please try again.";
        }
    }
}

include __DIR__ . "/includes/header.php";
?>

<style>
/* DENOFIX CUSTOMER REGISTRATION */

.df-register {
    min-height: 80vh;
    padding: 65px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        linear-gradient(rgba(5, 18, 39, 0.91), rgba(5, 18, 39, 0.94)),
        url("assets/images/login-bg.jpg") center/cover no-repeat;
}

.df-register-container {
    width: 100%;
    max-width: 1050px;
    display: grid;
    grid-template-columns: 0.9fr 1.1fr;
    background: #ffffff;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
}

/* LEFT PANEL */

.df-register-info {
    padding: 50px 40px;
    background: #071b36;
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.df-register-brand {
    color: #d6a94c;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 3px;
    margin-bottom: 20px;
}

.df-register-info h2 {
    color: #ffffff;
    font-size: 34px;
    line-height: 1.2;
    margin: 0 0 18px;
}

.df-register-info p {
    color: #d5deea;
    font-size: 14px;
    line-height: 1.9;
    margin-bottom: 25px;
}

.df-register-benefits {
    list-style: none;
    padding: 0;
    margin: 0;
}

.df-register-benefits li {
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    color: #f0f3f8;
    font-size: 14px;
}

.df-register-benefits span {
    color: #d6a94c;
    margin-right: 10px;
    font-weight: 800;
}

.df-register-contact {
    margin-top: 30px;
    color: #d5deea;
    font-size: 14px;
    line-height: 1.8;
}

.df-register-contact a {
    color: #e3bd69;
    text-decoration: none;
    font-weight: 700;
}

/* FORM PANEL */

.df-register-form-panel {
    padding: 45px 45px;
}

.df-register-heading {
    margin-bottom: 27px;
}

.df-register-heading .small-title {
    color: #b68b35;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 9px;
}

.df-register-heading h1 {
    color: #071b36;
    font-size: 31px;
    margin: 0 0 9px;
}

.df-register-heading p {
    color: #697586;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

.df-register-form .form-group {
    margin-bottom: 17px;
}

.df-register-form label {
    display: block;
    color: #172b45;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 8px;
}

.df-register-form input {
    width: 100%;
    box-sizing: border-box;
    padding: 14px 15px;
    border: 1px solid #dce2e9;
    border-radius: 8px;
    background: #f9fafc;
    color: #172b45;
    font-size: 14px;
    outline: none;
    transition: 0.25s;
}

.df-register-form input:focus {
    border-color: #c49a45;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(196, 154, 69, 0.12);
}

.df-register-form small {
    display: block;
    color: #7a8492;
    font-size: 12px;
    margin-top: 7px;
}

.df-register-button {
    width: 100%;
    padding: 16px;
    margin-top: 8px;
    border: none;
    border-radius: 8px;
    background: #c49a45;
    color: #071b36;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    transition: 0.25s;
}

.df-register-button:hover {
    background: #071b36;
    color: #ffffff;
    transform: translateY(-2px);
}

.df-register-error {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    color: #a12626;
    background: #fff0f0;
    border: 1px solid #f0c4c4;
    font-size: 14px;
    line-height: 1.5;
}

.df-register-bottom {
    text-align: center;
    color: #697586;
    font-size: 14px;
    margin-top: 23px;
}

.df-register-bottom a {
    color: #b68b35;
    font-weight: 800;
    text-decoration: none;
}

.df-register-bottom a:hover {
    text-decoration: underline;
}

/* RESPONSIVE */

@media (max-width: 800px) {
    .df-register {
        padding: 40px 15px;
    }

    .df-register-container {
        max-width: 550px;
        grid-template-columns: 1fr;
    }

    .df-register-info {
        padding: 35px 30px;
    }

    .df-register-info h2 {
        font-size: 28px;
    }

    .df-register-form-panel {
        padding: 38px 30px;
    }
}

@media (max-width: 480px) {
    .df-register {
        padding: 25px 12px;
    }

    .df-register-info,
    .df-register-form-panel {
        padding: 30px 22px;
    }

    .df-register-heading h1 {
        font-size: 27px;
    }
}
</style>

<div class="df-register">

    <div class="df-register-container">

        <!-- INFORMATION PANEL -->

        <div class="df-register-info">

            <div class="df-register-brand">
                DENOFIX WATERPROOF
            </div>

            <h2>Create Your Customer Account</h2>

            <p>
                Join DenoFix Waterproof and access your customer account.
                We provide professional flooring and waterproofing
                solutions designed to protect and improve your property.
            </p>

            <ul class="df-register-benefits">
                <li><span>✓</span> Access your customer account</li>
                <li><span>✓</span> Request professional services</li>
                <li><span>✓</span> Explore our flooring solutions</li>
                <li><span>✓</span> Contact our support team</li>
            </ul>

            <div class="df-register-contact">
                Need help registering?
                <br>
                Call us:
                <a href="tel:+254788662850">0788 662 850</a>
            </div>

        </div>

        <!-- REGISTRATION FORM -->

        <div class="df-register-form-panel">

            <div class="df-register-heading">

                <div class="small-title">Customer Registration</div>

                <h1>Create Account</h1>

                <p>
                    Fill in your details below to create your DenoFix account.
                </p>

            </div>

            <?php if ($error !== ""): ?>
                <div class="df-register-error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <form
                method="POST"
                action="register.php"
                class="df-register-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["register_token"], ENT_QUOTES, "UTF-8"); ?>"
                >

                <div class="form-group">
                    <label for="full_name">Full Name</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter your full name"
                        value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, "UTF-8"); ?>"
                        required
                        maxlength="150"
                        autocomplete="name"
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                        required
                        maxlength="190"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="e.g. 0788662850"
                        value="<?php echo htmlspecialchars($phone, ENT_QUOTES, "UTF-8"); ?>"
                        required
                        maxlength="30"
                        autocomplete="tel"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Create Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >

                    <small>Use at least 8 characters.</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="df-register-button">
                    CREATE MY ACCOUNT
                </button>

            </form>

            <div class="df-register-bottom">
                Already have an account?
                <a href="login.php">Login here</a>
            </div>

        </div>

    </div>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
