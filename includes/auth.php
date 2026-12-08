<?php
/**
 * Sessions, admin authentication, role checks, idle timeout and login rate limiting.
 *
 * Admin pages:   require_once __DIR__ . '/../includes/auth.php'; require_admin();
 * Login handler: $result = attempt_login($username, $password);
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/** Start a hardened session and enforce the 30-minute idle timeout. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout (only meaningful for logged-in admins)
    if (!empty($_SESSION['admin_id'])) {
        $now = time();
        if ($now - (int)($_SESSION['last_activity'] ?? $now) > SESSION_IDLE_TIMEOUT) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['timed_out'] = true;
        } else {
            $_SESSION['last_activity'] = $now;
        }
    }
}

/** Real client IP. We deliberately trust only REMOTE_ADDR (headers like X-Forwarded-For are spoofable). */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

// ---------------------------------------------------------------
// Rate limiting: LOGIN_MAX_ATTEMPTS per IP per LOGIN_WINDOW_SECONDS
// ---------------------------------------------------------------

function login_window_start(): string
{
    return date('Y-m-d H:i:s', time() - LOGIN_WINDOW_SECONDS);
}

function login_is_rate_limited(): bool
{
    // Housekeeping: drop expired rows
    $purge = db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?');
    $purge->execute([login_window_start()]);

    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?');
    $stmt->execute([client_ip(), login_window_start()]);

    return (int)$stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function login_record_attempt(string $username): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (?, ?, ?)');
    $stmt->execute([client_ip(), substr($username, 0, 150), date('Y-m-d H:i:s')]);
}

function login_clear_attempts(): void
{
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE ip_address = ?');
    $stmt->execute([client_ip()]);
}

// ---------------------------------------------------------------
// Login / logout
// ---------------------------------------------------------------

/**
 * Attempt an admin login (username OR email).
 * @return array{ok:bool,error:?string}
 */
function attempt_login(string $identifier, string $password): array
{
    start_secure_session();

    $identifier = trim($identifier);

    if (login_is_rate_limited()) {
        return ['ok' => false, 'error' => 'Too many login attempts. Please wait 10 minutes and try again.'];
    }

    // Count every attempt before checking credentials
    login_record_attempt($identifier);

    $stmt = db()->prepare('SELECT id, username, role, password_hash FROM admin_users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    // Always run password_verify (against a dummy hash if no user) so timing doesn't reveal valid usernames
    $dummyHash = '$2y$10$8y85HKMW9hPH8wFkjmWHCe2G4jA0gNhpej9i6eesBWsjXjgBdPs7G';
    $valid = password_verify($password, $user['password_hash'] ?? $dummyHash);

    if (!$user || !$valid) {
        return ['ok' => false, 'error' => 'Invalid username or password.'];
    }

    // Success: rotate session ID (prevents session fixation) and reset CSRF token
    session_regenerate_id(true);
    unset($_SESSION['csrf_token'], $_SESSION['timed_out']);
    $_SESSION['admin_id']       = (int)$user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_role']     = $user['role'];
    $_SESSION['last_activity']  = time();

    login_clear_attempts();

    // Upgrade hash if PHP's default algorithm/cost has changed
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $up = db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
        $up->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    $upd = db()->prepare('UPDATE admin_users SET last_login = ? WHERE id = ?');
    $upd->execute([date('Y-m-d H:i:s'), $user['id']]);

    return ['ok' => true, 'error' => null];
}

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']);
}

/** Current admin info or null. */
function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'       => (int)$_SESSION['admin_id'],
        'username' => (string)($_SESSION['admin_username'] ?? ''),
        'role'     => (string)($_SESSION['admin_role'] ?? ''),
    ];
}

/**
 * Gate for every /admin page. Redirects to the login page if not logged in (or timed out).
 * @param string[] $roles Allowed roles.
 */
function require_admin(array $roles = ['admin', 'editor']): void
{
    start_secure_session();

    if (empty($_SESSION['admin_id'])) {
        $suffix = !empty($_SESSION['timed_out']) ? '?timeout=1' : '';
        redirect(ADMIN_URL . '/login.php' . $suffix);
    }

    if (!in_array($_SESSION['admin_role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('403 Forbidden — you do not have permission to view this page.');
    }

    // Prevent browsers/proxies caching private admin pages
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

/** Destroy the session completely. Call from a POST+CSRF-protected logout form. */
function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}