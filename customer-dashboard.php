
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protect dashboard: customer must be logged in.
if (empty($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

$pageTitle = "My Dashboard | DenoFix Waterproof";

$customerName = $_SESSION["customer_name"] ?? "Customer";
$customerEmail = $_SESSION["customer_email"] ?? "";

$customerName = htmlspecialchars($customerName, ENT_QUOTES, "UTF-8");
$customerEmail = htmlspecialchars($customerEmail, ENT_QUOTES, "UTF-8");

include __DIR__ . "/includes/header.php";
?>

<style>
/* DENOFIX CUSTOMER DASHBOARD */

.df-dashboard {
    background: #f4f6f9;
    min-height: 75vh;
    padding: 55px 20px 75px;
}

.df-dashboard-container {
    width: 100%;
    max-width: 1200px;
    margin: auto;
}

/* WELCOME BANNER */

.df-dashboard-welcome {
    background: linear-gradient(120deg, #071b36, #12345b);
    border-radius: 16px;
    padding: 38px 40px;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
    margin-bottom: 30px;
    box-shadow: 0 12px 30px rgba(7, 27, 54, 0.13);
}

.df-dashboard-welcome .welcome-label {
    color: #e0b95f;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.df-dashboard-welcome h1 {
    color: #ffffff;
    font-size: 32px;
    margin: 0 0 10px;
    line-height: 1.3;
}

.df-dashboard-welcome p {
    color: #d5deea;
    font-size: 14px;
    margin: 0;
    line-height: 1.7;
}

.df-dashboard-logout {
    display: inline-block;
    padding: 13px 23px;
    border: 1px solid rgba(255,255,255,0.55);
    border-radius: 7px;
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    white-space: nowrap;
    transition: 0.25s;
}

.df-dashboard-logout:hover {
    background: #c49a45;
    border-color: #c49a45;
    color: #071b36;
}

/* ACCOUNT OVERVIEW */

.df-dashboard-overview {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 35px;
}

.df-overview-card {
    background: #ffffff;
    padding: 23px 25px;
    border-radius: 12px;
    border: 1px solid #e9edf2;
    box-shadow: 0 5px 18px rgba(0,0,0,0.035);
}

.df-overview-card .overview-label {
    display: block;
    color: #7a8492;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.df-overview-card strong {
    color: #071b36;
    font-size: 17px;
    overflow-wrap: anywhere;
}

/* SECTION TITLE */

.df-dashboard-section-heading {
    margin-bottom: 22px;
}

.df-dashboard-section-heading span {
    color: #b68b35;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.df-dashboard-section-heading h2 {
    color: #071b36;
    font-size: 25px;
    margin: 8px 0 7px;
}

.df-dashboard-section-heading p {
    color: #697586;
    font-size: 14px;
    margin: 0;
    line-height: 1.7;
}

/* DASHBOARD CARDS */

.df-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.df-dashboard-card {
    background: #ffffff;
    border: 1px solid #e9edf2;
    border-radius: 13px;
    padding: 28px;
    transition: 0.25s;
    box-shadow: 0 5px 18px rgba(0,0,0,0.035);
}

.df-dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.08);
    border-color: #d6b66f;
}

.df-dashboard-icon {
    width: 52px;
    height: 52px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f7f0e1;
    color: #a77b28;
    font-size: 23px;
    margin-bottom: 19px;
}

.df-dashboard-card h3 {
    color: #071b36;
    font-size: 19px;
    margin: 0 0 11px;
}

.df-dashboard-card p {
    color: #697586;
    font-size: 14px;
    line-height: 1.8;
    margin: 0 0 20px;
}

.df-dashboard-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #a77b28;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    transition: 0.2s;
}

.df-dashboard-link:hover {
    color: #071b36;
    gap: 13px;
}

/* SUPPORT BANNER */

