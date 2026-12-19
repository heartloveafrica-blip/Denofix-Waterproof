
<?php

require_once __DIR__ . '/config/database.php';

$pageTitle = 'Our Waterproofing Services | DenoFix Waterproof';

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function dfServiceEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Return a safe website-relative URL for uploaded service media.
 * Supports both full uploads/services paths and filename-only values.
 */
function dfServiceMediaUrl($path): string
{
    $path = trim(str_replace('\\', '/', (string)$path));

    if ($path === '') {
        return '';
    }

    // Do not allow external or unsafe paths for uploaded service media.
    $path = ltrim($path, '/');

    if (strpos($path, 'uploads/services/') !== 0) {
        $path = 'uploads/services/' . basename($path);
    }

    $parts = explode('/', $path);

    foreach ($parts as &$part) {
        $part = rawurlencode($part);
    }

    return implode('/', $parts);
}

function dfServiceVideoType(string $extension): string
{
    $types = [
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'ogg'  => 'video/ogg',
        'ogv'  => 'video/ogg',
        'mov'  => 'video/quicktime'
    ];

    return $types[strtolower($extension)] ?? 'video/mp4';
}

/*
|--------------------------------------------------------------------------
| LOAD SERVICES
|--------------------------------------------------------------------------
*/

$services = [];
$serviceMedia = [];

