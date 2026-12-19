
<?php
/**
 * DenoFix Waterproof
 * Shared website functions
 */

// Escape output safely before displaying it in HTML
if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// Format prices in Kenyan Shillings
if (!function_exists('format_price')) {
    function format_price($amount)
    {
        return 'KSh ' . number_format((float) $amount, 2);
    }
}

// Get the website base URL
if (!function_exists('base_url')) {
    function base_url($path = '')
    {
        $base = '/denofix-waterproof/';

        return $base . ltrim((string) $path, '/');
    }
}

// Redirect to another website page
if (!function_exists('redirect')) {
    function redirect($url)
    {
        if (!headers_sent()) {
            header('Location: ' . $url);
            exit;
        }

        echo '<script>window.location.href = ' .
            json_encode($url) .
            ';</script>';
        exit;
    }
}

// Generate or retrieve a CSRF security token
if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION['csrf_token'];
    }
}

// Verify a submitted CSRF token
if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return isset($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals(
                $_SESSION['csrf_token'],
                $token
            );
    }
}

// Display a temporary success or error message
if (!function_exists('set_flash_message')) {
    function set_flash_message($type, $message)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['flash_message'] = [
            'type' => $type,
            'message' => $message
        ];
    }
}

// Retrieve and remove a temporary message
if (!function_exists('get_flash_message')) {
    function get_flash_message()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['flash_message'])) {
            return null;
        }

        $message = $_SESSION['flash_message'];

        unset($_SESSION['flash_message']);

        return $message;
    }
}

// Get the correct WhatsApp link for DenoFix
if (!function_exists('whatsapp_url')) {
    function whatsapp_url($message = '')
    {
        $phone = '254788662850';

        $url = 'https://wa.me/' . $phone;

        if ($message !== '') {
            $url .= '?text=' . urlencode($message);
        }

        return $url;
    }
}

// Get the DenoFix telephone link
if (!function_exists('phone_url')) {
    function phone_url()
    {
        return 'tel:+254788662850';
    }
}
?>
