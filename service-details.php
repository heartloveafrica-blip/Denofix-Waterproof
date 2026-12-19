
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$pageTitle = "Service Details";

$service = null;
$error = "";

function serviceEscape($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Get the service ID from the URL
$serviceId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$serviceId || $serviceId < 1) {
    $error = "Invalid service selected.";
} else {
    try {
        // The services table does not have a price column.
        $stmt = $pdo->prepare("
            SELECT id, name, description, image
            FROM services
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute([
            ":id" => $serviceId
        ]);

        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$service) {
            $error = "The service you are looking for was not found.";
        } else {
            $pageTitle = $service["name"] . " | DenoFix Waterproof";
        }

    } catch (PDOException $e) {
        $error = "Unable to load service details right now. Please try again later.";
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<style>
/* =====================================
   DenoFix Service Details
===================================== */

.df-service-details {
    background: #f7f8fa;
    padding: 65px 20px 85px;
    min-height: 500px;
}

.df-details-container {
    max-width: 1180px;
    margin: 0 auto;
}

.df-details-back {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #14243b;
    text-decoration: none;
    font-weight: 700;
    margin-bottom: 30px;
    transition: color .3s ease;
}

.df-details-back:hover {
    color: #c69b43;
}

.df-details-card {
    background: #ffffff;
    border-radius: 18px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
    box-shadow: 0 15px 45px rgba(17, 34, 58, .08);
    border: 1px solid #e9edf2;
    animation: dfDetailsAppear .7s ease both;
}

@keyframes dfDetailsAppear {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Image area */

.df-details-image-area {
    min-height: 480px;
    background: #14243b;
    position: relative;
    overflow: hidden;
}

.df-details-image {
    width: 100%;
    height: 100%;
    min-height: 480px;
    display: block;
    object-fit: cover;
}

.df-details-placeholder {
    width: 100%;
    min-height: 480px;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 35px;
    color: #ffffff;
    background:
        radial-gradient(circle at 80% 20%, rgba(198,155,67,.24), transparent 35%),
        linear-gradient(145deg, #203957, #101c30);
}

.df-placeholder-icon {
    width: 105px;
    height: 105px;
    border: 2px solid #c69b43;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 45px;
    color: #e2bd70;
    margin-bottom: 25px;
}

.df-details-placeholder span {
    color: #e2bd70;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
}

.df-details-placeholder h2 {
    font-size: 27px;
    margin: 12px 0;
    color: #ffffff;
}

/* Information area */

.df-details-information {
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.df-details-eyebrow {
    color: #b78b35;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    margin-bottom: 17px;
}

.df-details-information h1 {
    color: #14243b;
    font-size: clamp(28px, 3vw, 40px);
    line-height: 1.2;
    margin: 0 0 24px;
    font-weight: 800;
}

.df-details-divider {
    width: 65px;
    height: 4px;
    background: #c69b43;
    margin-bottom: 25px;
    border-radius: 5px;
}

.df-details-description {
    color: #637083;
    font-size: 16px;
    line-height: 1.9;
    white-space: normal;
    margin-bottom: 25px;
}

.df-details-quote-note {
    background: #f7f4ed;
    border-left: 4px solid #c69b43;
    padding: 17px 20px;
    color: #14243b;
    font-weight: 700;
    margin: 5px 0 28px;
    border-radius: 0 8px 8px 0;
}

.df-details-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 5px;
}

.df-details-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 15px 23px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
    transition: all .3s ease;
}

.df-details-quote {
    background: #c69b43;
    color: #14243b;
}

.df-details-quote:hover {
    background: #14243b;
    color: #ffffff;
    transform: translateY(-3px);
}

.df-details-whatsapp {
    background: #168b52;
    color: #ffffff;
}

.df-details-whatsapp:hover {
    background: #106c3f;
    transform: translateY(-3px);
}

.df-details-error {
    background: #ffffff;
    border: 1px solid #f1caca;
    border-left: 5px solid #c0392b;
    color: #922b21;
    padding: 25px;
    border-radius: 9px;
    line-height: 1.7;
    box-shadow: 0 8px 25px rgba(0,0,0,.04);
}

.df-details-error a {
    display: inline-block;
    margin-top: 15px;
    color: #14243b;
    font-weight: 800;
}

/* Responsive */

@media (max-width: 800px) {
    .df-service-details {
        padding: 40px 15px 60px;
    }

    .df-details-card {
        grid-template-columns: 1fr;
    }

    .df-details-image-area,
    .df-details-image,
    .df-details-placeholder {
        min-height: 300px;
    }

    .df-details-information {
        padding: 35px 25px;
    }

    .df-details-information h1 {
        font-size: 30px;
    }
}

@media (max-width: 480px) {
    .df-details-buttons {
        flex-direction: column;
    }

    .df-details-button {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .df-details-card {
        animation: none;
    }

    .df-details-button,
    .df-details-back {
        transition: none;
    }
}
</style>

<section class="df-service-details">
    <div class="df-details-container">

        <a href="services.php" class="df-details-back">
            &larr; Back to Services
        </a>

        <?php if ($error !== ""): ?>

            <div class="df-details-error">
                <strong>Service Details</strong>
                <p><?php echo serviceEscape($error); ?></p>

                <a href="services.php">
                    View All Services &rarr;
                </a>
            </div>

        <?php elseif ($service): ?>

            <?php
                $serviceName = $service["name"];
                $serviceDescription = $service["description"];

                $whatsappMessage = "Hello DenoFix Waterproof, I would like to enquire about "
                    . $serviceName . ". Please provide more information and a quotation.";

                $whatsappLink = "https://wa.me/254788662850?text="
                    . rawurlencode($whatsappMessage);

                $quoteLink = "contact.php?service="
                    . rawurlencode($serviceName);
            ?>

            <div class="df-details-card">

                <!-- Service image -->
                <div class="df-details-image-area">

                    <?php if (!empty($service["image"])): ?>

                        <img
                            src="<?php echo serviceEscape($service["image"]); ?>"
                            alt="<?php echo serviceEscape($serviceName); ?>"
                            class="df-details-image"
                        >

                    <?php else: ?>

                        <div class="df-details-placeholder">

                            <div class="df-placeholder-icon">
                                &#9670;
                            </div>

                            <span>DenoFix Waterproof</span>

                            <h2>
                                Professional Protection
                            </h2>

                        </div>

                    <?php endif; ?>

                </div>

                <!-- Service information -->
                <div class="df-details-information">

                    <div class="df-details-eyebrow">
                        Our Professional Services
                    </div>

                    <h1>
                        <?php echo serviceEscape($serviceName); ?>
                    </h1>

                    <div class="df-details-divider"></div>

                    <div class="df-details-description">
                        <?php
                            echo nl2br(
                                serviceEscape(
                                    $serviceDescription ?: "Contact DenoFix Waterproof to learn more about this service."
                                )
                            );
                        ?>
                    </div>

                    <div class="df-details-quote-note">
                        Contact us today for professional advice
                        and a quotation for your project.
                    </div>

                    <div class="df-details-buttons">

                        <a
                            href="<?php echo serviceEscape($quoteLink); ?>"
                            class="df-details-button df-details-quote"
                        >
                            Request a Quote &rarr;
                        </a>

                        <a
                            href="<?php echo serviceEscape($whatsappLink); ?>"
                            class="df-details-button df-details-whatsapp"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            WhatsApp Us
                        </a>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
