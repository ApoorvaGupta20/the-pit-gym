<?php
/**
 * Admin login page.
 * URL: /gym/admin/login.php
 * Uses attempt_login() from includes/auth.php (rate limit, password_verify, session_regenerate_id).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output

// Already logged in? Go straight to the dashboard.
if (is_admin_logged_in()) {
    redirect(admin_url('index.php'));
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$error    = '';
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Read POST values safely (an array like username[]= becomes an empty string).
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_verify()) {
        http_response_code(419);
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $result = attempt_login($username, $password);
            if ($result['ok']) {
                redirect(admin_url('index.php'));
            }
            $error = (string)$result['error'];
        } catch (Throwable $ex) {
            error_log('Admin login failed: ' . $ex->getMessage());
            $error = 'Something went wrong on our side. Please try again in a moment.';
        }
    }
}

// Notices shown above the form (only when there is no error)
$notice = '';
if ($error === '') {
    if (isset($_GET['timeout'])) {
        $notice = 'You were logged out after 30 minutes without activity. Please log in again.';
    } elseif (isset($_GET['logged_out'])) {
        $notice = 'You have been logged out.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log in | Admin | <?= e(SITE_NAME) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#17291d">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' fill='%2317291d'/%3E%3Ctext x='32' y='46' font-size='40' font-weight='800' text-anchor='middle' fill='%23d26539' font-family='Arial Black,Arial,sans-serif'%3EP%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;800&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<main class="admin-login" id="main">
  <div class="admin-login__card">
    <span class="admin-login__logo">THE <span>PIT</span> GYM</span>
    <h1>Admin log in</h1>
    <p class="text-muted">Staff only. Enter your details to manage the site.</p>

<?php if ($error !== ''): ?>
    <div class="alert alert--error" role="alert"><?= e($error) ?></div>
<?php elseif ($notice !== ''): ?>
    <div class="alert alert--info" role="status"><?= e($notice) ?></div>
<?php endif; ?>

    <form method="post" action="<?= e(admin_url('login.php')) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="username">Username or email</label>
        <input class="form-control" type="text" id="username" name="username" value="<?= e($username) ?>" maxlength="150" autocomplete="username" autofocus required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" maxlength="200" autocomplete="current-password" required>
      </div>

      <button class="btn btn--gold btn--block" type="submit">Log in</button>
    </form>

    <p class="admin-login__back"><a href="<?= e(url('')) ?>">&larr; Back to the website</a></p>
  </div>
</main>
</body>
</html>