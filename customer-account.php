
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged-in customers can access this page.
if (empty($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "My Account | DenoFix Waterproof";

try {
    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, phone, created_at
         FROM customer_accounts
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->execute([$_SESSION["customer_id"]]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Customer account error: " . $e->getMessage());
    $customer = false;
}

if (!$customer) {
    $_SESSION = [];
    session_destroy();

    header("Location: login.php");
    exit;
}

function accountEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$customerName = $customer["full_name"] ?? "Customer";
$customerEmail = $customer["email"] ?? "Not provided";
$customerPhone = $customer["phone"] ?? "Not provided";

$initial = strtoupper(substr(trim($customerName), 0, 1));

$registrationDate = "Not available";

if (!empty($customer["created_at"])) {
    $timestamp = strtotime($customer["created_at"]);

    if ($timestamp !== false) {
        $registrationDate = date("d M Y", $timestamp);
    }
}

include __DIR__ . "/includes/header.php";
?>

<style>
/* DENOFIX CUSTOMER ACCOUNT */

.df-account {
    min-height: 75vh;
    background: #f4f6f9;
    padding: 55px 20px 75px;
}

.df-account-container {
    max-width: 1050px;
    width: 100%;
    margin: auto;
}

/* PAGE HEADING */

.df-account-heading {
    margin-bottom: 28px;
}

.df-account-heading span {
    color: #b68b35;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
}

.df-account-heading h1 {
    color: #071b36;
    font-size: 31px;
    margin: 9px 0;
}

.df-account-heading p {
    color: #697586;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* ACCOUNT CARD */

.df-account-card {
    background: #ffffff;
    border: 1px solid #e8edf2;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 28px rgba(0,0,0,0.05);
}

.df-account-profile {
    background: linear-gradient(120deg, #071b36, #12345b);
    padding: 38px;
    display: flex;
    align-items: center;
    gap: 22px;
}

.df-account-avatar {
    width: 78px;
    height: 78px;
    min-width: 78px;
    border-radius: 50%;
    background: #c49a45;
    color: #071b36;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: 800;
    border: 4px solid rgba(255,255,255,0.25);
}

.df-account-profile h2 {
    color: #ffffff;
    font-size: 25px;
    margin: 0 0 9px;
}

.df-account-profile p {
    color: #d5deea;
    font-size: 14px;
    margin: 0;
}

.df-account-badge {
    display: inline-block;
    margin-top: 12px;
    padding: 6px 12px;
    background: rgba(214,169,76,0.17);
    border: 1px solid rgba(214,169,76,0.5);
    border-radius: 30px;
    color: #f0cc7b;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
}

/* INFORMATION */

.df-account-content {
    padding: 35px 38px;
}

.df-account-content h3 {
    color: #071b36;
    font-size: 19px;
    margin: 0 0 22px;
}

.df-account-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.df-account-detail {
    padding: 20px;
    background: #f8f9fb;
    border: 1px solid #edf0f4;
    border-radius: 9px;
    min-width: 0;
}

.df-account-detail span {
    display: block;
    color: #7a8492;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

.df-account-detail strong {
    display: block;
    color: #172b45;
    font-size: 15px;
    overflow-wrap: anywhere;
}

/* ACCOUNT ACTIONS */

.df-account-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 30px;
    padding-top: 25px;
    border-top: 1px solid #edf0f4;
}

.df-account-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 13px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
    transition: 0.25s;
}

.df-account-btn-primary {
    background: #c49a45;
    color: #071b36;
}

.df-account-btn-primary:hover {
    background: #071b36;
    color: #ffffff;
}

.df-account-btn-outline {
    border: 1px solid #071b36;
    color: #071b36;
}

.df-account-btn-outline:hover {
    background: #071b36;
    color: #ffffff;
}

/* SECURITY NOTE */

.df-account-security {
    margin-top: 22px;
    padding: 19px 22px;
    background: #fffaf0;
    border: 1px solid #f0dfb9;
    border-radius: 9px;
    color: #74551c;
    font-size: 13px;
    line-height: 1.7;
}

/* RESPONSIVE */

@media (max-width: 650px) {
    .df-account {
        padding: 35px 15px 55px;
    }

    .df-account-heading h1 {
        font-size: 26px;
    }

    .df-account-profile {
        padding: 27px 23px;
        gap: 16px;
    }

    .df-account-avatar {
        width: 62px;
        height: 62px;
        min-width: 62px;
        font-size: 26px;
    }

    .df-account-profile h2 {
        font-size: 20px;
    }

    .df-account-content {
        padding: 27px 22px;
    }

    .df-account-details {
        grid-template-columns: 1fr;
        gap: 13px;
    }

    .df-account-actions {
        flex-direction: column;
    }

    .df-account-btn {
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<div class="df-account">

    <div class="df-account-container">

        <!-- PAGE HEADING -->

        <div class="df-account-heading">

            <span>CUSTOMER PORTAL</span>

            <h1>My Account Details</h1>

            <p>
                View your registered DenoFix Waterproof account information.
            </p>

        </div>

        <!-- ACCOUNT CARD -->

        <div class="df-account-card">

            <!-- PROFILE HEADER -->

            <div class="df-account-profile">

                <div class="df-account-avatar">
                    <?php echo accountEscape($initial); ?>
                </div>

                <div>

                    <h2>
                        <?php echo accountEscape($customerName); ?>
                    </h2>

                    <p>
                        DenoFix Waterproof Customer
                    </p>

                    <span class="df-account-badge">
                        REGISTERED CUSTOMER
                    </span>

                </div>

            </div>

            <!-- ACCOUNT INFORMATION -->

            <div class="df-account-content">

                <h3>Personal Information</h3>

                <div class="df-account-details">

                    <div class="df-account-detail">

                        <span>Full Name</span>

                        <strong>
                            <?php echo accountEscape($customerName); ?>
                        </strong>

                    </div>

                    <div class="df-account-detail">

                        <span>Email Address</span>

                        <strong>
                            <?php echo accountEscape($customerEmail); ?>
                        </strong>

                    </div>

                    <div class="df-account-detail">

                        <span>Phone Number</span>

                        <strong>
                            <?php echo accountEscape($customerPhone); ?>
                        </strong>

                    </div>

                    <div class="df-account-detail">

                        <span>Registration Date</span>

                        <strong>
                            <?php echo accountEscape($registrationDate); ?>
                        </strong>

                    </div>

                </div>

                <!-- ACTION BUTTONS -->

                <div class="df-account-actions">

                    <a
                        href="customer-dashboard.php"
                        class="df-account-btn df-account-btn-primary"
                    >
                        Back to Dashboard
                    </a>

                    <a
                        href="logout.php"
                        class="df-account-btn df-account-btn-outline"
                    >
                        Logout
                    </a>

                </div>

            </div>

        </div>

        <!-- SECURITY MESSAGE -->

        <div class="df-account-security">
            <strong>Account Security:</strong>
            Keep your login password private. If you need assistance
            with your account, contact the DenoFix support team.
        </div>

    </div>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
