<?php
/**
 * Shared page header: <!DOCTYPE> → <head> (SEO, Open Graph, fonts, CSS, JS) → site header/nav → opens <main>.
 *
 * Usage (at the very top of a public page, BEFORE any output):
 *
 *   require_once __DIR__ . '/../includes/config.php';
 *   require_once __DIR__ . '/../includes/db.php';
 *   require_once __DIR__ . '/../includes/csrf.php';      // starts the session — must be before any HTML
 *   $pageTitle       = 'About | The Pit Gym';             // unique per page, ≤ 60 chars
 *   $metaDescription = '…';                              // unique per page, ≤ 160 chars
 *   $canonicalPath   = 'about.php';                      // path relative to /public ('' = home)
 *   $currentPage     = 'about';                          // nav key from nav_items()
 *   require __DIR__ . '/../includes/header.php';
 *
 * Optional: $ogImage, $ogType, $noindex (bool), $noCanonical (bool, error pages), $jsonLd (array of schema arrays), $preloadImage (URL).
 * Every page must finish with:  require __DIR__ . '/../includes/footer.php';
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

$pageTitle       ??= SITE_NAME . ' | ' . SITE_TAGLINE;
$metaDescription ??= SITE_NAME . ' — a luxury fitness club in ' . SITE_CITY . '. ' . SITE_TAGLINE;
$canonicalPath   ??= '';
$currentPage     ??= '';
$ogType          ??= 'website';
$ogImage         ??= 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1200&h=630&q=80';
$noindex         ??= false;
$noCanonical     ??= false;          // true on the 404 page: no canonical link and no og:url
$jsonLd          ??= [];
$preloadImage    ??= null;

$canonicalUrl = abs_url($canonicalPath);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>">
  <meta name="robots" content="<?= $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' ?>">
  <meta name="theme-color" content="#17291d">
<?php if (!$noCanonical): ?>
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
<?php endif; ?>

  <!-- Open Graph / Twitter -->
  <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
  <meta property="og:type" content="<?= e($ogType) ?>">
  <meta property="og:locale" content="en_IN">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDescription) ?>">
<?php if (!$noCanonical): ?>
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
<?php endif; ?>
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:image:alt" content="<?= e(SITE_NAME) ?> — luxury gym interior">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDescription) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">

  <!-- Fonts & assets -->
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' fill='%2317291d'/%3E%3Ctext x='32' y='46' font-size='40' font-weight='800' text-anchor='middle' fill='%23d26539' font-family='Arial Black,Arial,sans-serif'%3EP%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;800&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
<?php if ($preloadImage): ?>
  <link rel="preload" as="image" href="<?= e($preloadImage) ?>" fetchpriority="high">
<?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <script src="<?= e(asset('js/main.js')) ?>" defer></script>
<?php foreach ($jsonLd as $schema): ?>
  <?= json_ld($schema) ?>

<?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="container">
    <a class="logo" href="<?= e(url('')) ?>" aria-label="<?= e(SITE_NAME) ?> — home">THE <span>PIT</span> GYM</a>
    <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="nav"><span></span><span></span><span></span></button>
    <nav class="nav" id="nav" aria-label="Main">
<?php foreach (nav_items() as $key => [$label, $path]): ?>
      <a href="<?= e(url($path)) ?>"<?= $key === $currentPage ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
    </nav>
  </div>
</header>

<main id="main">