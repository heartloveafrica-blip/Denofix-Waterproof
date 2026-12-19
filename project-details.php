
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$project = null;
$error = "";
$pageTitle = "Project Details | DenoFix Waterproof";

function projectEscape($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function projectImageUrl($image): string
{
    $image = trim((string)($image ?? ""));

    if ($image === "") {
        return "";
    }

    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));

        return in_array($scheme, ["http", "https"], true) ? $image : "";
    }

    $image = str_replace("\\", "/", $image);

    if (strpos($image, "uploads/") === 0) {
        return $image;
    }

    return "uploads/projects/" . basename($image);
}

$projectId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    $error = "The project link is invalid. Please select a project from our portfolio.";
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, description, category, image
            FROM projects
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute([":id" => $projectId]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$project) {
            $error = "The project you are looking for could not be found.";
        } else {
            $pageTitle = ($project["name"] ?: "Project Details") . " | DenoFix Waterproof";
        }
    } catch (PDOException $e) {
        error_log("DenoFix project details error: " . $e->getMessage());
        $error = "We are unable to load this project right now. Please try again later.";
    }
}

$projectImage = $project ? projectImageUrl($project["image"] ?? "") : "";

require_once __DIR__ . "/includes/header.php";
?>

<style>
.df-project-detail {
    background: #f5f7fa;
    color: #14243b;
    padding: 65px 20px 90px;
    min-height: 60vh;
}

.df-project-detail-container {
    max-width: 1200px;
    margin: auto;
}

.df-project-back {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 30px;
    color: #a77c2e;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
    transition: .25s;
}

.df-project-back:hover {
    color: #14243b;
    transform: translateX(-3px);
}

.df-project-detail-card {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(300px, .85fr);
    gap: 45px;
    align-items: center;
    padding: 32px;
    background: #fff;
    border: 1px solid #e7ebf0;
    border-radius: 16px;
    box-shadow: 0 18px 50px rgba(20,36,59,.08);
}

.df-project-detail-media {
    min-height: 400px;
    overflow: hidden;
    border-radius: 12px;
    background: linear-gradient(145deg, #203957, #10223a);
}

.df-project-detail-image {
    display: block;
    width: 100%;
    height: 480px;
    object-fit: cover;
}

.df-project-detail-placeholder {
    min-height: 400px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #e6c779;
    text-align: center;
}

.df-project-detail-placeholder span {
    font-size: 60px;
    margin-bottom: 15px;
}

.df-project-detail-placeholder strong {
    font-size: 13px;
    letter-spacing: 2px;
}

.df-project-detail-info {
    min-width: 0;
}

.df-project-detail-label {
    display: inline-block;
    margin-bottom: 15px;
    padding: 9px 13px;
    border-radius: 4px;
    background: #f8f3e8;
    color: #a77c2e;
    font-size: 11px;
    font-weight: 850;
    letter-spacing: 1.7px;
    text-transform: uppercase;
}

.df-project-detail-info h1 {
    margin: 0 0 20px;
    color: #14243b;
    font-size: clamp(30px, 4vw, 44px);
    line-height: 1.2;
    font-weight: 850;
    overflow-wrap: anywhere;
}

.df-project-detail-description {
    color: #64748b;
    font-size: 15px;
    line-height: 1.95;
    overflow-wrap: anywhere;
}

.df-project-detail-divider {
    width: 65px;
    height: 4px;
    margin: 25px 0;
    border-radius: 5px;
    background: #c69b43;
}

.df-project-detail-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 30px;
}

.df-project-detail-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 49px;
    padding: 14px 19px;
    border-radius: 6px;
    text-align: center;
    text-decoration: none;
    font-size: 13px;
    font-weight: 850;
    transition: .25s ease;
}

.df-project-detail-btn-gold {
    background: #c69b43;
    color: #14243b;
}

.df-project-detail-btn-gold:hover {
    background: #e6c779;
    transform: translateY(-2px);
}

.df-project-detail-btn-whatsapp {
    background: #168b52;
    color: #fff;
}

.df-project-detail-btn-whatsapp:hover {
    background: #106c3f;
    transform: translateY(-2px);
}

