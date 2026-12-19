
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';

$pageTitle = 'DenoFix Waterproof | Professional Waterproofing & Flooring';

$projects = [];
$homeReviews = [];

if (empty($_SESSION['review_csrf_token'])) {
    $_SESSION['review_csrf_token'] = bin2hex(random_bytes(32));
}

$reviewFlash = $_SESSION['review_flash'] ?? null;
unset($_SESSION['review_flash']);

function df_home_escape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function df_home_image($image): string
{
    $image = trim((string)($image ?? ''));

    if ($image === '') {
        return '';
    }

    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $image : '';
    }

    $image = str_replace('\\', '/', $image);

    if (strpos($image, 'uploads/') === 0) {
        return $image;
    }

    return 'uploads/projects/' . basename($image);
}

/*
|--------------------------------------------------------------------------
| LOAD PROJECTS
|--------------------------------------------------------------------------
*/

try {
    $projectQuery = $pdo->query("
        SELECT id, name, description, category, image
        FROM projects
        ORDER BY id DESC
        LIMIT 6
    ");

    $projects = $projectQuery->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Homepage projects error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| LOAD APPROVED CUSTOMER REVIEWS
|--------------------------------------------------------------------------
*/

try {
    $reviewQuery = $pdo->query("
        SELECT customer_name, rating, comment, created_at, status, approved
        FROM reviews
        WHERE (
            approved = 1
            OR LOWER(COALESCE(status, '')) IN ('approved', 'published', 'active')
        )
        AND LOWER(COALESCE(status, '')) NOT IN ('hidden', 'rejected')
        ORDER BY id DESC
        LIMIT 6
    ");

    $homeReviews = $reviewQuery->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Homepage reviews error: ' . $e->getMessage());
}

include __DIR__ . '/includes/header.php';

?>

<style>
.df-home {
    --navy:#10213b;
    --navy2:#1b3557;
    --gold:#d4aa58;
    --gold-light:#f0d89f;
    --ink:#17243a;
    --muted:#68758a;
    --paper:#f5f7fa;
    --line:#e5eaf0;
    color:var(--ink);
    overflow:hidden;
}

.df-home *,
.df-home *::before,
.df-home *::after {
    box-sizing:border-box;
}

.df-wrap {
    width:min(1180px,92%);
    margin:0 auto;
}

.df-section {
    padding:86px 0;
}

.df-section--soft {
    background:var(--paper);
}

.df-kicker {
    display:inline-flex;
    align-items:center;
    gap:10px;
    color:#a77c2d;
    font-size:11px;
    font-weight:850;
    letter-spacing:2px;
    text-transform:uppercase;
}

.df-kicker::before {
    content:"";
    width:27px;
    height:2px;
    background:var(--gold);
}

.df-section-heading {
    max-width:700px;
    margin:0 auto 42px;
    text-align:center;
}

.df-section-heading h2 {
    margin:12px 0;
    color:var(--navy);
    font-size:clamp(29px,4vw,43px);
    line-height:1.14;
}

.df-section-heading p {
    margin:0;
    color:var(--muted);
    font-size:15px;
    line-height:1.85;
}

/* BUTTONS */

.df-btn {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    min-height:50px;
    padding:13px 23px;
    border:1px solid transparent;
    border-radius:4px;
    text-decoration:none;
    font-size:13px;
    font-weight:800;
    transition:.25s ease;
}

.df-btn:hover {
    transform:translateY(-2px);
}

.df-btn--gold {
    color:var(--navy);
    background:var(--gold);
}

.df-btn--gold:hover {
    color:var(--navy);
    background:var(--gold-light);
}

.df-btn--outline {
    color:#fff;
    border-color:rgba(255,255,255,.55);
    background:transparent;
}

.df-btn--outline:hover {
    color:var(--navy);
    background:#fff;
}

.df-btn--dark {
    color:#fff;
    background:var(--navy);
}

.df-btn--dark:hover {
    color:var(--navy);
    background:var(--gold);
}

.df-btn--wa {
    color:#fff;
    background:#168653;
}

.df-btn--wa:hover {
    color:#fff;
    background:#116c42;
}

/* HERO */

.df-hero {
    position:relative;
    isolation:isolate;
    display:flex;
    align-items:center;
    min-height:620px;
    color:#fff;
    overflow:hidden;
    background:
      linear-gradient(90deg,rgba(10,23,42,.97),rgba(16,33,59,.91) 53%,rgba(16,33,59,.58)),
      url('https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=2000&q=85') center/cover;
}

.df-hero::after {
    content:"";
    position:absolute;
    z-index:-1;
    right:-140px;
    top:-190px;
    width:620px;
    height:620px;
    border:1px solid rgba(212,170,88,.28);
    border-radius:50%;
    box-shadow:0 0 0 45px rgba(212,170,88,.04),0 0 0 95px rgba(212,170,88,.035);
}

.df-hero__grid {
    display:grid;
    grid-template-columns:1.15fr .85fr;
    align-items:center;
    gap:55px;
    padding-top:85px;
    padding-bottom:85px;
}

.df-hero__label {
    display:inline-block;
    margin-bottom:21px;
    padding:10px 14px;
    border:1px solid rgba(212,170,88,.55);
    color:var(--gold-light);
    font-size:10px;
    font-weight:850;
    letter-spacing:2px;
}

.df-hero h1 {
    max-width:720px;
    margin:0 0 22px;
    color:#fff;
    font-size:clamp(40px,5.3vw,66px);
    line-height:1.06;
    font-weight:900;
    letter-spacing:-1.8px;
}

.df-hero h1 span {
    color:var(--gold-light);
}

.df-hero__copy {
    max-width:590px;
    margin:0 0 28px;
    color:#d8e0eb;
    font-size:16px;
    line-height:1.9;
}

.df-hero__actions {
    display:flex;
    flex-wrap:wrap;
    gap:12px;
}

.df-hero__panel {
    position:relative;
    min-height:350px;
    display:flex;
    flex-direction:column;
    justify-content:flex-end;
    padding:32px;
    overflow:hidden;
    border:1px solid rgba(255,255,255,.22);
    border-radius:8px;
    background:linear-gradient(145deg,rgba(255,255,255,.17),rgba(255,255,255,.035));
    box-shadow:0 30px 75px rgba(0,0,0,.25);
    backdrop-filter:blur(5px);
}

.df-hero__panel::before {
    content:"DF";
    position:absolute;
    top:22px;
    left:50%;
    transform:translateX(-50%);
    display:grid;
    place-items:center;
    width:190px;
    height:190px;
    border:1px solid rgba(240,216,159,.65);
    border-radius:50%;
    color:rgba(240,216,159,.9);
    font-size:58px;
    font-weight:900;
    box-shadow:0 0 0 23px rgba(212,170,88,.06),0 0 0 48px rgba(212,170,88,.035);
}

.df-hero__panel small,
.df-hero__panel strong {
    position:relative;
}

.df-hero__panel small {
    color:var(--gold-light);
    font-weight:850;
    letter-spacing:2px;
}

.df-hero__panel strong {
    margin-top:9px;
    color:#fff;
    font-size:29px;
    line-height:1.2;
}

.df-hero__note {
    position:absolute;
    right:-14px;
    bottom:17px;
    padding:15px 19px;
    border-left:4px solid var(--gold);
    border-radius:4px;
    color:var(--navy);
    background:#fff;
    box-shadow:0 14px 35px rgba(0,0,0,.2);
}

.df-hero__note b {
    display:block;
    font-size:13px;
}

.df-hero__note span {
    color:var(--muted);
    font-size:11px;
}

/* TRUST STRIP */

.df-proof {
    background:var(--gold);
}

.df-proof__grid {
    display:grid;
    grid-template-columns:repeat(4,1fr);
}

.df-proof__item {
    padding:22px 14px;
    text-align:center;
    border-right:1px solid rgba(16,33,59,.16);
}

.df-proof__item:last-child {
    border:0;
}

.df-proof__item b {
    display:block;
    color:var(--navy);
    font-size:14px;
}

.df-proof__item span {
    display:block;
    margin-top:4px;
    color:#3f4b5e;
    font-size:11px;
}

/* SERVICES */

.df-services {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:19px;
}

.df-service {
    overflow:hidden;
    border:1px solid var(--line);
    border-radius:7px;
    background:#fff;
    transition:.25s ease;
}

.df-service:hover {
    transform:translateY(-5px);
    box-shadow:0 16px 35px rgba(16,33,59,.10);
}

.df-service__visual {
    min-height:145px;
    display:flex;
    align-items:flex-end;
    padding:18px;
    color:var(--gold-light);
    background:
      linear-gradient(135deg,rgba(16,33,59,.82),rgba(16,33,59,.98)),
      url('https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=700&q=75') center/cover;
}

.df-service:nth-child(2n) .df-service__visual {
    background-image:
      linear-gradient(135deg,rgba(27,53,87,.76),rgba(16,33,59,.98)),
      url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=700&q=75');
}

.df-service__visual span {
    font-size:10px;
    font-weight:900;
    letter-spacing:1.7px;
}

.df-service__body {
    padding:19px;
}

.df-service h3 {
    min-height:44px;
    margin:0 0 8px;
    color:var(--navy);
    font-size:16px;
    line-height:1.35;
}

.df-service p {
    min-height:61px;
    margin:0 0 15px;
    color:var(--muted);
    font-size:12px;
    line-height:1.7;
}

.df-link {
    color:#9a7025;
    font-size:12px;
    font-weight:850;
    text-decoration:none;
}

.df-link:hover {
    color:var(--navy);
}

/* ABOUT */

.df-about {
    display:grid;
    grid-template-columns:.95fr 1.05fr;
    align-items:center;
    gap:60px;
}

.df-about__photo {
    position:relative;
    min-height:420px;
    overflow:hidden;
    border-radius:8px;
    background:
      linear-gradient(0deg,rgba(10,25,46,.45),rgba(10,25,46,.04)),
      url('https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1100&q=85') center/cover;
}

.df-about__stamp {
    position:absolute;
    left:22px;
    bottom:22px;
    padding:20px 23px;
    color:#fff;
    background:var(--navy);
    border-left:4px solid var(--gold);
}

.df-about__stamp b {
    display:block;
    color:var(--gold-light);
    font-size:11px;
    letter-spacing:1.5px;
}

.df-about__stamp span {
    display:block;
    margin-top:5px;
    font-size:19px;
    font-weight:850;
}

.df-about__copy h2 {
    margin:12px 0 17px;
    color:var(--navy);
    font-size:clamp(29px,4vw,42px);
    line-height:1.17;
}

.df-about__copy p {
    color:var(--muted);
    font-size:14px;
    line-height:1.9;
}

.df-checks {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
    margin:23px 0 27px;
    padding:0;
    list-style:none;
}

.df-checks li {
    position:relative;
    padding-left:25px;
    color:var(--ink);
    font-size:12px;
    font-weight:750;
    line-height:1.6;
}

.df-checks li::before {
    content:"✓";
    position:absolute;
    left:0;
    color:#a77c2d;
    font-weight:900;
}

/* PROJECTS */

.df-projects {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:21px;
}

.df-project {
    overflow:hidden;
    border:1px solid var(--line);
    border-radius:7px;
    background:#fff;
    transition:.25s ease;
}

.df-project:hover {
    transform:translateY(-4px);
    box-shadow:0 15px 35px rgba(16,33,59,.10);
}

.df-project__image {
    height:225px;
    overflow:hidden;
    background:var(--navy);
}

.df-project__image img {
    display:block;
    width:100%;
    height:100%;
    object-fit:cover;
    transition:transform .45s ease;
}

.df-project:hover .df-project__image img {
    transform:scale(1.05);
}

.df-project__placeholder {
    height:100%;
    display:grid;
    place-items:center;
    color:var(--gold-light);
    background:linear-gradient(135deg,#1b3557,#10213b);
    font-size:11px;
    font-weight:850;
    letter-spacing:2px;
}

.df-project__body {
    padding:18px 20px;
}

.df-project__body span {
    color:#a77c2d;
    font-size:10px;
    font-weight:900;
    letter-spacing:1.3px;
    text-transform:uppercase;
}

.df-project__body h3 {
    margin:8px 0 0;
    color:var(--navy);
    font-size:17px;
}

.df-project__body a {
    color:inherit;
    text-decoration:none;
}

.df-project__body a:hover {
    color:#a77c2d;
}

.df-empty {
    grid-column:1/-1;
    padding:38px 20px;
    border:1px dashed #c8d0db;
    border-radius:7px;
    text-align:center;
    background:#fff;
}

.df-empty h3 {
    margin:0 0 8px;
    color:var(--navy);
}

.df-empty p {
    margin:0;
    color:var(--muted);
    font-size:13px;
}

/* CUSTOMER REVIEWS */

.df-reviews {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
}

.df-review {
    padding:23px;
    border:1px solid var(--line);
    border-radius:7px;
    background:#fff;
}

.df-review__stars {
    color:#bd8d35;
    letter-spacing:2px;
}

.df-review__text {
    min-height:72px;
    color:var(--muted);
    font-size:13px;
    line-height:1.8;
    overflow-wrap:anywhere;
}

.df-review__person {
    display:flex;
    align-items:center;
    gap:11px;
    padding-top:14px;
    border-top:1px solid var(--line);
}

.df-review__avatar {
    width:36px;
    height:36px;
    display:grid;
    place-items:center;
    border-radius:50%;
    color:var(--navy);
    background:#f3e8d2;
    font-weight:900;
}

.df-review__person b {
    display:block;
    color:var(--navy);
    font-size:12px;
}

.df-review__person span {
    color:var(--muted);
    font-size:10px;
}

/* CUSTOMER FEEDBACK FORM */

.df-feedback-form-wrap {
    max-width:760px;
    margin:42px auto 0;
    padding:30px;
    border:1px solid var(--line);
    border-top:4px solid var(--gold);
    border-radius:8px;
    background:#fff;
    box-shadow:0 12px 35px rgba(16,33,59,.06);
}

.df-feedback-form-heading {
    margin-bottom:24px;
}

.df-feedback-form-heading h3 {
    margin:0 0 9px;
    color:var(--navy);
    font-size:24px;
}

.df-feedback-form-heading p {
    margin:0;
    color:var(--muted);
    font-size:13px;
    line-height:1.8;
}

.df-feedback-field {
    margin-bottom:20px;
}

.df-feedback-field label {
    display:block;
    margin-bottom:8px;
    color:var(--navy);
    font-size:13px;
    font-weight:800;
}

.df-feedback-field input,
.df-feedback-field textarea,
.df-feedback-field select {
    width:100%;
    padding:13px 14px;
    border:1px solid #dce2e9;
    border-radius:5px;
    outline:none;
    color:var(--ink);
    background:#fff;
    font:inherit;
    font-size:14px;
    transition:border-color .2s,box-shadow .2s;
}

.df-feedback-field input:focus,
.df-feedback-field textarea:focus,
.df-feedback-field select:focus {
    border-color:var(--gold);
    box-shadow:0 0 0 3px rgba(212,170,88,.13);
}

.df-feedback-field textarea {
    min-height:145px;
    resize:vertical;
    line-height:1.7;
}

.df-feedback-field small {
    display:block;
    margin-top:7px;
    color:var(--muted);
    font-size:11px;
}

.df-feedback-message {
    margin-bottom:22px;
    padding:14px 16px;
    border-radius:5px;
    font-size:13px;
    line-height:1.7;
}

.df-feedback-message--success {
    color:#17623e;
    border:1px solid #b9e2ca;
    background:#edf9f1;
}

.df-feedback-message--error {
    color:#963b35;
    border:1px solid #efc4c0;
    background:#fff1ef;
}

.df-feedback-required {
    color:#b94b42;
}

.df-feedback-form .df-btn {
    border:0;
    cursor:pointer;
}

.df-feedback-form .df-btn:focus-visible {
    outline:3px solid rgba(212,170,88,.45);
    outline-offset:3px;
}

/* MATERIALS */

.df-materials {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:30px;
    padding:36px;
    border-radius:8px;
    color:#fff;
    background:
      linear-gradient(105deg,rgba(12,28,50,.96),rgba(20,48,79,.91)),
      url('https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=1400&q=80') center/cover;
}

.df-materials h2 {
    margin:9px 0;
    color:#fff;
    font-size:clamp(24px,3vw,34px);
}

.df-materials p {
    max-width:640px;
    margin:0;
    color:#d3dce8;
    font-size:13px;
    line-height:1.8;
}

/* FINAL CTA */

.df-cta {
    padding:72px 0;
    color:#fff;
    background:var(--navy);
}

.df-cta__inner {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:30px;
}

.df-cta h2 {
    max-width:680px;
    margin:10px 0;
    color:#fff;
    font-size:clamp(27px,4vw,39px);
    line-height:1.2;
}

.df-cta p {
    max-width:660px;
    margin:0;
    color:#cbd5e2;
    font-size:13px;
    line-height:1.8;
}

.df-cta__actions {
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}

/* RESPONSIVE */

@media(max-width:950px) {
    .df-hero__grid {
        grid-template-columns:1fr 1fr;
        gap:25px;
    }

    .df-services {
        grid-template-columns:repeat(2,1fr);
    }

    .df-about {
        gap:32px;
    }
}

@media(max-width:700px) {
    .df-section {
        padding:62px 0;
    }

    .df-hero {
        min-height:auto;
    }

    .df-hero__grid {
        grid-template-columns:1fr;
        padding-top:68px;
        padding-bottom:62px;
    }

    .df-hero h1 {
        font-size:clamp(38px,10vw,54px);
    }

    .df-hero__copy {
        font-size:14px;
    }

    .df-hero__panel {
        min-height:285px;
        max-width:440px;
    }

    .df-hero__note {
        right:0;
    }

    .df-proof__grid {
        grid-template-columns:repeat(2,1fr);
    }

    .df-proof__item:nth-child(2) {
        border-right:0;
    }

    .df-proof__item:nth-child(-n+2) {
        border-bottom:1px solid rgba(16,33,59,.16);
    }

    .df-about {
        grid-template-columns:1fr;
    }

    .df-about__photo {
        min-height:300px;
    }

    .df-projects,
    .df-reviews {
        grid-template-columns:1fr;
    }

    .df-materials,
    .df-cta__inner {
        align-items:flex-start;
        flex-direction:column;
    }

    .df-feedback-form-wrap {
        padding:22px 17px;
    }

    .df-feedback-form-heading h3 {
        font-size:21px;
    }

    .df-feedback-form .df-btn {
        width:100%;
    }
}

@media(max-width:420px) {
    .df-services {
        grid-template-columns:1fr;
    }

    .df-checks {
        grid-template-columns:1fr;
    }

    .df-hero__actions,
    .df-cta__actions {
        width:100%;
        flex-direction:column;
    }

    .df-btn {
        width:100%;
    }

    .df-materials {
        padding:25px;
    }
}

@media(prefers-reduced-motion:reduce) {
    .df-home *,
    .df-home *::before,
    .df-home *::after {
        animation-duration:.01ms !important;
        animation-iteration-count:1 !important;
        transition-duration:.01ms !important;
    }
}
</style>

<div class="df-home">

    <!-- HERO -->
    <section class="df-hero">

        <div class="df-wrap df-hero__grid">

            <div>

                <span class="df-hero__label">
                    FLOORING &amp; WATERPROOFING SPECIALISTS
                </span>

                <h1>
                    Professional Solutions for
                    <span>Lasting Spaces.</span>
                </h1>

                <p class="df-hero__copy">
                    Protect and enhance your property with professional waterproofing,
                    quality flooring systems and dependable installation solutions
                    for residential and commercial spaces.
                </p>

                <div class="df-hero__actions">

                    <a class="df-btn df-btn--gold" href="quote.php">
                        Request a Quote →
                    </a>

                    <a class="df-btn df-btn--outline" href="tel:+254788662850">
                        Call 0788 662 850
                    </a>

                </div>

            </div>

            <div class="df-hero__panel">

                <small>DENOFIX WATERPROOF</small>

                <strong>Protection That Lasts.</strong>

            </div>

            <div class="df-hero__note">

                <b>Quality Workmanship</b>

                <span>Flooring &amp; property protection</span>

            </div>

        </div>

    </section>

    <!-- TRUST -->
    <section class="df-proof">

        <div class="df-wrap df-proof__grid">

            <div class="df-proof__item">
                <b>Professional Service</b>
                <span>Careful project execution</span>
            </div>

            <div class="df-proof__item">
                <b>Quality Materials</b>
                <span>Selected for the application</span>
            </div>

            <div class="df-proof__item">
                <b>Homes &amp; Businesses</b>
                <span>Residential and commercial</span>
            </div>

            <div class="df-proof__item">
                <b>Customer Support</b>
                <span>Support throughout your enquiry</span>
            </div>

        </div>

    </section>

    <!-- SERVICES -->
    <section class="df-section df-section--soft">

        <div class="df-wrap">

            <div class="df-section-heading">

                <span class="df-kicker">What We Do</span>

                <h2>Specialist Waterproofing &amp; Flooring Services</h2>

                <p>
                    Explore practical solutions to help protect your building,
                    improve surfaces and create spaces that perform beautifully.
                </p>

            </div>

            <div class="df-services">

                <?php

                $homeServices = [
                    [
                        'label' => 'ROOF PROTECTION',
                        'name' => 'Roof Waterproofing',
                        'description' => 'Waterproofing systems designed to help protect roofs against water penetration.'
                    ],
                    [
                        'label' => 'WET AREAS',
                        'name' => 'Bathroom Waterproofing',
                        'description' => 'Protect floors, walls and adjoining rooms from unwanted water leakage.'
                    ],
                    [
                        'label' => 'BELOW-GROUND',
                        'name' => 'Basement Waterproofing',
                        'description' => 'Solutions for below-ground spaces exposed to dampness and water ingress.'
                    ],
                    [
                        'label' => 'WATER STORAGE',
                        'name' => 'Water Tank Waterproofing',
                        'description' => 'Protective systems for suitable water storage structures and surfaces.'
                    ],
                    [
                        'label' => 'WALL PROTECTION',
                        'name' => 'Parapet Wall Waterproofing',
                        'description' => 'Help reduce water penetration and moisture damage around exposed walls.'
                    ],
                    [
                        'label' => 'SEAMLESS FINISHES',
                        'name' => 'Epoxy Flooring',
                        'description' => 'Durable, seamless floor finishes for suitable residential and commercial spaces.'
                    ],
                    [
                        'label' => 'OUTDOOR AREAS',
                        'name' => 'Terrace Waterproofing',
                        'description' => 'Help protect exposed terrace surfaces against water penetration.'
                    ],
                    [
                        'label' => 'SPECIALIST SYSTEMS',
                        'name' => 'Swimming Pool & Shingles',
                        'description' => 'Ask our team about waterproofing requirements for pools and shingle roofs.'
                    ]
                ];

                ?>

                <?php foreach ($homeServices as $service): ?>

                    <article class="df-service">

                        <div class="df-service__visual">
                            <span>
                                <?= df_home_escape($service['label']) ?>
                            </span>
                        </div>

                        <div class="df-service__body">

                            <h3>
                                <?= df_home_escape($service['name']) ?>
                            </h3>

                            <p>
                                <?= df_home_escape($service['description']) ?>
                            </p>

                            <a class="df-link" href="services.php">
                                Explore services →
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <div style="text-align:center;margin-top:32px">

                <a class="df-btn df-btn--dark" href="services.php">
                    View All Services →
                </a>

            </div>

        </div>

    </section>

    <!-- ABOUT -->
    <section class="df-section">

        <div class="df-wrap df-about">

            <div class="df-about__photo">

                <div class="df-about__stamp">
                    <b>DENOFIX WATERPROOF</b>
                    <span>Built on Quality.</span>
                </div>

            </div>

            <div class="df-about__copy">

                <span class="df-kicker">About DenoFix</span>

                <h2>
                    Protecting Your Property with Practical, Quality Solutions
                </h2>

                <p>
                    DenoFix Waterproof provides waterproofing, flooring and
                    property-protection solutions for residential and commercial buildings.
                </p>

                <p>
                    We focus on suitable materials, careful workmanship and solutions
                    selected around the needs of each project, helping protect properties
                    from water damage while improving the appearance and usability of spaces.
                </p>

                <ul class="df-checks">
                    <li>Professional workmanship</li>
                    <li>Quality materials</li>
                    <li>Residential and commercial solutions</li>
                    <li>Customer-focused support</li>
                </ul>

                <a class="df-btn df-btn--gold" href="about.php">
                    Learn More About Us →
                </a>

            </div>

        </div>

    </section>

    <!-- MATERIALS SHOP -->
    <section class="df-section df-section--soft">

        <div class="df-wrap">

            <div class="df-materials">

                <div>

                    <span class="df-kicker">Materials &amp; Products</span>

                    <h2>Find Materials for Your Next Project</h2>

                    <p>
                        Explore the waterproofing and flooring materials listed in
                        our shop, or contact our team for help choosing products
                        for your application.
                    </p>

                </div>

                <a class="df-btn df-btn--gold" href="shop.php">
                    Explore Materials →
                </a>

            </div>

        </div>

    </section>

    <!-- PROJECTS -->
    <section class="df-section">

        <div class="df-wrap">

            <div class="df-section-heading">

                <span class="df-kicker">Our Portfolio</span>

                <h2>Selected Projects</h2>

                <p>
                    Explore projects published in the DenoFix portfolio.
                </p>

            </div>

            <div class="df-projects">

                <?php if (!empty($projects)): ?>

                    <?php foreach ($projects as $project): ?>

                        <?php

                        $projectImage = df_home_image($project['image'] ?? '');
                        $projectName = $project['name'] ?? 'DenoFix Project';

                        ?>

                        <article class="df-project">

                            <div class="df-project__image">

                                <?php if ($projectImage !== ''): ?>

                                    <img
                                        src="<?= df_home_escape($projectImage) ?>"
                                        alt="<?= df_home_escape($projectName) ?>"
                                        loading="lazy"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                    >

                                    <div
                                        class="df-project__placeholder"
                                        style="display:none"
                                    >
                                        DENOFIX PROJECT
                                    </div>

                                <?php else: ?>

                                    <div class="df-project__placeholder">
                                        DENOFIX PROJECT
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="df-project__body">

                                <span>
                                    <?= df_home_escape($project['category'] ?: 'Our Work') ?>
                                </span>

                                <h3>

                                    <a href="project-details.php?id=<?= (int)$project['id'] ?>">
                                        <?= df_home_escape($projectName) ?>
                                    </a>

                                </h3>

                                <a
                                    class="df-link"
                                    href="project-details.php?id=<?= (int)$project['id'] ?>"
                                >
                                    View Project Details →
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="df-empty">

                        <h3>Our Project Gallery Is Being Updated</h3>

                        <p>
                            New project photographs will appear here when they
                            are published by our team.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <div style="text-align:center;margin-top:32px">

                <a class="df-btn df-btn--dark" href="projects.php">
                    View Our Portfolio →
                </a>

            </div>

        </div>

    </section>

    <!-- CUSTOMER FEEDBACK -->
    <section
        class="df-section df-section--soft"
        id="customer-feedback"
    >

        <div class="df-wrap">

            <div class="df-section-heading">

                <span class="df-kicker">Customer Feedback</span>

                <h2>What Our Customers Say</h2>

                <p>
                    Have we completed work for you? Share your experience
                    and help other customers learn about our services.
                </p>

            </div>

            <?php if (is_array($reviewFlash)): ?>

                <div
                    class="df-feedback-message <?= ($reviewFlash['type'] ?? '') === 'success'
                        ? 'df-feedback-message--success'
                        : 'df-feedback-message--error' ?>"
                    role="status"
                >
                    <?= df_home_escape($reviewFlash['message'] ?? '') ?>
                </div>

            <?php endif; ?>

            <!-- APPROVED CUSTOMER REVIEWS -->

            <div class="df-reviews">

                <?php

                $visibleReviews = 0;

                foreach ($homeReviews as $review):

                    $reviewMessage = trim((string)($review['comment'] ?? ''));

                    if ($reviewMessage === '') {
                        continue;
                    }

                    $visibleReviews++;

                    $customer = trim((string)($review['customer_name'] ?? 'Customer'));

                    if ($customer === '') {
                        $customer = 'Customer';
                    }

                    $rating = max(1, min(5, (int)($review['rating'] ?? 5)));

                    $initial = function_exists('mb_substr')
                        ? mb_strtoupper(mb_substr($customer, 0, 1, 'UTF-8'), 'UTF-8')
                        : strtoupper(substr($customer, 0, 1));

                ?>

                    <article class="df-review">

                        <div
                            class="df-review__stars"
                            aria-label="<?= $rating ?> out of 5 stars"
                        >
                            <?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?>
                        </div>

                        <p class="df-review__text">
                            “<?= df_home_escape($reviewMessage) ?>”
                        </p>

                        <div class="df-review__person">

                            <div class="df-review__avatar">
                                <?= df_home_escape($initial) ?>
                            </div>

                            <div>

                                <b>
                                    <?= df_home_escape($customer) ?>
                                </b>

                                <span>Customer feedback</span>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

                <?php if ($visibleReviews === 0): ?>

                    <div class="df-empty">

                        <h3>Be Our First Featured Customer</h3>

                        <p>
                            We look forward to sharing feedback from customers
                            who choose DenoFix Waterproof.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <!-- CUSTOMER FEEDBACK FORM -->

            <div class="df-feedback-form-wrap">

                <div class="df-feedback-form-heading">

                    <h3>Share Your Experience</h3>

                    <p>
                        Tell us about the waterproofing, flooring or other work
                        we completed for you. Your honest feedback is welcome.
                    </p>

                </div>

                <form
                    class="df-feedback-form"
                    action="submit-review.php"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= df_home_escape($_SESSION['review_csrf_token']) ?>"
                    >

                    <div class="df-feedback-field">

                        <label for="review_customer_name">
                            Your Name <span class="df-feedback-required">*</span>
                        </label>

                        <input
                            type="text"
                            id="review_customer_name"
                            name="customer_name"
                            maxlength="120"
                            placeholder="Enter your name"
                            autocomplete="name"
                            required
                        >

                    </div>

                    <div class="df-feedback-field">

                        <label for="review_rating">
                            Your Rating <span class="df-feedback-required">*</span>
                        </label>

                        <select
                            id="review_rating"
                            name="rating"
                            required
                        >

                            <option value="">Select your rating</option>
                            <option value="5">★★★★★ — Excellent (5 stars)</option>
                            <option value="4">★★★★☆ — Very Good (4 stars)</option>
                            <option value="3">★★★☆☆ — Good (3 stars)</option>
                            <option value="2">★★☆☆☆ — Fair (2 stars)</option>
                            <option value="1">★☆☆☆☆ — Poor (1 star)</option>

                        </select>

                    </div>

                    <div class="df-feedback-field">

                        <label for="review_comment">
                            Tell Us About Your Experience
                            <span class="df-feedback-required">*</span>
                        </label>

                        <textarea
                            id="review_comment"
                            name="comment"
                            minlength="5"
                            maxlength="3000"
                            placeholder="Write about the work we completed for you, the quality of service, your experience with our team, or anything else you would like to share..."
                            required
                        ></textarea>

                        <small>
                            Your feedback will be reviewed before it appears publicly.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="df-btn df-btn--gold"
                    >
                        Submit My Feedback →
                    </button>

                </form>

            </div>

        </div>

    </section>

    <!-- FINAL CALL TO ACTION -->
    <section class="df-cta">

        <div class="df-wrap df-cta__inner">

            <div>

                <span class="df-kicker">
                    Let's Discuss Your Project
                </span>

                <h2>
                    Ready to Protect and Improve Your Property?
                </h2>

                <p>
                    Talk to DenoFix Waterproof about your waterproofing,
                    flooring or installation requirements. Send an enquiry
                    and let us discuss the next step.
                </p>

            </div>

            <div class="df-cta__actions">

                <a class="df-btn df-btn--gold" href="quote.php">
                    Request a Quote
                </a>

                <a
                    class="df-btn df-btn--wa"
                    href="https://wa.me/254788662850?text=Hello%20DenoFix%20Waterproof%2C%20I%20would%20like%20to%20enquire%20about%20your%20services."
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    WhatsApp Us
                </a>

                <a class="df-btn df-btn--outline" href="tel:+254788662850">
                    Call Us
                </a>

            </div>

        </div>

    </section>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
