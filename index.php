<?php
require_once 'config/config.php';

// Initialize database
initDatabase();

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(SITE_URL . '/admin/dashboard.php');
    } else {
        redirect(SITE_URL . '/user/dashboard.php');
    }
}

// Redirect to login page
redirect(SITE_URL . '/login.php');
?>
