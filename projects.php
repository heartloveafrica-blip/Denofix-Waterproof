
<?php
require_once __DIR__ . "/config/database.php";

$pageTitle = "Our Portfolio | DenoFix Waterproof";
$projects = [];
$projectError = false;

function portfolioEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function portfolioImageUrl($path): string
{
    $path = trim((string)($path ?? ''));

    if ($path === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }

    $path = ltrim(str_replace('\\', '/', $path), '/');

    if (strpos($path, 'uploads/') === 0) {
        return $path;
    }

    return 'uploads/projects/' . basename($path);
}

try {
    $stmt = $pdo->query(
        "SELECT id, name, description, category, image
         FROM projects
         ORDER BY id DESC"
    );

    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $projectError = true;
    error_log("DenoFix portfolio error: " . $e->getMessage());
}

include __DIR__ . "/includes/header.php";
?>

<style>
.df-portfolio{background:#f7f8fa;color:#14243b}
.df-portfolio-container{width:min(1180px,calc(100% - 40px));margin:0 auto}
.df-portfolio-hero{position:relative;overflow:hidden;padding:100px 0;background:radial-gradient(circle at 85% 20%,rgba(198,155,67,.2),transparent 30%),linear-gradient(125deg,#07172d,#1b3553);color:#fff}
.df-portfolio-hero:after{content:"";position:absolute;width:380px;height:380px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-100px;bottom:-220px;box-shadow:0 0 0 35px rgba(255,255,255,.025),0 0 0 70px rgba(255,255,255,.02)}
.df-portfolio-hero-content{position:relative;z-index:1}
.df-portfolio-eyebrow,.df-portfolio-cta-content>span{display:inline-block;color:#e6c779;font-size:12px;font-weight:800;letter-spacing:3px;margin-bottom:18px}
.df-portfolio-hero h1{max-width:800px;color:#fff;font-size:clamp(36px,5vw,57px);line-height:1.13;font-weight:850;margin:0 0 22px}
.df-portfolio-hero p{max-width:680px;color:#d1dbe7;font-size:17px;line-height:1.9;margin:0 0 30px}
.df-portfolio-hero-actions,.df-portfolio-cta-actions{display:flex;flex-wrap:wrap;gap:13px}
.df-portfolio-btn{display:inline-flex;align-items:center;justify-content:center;padding:15px 23px;border-radius:6px;font-size:14px;font-weight:800;text-decoration:none;transition:all .3s ease}
.df-portfolio-btn-gold{background:#c69b43;color:#14243b}
.df-portfolio-btn-gold:hover{background:#e6c779;transform:translateY(-3px)}
.df-portfolio-btn-outline{border:1px solid rgba(255,255,255,.5);color:#fff}
.df-portfolio-btn-outline:hover{background:#fff;color:#14243b}
.df-portfolio-trust{background:#fff;border-bottom:1px solid #e8edf2}
.df-portfolio-trust-inner{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;padding:24px 0}
.df-portfolio-trust-item{display:flex;align-items:center;justify-content:center;gap:12px;color:#526174;font-size:13px;font-weight:750}
.df-portfolio-trust-icon{color:#bd923e;font-size:22px}
.df-projects-section{padding:80px 0 90px}
.df-projects-heading{text-align:center;margin-bottom:42px}
.df-projects-heading>span{color:#bd923e;font-size:12px;font-weight:800;letter-spacing:2.5px}
.df-projects-heading h2{color:#14243b;font-size:clamp(29px,4vw,39px);font-weight:850;margin:12px 0}
.df-projects-heading p{color:#718096;font-size:15px;line-height:1.8;margin:0 auto;max-width:650px}
.df-projects-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:26px}
.df-project-card{background:#fff;border:1px solid #e8edf2;border-radius:12px;overflow:hidden;box-shadow:0 8px 25px rgba(20,36,59,.045);transition:transform .3s ease,box-shadow .3s ease;animation:dfProjectAppear .6s ease both}
.df-project-card:hover{transform:translateY(-7px);box-shadow:0 18px 40px rgba(20,36,59,.12)}
@keyframes dfProjectAppear{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
.df-project-image-wrap{position:relative;height:245px;overflow:hidden;background:#172e49}
.df-project-image{display:block;width:100%;height:100%;object-fit:cover;transition:transform .5s ease}
.df-project-card:hover .df-project-image{transform:scale(1.07)}
.df-project-placeholder{height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:radial-gradient(circle at 75% 20%,rgba(198,155,67,.18),transparent 35%),linear-gradient(145deg,#203957,#10223a);color:#fff}
.df-project-placeholder span{font-size:48px;color:#d6b466;margin-bottom:12px}
.df-project-placeholder strong{color:#e6c779;font-size:12px;letter-spacing:2px;text-transform:uppercase}
.df-project-info{padding:24px}
.df-project-category{display:inline-block;color:#b78b35;font-size:11px;font-weight:850;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:10px}
.df-project-info h3{color:#14243b;font-size:19px;font-weight:850;line-height:1.4;margin:0 0 12px}
.df-project-info p{color:#718096;font-size:14px;line-height:1.8;margin:0 0 18px}
.df-project-link{display:inline-flex;align-items:center;gap:9px;color:#a77c2e;text-decoration:none;font-size:13px;font-weight:850;transition:gap .25s ease,color .25s ease}
.df-project-link:hover{color:#14243b;gap:15px}
.df-portfolio-empty{background:#fff;border:1px solid #e8edf2;border-radius:14px;padding:60px 25px;text-align:center;box-shadow:0 10px 30px rgba(20,36,59,.05)}
.df-portfolio-empty-icon{width:85px;height:85px;margin:0 auto 22px;border-radius:50%;background:#f7f2e6;color:#bd923e;display:flex;align-items:center;justify-content:center;font-size:37px}
.df-portfolio-empty h3{color:#14243b;font-size:25px;margin:0 0 12px}
.df-portfolio-empty p{max-width:580px;color:#718096;line-height:1.8;margin:0 auto 25px}
.df-portfolio-error{background:#fff;border-left:5px solid #c0392b;border-radius:8px;padding:22px;color:#922b21;line-height:1.8}
.df-portfolio-cta{position:relative;overflow:hidden;background:radial-gradient(circle at 90% 20%,rgba(198,155,67,.18),transparent 30%),#10243d;padding:75px 0;color:#fff}
.df-portfolio-cta-inner{display:flex;justify-content:space-between;align-items:center;gap:35px}
.df-portfolio-cta-content>span{letter-spacing:2.5px;margin-bottom:0}
.df-portfolio-cta h2{color:#fff;font-size:clamp(28px,4vw,39px);font-weight:850;margin:12px 0}
.df-portfolio-cta p{color:#d1dbe7;font-size:15px;line-height:1.8;max-width:620px;margin:0}
.df-portfolio-cta-actions{flex-shrink:0}
.df-portfolio-whatsapp{background:#168b52;color:#fff}
.df-portfolio-whatsapp:hover{background:#106c3f;transform:translateY(-3px)}
@media(max-width:900px){.df-projects-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.df-portfolio-cta-inner{align-items:flex-start;flex-direction:column}}
@media(max-width:600px){.df-portfolio-container{width:min(100% - 30px,1180px)}.df-portfolio-hero{padding:70px 0}.df-portfolio-trust-inner{grid-template-columns:1fr;gap:15px}.df-portfolio-trust-item{justify-content:flex-start}.df-projects-section{padding:55px 0 65px}.df-projects-grid{grid-template-columns:1fr}.df-project-image-wrap{height:230px}.df-portfolio-hero-actions,.df-portfolio-cta-actions{flex-direction:column;width:100%}.df-portfolio-btn{width:100%;box-sizing:border-box}.df-portfolio-cta{padding:60px 0}}
@media(prefers-reduced-motion:reduce){.df-portfolio *,.df-portfolio *:before,.df-portfolio *:after{animation:none!important;transition:none!important}}
</style>

<div class="df-portfolio">

    <section class="df-portfolio-hero">
        <div class="df-portfolio-container df-portfolio-hero-content">
            <span class="df-portfolio-eyebrow">OUR PORTFOLIO</span>

            <h1>Quality Work. Lasting Protection.</h1>

            <p>
                Explore DenoFix Waterproof's project portfolio featuring
                waterproofing, flooring and property protection solutions.
            </p>

            <div class="df-portfolio-hero-actions">
                <a href="#our-projects" class="df-portfolio-btn df-portfolio-btn-gold">
                    Explore Our Projects &darr;
                </a>

                <a href="contact.php" class="df-portfolio-btn df-portfolio-btn-outline">
                    Start Your Project
                </a>
            </div>
        </div>
    </section>

    <section class="df-portfolio-trust">
        <div class="df-portfolio-container df-portfolio-trust-inner">
            <div class="df-portfolio-trust-item">
                <span class="df-portfolio-trust-icon">&#10003;</span>
                Professional Workmanship
            </div>

            <div class="df-portfolio-trust-item">
                <span class="df-portfolio-trust-icon">&#9670;</span>
                Waterproofing Solutions
            </div>

            <div class="df-portfolio-trust-item">
                <span class="df-portfolio-trust-icon">&#9733;</span>
                Quality Finishes
            </div>
        </div>
    </section>

    <section class="df-projects-section" id="our-projects">
        <div class="df-portfolio-container">

            <div class="df-projects-heading">
                <span>PROJECT SHOWCASE</span>
                <h2>Our Work</h2>
                <p>
                    Discover the projects and solutions featured in the
                    DenoFix Waterproof portfolio.
                </p>
            </div>

            <?php if ($projectError): ?>

                <div class="df-portfolio-error">
                    <strong>Projects could not be loaded.</strong>
                    <p>Please check the projects database table and try again.</p>
                </div>

            <?php elseif (empty($projects)): ?>

                <div class="df-portfolio-empty">
                    <div class="df-portfolio-empty-icon">&#9670;</div>

                    <h3>Our Project Gallery Is Coming Soon</h3>

                    <p>
                        We are preparing our project gallery. Project photographs
                        and details will appear here when they are added through
                        the DenoFix administration dashboard.
                    </p>

                    <a href="contact.php" class="df-portfolio-btn df-portfolio-btn-gold">
                        Discuss Your Project
                    </a>
                </div>

            <?php else: ?>

                <div class="df-projects-grid">

                    <?php foreach ($projects as $project): ?>

                        <?php
                        $projectTitle = $project['name'] ?? 'Our Project';
                        $projectCategory = trim((string)($project['category'] ?? ''));
                        $projectImage = portfolioImageUrl($project['image'] ?? '');
                        $projectDescription = trim((string)($project['description'] ?? ''));
                        $projectUrl = 'project-details.php?id=' . (int)$project['id'];
                        ?>

                        <article class="df-project-card">

                            <div class="df-project-image-wrap">

                                <?php if ($projectImage !== ''): ?>

                                    <img
                                        src="<?= portfolioEscape($projectImage) ?>"
                                        alt="<?= portfolioEscape($projectTitle) ?>"
                                        class="df-project-image"
                                        loading="lazy"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                    >

                                    <div class="df-project-placeholder" style="display:none;">
                                        <span>&#9670;</span>
                                        <strong>DenoFix Waterproof</strong>
                                    </div>

                                <?php else: ?>

                                    <div class="df-project-placeholder">
                                        <span>&#9670;</span>
                                        <strong>DenoFix Waterproof</strong>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="df-project-info">

                                <span class="df-project-category">
                                    <?= portfolioEscape($projectCategory !== '' ? $projectCategory : 'Project') ?>
                                </span>

                                <h3><?= portfolioEscape($projectTitle) ?></h3>

                                <?php if ($projectDescription !== ''): ?>
                                    <p><?= portfolioEscape($projectDescription) ?></p>
                                <?php endif; ?>

                                <a
                                    href="<?= portfolioEscape($projectUrl) ?>"
                                    class="df-project-link"
                                >
                                    View Project Details &rarr;
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>
    </section>

    <section class="df-portfolio-cta">
        <div class="df-portfolio-container df-portfolio-cta-inner">

            <div class="df-portfolio-cta-content">
                <span>START YOUR PROJECT</span>

                <h2>Let's Work on Your Property</h2>

                <p>
                    Contact DenoFix Waterproof to discuss your waterproofing
                    or flooring requirements and request a professional quotation.
                </p>
            </div>

            <div class="df-portfolio-cta-actions">

                <a href="contact.php" class="df-portfolio-btn df-portfolio-btn-gold">
                    Request a Quote &rarr;
                </a>

                <a
                    href="https://wa.me/254788662850"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="df-portfolio-btn df-portfolio-whatsapp"
                >
                    WhatsApp Us
                </a>

            </div>

        </div>
    </section>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
