
<?php
/**
 * DenoFix Waterproof
 * Reusable WhatsApp contact button
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$whatsappPhone = "254788662850";

$whatsappMessage = "Hello DenoFix Waterproof, I would like to enquire about your waterproofing services and products.";

$whatsappLink = "https://wa.me/" . $whatsappPhone .
    "?text=" . urlencode($whatsappMessage);
?>

<a
    href="<?php echo htmlspecialchars($whatsappLink, ENT_QUOTES, 'UTF-8'); ?>"
    class="denofix-whatsapp-button"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Chat with DenoFix Waterproof on WhatsApp"
>
    <span class="whatsapp-button-icon">✆</span>
    <span>WhatsApp Us</span>
</a>

<style>
.denofix-whatsapp-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: #25d366;
    color: #ffffff;
    padding: 13px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 15px;
    font-weight: 700;
    transition: background 0.3s ease, transform 0.3s ease;
}

.denofix-whatsapp-button:hover {
    background: #1da851;
    color: #ffffff;
    transform: translateY(-2px);
}

.whatsapp-button-icon {
    font-size: 20px;
    line-height: 1;
}

@media (max-width: 480px) {
    .denofix-whatsapp-button {
        padding: 12px 18px;
        font-size: 14px;
    }
}
</style>
