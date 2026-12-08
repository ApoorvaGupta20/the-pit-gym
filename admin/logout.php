<?php
/**
 * Admin logout. Works ONLY as a POST form with a valid CSRF token (the "Log out" button in admin_header.php).
 * URL: /gym/admin/logout.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)

// Someone typed the address or followed a link (GET): do nothing, just go to the dashboard.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect(admin_url('index.php'));
}

// Already logged out (or timed out in another tab): nothing to destroy, go to the login page.
if (!is_admin_logged_in()) {
    redirect(admin_url('login.php'));
}

// Logged in, but the form token is missing or wrong: refuse.
if (!csrf_verify()) {
    http_response_code(419);
    exit('Your session expired or the form token is invalid. Please go back, refresh the page and try again.');
}

logout_admin();                                        // empties the session, deletes the cookie, destroys it
redirect(admin_url('login.php?logged_out=1'));