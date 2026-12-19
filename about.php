
<?php
require_once __DIR__ . "/config/database.php";

$pageTitle = "About DenoFix Waterproof | Professional Waterproofing in Kenya";
include __DIR__ . "/includes/header.php";
?>

<style>
/* =========================================
   DENOFIX ABOUT PAGE
========================================= */

.df-about {
    --df-navy: #07172d;
    --df-deep: #041020;
    --df-gold: #d2ad59;
    --df-gold-light: #e6c779;
    --df-text: #536174;
    --df-light: #f5f7fa;
    color: var(--df-navy);
    overflow: hidden;
}

.df-about .container {
    width: min(1180px, calc(100% - 40px));
    margin: 0 auto;
}

.df-about a {
    text-decoration: none;
}

/* HERO */

.df-about-hero {
    position: relative;
    min-height: 390px;
    display: flex;
    align-items: center;
    background:
        radial-gradient(circle at 85% 20%, rgba(210,173,89,.2), transparent 30%),
        linear-gradient(120deg, #041020, #102c4c 70%, #07172d);
    color: white;
    padding: 85px 0;
}

.df-about-hero::after {
    content: "";
    position: absolute;
    right: -100px;
    bottom: -220px;
    width: 520px;
    height: 520px;
    border: 1px solid rgba(210,173,89,.2);
    border-radius: 50%;
    box-shadow:
        0 0 0 45px rgba(210,173,89,.035),
        0 0 0 90px rgba(210,173,89,.025);
}

.df-about-hero-content {
    position: relative;
    z-index: 1;
    max-width: 780px;
    animation: dfAboutEnter .8s ease both;
}

.df-about-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    color: var(--df-gold-light);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 20px;
}

.df-about-eyebrow::before {
    content: "";
    width: 38px;
    height: 2px;
    background: var(--df-gold);
}

.df-about-hero h1 {
    color: #fff;
    font-size: clamp(38px, 6vw, 66px);
    line-height: 1.08;
    letter-spacing: -2px;
    margin: 0 0 22px;
    font-weight: 850;
}

.df-about-hero h1 span {
    color: var(--df-gold-light);
}

.df-about-hero p {
    max-width: 650px;
    color: #c4d0df;
    font-size: 17px;
    line-height: 1.9;
    margin: 0;
}

/* INTRODUCTION */

.df-about-intro {
    padding: 100px 0;
    background: #fff;
}

.df-about-intro-grid {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 75px;
    align-items: center;
}

