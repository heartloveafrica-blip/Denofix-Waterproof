
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Clear all session variables */
$_SESSION = [];

/* Remove the session cookie */
if (ini_get('session.use_cookies')) {
    $cookieParams = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParams['path'],
        $cookieParams['domain'],
        $cookieParams['secure'],
        $cookieParams['httponly']
    );
}

/* Destroy the administrator session */
session_destroy();

/* Redirect to administrator login */
header('Location: login.php?logged_out=1');
exit;
