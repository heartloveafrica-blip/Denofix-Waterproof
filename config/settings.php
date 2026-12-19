
<?php
/**
 * DenoFix Waterproof
 * Website Configuration Settings
 */

// Website information
define('SITE_NAME', 'DenoFix Waterproof');

define(
    'SITE_DESCRIPTION',
    'Professional waterproofing services and quality waterproofing products in Kenya.'
);

// Website URL
define(
    'SITE_URL',
    'http://localhost/denofix-waterproof'
);

// Business contact details
define('SITE_PHONE', '+254 788 662 850');

define('SITE_PHONE_LINK', 'tel:+254788662850');

define('SITE_WHATSAPP', '254788662850');

define(
    'SITE_EMAIL',
    'info@denofixwaterproof.co.ke'
);

// Business location
define('SITE_COUNTRY', 'Kenya');

define('SITE_CURRENCY', 'KSh');

// Website appearance
define('SITE_PRIMARY_COLOR', '#087f8c');

define('SITE_SECONDARY_COLOR', '#172b4d');

// Upload folders
define(
    'PRODUCT_UPLOAD_PATH',
    __DIR__ . '/../uploads/products/'
);

define(
    'SERVICE_UPLOAD_PATH',
    __DIR__ . '/../uploads/services/'
);

define(
    'PROJECT_UPLOAD_PATH',
    __DIR__ . '/../uploads/projects/'
);

// Upload folder URLs
define(
    'PRODUCT_UPLOAD_URL',
    SITE_URL . '/uploads/products/'
);

define(
    'SERVICE_UPLOAD_URL',
    SITE_URL . '/uploads/services/'
);

define(
    'PROJECT_UPLOAD_URL',
    SITE_URL . '/uploads/projects/'
);
?>
