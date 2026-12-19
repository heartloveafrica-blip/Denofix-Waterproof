```php
</main>

<footer class="df-footer">
    <div class="df-footer-main">
        <div class="container df-footer-grid">

            <!-- Brand -->
            <div class="df-footer-brand">
                <a href="index.php" class="df-footer-logo" aria-label="DenoFix Waterproof home">
                    <span>DenoFix</span>
                    <strong>WATERPROOF</strong>
                </a>

                <span class="df-footer-accent"></span>

                <p class="df-footer-motto">
                    Protecting properties. Enhancing spaces. Delivering lasting solutions.
                </p>

                <p class="df-footer-description">
                    DenoFix Waterproof provides professional waterproofing,
                    epoxy flooring and property protection solutions across Kenya.
                    We are committed to quality workmanship and lasting results.
                </p>

                <div class="df-footer-actions">
                    <a href="https://wa.me/254788662850"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="df-footer-btn df-whatsapp">
                        WhatsApp Us ↗
                    </a>

                    <a href="tel:+254788662850" class="df-footer-btn df-call">
                        Call Us ↗
                    </a>
                </div>
            </div>

            <!-- Navigation -->
            <div class="df-footer-column">
                <h3>Explore</h3>
                <span class="df-footer-line"></span>

                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="services.php">Our Services</a></li>
                    <li><a href="projects.php">Our Projects</a></li>
                    <li><a href="shop.php">Materials Shop</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                </ul>
            </div>

            <!-- Services -->
            <div class="df-footer-column">
                <h3>Our Expertise</h3>
                <span class="df-footer-line"></span>

                <ul>
                    <li><a href="services.php">Roof Waterproofing</a></li>
                    <li><a href="services.php">Bathroom Waterproofing</a></li>
                    <li><a href="services.php">Basement Waterproofing</a></li>
                    <li><a href="services.php">Water Tank Waterproofing</a></li>
                    <li><a href="services.php">Parapet Wall Waterproofing</a></li>
                    <li><a href="services.php">Epoxy Flooring</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="df-footer-column df-footer-contact">
                <h3>Get In Touch</h3>
                <span class="df-footer-line"></span>

                <div class="df-contact-item">
                    <span class="df-contact-icon">☎</span>
                    <div>
                        <small>Call Us</small>
                        <a href="tel:+254788662850">+254 788 662 850</a>
                    </div>
                </div>

                <div class="df-contact-item">
                    <span class="df-contact-icon">✉</span>
                    <div>
                        <small>Enquiries</small>
                        <a href="contact.php">Request a quotation</a>
                    </div>
                </div>

                <div class="df-contact-item">
                    <span class="df-contact-icon">⌖</span>
                    <div>
                        <small>Service Area</small>
                        <a href="https://www.google.com/maps/search/?api=1&query=Kenya"
                           target="_blank"
                           rel="noopener noreferrer">
                            Kenya – View Map
                        </a>
                    </div>
                </div>

                <div class="df-footer-social">
                    <a href="https://wa.me/254788662850"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="Contact DenoFix on WhatsApp">
                        WhatsApp
                    </a>
                </div>
            </div>

        </div>
    </div>

    <div class="df-footer-bottom">
        <div class="container df-footer-bottom-inner">
            <p>
                &copy; <?php echo date('Y'); ?>
                <strong>DenoFix Waterproof.</strong>
                All rights reserved.
            </p>

            <p class="df-footer-tagline">
                Professional Waterproofing &amp; Flooring Solutions
            </p>
        </div>
    </div>
</footer>

<style>
.df-footer {
    background: #07172d;
    color: #d4dce8;
    font-family: inherit;
}

.df-footer-main {
    padding: 75px 0 65px;
    background:
        radial-gradient(circle at 15% 20%, rgba(201,164,76,.09), transparent 32%),
        #07172d;
}

.df-footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1.2fr 1.2fr;
    gap: 45px;
}

.df-footer-logo {
    display: inline-flex;
    flex-direction: column;
    margin-bottom: 20px;
    line-height: 1;
    text-decoration: none;
}

.df-footer-logo span {
    color: #fff;
    font-size: 34px;
    font-weight: 850;
    letter-spacing: -1.5px;
}

.df-footer-logo strong {
    margin-top: 7px;
    color: #d2ad59;
    font-size: 12px;
    letter-spacing: 5px;
}

.df-footer-accent {
    display: block;
    width: 55px;
    height: 3px;
    margin-bottom: 20px;
    border-radius: 10px;
    background: #d2ad59;
}

.df-footer-brand p {
    max-width: 360px;
    margin: 0 0 12px;
    line-height: 1.9;
}

.df-footer-motto {
    color: #e6c779;
    font-size: 14px;
    font-weight: 650;
}

.df-footer-description {
    color: #aebdce;
    font-size: 14px;
}

.df-footer-column h3 {
    margin: 5px 0 13px;
    color: #fff;
    font-size: 17px;
    font-weight: 750;
}

.df-footer-line {
    display: block;
    width: 38px;
    height: 3px;
    margin-bottom: 23px;
    border-radius: 5px;
    background: #d2ad59;
}

.df-footer-column ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.df-footer-column ul li {
    margin-bottom: 13px;
}

.df-footer-column ul li a {
    color: #aebdce;
    font-size: 14px;
    text-decoration: none;
    transition: .25s ease;
}

.df-footer-column ul li a:hover {
    padding-left: 6px;
    color: #e6c779;
}

.df-footer-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 23px;
}

.df-footer-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 750;
    text-decoration: none;
    transition: .25s ease;
}

.df-footer-btn:hover {
    transform: translateY(-3px);
}

.df-whatsapp {
    background: #d2ad59;
    color: #07172d;
}

.df-whatsapp:hover {
    background: #e6c779;
    color: #07172d;
}

.df-call {
    border: 1px solid rgba(255,255,255,.3);
    color: #fff;
}

.df-call:hover {
    background: rgba(255,255,255,.1);
    color: #fff;
}

.df-contact-item {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    margin-bottom: 20px;
}

.df-contact-icon {
    display: flex;
    flex: 0 0 35px;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 35px;
    border-radius: 6px;
    background: rgba(210,173,89,.13);
    color: #e6c779;
    font-size: 17px;
}

.df-contact-item div {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.df-contact-item small {
    color: #8294aa;
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.df-contact-item a {
    color: #fff;
    font-size: 14px;
    text-decoration: underline;
    text-decoration-color: rgba(230,199,121,.5);
    text-underline-offset: 4px;
    transition: color .25s ease;
}

.df-contact-item a:hover {
    color: #e6c779;
}

.df-footer-social {
    margin-top: 8px;
}

.df-footer-social a {
    color: #e6c779;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.df-footer-social a:hover {
    color: #fff;
}

.df-footer-bottom {
    padding: 22px 0;
    border-top: 1px solid rgba(255,255,255,.09);
    background: #041020;
}

.df-footer-bottom-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.df-footer-bottom p {
    margin: 0;
    color: #8294aa;
    font-size: 12px;
    line-height: 1.7;
}

.df-footer-bottom strong {
    color: #e6c779;
}

.df-footer-tagline {
    text-align: right;
}

@media (max-width: 1100px) {
    .df-footer-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 40px 30px;
    }
}

@media (max-width: 560px) {
    .df-footer-main {
        padding: 55px 0 40px;
    }

    .df-footer-grid {
        grid-template-columns: 1fr;
        gap: 35px;
    }

    .df-footer-bottom-inner {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    .df-footer-tagline {
        text-align: left;
    }

    .df-footer-logo span {
        font-size: 30px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .df-footer *,
    .df-footer *::before,
    .df-footer *::after {
        transition: none !important;
    }
}
</style>

</body>
</html>
```