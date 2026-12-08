<?php
/**
 * The Pit Gym — Central configuration
 * Edit the DB credentials below if your XAMPP MySQL differs from the defaults.
 */
declare(strict_types=1);

// ---------- Site ----------
define('SITE_NAME', 'The Pit Gym');
define('SITE_TAGLINE', 'Forged in Iron. Refined in Fire.');
define('SITE_URL', 'http://localhost');          // No trailing slash. Change in production (used for canonical/OG/sitemap)
define('BASE_URL', '/gym/public');               // URL path to /public
define('ADMIN_URL', '/gym/admin');               // URL path to /admin
define('ASSET_URL', BASE_URL . '/assets');
define('SITE_CURRENCY', '₹');
define('CONTACT_EMAIL', 'hello@thepitgym.local');
define('CONTACT_PHONE', '+91 98765 43210');
define('SITE_STREET', '12 Golf Course Road');
define('SITE_CITY', 'Gurugram');
define('SITE_REGION', 'Haryana');
define('SITE_POSTCODE', '122002');
define('SITE_COUNTRY', 'IN');
define('CONTACT_ADDRESS', SITE_STREET . ', ' . SITE_CITY . ', ' . SITE_REGION . ' ' . SITE_POSTCODE);
define('SITE_OPEN_TIME', '06:00');               // used in JSON-LD opening hours
define('SITE_CLOSE_TIME', '22:00');
define('SITE_HOURS_TEXT', 'Daily, 6 AM – 10 PM');

// ---------- Paths ----------
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', __DIR__);

// ---------- Database (XAMPP defaults) ----------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'pit_gym');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');

// ---------- Security ----------
define('APP_ENV', 'development');                // 'development' shows errors; use 'production' when live
define('SESSION_NAME', 'pitgym_sid');
define('SESSION_IDLE_TIMEOUT', 1800);            // 30 minutes
define('LOGIN_MAX_ATTEMPTS', 5);                 // per IP...
define('LOGIN_WINDOW_SECONDS', 600);             // ...per 10 minutes
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSP_ENABLED', true);                    // Content-Security-Policy header. If a page ever looks broken, set to false to test, then tell me what was blocked.

date_default_timezone_set('Asia/Kolkata');

// ---------- Error handling ----------
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}

// ---------- Security headers ----------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // Is this request over HTTPS? (XAMPP on localhost is plain HTTP)
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;

    // HSTS tells browsers to use HTTPS only. Sent only on a real HTTPS production site, never on localhost.
    if ($isHttps && APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=15552000');
    }

    // Content-Security-Policy: the browser only loads what is listed here.
    if (CSP_ENABLED) {
        $isAdminRequest = str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/');
        $csp = [
            "default-src 'self'",
            "script-src 'self'",                                   // only our own main.js (JSON-LD blocks are data, not scripts)
            // The admin delete buttons use an inline confirm() handler. Allowed ONLY on admin pages, which need a login.
            $isAdminRequest ? "script-src-attr 'unsafe-inline'" : "script-src-attr 'none'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",   // inline style="" is used for the photo bands
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: https:",                         // Unsplash photos, inline favicon, and photo links the owner pastes in admin
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",                              // our own mobile.html preview can still frame the site
        ];
        header('Content-Security-Policy: ' . implode('; ', $csp));
    }
}

// ---------- Tiny helpers ----------

/** Escape for HTML output. Use on EVERY dynamic value. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Public URL helper: url('classes.php') => /gym/public/classes.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Asset URL helper: asset('css/style.css') => /gym/public/assets/css/style.css */
function asset(string $path): string
{
    return ASSET_URL . '/' . ltrim($path, '/');
}

/** Admin URL helper: admin_url('login.php') => /gym/admin/login.php */
function admin_url(string $path = ''): string
{
    return ADMIN_URL . '/' . ltrim($path, '/');
}

/** Redirect and stop. */
function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/** Format a price, e.g. money(8999) => ₹8,999 */
function money(float|int|string $amount): string
{
    return SITE_CURRENCY . number_format((float)$amount, 0);
}