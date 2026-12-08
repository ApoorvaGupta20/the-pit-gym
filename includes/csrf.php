<?php
/**
 * CSRF protection. Put csrf_field() inside EVERY <form method="post">,
 * and call csrf_require() at the top of every POST handler.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';   // provides start_secure_session()

// Start the session as soon as this file is included (i.e. at the top of the page, BEFORE any HTML output).
// Starting it later, inside the HTML, causes "headers already sent" warnings.
start_secure_session();

/** Get (or create) the per-session token. */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrf_token()) . '">';
}

/** Constant-time comparison of the submitted token with the session token. */
function csrf_verify(?string $submitted = null): bool
{
    $submitted ??= $_POST[CSRF_TOKEN_NAME] ?? '';
    return is_string($submitted) && $submitted !== '' && hash_equals(csrf_token(), $submitted);
}

/** Abort with HTTP 419 unless this is a POST with a valid token. */
function csrf_require(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_verify()) {
        http_response_code(419);
        exit('Your session expired or the form token is invalid. Please go back, refresh the page and try again.');
    }
}