
<?php

// Start session only if it has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the administrator is logged in
if (empty($_SESSION["admin_id"])) {

    // Redirect to the admin login page
    header("Location: login.php");
    exit;
}

// Admin is authenticated
