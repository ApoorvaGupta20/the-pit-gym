<?php
/**
 * 404 page: shown by Apache (see public/.htaccess) when a page does not exist.
 * It sends a real 404 status, is not indexed, and is NOT listed in sitemap.xml.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // FIRST thing — starts session before any HTML
require_once __DIR__ . '/../includes/helpers.php';

http_response_code(404);                             // tell browsers and search engines the page is missing

// ---------- Page meta ----------
$pageTitle       = 'Page Not Found | The Pit Gym';
$metaDescription = 'This page could not be found. Use the links to get back to classes, plans or the free trial at The Pit Gym.';
$canonicalPath   = '';
$noCanonical     = true;                             // error page: no canonical link
$noindex         = true;                             // keep it out of search results
$currentPage     = '';                               // no menu item is highlighted
$heroImage       = 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1920&q=80';
$preloadImage    = $heroImage;

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="notfound-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Members training on the gym floor at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Error 404</span>
    <h1 id="notfound-title">Page <em>not found</em></h1>
    <p class="lead">We could not find the page you were looking for. It may have moved, or the link may be wrong.</p>
  </div>
</section>

<!-- ============ WHERE TO GO ============ -->
<section class="section" aria-labelledby="notfound-links-title">
  <div class="container container--narrow">
    <div class="section__head reveal">
      <span class="eyebrow">Keep moving</span>
      <h2 id="notfound-links-title">Try one of <em>these</em></h2>
    </div>
    <nav class="filter" aria-label="Helpful pages">
      <a class="chip" href="<?= e(url('')) ?>">Home</a>
      <a class="chip" href="<?= e(url('classes.php')) ?>">Classes</a>
      <a class="chip" href="<?= e(url('plans.php')) ?>">Plans</a>
      <a class="chip" href="<?= e(url('contact.php?interest=free-trial')) ?>">Book a free trial</a>
    </nav>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>