.df-project-detail-error {
    max-width: 760px;
    margin: 20px auto;
    padding: 50px 28px;
    text-align: center;
    background: #fff;
    border: 1px solid #e8edf2;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(20,36,59,.05);
}

.df-project-detail-error-icon {
    width: 70px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: #f7f2e6;
    color: #bd923e;
    font-size: 30px;
}

.df-project-detail-error h1 {
    margin: 0 0 12px;
    color: #14243b;
    font-size: 27px;
}

.df-project-detail-error p {
    margin: 0 auto 23px;
    max-width: 540px;
    color: #718096;
    line-height: 1.8;
}

.df-project-detail-bottom {
    margin-top: 35px;
    padding: 28px;
    border-radius: 12px;
    background: #14243b;
    color: #fff;
    text-align: center;
}

.df-project-detail-bottom h2 {
    margin: 0 0 10px;
    font-size: 23px;
}

.df-project-detail-bottom p {
    margin: 0 0 20px;
    color: #cbd5e1;
    line-height: 1.7;
}

@media (max-width: 850px) {
    .df-project-detail {
        padding: 40px 15px 65px;
    }

    .df-project-detail-card {
        grid-template-columns: 1fr;
        gap: 28px;
        padding: 20px;
    }

    .df-project-detail-image {
        height: 380px;
    }
}

@media (max-width: 520px) {
    .df-project-detail-image {
        height: 260px;
    }

    .df-project-detail-media {
        min-height: 260px;
    }

    .df-project-detail-actions {
        flex-direction: column;
    }

    .df-project-detail-btn {
        width: 100%;
    }

    .df-project-detail-card {
        padding: 15px;
    }
}
</style>

<div class="df-project-detail">
    <div class="df-project-detail-container">

        <a href="projects.php" class="df-project-back">
            &larr; Back to Portfolio
        </a>

        <?php if ($error !== ""): ?>

            <div class="df-project-detail-error">
                <div class="df-project-detail-error-icon">&#9670;</div>

                <h1>Project Not Available</h1>

                <p><?php echo projectEscape($error); ?></p>

                <a href="projects.php"
                   class="df-project-detail-btn df-project-detail-btn-gold">
                    Explore Our Portfolio
                </a>
            </div>

        <?php elseif ($project): ?>

            <article class="df-project-detail-card">

                <div class="df-project-detail-media">

                    <?php if ($projectImage !== ""): ?>

                        <img
                            src="<?php echo projectEscape($projectImage); ?>"
                            alt="<?php echo projectEscape($project["name"]); ?>"
                            class="df-project-detail-image"
                            loading="eager"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                        >

                        <div class="df-project-detail-placeholder" style="display:none;">
                            <span>&#9670;</span>
                            <strong>DenoFix Waterproof</strong>
                        </div>

                    <?php else: ?>

                        <div class="df-project-detail-placeholder">
                            <span>&#9670;</span>
                            <strong>DenoFix Waterproof</strong>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="df-project-detail-info">

                    <span class="df-project-detail-label">
                        <?php echo projectEscape($project["category"] ?: "Our Project"); ?>
                    </span>

                    <h1>
                        <?php echo projectEscape($project["name"]); ?>
                    </h1>

                    <div class="df-project-detail-divider"></div>

                    <div class="df-project-detail-description">
                        <?php
                        $description = trim((string)($project["description"] ?? ""));

                        echo $description !== ""
                            ? nl2br(projectEscape($description))
                            : "Contact DenoFix Waterproof to learn more about this project.";
                        ?>
                    </div>

                    <div class="df-project-detail-actions">

                        <a href="quote.php"
                           class="df-project-detail-btn df-project-detail-btn-gold">
                            Request a Similar Project Quote
                        </a>

                        <a href="https://wa.me/254788662850"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="df-project-detail-btn df-project-detail-btn-whatsapp">
                            WhatsApp Us
                        </a>

                    </div>

                </div>

            </article>

            <div class="df-project-detail-bottom">
                <h2>Planning a Similar Project?</h2>

                <p>
                    Let DenoFix Waterproof help you achieve a durable,
                    professional finish for your property.
                </p>

                <a href="quote.php"
                   class="df-project-detail-btn df-project-detail-btn-gold">
                    Get Your Free Quote
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

<script src="assets/js/main.js"></script>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