.df-dashboard-support {
    margin-top: 35px;
    background: #ffffff;
    border: 1px solid #e9edf2;
    border-radius: 12px;
    padding: 27px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.df-dashboard-support h3 {
    color: #071b36;
    font-size: 18px;
    margin: 0 0 7px;
}

.df-dashboard-support p {
    color: #697586;
    font-size: 14px;
    margin: 0;
    line-height: 1.7;
}

.df-dashboard-support a {
    display: inline-block;
    background: #c49a45;
    color: #071b36;
    padding: 13px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
    transition: 0.25s;
}

.df-dashboard-support a:hover {
    background: #071b36;
    color: #ffffff;
}

/* RESPONSIVE */

@media (max-width: 700px) {
    .df-dashboard {
        padding: 35px 15px 55px;
    }

    .df-dashboard-welcome {
        padding: 28px 23px;
        flex-direction: column;
        align-items: flex-start;
    }

    .df-dashboard-welcome h1 {
        font-size: 26px;
    }

    .df-dashboard-overview {
        grid-template-columns: 1fr;
    }

    .df-dashboard-grid {
        grid-template-columns: 1fr;
    }

    .df-dashboard-support {
        flex-direction: column;
        align-items: flex-start;
        padding: 24px;
    }
}

@media (max-width: 400px) {
    .df-dashboard-welcome h1 {
        font-size: 23px;
    }

    .df-dashboard-card {
        padding: 23px;
    }

    .df-dashboard-section-heading h2 {
        font-size: 22px;
    }
}
</style>

<div class="df-dashboard">

    <div class="df-dashboard-container">

        <!-- WELCOME BANNER -->

        <div class="df-dashboard-welcome">

            <div>
                <div class="welcome-label">
                    DENOFIX CUSTOMER PORTAL
                </div>

                <h1>
                    Welcome, <?php echo $customerName; ?>!
                </h1>

                <p>
                    Manage your account and explore our professional
                    flooring and waterproofing solutions.
                </p>
            </div>

            <a href="logout.php" class="df-dashboard-logout">
                Logout
            </a>

        </div>

        <!-- ACCOUNT OVERVIEW -->

        <div class="df-dashboard-overview">

            <div class="df-overview-card">

                <span class="overview-label">Customer Name</span>

                <strong><?php echo $customerName; ?></strong>

            </div>

            <div class="df-overview-card">

                <span class="overview-label">Registered Email</span>

                <strong>
                    <?php
                    echo $customerEmail !== ""
                        ? $customerEmail
                        : "Not available";
                    ?>
                </strong>

            </div>

        </div>

        <!-- DASHBOARD SHORTCUTS -->

        <div class="df-dashboard-section-heading">

            <span>MY ACCOUNT</span>

            <h2>Manage Your Account</h2>

            <p>
                Choose an option below to continue.
            </p>

        </div>

        <div class="df-dashboard-grid">

            <!-- ACCOUNT DETAILS -->

            <div class="df-dashboard-card">

                <div class="df-dashboard-icon">👤</div>

                <h3>My Account</h3>

                <p>
                    View and manage your customer account and
                    registered contact details.
                </p>

                <a href="customer-account.php" class="df-dashboard-link">
                    Account Details →
                </a>

            </div>

            <!-- ORDERS -->

            <div class="df-dashboard-card">

                <div class="df-dashboard-icon">📦</div>

                <h3>My Orders</h3>

                <p>
                    Access your waterproofing and flooring
                    product orders.
                </p>

                <a href="my-orders.php" class="df-dashboard-link">
                    View Orders →
                </a>

            </div>

            <!-- REQUESTS -->

            <div class="df-dashboard-card">

                <div class="df-dashboard-icon">📋</div>

                <h3>My Requests</h3>

                <p>
                    Contact our team about your project,
                    service requirements or quotation.
                </p>

                <a href="contact.php" class="df-dashboard-link">
                    Request Assistance →
                </a>

            </div>

            <!-- SERVICES -->

            <div class="df-dashboard-card">

                <div class="df-dashboard-icon">🏗️</div>

                <h3>Our Services</h3>

                <p>
                    Explore our professional waterproofing
                    and epoxy flooring solutions.
                </p>

                <a href="services.php" class="df-dashboard-link">
                    Explore Services →
                </a>

            </div>

        </div>

        <!-- SUPPORT BANNER -->

        <div class="df-dashboard-support">

            <div>
                <h3>Need professional assistance?</h3>

                <p>
                    Our team is ready to help with your
                    flooring and waterproofing project.
                </p>
            </div>

            <a
                href="https://wa.me/254788662850"
                target="_blank"
                rel="noopener noreferrer"
            >
                Chat With Us
            </a>

        </div>

    </div>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