try {
    $stmt = $pdo->query("
        SELECT id, name, description, image, featured
        FROM services
        WHERE featured = 1
        ORDER BY id ASC
    ");

    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('DenoFix services loading error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| LOAD SERVICE MEDIA
|--------------------------------------------------------------------------
*/

try {
    $mediaStmt = $pdo->query("
        SELECT service_id, media_type, media_path, caption
        FROM service_media
        ORDER BY created_at DESC
    ");

    while ($media = $mediaStmt->fetch(PDO::FETCH_ASSOC)) {
        $serviceId = (int)$media['service_id'];

        $serviceMedia[$serviceId][] = $media;
    }

} catch (PDOException $e) {
    error_log('DenoFix service media error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| SERVICE DISPLAY INFORMATION
|--------------------------------------------------------------------------
*/

$serviceDisplay = [
    'Roof Waterproofing' => [
        'category' => 'ROOF PROTECTION',
        'symbol' => '⌂',
        'class' => 'roof',
        'tag' => '01'
    ],
    'Bathroom Waterproofing' => [
        'category' => 'BATHROOMS',
        'symbol' => '▤',
        'class' => 'bathroom',
        'tag' => '02'
    ],
    'Basement Waterproofing' => [
        'category' => 'BASEMENT PROTECTION',
        'symbol' => '▥',
        'class' => 'basement',
        'tag' => '03'
    ],
    'Parapet Wall Waterproofing' => [
        'category' => 'WALL PROTECTION',
        'symbol' => '▦',
        'class' => 'parapet',
        'tag' => '04'
    ],
    'Water Tank Waterproofing' => [
        'category' => 'WATER STORAGE',
        'symbol' => '◉',
        'class' => 'tank',
        'tag' => '05'
    ],
    'Singles Waterproofing' => [
        'category' => 'ROOFING',
        'symbol' => '⌂',
        'class' => 'singles',
        'tag' => '06'
    ],
    'Epoxy Flooring' => [
        'category' => 'FLOORING',
        'symbol' => '▧',
        'class' => 'epoxy',
        'tag' => '07'
    ],
    'Terrace Waterproofing' => [
        'category' => 'TERRACE PROTECTION',
        'symbol' => '▱',
        'class' => 'terrace',
        'tag' => '08'
    ],
    'Swimming Pool Waterproofing' => [
        'category' => 'POOL PROTECTION',
        'symbol' => '◉',
        'class' => 'tank',
        'tag' => '09'
    ]
];

include __DIR__ . '/includes/header.php';

?>

<style>
.df-services {
    --navy: #07172d;
    --deep: #041020;
    --gold: #d2ad59;
    --gold-light: #e6c779;
    --text: #58677a;
    --light: #f5f7fa;

    color: var(--navy);
    overflow: hidden;
}

.df-services .container {
    width: min(1180px, calc(100% - 40px));
    margin: 0 auto;
}

.df-services a {
    text-decoration: none;
}

.df-services-hero {
    position: relative;
    padding: 95px 0 100px;
    min-height: 390px;
    display: flex;
    align-items: center;
    background:
        radial-gradient(circle at 85% 20%, rgba(210,173,89,.19), transparent 30%),
        linear-gradient(120deg,#041020,#102c4c 70%,#07172d);
    color: #fff;
}

.df-services-hero:before {
    content: "";
    position: absolute;
    width: 450px;
    height: 450px;
    right: -120px;
    bottom: -230px;
    border: 1px solid rgba(230,199,121,.2);
    border-radius: 50%;
    box-shadow:
        0 0 0 45px rgba(230,199,121,.035),
        0 0 0 90px rgba(230,199,121,.025);
}

.df-services-hero-content {
    position: relative;
    z-index: 1;
    max-width: 790px;
    animation: dfServicesEnter .8s ease both;
}

.df-services-eyebrow,
.df-services-label {
    display: inline-block;
    color: #a27b2d;
    font-size: 12px;
    font-weight: 850;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    margin-bottom: 14px;
}

.df-services-eyebrow {
    color: var(--gold-light);
    letter-spacing: 3px;
    margin-bottom: 20px;
}

.df-services-eyebrow:before {
    content: "";
    display: inline-block;
    width: 38px;
    height: 2px;
    background: var(--gold);
    margin: 0 12px 4px 0;
}

.df-services-hero h1 {
    color: #fff;
    font-size: clamp(38px,6vw,65px);
    line-height: 1.1;
    letter-spacing: -2px;
    font-weight: 850;
    margin: 0 0 22px;
}

.df-services-hero h1 span {
    color: var(--gold-light);
}

.df-services-hero p {
    color: #c4d0df;
    max-width: 650px;
    font-size: 17px;
    line-height: 1.9;
    margin: 0;
}

.df-services-list {
    padding: 95px 0 100px;
    background: var(--light);
}

.df-services-heading {
    max-width: 700px;
    margin: 0 auto 48px;
    text-align: center;
}

.df-services-heading h2 {
    color: var(--navy);
    font-size: clamp(30px,4vw,44px);
    line-height: 1.2;
    margin: 0 0 16px;
}

.df-services-heading p {
    color: var(--text);
    font-size: 15px;
    line-height: 1.85;
    margin: 0;
}

.df-services-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 25px;
}

.df-service-card {
    background: #fff;
    border: 1px solid #e7ebf0;
    border-radius: 11px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-width: 0;
    transition: transform .3s, box-shadow .3s, border-color .3s;
}

.df-service-card:hover {
    transform: translateY(-7px);
    border-color: rgba(210,173,89,.55);
    box-shadow: 0 20px 45px rgba(7,23,45,.11);
}

.df-service-visual {
    position: relative;
    min-height: 190px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: linear-gradient(140deg,#183d60,#07172d);
}

.df-service-visual:before,
.df-service-visual:after {
    content: "";
    position: absolute;
    border: 1px solid rgba(230,199,121,.2);
    border-radius: 50%;
}

.df-service-visual:before {
    width: 230px;
    height: 230px;
}

.df-service-visual:after {
    width: 165px;
    height: 165px;
}

.df-service-visual.bathroom {
    background: linear-gradient(140deg,#31576b,#0b2038);
}

.df-service-visual.basement {
    background: linear-gradient(140deg,#34495d,#07172d);
}

.df-service-visual.parapet {
    background: linear-gradient(140deg,#284a62,#0b1d34);
}

.df-service-visual.tank {
    background: linear-gradient(140deg,#1c526b,#07172d);
}

.df-service-visual.singles {
    background: linear-gradient(140deg,#4c5260,#07172d);
}

.df-service-visual.epoxy {
    background: linear-gradient(140deg,#4a5265,#10233e);
}

.df-service-visual.terrace {
    background: linear-gradient(140deg,#34566d,#07172d);
}

.df-service-symbol {
    position: relative;
    z-index: 2;
    width: 85px;
    height: 85px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(230,199,121,.65);
    border-radius: 18px;
    background: rgba(255,255,255,.055);
    color: var(--gold-light);
    font-size: 43px;
}

.df-service-category {
    position: absolute;
    z-index: 3;
    left: 18px;
    top: 17px;
    color: #f0d99e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.df-service-number {
    position: absolute;
    z-index: 3;
    right: 18px;
    bottom: 13px;
    color: rgba(255,255,255,.23);
    font-size: 24px;
    font-weight: 800;
}

.df-service-media-gallery {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 5px;
    background: #07172d;
    padding: 5px;
    overflow: hidden;
}

.df-service-media-item {
    position: relative;
    min-width: 0;
    height: 190px;
    overflow: hidden;
    background: #07172d;
    border-radius: 5px;
}

.df-service-media-item:first-child:nth-last-child(1) {
    grid-column: 1/-1;
}

.df-service-media-item img,
.df-service-media-item video {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #07172d;
}

.df-service-media-item video {
    object-fit: contain;
}

.df-service-media-item.media-missing:after {
    content: "Media currently unavailable";
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    color: #d4dce7;
    font-size: 12px;
    text-align: center;
}

.df-service-media-caption {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 22px 10px 9px;
    color: #fff;
    font-size: 11px;
    background: linear-gradient(transparent,rgba(0,0,0,.8));
    pointer-events: none;
}

.df-service-info {
    padding: 25px 24px 24px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.df-service-info h3 {
    color: var(--navy);
    font-size: 19px;
    line-height: 1.4;
    margin: 0 0 12px;
}

.df-service-info p {
    color: var(--text);
    font-size: 13px;
    line-height: 1.85;
    margin: 0 0 22px;
    flex: 1;
    white-space: pre-line;
}

.df-service-quote {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    border-top: 1px solid #edf0f3;
    padding-top: 17px;
    color: #9a762c !important;
    font-size: 13px;
    font-weight: 800;
}

.df-service-quote span {
    font-size: 19px;
    transition: transform .25s;
}

.df-service-quote:hover span {
    transform: translateX(5px);
}

.df-services-empty {
    grid-column: 1/-1;
    background: #fff;
    border: 1px solid #e7ebf0;
    border-radius: 10px;
    padding: 35px;
    text-align: center;
    color: var(--text);
    line-height: 1.8;
}

.df-services-cta {
    padding: 80px 0;
    background:
        radial-gradient(circle at 90% 10%,rgba(210,173,89,.18),transparent 30%),
        linear-gradient(115deg,#041020,#102c4c);
}

.df-services-cta-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 35px;
}

.df-services-cta-content {
    max-width: 650px;
}

.df-services-cta .df-services-label {
    color: var(--gold-light);
}

.df-services-cta h2 {
    color: #fff;
    font-size: clamp(29px,4vw,42px);
    line-height: 1.2;
    margin: 0 0 15px;
}

.df-services-cta p {
    color: #c4d0df;
    font-size: 15px;
    line-height: 1.8;
    margin: 0;
}

.df-services-cta-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    flex-shrink: 0;
}

.df-services-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 13px;
    padding: 15px 22px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 800;
    transition: .3s;
}

.df-services-btn-primary {
    background: var(--gold);
    color: var(--navy) !important;
}

.df-services-btn-primary:hover {
    background: var(--gold-light);
    transform: translateY(-3px);
}

.df-services-btn-whatsapp {
    border: 1px solid rgba(255,255,255,.4);
    color: #fff !important;
}

.df-services-btn-whatsapp:hover {
    background: rgba(255,255,255,.1);
    transform: translateY(-3px);
}

@keyframes dfServicesEnter {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media(max-width:950px) {
    .df-services-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .df-services-cta-inner {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media(max-width:600px) {
    .df-services-hero {
        min-height: 320px;
        padding: 65px 0;
    }

    .df-services-hero h1 {
        letter-spacing: -1px;
    }

    .df-services-list {
        padding: 65px 0;
    }

    .df-services-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .df-service-visual {
        min-height: 175px;
    }

    .df-service-media-item {
        height: 160px;
    }

    .df-services-cta {
        padding: 60px 0;
    }

    .df-services-cta-buttons {
        width: 100%;
        flex-direction: column;
    }

    .df-services-btn {
        width: 100%;
    }
}

@media(prefers-reduced-motion:reduce) {
    .df-services *,
    .df-services *:before,
    .df-services *:after {
        animation: none !important;
        transition: none !important;
    }
}
</style>

<div class="df-services">

    <!-- HERO -->
    <section class="df-services-hero">
        <div class="container">

            <div class="df-services-hero-content">

                <span class="df-services-eyebrow">
                    What We Do
                </span>

                <h1>
                    Our Waterproofing <span>Services</span>
                </h1>

                <p>
                    Professional waterproofing and flooring solutions
                    designed to help protect, maintain and improve
                    residential and commercial properties.
                </p>

            </div>

        </div>
    </section>

    <!-- SERVICES -->
    <section class="df-services-list">

        <div class="container">

            <div class="df-services-heading">

                <span class="df-services-label">
                    Our Expertise
                </span>

                <h2>Solutions for Your Property</h2>

                <p>
                    Explore our range of waterproofing and flooring
                    services. Contact our team to discuss your project
                    and request a quotation.
                </p>

            </div>

            <div class="df-services-grid">

                <?php if (empty($services)): ?>

                    <div class="df-services-empty">
                        Our services are being updated. Please contact
                        DenoFix Waterproof to discuss your project.
                    </div>

                <?php endif; ?>

                <?php foreach ($services as $service): ?>

                    <?php

                    $serviceId = (int)$service['id'];

                    $serviceName = (string)$service['name'];

                    $display = $serviceDisplay[$serviceName] ?? [
                        'category' => 'OUR SERVICES',
                        'symbol' => '◆',
                        'class' => 'roof',
                        'tag' => str_pad(
                            (string)$serviceId,
                            2,
                            '0',
                            STR_PAD_LEFT
                        )
                    ];

                    $mediaItems = $serviceMedia[$serviceId] ?? [];

                    /*
                     * Include the main service image if it is not
                     * already included in the media gallery.
                     */

                    if (!empty($service['image'])) {

                        $mainImage = basename(
                            str_replace('\\', '/', (string)$service['image'])
                        );

                        $alreadyIncluded = false;

                        foreach ($mediaItems as $existingMedia) {

                            $existingPath = basename(
                                str_replace(
                                    '\\',
                                    '/',
                                    (string)($existingMedia['media_path'] ?? '')
                                )
                            );

                            if ($existingPath === $mainImage) {
                                $alreadyIncluded = true;
                                break;
                            }
                        }

                        if (!$alreadyIncluded) {

                            array_unshift($mediaItems, [
                                'media_type' => 'image',
                                'media_path' => (string)$service['image'],
                                'caption' => ''
                            ]);

                        }
                    }

                    /*
                     * Validate uploaded media paths.
                     */

                    $validMediaItems = [];

                    foreach ($mediaItems as $media) {

                        $mediaPath = trim(
                            str_replace(
                                '\\',
                                '/',
                                (string)($media['media_path'] ?? '')
                            )
                        );

                        $mediaPath = ltrim($mediaPath, '/');

                        if (
                            $mediaPath !== '' &&
                            strpos($mediaPath, 'uploads/services/') === 0 &&
                            strpos($mediaPath, '..') === false
                        ) {
                            $validMediaItems[] = $media;
                        }
                    }

                    ?>

                    <article class="df-service-card">

                        <?php if (!empty($validMediaItems)): ?>

                            <div class="df-service-media-gallery">

                                <?php foreach ($validMediaItems as $media): ?>

                                    <?php

                                    $mediaPath = dfServiceMediaUrl(
                                        $media['media_path'] ?? ''
                                    );

                                    $extension = strtolower(
                                        pathinfo(
                                            (string)$media['media_path'],
                                            PATHINFO_EXTENSION
                                        )
                                    );

                                    $videoExtensions = [
                                        'mp4',
                                        'webm',
                                        'ogg',
                                        'ogv',
                                        'mov'
                                    ];

                                    $mediaType = strtolower(
                                        trim((string)($media['media_type'] ?? ''))
                                    );

                                    $isVideo = (
                                        $mediaType === 'video' ||
                                        in_array(
                                            $extension,
                                            $videoExtensions,
                                            true
                                        )
                                    );

                                    $caption = trim(
                                        (string)($media['caption'] ?? '')
                                    );

                                    ?>

                                    <div class="df-service-media-item">

                                        <?php if ($isVideo): ?>

                                            <video
                                                controls
                                                preload="metadata"
                                                playsinline
                                            >
                                                <source
                                                    src="<?= dfServiceEscape($mediaPath) ?>"
                                                    type="<?= dfServiceEscape(dfServiceVideoType($extension)) ?>"
                                                >

                                                Your browser does not support video playback.
                                            </video>

                                        <?php else: ?>

                                            <img
                                                src="<?= dfServiceEscape($mediaPath) ?>"
                                                alt="<?= dfServiceEscape($caption !== '' ? $caption : $serviceName) ?>"
                                                loading="lazy"
                                                onerror="this.style.display='none';this.parentElement.classList.add('media-missing');"
                                            >

                                        <?php endif; ?>

                                        <?php if ($caption !== ''): ?>

                                            <span class="df-service-media-caption">
                                                <?= dfServiceEscape($caption) ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <div class="df-service-visual <?= dfServiceEscape($display['class']) ?>">

                                <span class="df-service-category">
                                    <?= dfServiceEscape($display['category']) ?>
                                </span>

                                <div class="df-service-symbol" aria-hidden="true">
                                    <?= dfServiceEscape($display['symbol']) ?>
                                </div>

                                <span class="df-service-number">
                                    <?= dfServiceEscape($display['tag']) ?>
                                </span>

                            </div>

                        <?php endif; ?>

                        <div class="df-service-info">

                            <h3>
                                <?= dfServiceEscape($serviceName) ?>
                            </h3>

                            <p><?= dfServiceEscape($service['description'] ?? '') ?></p>

                            <a
                                class="df-service-quote"
                                href="quote.php"
                            >
                                Request a Quote

                                <span aria-hidden="true">→</span>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

    <!-- CALL TO ACTION -->
    <section class="df-services-cta">

        <div class="container">

            <div class="df-services-cta-inner">

                <div class="df-services-cta-content">

                    <span class="df-services-label">
                        Let's Discuss Your Project
                    </span>

                    <h2>
                        Need a Waterproofing Solution?
                    </h2>

                    <p>
                        Tell us about your property and the work you need.
                        Contact DenoFix Waterproof for professional advice
                        and a quotation.
                    </p>

                </div>

                <div class="df-services-cta-buttons">

                    <a
                        href="quote.php"
                        class="df-services-btn df-services-btn-primary"
                    >
                        Request a Quote <span>→</span>
                    </a>

                    <a
                        href="https://wa.me/254788662850"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="df-services-btn df-services-btn-whatsapp"
                    >
                        WhatsApp Us <span>↗</span>
                    </a>

                </div>

            </div>

        </div>

    </section>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
