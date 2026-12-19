
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Customer Login | DenoFix Waterproof";
$error = "";

$email = "";

if (empty($_SESSION["login_csrf_token"])) {
    $_SESSION["login_csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["login_csrf_token"], $token)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Please enter a valid email address and password.";

    } else {

        try {
            $stmt = $pdo->prepare(
                "SELECT id, full_name, email, password_hash
                 FROM customer_accounts
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $customer &&
                password_verify($password, $customer["password_hash"])
            ) {

                session_regenerate_id(true);

                $_SESSION["customer_id"] = $customer["id"];
                $_SESSION["customer_name"] = $customer["full_name"];
                $_SESSION["customer_email"] = $customer["email"];

                // Generate a fresh CSRF token after successful login.
                $_SESSION["login_csrf_token"] = bin2hex(random_bytes(32));

                header("Location: customer-dashboard.php");
                exit;

            } else {
                $error = "Incorrect email address or password.";
            }

        } catch (PDOException $e) {
            error_log("Customer login error: " . $e->getMessage());
            $error = "Unable to process your login right now. Please try again.";
        }
    }
}

include __DIR__ . "/includes/header.php";
?>

<style>
/* LOGIN PAGE */
.df-login {
    min-height: 78vh;
    padding: 75px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        linear-gradient(rgba(5, 18, 39, 0.88), rgba(5, 18, 39, 0.92)),
        url("assets/images/login-bg.jpg") center/cover no-repeat;
}

.df-login-container {
    width: 100%;
    max-width: 1050px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #ffffff;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
}

.df-login-info {
    padding: 55px 45px;
    background: #071b36;
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.df-login-brand {
    color: #d6a94c;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 3px;
    margin-bottom: 18px;
}

.df-login-info h2 {
    font-size: 35px;
    line-height: 1.2;
    margin: 0 0 20px;
    color: #ffffff;
}

.df-login-info p {
    color: #d5deea;
    line-height: 1.8;
    font-size: 15px;
    margin-bottom: 25px;
}

.df-login-benefits {
    list-style: none;
    padding: 0;
    margin: 0;
}

.df-login-benefits li {
    padding: 11px 0;
    color: #f0f3f8;
    font-size: 14px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
}

.df-login-benefits li span {
    color: #d6a94c;
    margin-right: 10px;
    font-weight: bold;
}

.df-login-contact {
    margin-top: 35px;
    font-size: 14px;
    color: #d5deea;
}

.df-login-contact a {
    color: #e3bd69;
    text-decoration: none;
    font-weight: 700;
}

.df-login-form-panel {
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.df-login-heading {
    margin-bottom: 30px;
}

.df-login-heading .small-title {
    color: #b68b35;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-size: 12px;
    font-weight: 800;
    margin-bottom: 10px;
}

.df-login-heading h1 {
    color: #071b36;
    font-size: 32px;
    margin: 0 0 10px;
}

.df-login-heading p {
    color: #697586;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

.df-login-form .form-group {
    margin-bottom: 20px;
}

.df-login-form label {
    display: block;
    color: #172b45;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 9px;
}

.df-login-form input {
    width: 100%;
    box-sizing: border-box;
    padding: 15px 16px;
    border: 1px solid #dce2e9;
    border-radius: 8px;
    background: #f9fafc;
    color: #172b45;
    font-size: 14px;
    outline: none;
    transition: 0.25s;
}

.df-login-form input:focus {
    border-color: #c49a45;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(196, 154, 69, 0.12);
}

.df-login-button {
    width: 100%;
    padding: 16px;
    margin-top: 5px;
    border: none;
    border-radius: 8px;
    background: #c49a45;
    color: #071b36;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    transition: 0.25s;
}

.df-login-button:hover {
    background: #071b36;
    color: #ffffff;
    transform: translateY(-2px);
}

.df-login-register {
    text-align: center;
    color: #697586;
    font-size: 14px;
    margin-top: 25px;
}

.df-login-register a {
    color: #b68b35;
    font-weight: 800;
    text-decoration: none;
}

.df-login-register a:hover {
    text-decoration: underline;
}

.df-login-success,
.df-login-error {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.5;
}

.df-login-success {
    color: #17633b;
    background: #eaf8ef;
    border: 1px solid #b9e5c9;
}

.df-login-error {
    color: #a12626;
    background: #fff0f0;
    border: 1px solid #f0c4c4;
}

@media (max-width: 800px) {
    .df-login {
        padding: 45px 15px;
    }

    .df-login-container {
        max-width: 550px;
        grid-template-columns: 1fr;
    }

    .df-login-info {
        padding: 35px 30px;
    }

    .df-login-info h2 {
        font-size: 28px;
    }

    .df-login-form-panel {
        padding: 40px 30px;
    }
}

@media (max-width: 480px) {
    .df-login {
        padding: 25px 12px;
    }

    .df-login-info,
    .df-login-form-panel {
        padding: 30px 22px;
    }

    .df-login-heading h1 {
        font-size: 27px;
    }
}
</style>

<div class="df-login">

    <div class="df-login-container">

        <!-- LEFT INFORMATION PANEL -->
        <div class="df-login-info">

            <div class="df-login-brand">
                DENOFIX WATERPROOF
            </div>

            <h2>Welcome Back!</h2>

            <p>
                Access your DenoFix customer account to stay connected
                with our flooring and waterproofing services.
            </p>

            <ul class="df-login-benefits">
                <li><span>✓</span> Access your customer account</li>
                <li><span>✓</span> Keep track of your service requests</li>
                <li><span>✓</span> Explore our professional services</li>
                <li><span>✓</span> Contact our support team</li>
            </ul>

            <div class="df-login-contact">
                Need assistance?
                <br>
                Call us:
                <a href="tel:+254788662850">0788 662 850</a>
            </div>

        </div>

        <!-- RIGHT LOGIN FORM -->
        <div class="df-login-form-panel">

            <div class="df-login-heading">
                <div class="small-title">Customer Portal</div>

                <h1>Customer Login</h1>

                <p>
                    Enter your account details below to sign in.
                </p>
            </div>

            <?php if (isset($_GET["registered"])): ?>
                <div class="df-login-success">
                    Registration successful. You can now log in.
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="df-login-error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <form
                method="POST"
                action="login.php"
                class="df-login-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["login_csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                >

                <div class="form-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                        required
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="df-login-button">
                    LOGIN TO YOUR ACCOUNT
                </button>

            </form>

            <div class="df-login-register">
                Don't have an account?
                <a href="register.php">Create an account</a>
            </div>

        </div>

    </div>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