.df-about-visual {
    position: relative;
    min-height: 430px;
    border-radius: 14px;
    overflow: hidden;
    background:
        radial-gradient(circle at 70% 30%, rgba(230,199,121,.3), transparent 25%),
        linear-gradient(145deg, #193b5b, #07172d 75%);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 22px 55px rgba(7,23,45,.16);
}

.df-about-visual::before,
.df-about-visual::after {
    content: "";
    position: absolute;
    border: 1px solid rgba(230,199,121,.25);
    border-radius: 50%;
}

.df-about-visual::before {
    width: 300px;
    height: 300px;
}

.df-about-visual::after {
    width: 410px;
    height: 410px;
}

.df-about-visual-symbol {
    position: relative;
    z-index: 1;
    text-align: center;
}

.df-about-visual-symbol .df-shield {
    width: 112px;
    height: 130px;
    margin: 0 auto 24px;
    display: flex;
    justify-content: center;
    align-items: center;
    color: var(--df-gold-light);
    font-size: 62px;
    border: 2px solid var(--df-gold);
    border-radius: 55% 55% 50% 50%;
    background: rgba(255,255,255,.04);
    box-shadow: 0 0 45px rgba(210,173,89,.12);
}

.df-about-visual-symbol h3 {
    color: #fff;
    font-size: 27px;
    letter-spacing: 1px;
    margin: 0 0 8px;
}

.df-about-visual-symbol p {
    color: var(--df-gold-light);
    font-size: 12px;
    letter-spacing: 3px;
    font-weight: 700;
    margin: 0;
}

.df-about-section-label {
    color: #a27b2d;
    font-size: 12px;
    font-weight: 850;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    display: inline-block;
    margin-bottom: 17px;
}

.df-about-intro-content h2 {
    color: var(--df-navy);
    font-size: clamp(29px, 4vw, 43px);
    line-height: 1.2;
    letter-spacing: -1px;
    margin: 0 0 24px;
}

.df-about-intro-content h2 span {
    color: #a27b2d;
}

.df-about-intro-content p {
    color: var(--df-text);
    font-size: 15px;
    line-height: 1.95;
    margin: 0 0 17px;
}

.df-about-highlight {
    display: flex;
    gap: 15px;
    align-items: center;
    border-left: 3px solid var(--df-gold);
    background: #f8f6f0;
    padding: 18px 20px;
    margin: 25px 0;
}

.df-about-highlight strong {
    display: block;
    color: var(--df-navy);
    font-size: 15px;
    margin-bottom: 5px;
}

.df-about-highlight span {
    color: var(--df-text);
    font-size: 13px;
    line-height: 1.6;
}

.df-about-highlight-icon {
    color: #a27b2d;
    font-size: 25px;
}

.df-about-button {
    display: inline-flex;
    align-items: center;
    gap: 20px;
    padding: 15px 24px;
    background: var(--df-navy);
    color: #fff !important;
    font-size: 14px;
    font-weight: 750;
    border-radius: 5px;
    transition: .3s ease;
    margin-top: 10px;
}

.df-about-button:hover {
    background: #a27b2d;
    transform: translateY(-3px);
}

/* VALUES */

.df-about-values {
    padding: 95px 0;
    background: var(--df-light);
}

.df-about-heading {
    max-width: 680px;
    text-align: center;
    margin: 0 auto 52px;
}

.df-about-heading .df-about-section-label {
    margin-bottom: 12px;
}

.df-about-heading h2 {
    color: var(--df-navy);
    font-size: clamp(30px, 4vw, 43px);
    line-height: 1.2;
    margin: 0 0 15px;
}

.df-about-heading p {
    color: var(--df-text);
    font-size: 15px;
    line-height: 1.8;
    margin: 0;
}

.df-about-value-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 22px;
}

.df-about-value-card {
    background: #fff;
    padding: 32px 25px;
    border: 1px solid #e9edf2;
    border-radius: 10px;
    transition: transform .3s ease, box-shadow .3s ease;
}

.df-about-value-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 18px 40px rgba(7,23,45,.09);
}

.df-about-value-icon {
    width: 53px;
    height: 53px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    background: #f8f3e8;
    color: #a27b2d;
    font-size: 25px;
    margin-bottom: 22px;
}

.df-about-value-card h3 {
    color: var(--df-navy);
    font-size: 17px;
    margin: 0 0 12px;
}

.df-about-value-card p {
    color: var(--df-text);
    font-size: 13px;
    line-height: 1.85;
    margin: 0;
}

/* PROMISE */

.df-about-promise {
    padding: 85px 0;
    background: #fff;
}

.df-about-promise-inner {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 55px;
    align-items: center;
}

.df-about-promise h2 {
    color: var(--df-navy);
    font-size: clamp(28px, 4vw, 40px);
    line-height: 1.25;
    margin: 0 0 18px;
}

.df-about-promise p {
    color: var(--df-text);
    font-size: 15px;
    line-height: 1.9;
    margin: 0;
}

.df-about-promise-list {
    display: grid;
    gap: 17px;
}

.df-about-promise-item {
    display: flex;
    align-items: center;
    gap: 14px;
    color: var(--df-navy);
    font-weight: 700;
    font-size: 14px;
}

.df-about-promise-item span {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #f8f3e8;
    color: #a27b2d;
    border-radius: 50%;
}

/* CONTACT CTA */

