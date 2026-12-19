```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Contact DenoFix Waterproof | Request a Quotation";

$errorMessage = "";
$successMessage = "";
$whatsappUrl = "";

$name = "";
$phone = "";
$email = "";
$service = "";
$message = "";

$services = [
    "Roof Waterproofing",
    "Bathroom Waterproofing",
    "Basement Waterproofing",
    "Parapet Wall Waterproofing",
    "Water Tank Waterproofing",
    "Parapet Wall Waterproofing",
    "Singles Waterproofing",
    "Epoxy Flooring",
    "Terrace Waterproofing",
    "Other"
];

function contactEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

if (empty($_SESSION["contact_csrf_token"])) {
    $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| SHOW SUCCESS MESSAGE AFTER REDIRECT
|--------------------------------------------------------------------------
*/

if (!empty($_SESSION["contact_success"])) {
    $successMessage = $_SESSION["contact_success"];
    unset($_SESSION["contact_success"]);
}

if (!empty($_SESSION["contact_whatsapp_url"])) {
    $whatsappUrl = $_SESSION["contact_whatsapp_url"];
    unset($_SESSION["contact_whatsapp_url"]);
}

/*
|--------------------------------------------------------------------------
| PROCESS CONTACT FORM
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $service = trim($_POST["service"] ?? "");
    $message = trim($_POST["message"] ?? "");

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["contact_csrf_token"], $submittedToken)
    ) {

        $errorMessage = "Your form session has expired. Please refresh the page and try again.";

    } elseif ($name === "" || $phone === "" || $message === "") {

        $errorMessage = "Please fill in your name, phone number and message.";

    } elseif (
        strlen($name) > 150 ||
        strlen($phone) > 30 ||
        strlen($email) > 190
    ) {

        $errorMessage = "One or more fields contain too many characters.";

    } elseif (strlen($message) > 3000) {

        $errorMessage = "Your message is too long. Please shorten it.";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $errorMessage = "Please enter a valid email address.";

    } elseif (
        $service !== "" &&
        !in_array($service, $services, true)
    ) {

        $errorMessage = "Please select a valid service.";

    } else {

        try {

            $subject = $service !== ""
                ? $service
                : "General enquiry";

            /*
             * SAVE CUSTOMER ENQUIRY
             */

            $saveEnquiry = $pdo->prepare("
                INSERT INTO contact_messages
                (
                    name,
                    email,
                    phone,
                    subject,
                    message,
                    status
                )
                VALUES
                (
                    :name,
                    :email,
                    :phone,
                    :subject,
                    :message,
                    'Unread'
                )
            ");

            $saveEnquiry->execute([
                ":name" => $name,
                ":email" => $email !== "" ? $email : null,
                ":phone" => $phone,
                ":subject" => $subject,
                ":message" => $message
            ]);

            /*
             * PREPARE WHATSAPP MESSAGE
             */

            $whatsappMessage =
                "Hello DenoFix Waterproof,\n\n" .
                "I have submitted an enquiry through your website.\n\n" .
                "Name: " . $name . "\n" .
                "Phone: " . $phone . "\n" .
                "Email: " . ($email ?: "Not provided") . "\n" .
                "Service: " . ($service ?: "General enquiry") . "\n" .
                "Message: " . $message;

            $whatsappUrl =
                "https://wa.me/254788662850?text=" .
                urlencode($whatsappMessage);

            /*
             * SAVE SUCCESS MESSAGE
             */

            $_SESSION["contact_success"] =
                "Thank you! Your enquiry has been successfully submitted to DenoFix Waterproof. Our team will review your request.";

            $_SESSION["contact_whatsapp_url"] = $whatsappUrl;

            /*
             * RESET FORM SECURITY TOKEN
             */

            $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));

            /*
             * PREVENT DUPLICATE FORM SUBMISSION
             */

            header("Location: contact.php?submitted=1");
            exit;

        } catch (PDOException $e) {

            error_log(
                "DenoFix contact enquiry error: " .
                $e->getMessage()
            );

            $errorMessage =
                "We could not submit your enquiry. Please try again or contact us directly on WhatsApp.";
        }
    }
}

include __DIR__ . "/includes/header.php";
?>

<style>
.df-contact {
    --df-navy: #101d35;
    --df-gold: #d5a84d;
    --df-gold-light: #f0d18a;
    --df-text: #273449;
    --df-muted: #697586;
    --df-border: #e5e9ef;

    color: var(--df-text);
    background: #f7f8fa;
    overflow: hidden;
}

.df-contact * {
    box-sizing: border-box;
}

.df-contact a {
    text-decoration: none;
}

.df-container {
    width: min(1160px, calc(100% - 40px));
    margin: 0 auto;
}

.df-contact-hero {
    position: relative;
    padding: 105px 20px 100px;
    color: #fff;
    text-align: center;
    background:
        radial-gradient(circle at 15% 20%, rgba(213,168,77,.18), transparent 30%),
        radial-gradient(circle at 85% 80%, rgba(213,168,77,.12), transparent 28%),
        linear-gradient(120deg, #0c172b, #172b49 65%, #101d35);
}

.df-contact-hero::before,
.df-contact-hero::after {
    content: "";
    position: absolute;
    width: 240px;
    height: 240px;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 50%;
    pointer-events: none;
}

.df-contact-hero::before {
    top: -120px;
    left: -70px;
}

.df-contact-hero::after {
    right: -90px;
    bottom: -140px;
    width: 330px;
    height: 330px;
}

.df-contact-hero-content {
    position: relative;
    z-index: 1;
    max-width: 760px;
    margin: auto;
    animation: dfContactFade .8s ease both;
}

.df-contact-eyebrow {
    display: inline-block;
    margin-bottom: 17px;
    color: var(--df-gold-light);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
}

.df-contact-hero h1 {
    margin: 0 0 18px;
    color: #fff;
    font-size: clamp(34px, 5vw, 56px);
    line-height: 1.12;
    font-weight: 800;
}

.df-contact-hero h1 span {
    color: var(--df-gold-light);
}

.df-contact-hero p {
    max-width: 620px;
    margin: 0 auto;
    color: rgba(255,255,255,.78);
    font-size: 17px;
    line-height: 1.8;
}

.df-contact-main {
    padding: 85px 0;
}

.df-contact-grid {
    display: grid;
    grid-template-columns: .88fr 1.12fr;
    gap: 35px;
    align-items: start;
}

.df-contact-label {
    display: inline-block;
    margin-bottom: 13px;
    color: #b58a35;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.df-contact-heading {
    margin: 0 0 15px;
    color: var(--df-navy);
    font-size: clamp(26px, 3vw, 34px);
    line-height: 1.2;
    font-weight: 800;
}

.df-contact-intro {
    margin: 0 0 30px;
    color: var(--df-muted);
    font-size: 15px;
    line-height: 1.8;
}

.df-contact-info {
    padding: 10px 0;
}

.df-contact-detail {
    display: flex;
    align-items: center;
    gap: 17px;
    margin-bottom: 16px;
    padding: 21px;
    background: #fff;
    border: 1px solid var(--df-border);
    border-radius: 13px;
    transition: .3s ease;
}

.df-contact-detail:hover {
    transform: translateY(-4px);
    border-color: rgba(213,168,77,.55);
    box-shadow: 0 12px 30px rgba(16,29,53,.07);
}

.df-contact-icon {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 52px;
    height: 52px;
    color: var(--df-gold);
    background: #fbf5e9;
    border-radius: 12px;
    font-size: 23px;
}

.df-contact-detail h3 {
    margin: 0 0 6px;
    color: var(--df-navy);
    font-size: 15px;
    font-weight: 800;
}

.df-contact-detail p,
.df-contact-detail a {
    display: inline-block;
    margin: 0;
    color: var(--df-muted);
    font-size: 14px;
    line-height: 1.6;
}

.df-contact-detail a:hover {
    color: #b58a35;
}

.df-contact-whatsapp {
    position: relative;
    margin-top: 27px;
    padding: 30px;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(135deg, #10203a, #1b3557);
    border-radius: 16px;
}

.df-contact-whatsapp::after {
    content: "✦";
    position: absolute;
    top: -23px;
    right: 15px;
    color: rgba(255,255,255,.07);
    font-size: 125px;
}

.df-contact-whatsapp h3 {
    position: relative;
    z-index: 1;
    margin: 0 0 10px;
    color: #fff;
    font-size: 21px;
}

.df-contact-whatsapp p {
    position: relative;
    z-index: 1;
    margin: 0 0 22px;
    color: rgba(255,255,255,.75);
    font-size: 14px;
    line-height: 1.7;
}

.df-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 48px;
    padding: 13px 22px;
    border: 0;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 800;
    text-align: center;
    cursor: pointer;
    transition: .25s ease;
}

.df-btn:hover {
    transform: translateY(-3px);
}

.df-btn-gold {
    color: #172238;
    background: var(--df-gold);
    box-shadow: 0 7px 18px rgba(213,168,77,.2);
}

.df-btn-gold:hover {
    color: #172238;
    background: var(--df-gold-light);
}

.df-btn-whatsapp {
    position: relative;
    z-index: 1;
    color: #fff;
    background: #168b53;
}

.df-btn-whatsapp:hover {
    color: #fff;
    background: #117342;
}

.df-contact-form-card {
    padding: 40px;
    background: #fff;
    border: 1px solid var(--df-border);
    border-radius: 17px;
    box-shadow: 0 15px 45px rgba(16,29,53,.06);
}

.df-contact-form-card .df-contact-intro {
    margin-bottom: 25px;
}

.df-contact-error,
.df-contact-success {
    margin-bottom: 22px;
    padding: 16px 18px;
    border-radius: 8px;
    font-size: 14px;
    line-height: 1.6;
}

.df-contact-error {
    color: #9f2525;
    background: #fff0f0;
    border: 1px solid #f1caca;
}

.df-contact-success {
    color: #17633b;
    background: #ecf9f0;
    border: 1px solid #b8e4c6;
}

.df-contact-success strong {
    display: block;
    margin-bottom: 5px;
}

.df-contact-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 19px;
}

.df-form-group {
    min-width: 0;
}

.df-form-group.full-width {
    grid-column: 1 / -1;
}

.df-form-group label {
    display: block;
    margin-bottom: 8px;
    color: var(--df-navy);
    font-size: 13px;
    font-weight: 700;
}

.df-form-group input,
.df-form-group select,
.df-form-group textarea {
    display: block;
    width: 100%;
    padding: 14px 15px;
    color: var(--df-text);
    background: #fbfcfd;
    border: 1px solid #dfe4eb;
    border-radius: 8px;
    outline: none;
    font-family: inherit;
    font-size: 14px;
    transition: .25s ease;
}

.df-form-group input,
.df-form-group select {
    min-height: 49px;
}

.df-form-group textarea {
    min-height: 145px;
    resize: vertical;
    line-height: 1.6;
}

.df-form-group input:focus,
.df-form-group select:focus,
.df-form-group textarea:focus {
    background: #fff;
    border-color: var(--df-gold);
    box-shadow: 0 0 0 3px rgba(213,168,77,.14);
}

.df-form-group input::placeholder,
.df-form-group textarea::placeholder {
    color: #a0a8b4;
}

.df-contact-submit {
    grid-column: 1 / -1;
    width: 100%;
    min-height: 54px;
    margin-top: 3px;
    font-size: 14px;
}

.df-contact-note {
    grid-column: 1 / -1;
    margin: -5px 0 0;
    color: #7b8491;
    font-size: 12px;
    line-height: 1.6;
    text-align: center;
}

.df-contact-bottom {
    padding: 0 0 75px;
}

.df-contact-bottom-inner {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    padding: 25px;
    background: #fff;
    border: 1px solid var(--df-border);
    border-radius: 13px;
}

.df-contact-benefit {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: var(--df-navy);
    font-size: 13px;
    font-weight: 700;
    text-align: center;
}

.df-contact-benefit span {
    color: #b58a35;
    font-size: 20px;
}

@keyframes dfContactFade {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 850px) {
    .df-contact-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .df-contact-info {
        max-width: 650px;
    }

    .df-contact-form-card {
        padding: 32px;
    }
}

@media (max-width: 600px) {
    .df-container {
        width: min(100% - 28px, 1160px);
    }

    .df-contact-hero {
        padding: 75px 15px;
    }

    .df-contact-hero p {
        font-size: 15px;
    }

    .df-contact-main {
        padding: 55px 0;
    }

    .df-contact-form-card {
        padding: 23px 18px;
    }

    .df-contact-form {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .df-form-group.full-width,
    .df-contact-submit,
    .df-contact-note {
        grid-column: auto;
    }

    .df-contact-bottom-inner {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .df-contact-benefit {
        justify-content: flex-start;
        text-align: left;
    }

    .df-contact-whatsapp {
        padding: 25px 21px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .df-contact *,
    .df-contact *::before,
    .df-contact *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>

<div class="df-contact">

    <section class="df-contact-hero">
        <div class="df-contact-hero-content">
            <span class="df-contact-eyebrow">GET IN TOUCH</span>

            <h1>
                Let's Talk About Your
                <span>Project</span>
            </h1>

            <p>
                Looking for reliable waterproofing, flooring or construction
                solutions? Talk to DenoFix Waterproof. We are ready to help
                you protect and improve your property.
            </p>
        </div>
    </section>

    <section class="df-contact-main">
        <div class="df-container df-contact-grid">

            <div class="df-contact-info">

                <span class="df-contact-label">CONTACT INFORMATION</span>

                <h2 class="df-contact-heading">
                    We Are Ready to Help
                </h2>

                <p class="df-contact-intro">
                    Have a question, need professional advice or want
                    a quotation? Reach out to our team using any of
                    the contact options below.
                </p>

                <div class="df-contact-detail">
                    <div class="df-contact-icon">☎</div>
                    <div>
                        <h3>Call Us</h3>
                        <a href="tel:+254788662850">+254 788 662 850</a>
                    </div>
                </div>

                <div class="df-contact-detail">
                    <div class="df-contact-icon">✉</div>
                    <div>
                        <h3>WhatsApp</h3>
                        <a href="https://wa.me/254788662850"
                           target="_blank"
                           rel="noopener noreferrer">
                            Chat with DenoFix
                        </a>
                    </div>
                </div>

                <div class="df-contact-detail">
                    <div class="df-contact-icon">⌖</div>
                    <div>
                        <h3>Our Location</h3>
                        <p>Kenya</p>
                    </div>
                </div>

                <div class="df-contact-whatsapp">
                    <h3>Need a Quick Response?</h3>
                    <p>
                        Send us a direct WhatsApp message.
                        Tell us what you need and our team can assist you.
                    </p>

                    <a href="https://wa.me/254788662850"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="df-btn df-btn-whatsapp">
                        <span>✆</span>
                        Chat on WhatsApp
                    </a>
                </div>

            </div>

            <div class="df-contact-form-card">

                <span class="df-contact-label">PROJECT ENQUIRY</span>

                <h2 class="df-contact-heading">
                    Request a Quotation
                </h2>

                <p class="df-contact-intro">
                    Fill in your details and tell us about your project.
                    Your enquiry will be saved and you can then contact
                    our team through WhatsApp.
                </p>

                <?php if ($errorMessage !== ""): ?>
                    <div class="df-contact-error" role="alert">
                        <?php echo contactEscape($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <?php if ($successMessage !== ""): ?>
                    <div class="df-contact-success" role="status">
                        <strong>✓ Enquiry successfully submitted!</strong>
                        <?php echo contactEscape($successMessage); ?>

                        <?php if ($whatsappUrl !== ""): ?>
                            <p style="margin:14px 0 0;">
                                <a href="<?php echo contactEscape($whatsappUrl); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="df-btn df-btn-whatsapp">
                                    Continue to WhatsApp ↗
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" class="df-contact-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo contactEscape($_SESSION["contact_csrf_token"]); ?>">

                    <div class="df-form-group full-width">
                        <label for="name">Full Name *</label>
                        <input type="text"
                               id="name"
                               name="name"
                               placeholder="Enter your full name"
                               value="<?php echo contactEscape($name); ?>"
                               autocomplete="name"
                               maxlength="150"
                               required>
                    </div>

                    <div class="df-form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel"
                               id="phone"
                               name="phone"
                               placeholder="e.g. 07XX XXX XXX"
                               value="<?php echo contactEscape($phone); ?>"
                               autocomplete="tel"
                               maxlength="30"
                               required>
                    </div>

                    <div class="df