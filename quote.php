
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Request a Free Quote | DenoFix Waterproof";

$success = "";
$error = "";

$name = "";
$phone = "";
$email = "";
$service = "";
$location = "";
$message = "";

/*
|--------------------------------------------------------------------------
| AVAILABLE SERVICES
|--------------------------------------------------------------------------
*/

$services = [
    "Roof Waterproofing",
    "Bathroom Waterproofing",
    "Basement Waterproofing",
    "Parapet Wall Waterproofing",
    "Water Tank Waterproofing",
    "Singles Waterproofing",
    "Epoxy Flooring",
    "Terrace Waterproofing",
    "Swimming Pool Waterproofing",
    "Other"
];

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION["quote_token"]) ||
    !is_string($_SESSION["quote_token"])
) {
    $_SESSION["quote_token"] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function quoteEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function quotePostValue(string $key): string
{
    $value = $_POST[$key] ?? "";

    return is_string($value) ? trim($value) : "";
}

/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGE
|--------------------------------------------------------------------------
*/

if (isset($_SESSION["quote_success"])) {
    $success = $_SESSION["quote_success"];
    unset($_SESSION["quote_success"]);
}

/*
|--------------------------------------------------------------------------
| PROCESS FORM SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = quotePostValue("name");
    $phone = quotePostValue("phone");
    $email = quotePostValue("email");
    $service = quotePostValue("service");
    $location = quotePostValue("location");
    $message = quotePostValue("message");

    $token = quotePostValue("quote_token");
    $sessionToken = $_SESSION["quote_token"] ?? "";

    if (
        !is_string($sessionToken) ||
        $sessionToken === "" ||
        $token === "" ||
        !hash_equals($sessionToken, $token)
    ) {
        $error = "Your session has expired. Please refresh the page and try again.";

    } elseif (
        $name === "" ||
        $phone === "" ||
        $service === "" ||
        $location === ""
    ) {
        $error = "Please complete all required fields.";

    } elseif (strlen($name) > 150) {
        $error = "Your name is too long.";

    } elseif (
        strlen($phone) > 30 ||
        !preg_match('/^[0-9+\s()\-]{7,30}$/', $phone)
    ) {
        $error = "Please enter a valid phone number.";

    } elseif (
        $email !== "" &&
        (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        )
    ) {
        $error = "Please enter a valid email address.";

    } elseif (!in_array($service, $services, true)) {
        $error = "Please select a valid service.";

    } elseif (strlen($location) > 255) {
        $error = "The project location is too long.";

    } elseif (strlen($message) > 11000) {
        $error = "Your project description is too long.";

    } else {

        try {

            /*
            |--------------------------------------------------------------------------
            | SAVE LOCATION IN EXISTING MESSAGE COLUMN
            |--------------------------------------------------------------------------
            | The existing quotes table has no separate location column.
            */

            $savedMessage =
                "PROJECT LOCATION: " . $location .
                "\n\nPROJECT DETAILS:\n" .
                ($message !== "" ? $message : "No additional details provided.");

            /*
            |--------------------------------------------------------------------------
            | INSERT QUOTE REQUEST
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO quotes (
                    name,
                    phone,
                    email,
                    service,
                    message,
                    status
                ) VALUES (
                    :name,
                    :phone,
                    :email,
                    :service,
                    :message,
                    :status
                )
            ");

            $stmt->execute([
                ":name" => $name,
                ":phone" => $phone,
                ":email" => $email !== "" ? $email : null,
                ":service" => $service,
                ":message" => $savedMessage,
                ":status" => "New"
            ]);

            /*
            |--------------------------------------------------------------------------
            | CLEAR FORM AND REDIRECT
            |--------------------------------------------------------------------------
            */

            $_SESSION["quote_token"] = bin2hex(random_bytes(32));

            $_SESSION["quote_success"] =
                "Thank you! Your quotation request has been received successfully. Our team will contact you soon.";

            header("Location: quote.php");
            exit;

        } catch (PDOException $e) {

            error_log(
                "DenoFix quote submission error: " . $e->getMessage()
            );

            $error = "We could not submit your quotation request. Please try again or contact our team.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD PUBLIC HEADER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/includes/header.php";

?>

<style>

.df-quote-page {
    --q-navy: #10243a;
    --q-navy-light: #1d3855;
    --q-gold: #d4aa58;
    --q-text: #263445;
    --q-muted: #6b7785;

    padding: 75px 20px 90px;
    background: #f5f7fa;
    color: var(--q-text);
}

.df-quote-container {
    width: 100%;
    max-width: 1050px;
    margin: 0 auto;
}

/* HEADING */

.df-quote-heading {
    max-width: 760px;
    margin: 0 auto 40px;
    text-align: center;
}

.df-quote-kicker {
    display: inline-block;
    margin-bottom: 12px;
    color: #a77c2d;
    font-size: 11px;
    font-weight: 850;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.df-quote-heading h1 {
    margin: 0 0 16px;
    color: var(--q-navy);
    font-size: clamp(32px, 5vw, 46px);
    line-height: 1.2;
}

.df-quote-heading p {
    margin: 0;
    color: var(--q-muted);
    font-size: 15px;
    line-height: 1.9;
}

/* FORM CARD */

.df-quote-card {
    padding: 42px;
    border: 1px solid #e5eaf0;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 18px 50px rgba(16, 36, 58, .07);
}

.df-quote-card-heading {
    margin-bottom: 30px;
    padding-bottom: 22px;
    border-bottom: 1px solid #e9edf2;
}

.df-quote-card-heading h2 {
    margin: 0 0 9px;
    color: var(--q-navy);
    font-size: 23px;
}

.df-quote-card-heading p {
    margin: 0;
    color: var(--q-muted);
    font-size: 13px;
    line-height: 1.7;
}

/* GRID */

.df-quote-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.df-quote-field {
    min-width: 0;
    margin-bottom: 2px;
}

.df-quote-field.full {
    grid-column: 1 / -1;
}

.df-quote-field label {
    display: block;
    margin-bottom: 10px;
    color: #263445;
    font-size: 13px;
    font-weight: 800;
}

.df-quote-field label span {
    color: #bd8d35;
}

.df-quote-field input,
.df-quote-field select,
.df-quote-field textarea {
    display: block;
    width: 100%;
    min-height: 51px;
    padding: 13px 15px;
    border: 1px solid #d8dfe8;
    border-radius: 6px;
    outline: none;
    background: #fff;
    color: #17243a;
    font-family: inherit;
    font-size: 14px;
    transition: border-color .2s, box-shadow .2s;
}

.df-quote-field select {
    cursor: pointer;
}

.df-quote-field textarea {
    min-height: 155px;
    resize: vertical;
    line-height: 1.8;
}

.df-quote-field input:focus,
.df-quote-field select:focus,
.df-quote-field textarea:focus {
    border-color: var(--q-gold);
    box-shadow: 0 0 0 3px rgba(212, 170, 88, .14);
}

.df-quote-field input::placeholder,
.df-quote-field textarea::placeholder {
    color: #a0aaba;
}

.df-quote-field small {
    display: block;
    margin-top: 7px;
    color: #8994a3;
    font-size: 11px;
    line-height: 1.6;
}

/* SUBMIT BUTTON */

.df-quote-submit {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 56px;
    margin-top: 28px;
    padding: 15px 20px;
    border: 0;
    border-radius: 5px;
    background: var(--q-navy);
    color: #fff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 850;
    letter-spacing: .4px;
    cursor: pointer;
    transition: background .25s, transform .25s;
}

.df-quote-submit:hover {
    background: var(--q-gold);
    color: var(--q-navy);
    transform: translateY(-2px);
}

/* ALERT MESSAGES */

.df-quote-message {
    margin-bottom: 26px;
    padding: 17px 19px;
    border-radius: 6px;
    font-size: 14px;
    line-height: 1.8;
}

.df-quote-success {
    border: 1px solid #a7e4bd;
    background: #e9f9ef;
    color: #166534;
}

.df-quote-error {
    border: 1px solid #fecaca;
    background: #fff0f0;
    color: #991b1b;
}

/* CONTACT SECTION */

.df-quote-contact {
    margin-top: 32px;
    padding: 30px 25px;
    border-radius: 9px;
    background: var(--q-navy);
    color: #fff;
    text-align: center;
}

.df-quote-contact h3 {
    margin: 0 0 10px;
    font-size: 20px;
}

.df-quote-contact p {
    max-width: 550px;
    margin: 0 auto 20px;
    color: #d4dce7;
    font-size: 13px;
    line-height: 1.8;
}

.df-quote-contact-actions {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
}

.df-quote-contact-actions a {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 46px;
    padding: 12px 22px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    transition: .2s;
}

.df-quote-whatsapp {
    background: #168653;
    color: #fff;
}

.df-quote-whatsapp:hover {
    background: #117044;
    color: #fff;
}

.df-quote-call {
    background: var(--q-gold);
    color: var(--q-navy);
}

.df-quote-call:hover {
    background: #fff;
    color: var(--q-navy);
}

/* PRIVACY */

.df-quote-privacy {
    margin-top: 22px;
    color: var(--q-muted);
    font-size: 11px;
    line-height: 1.8;
    text-align: center;
}

/* RESPONSIVE */

@media (max-width: 700px) {

    .df-quote-page {
        padding: 42px 14px 60px;
    }

    .df-quote-heading {
        margin-bottom: 28px;
    }

    .df-quote-heading h1 {
        font-size: 31px;
    }

    .df-quote-heading p {
        font-size: 14px;
    }

    .df-quote-card {
        padding: 25px 19px;
    }

    .df-quote-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .df-quote-field.full {
        grid-column: auto;
    }

    .df-quote-contact {
        padding: 25px 18px;
    }

    .df-quote-contact-actions {
        flex-direction: column;
    }

    .df-quote-contact-actions a {
        width: 100%;
    }
}

@media (max-width: 380px) {

    .df-quote-card {
        padding: 21px 14px;
    }

    .df-quote-heading h1 {
        font-size: 27px;
    }

    .df-quote-field input,
    .df-quote-field select,
    .df-quote-field textarea {
        font-size: 13px;
    }
}

</style>

<div class="df-quote-page">

    <div class="df-quote-container">

        <!-- PAGE HEADING -->

        <div class="df-quote-heading">

            <span class="df-quote-kicker">
                Let's Discuss Your Project
            </span>

            <h1>Request a Free Quote</h1>

            <p>
                Tell us about your waterproofing or flooring requirements.
                Our team will review your enquiry and contact you to discuss
                the best solution for your property.
            </p>

        </div>

        <!-- QUOTE FORM -->

        <div class="df-quote-card">

            <div class="df-quote-card-heading">

                <h2>Project Information</h2>

                <p>
                    Please complete the details below.
                    Fields marked with * are required.
                </p>

            </div>

            <?php if ($success !== ""): ?>

                <div
                    class="df-quote-message df-quote-success"
                    role="status"
                    aria-live="polite"
                >
                    <strong>Request received successfully!</strong><br>

                    <?= quoteEscape($success) ?>
                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div
                    class="df-quote-message df-quote-error"
                    role="alert"
                >
                    <strong>Unable to submit your request.</strong><br>

                    <?= quoteEscape($error) ?>
                </div>

            <?php endif; ?>

            <form
                method="POST"
                action="quote.php"
                autocomplete="on"
            >

                <input
                    type="hidden"
                    name="quote_token"
                    value="<?= quoteEscape($_SESSION["quote_token"]) ?>"
                >

                <div class="df-quote-grid">

                    <!-- FULL NAME -->

                    <div class="df-quote-field">

                        <label for="name">
                            Full Name <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="150"
                            placeholder="Enter your full name"
                            value="<?= quoteEscape($name) ?>"
                            autocomplete="name"
                            required
                        >

                    </div>

                    <!-- PHONE -->

                    <div class="df-quote-field">

                        <label for="phone">
                            Phone Number <span>*</span>
                        </label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="30"
                            placeholder="07XXXXXXXX"
                            value="<?= quoteEscape($phone) ?>"
                            autocomplete="tel"
                            required
                        >

                    </div>

                    <!-- EMAIL -->

                    <div class="df-quote-field">

                        <label for="email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="150"
                            placeholder="example@email.com"
                            value="<?= quoteEscape($email) ?>"
                            autocomplete="email"
                        >

                    </div>

                    <!-- SERVICE -->

                    <div class="df-quote-field">

                        <label for="service">
                            Service Required <span>*</span>
                        </label>

                        <select
                            id="service"
                            name="service"
                            required
                        >

                            <option value="">
                                Select a service
                            </option>

                            <?php foreach ($services as $serviceOption): ?>

                                <option
                                    value="<?= quoteEscape($serviceOption) ?>"
                                    <?= $service === $serviceOption ? "selected" : "" ?>
                                >
                                    <?= quoteEscape($serviceOption) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- LOCATION -->

                    <div class="df-quote-field full">

                        <label for="location">
                            Project Location <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            maxlength="255"
                            placeholder="e.g. Nairobi, Westlands, Mombasa Road..."
                            value="<?= quoteEscape($location) ?>"
                            autocomplete="street-address"
                            required
                        >

                        <small>
                            Tell us where the property or project is located.
                        </small>

                    </div>

                    <!-- PROJECT DETAILS -->

                    <div class="df-quote-field full">

                        <label for="message">
                            Project Details
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            maxlength="11000"
                            placeholder="Describe your project, the problem you are experiencing, approximate project size and any other requirements..."
                        ><?= quoteEscape($message) ?></textarea>

                        <small>
                            Include as much information as possible to help
                            our team understand your project.
                        </small>

                    </div>

                </div>

                <!-- SUBMIT -->

                <button
                    type="submit"
                    class="df-quote-submit"
                >
                    SUBMIT QUOTE REQUEST
                </button>

            </form>

            <p class="df-quote-privacy">
                Your information will only be used to review your enquiry
                and contact you about your project.
            </p>

        </div>

        <!-- DIRECT CONTACT -->

        <div class="df-quote-contact">

            <h3>Need Assistance With Your Project?</h3>

            <p>
                Speak directly with our team if you need assistance
                or have questions before submitting your quotation request.
            </p>

            <div class="df-quote-contact-actions">

                <a
                    href="https://wa.me/254788662850"
                    class="df-quote-whatsapp"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Chat on WhatsApp
                </a>

                <a
                    href="tel:+254788662850"
                    class="df-quote-call"
                >
                    Call 0788 662 850
                </a>

            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