.df-about-cta {
    padding: 75px 0;
    background:
        radial-gradient(circle at 90% 10%, rgba(210,173,89,.18), transparent 30%),
        linear-gradient(115deg, #041020, #102c4c);
    text-align: center;
}

.df-about-cta-content {
    max-width: 750px;
    margin: auto;
}

.df-about-cta .df-about-section-label {
    color: var(--df-gold-light);
}

.df-about-cta h2 {
    color: #fff;
    font-size: clamp(30px, 4vw, 44px);
    line-height: 1.2;
    margin: 0 0 18px;
}

.df-about-cta p {
    color: #c4d0df;
    font-size: 15px;
    line-height: 1.8;
    margin: 0 auto 28px;
}

.df-about-cta-buttons {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 13px;
}

.df-about-cta-buttons a {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    padding: 15px 25px;
    border-radius: 5px;
    font-size: 14px;
    font-weight: 750;
    transition: .3s ease;
}

.df-about-cta-primary {
    background: var(--df-gold);
    color: var(--df-navy) !important;
}

.df-about-cta-primary:hover {
    background: var(--df-gold-light);
    transform: translateY(-3px);
}

.df-about-cta-whatsapp {
    border: 1px solid rgba(255,255,255,.45);
    color: #fff !important;
}

.df-about-cta-whatsapp:hover {
    background: rgba(255,255,255,.1);
    transform: translateY(-3px);
}

/* ANIMATIONS */

@keyframes dfAboutEnter {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media (max-width: 950px) {
    .df-about-intro-grid {
        gap: 40px;
    }

    .df-about-value-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 650px) {
    .df-about-hero {
        min-height: 330px;
        padding: 65px 0;
    }

    .df-about-hero h1 {
        letter-spacing: -1px;
    }

    .df-about-intro {
        padding: 65px 0;
    }

    .df-about-intro-grid,
    .df-about-promise-inner {
        grid-template-columns: 1fr;
        gap: 35px;
    }

    .df-about-visual {
        min-height: 300px;
    }

    .df-about-values {
        padding: 65px 0;
    }

    .df-about-value-grid {
        grid-template-columns: 1fr;
    }

    .df-about-value-card {
        padding: 27px 23px;
    }

    .df-about-promise {
        padding: 65px 0;
    }

    .df-about-cta {
        padding: 60px 0;
    }

    .df-about-cta-buttons {
        flex-direction: column;
    }

    .df-about-cta-buttons a {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .df-about *,
    .df-about *::before,
    .df-about *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>

<div class="df-about">

    <!-- HERO -->
    <section class="df-about-hero">
        <div class="container">
            <div class="df-about-hero-content">

                <span class="df-about-eyebrow">Who We Are</span>

                <h1>
                    About <span>DenoFix</span> Waterproof
                </h1>

                <p>
                    Professional waterproofing, flooring and property
                    protection solutions for residential and commercial
                    properties across Kenya.
                </p>

            </div>
        </div>
    </section>

    <!-- COMPANY INTRODUCTION -->
    <section class="df-about-intro">
        <div class="container df-about-intro-grid">

            <div class="df-about-visual">
                <div class="df-about-visual-symbol">
                    <div class="df-shield">◆</div>
                    <h3>DenoFix Waterproof</h3>
                    <p>QUALITY • RELIABILITY • PROTECTION</p>
                </div>
            </div>

            <div class="df-about-intro-content">

                <span class="df-about-section-label">
                    About Our Company
                </span>

                <h2>
                    Building Confidence Through
                    <span>Quality Work</span>
                </h2>

                <p>
                    At DenoFix Waterproof, we are focused on providing
                    professional waterproofing, flooring and property
                    protection solutions for residential and commercial
                    properties in Kenya.
                </p>

                <p>
                    We understand the importance of protecting buildings
                    from water damage. That is why we focus on suitable
                    solutions, quality materials and reliable workmanship
                    to help customers maintain and improve their properties.
                </p>

                <p>
                    From roof and bathroom waterproofing to basement
                    protection, water tank waterproofing and epoxy flooring,
                    we approach every project with care and attention to detail.
                </p>

                <div class="df-about-highlight">
                    <div class="df-about-highlight-icon">◆</div>
                    <div>
                        <strong>Our Commitment</strong>
                        <span>
                            Quality workmanship, dependable service and
                            customer-focused solutions.
                        </span>
                    </div>
                </div>

                <a href="services.php" class="df-about-button">
                    Explore Our Services <span>→</span>
                </a>

            </div>

        </div>
    </section>

    <!-- OUR VALUES -->
    <section class="df-about-values">
        <div class="container">

            <div class="df-about-heading">
                <span class="df-about-section-label">Our Commitment</span>

                <h2>What Makes DenoFix Different?</h2>

                <p>
                    Our approach is built around quality, professionalism,
                    dependable solutions and customer satisfaction.
                </p>
            </div>

            <div class="df-about-value-grid">

                <div class="df-about-value-card">
                    <div class="df-about-value-icon">✓</div>
                    <h3>Quality Workmanship</h3>
                    <p>
                        We pay attention to detail and aim to deliver
                        professional results on every project.
                    </p>
                </div>

                <div class="df-about-value-card">
                    <div class="df-about-value-icon">◆</div>
                    <h3>Reliable Solutions</h3>
                    <p>
                        We focus on practical waterproofing and flooring
                        solutions suited to each property's needs.
                    </p>
                </div>

                <div class="df-about-value-card">
                    <div class="df-about-value-icon">♥</div>
                    <h3>Customer Commitment</h3>
                    <p>
                        We value clear communication and understanding
                        our customers' requirements.
                    </p>
                </div>

                <div class="df-about-value-card">
                    <div class="df-about-value-icon">⌂</div>
                    <h3>Lasting Protection</h3>
                    <p>
                        We aim to help customers protect their properties
                        with durable, carefully executed solutions.
                    </p>
                </div>

            </div>

        </div>
    </section>

    <!-- OUR PROMISE -->
    <section class="df-about-promise">
        <div class="container df-about-promise-inner">

            <div>
                <span class="df-about-section-label">The DenoFix Promise</span>

                <h2>
                    Your Property Deserves
                    Professional Protection
                </h2>

                <p>
                    Every property has different requirements. We take
                    time to understand the work needed and focus on
                    delivering suitable waterproofing and flooring
                    solutions with care and professionalism.
                </p>
            </div>

            <div class="df-about-promise-list">

                <div class="df-about-promise-item">
                    <span>✓</span>
                    Professional approach to every project
                </div>

                <div class="df-about-promise-item">
                    <span>✓</span>
                    Suitable waterproofing and flooring solutions
                </div>

                <div class="df-about-promise-item">
                    <span>✓</span>
                    Attention to detail and workmanship
                </div>

                <div class="df-about-promise-item">
                    <span>✓</span>
                    Clear communication with customers
                </div>

            </div>

        </div>
    </section>

    <!-- CONTACT CTA -->
    <section class="df-about-cta">
        <div class="container">
            <div class="df-about-cta-content">

                <span class="df-about-section-label">
                    Let's Work Together
                </span>

                <h2>Have a Project in Mind?</h2>

                <p>
                    Talk to DenoFix Waterproof about your waterproofing,
                    flooring or property protection requirements.
                    We would be glad to discuss your project.
                </p>

                <div class="df-about-cta-buttons">

                    <a href="contact.php" class="df-about-cta-primary">
                        Request a Quote <span>→</span>
                    </a>

                    <a
                        href="https://wa.me/254788662850"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="df-about-cta-whatsapp"
                    >
                        WhatsApp Us <span>↗</span>
                    </a>

                </div>

            </div>
        </div>
    </section>

</div>

<script src="assets/js/main.js"></script>

<?php include __DIR__ . "/includes/footer.php"; ?>
