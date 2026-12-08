<?php
/**
 * Shared ADMIN header: <head> (noindex, CSS) + top bar with menu and Logout → opens <main>.
 *
 * Usage (on every admin page, AFTER require_admin()):
 *
 *   require_once __DIR__ . '/../includes/config.php';
 *   require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
 *   require_admin();                                       // not logged in => redirected to login.php
 *   $adminTitle = 'Dashboard';                             // shown in the browser tab
 *   $adminPage  = 'dashboard';                             // menu key from $adminNav below
 *   require __DIR__ . '/../includes/admin_header.php';
 *   ... page content ...
 *   require __DIR__ . '/../includes/admin_footer.php';
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/admin_helpers.php';

$adminTitle ??= 'Admin';
$adminPage  ??= '';
$admin        = current_admin();   // null when nobody is logged in

// Menu: key => [label, file inside /admin].
$adminNav = [
    'dashboard' => ['Dashboard', 'index.php'],
    'enquiries' => ['Enquiries', 'enquiries.php'],
    'classes'   => ['Classes',   'classes.php'],
    'trainers'  => ['Trainers',  'trainers.php'],
    'plans'     => ['Plans',     'plans.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($adminTitle) ?> | Admin | <?= e(SITE_NAME) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#101d15">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' fill='%2317291d'/%3E%3Ctext x='32' y='46' font-size='40' font-weight='800' text-anchor='middle' fill='%23d26539' font-family='Arial Black,Arial,sans-serif'%3EP%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;800&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#main">Skip to content</a>

<header class="admin-bar">
  <div class="container admin-bar__inner">
    <a class="logo" href="<?= e(admin_url('index.php')) ?>" aria-label="<?= e(SITE_NAME) ?> admin home">THE <span>PIT</span> GYM</a>
    <span class="admin-bar__tag">Admin</span>

    <nav class="admin-nav" aria-label="Admin">
<?php foreach ($adminNav as $key => [$label, $file]): ?>
      <a href="<?= e(admin_url($file)) ?>"<?= $key === $adminPage ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
      <a href="<?= e(url('')) ?>" target="_blank" rel="noopener">View site</a>
<?php if ($admin): ?>
      <span class="admin-user"><?= e($admin['username']) ?> (<?= e($admin['role']) ?>)</span>
      <form method="post" action="<?= e(admin_url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit">Log out</button>
      </form>
<?php endif; ?>
    </nav>
  </div>
</header>

<main id="main" class="admin-main">
  <div class="container">
<?= flash_html() ?>