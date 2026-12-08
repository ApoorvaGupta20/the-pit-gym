<?php
/**
 * Plans page — banner, membership plans from the database, final CTA.
 * URL: /gym/public/plans.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statement; only active plans are shown) ----------
$plans = db_rows(
    'SELECT id, name, slug, tagline, price, billing_period, features, is_popular
       FROM plans
      WHERE is_active = ?
      ORDER BY sort_order, id',
    [1]
);

// ---------- Page meta ----------
$pageTitle       = 'Membership Plans | The Pit Gym';
$metaDescription = 'Compare The Pit Gym membership plans in ' . SITE_CITY . ': full gym access, group classes, personal training and recovery. Book a free trial to start.';
$canonicalPath   = 'plans.php';
$currentPage     = 'plans';
$heroImage       = 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1920&q=80';
$bandImage       = 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: a collection page with one Offer per plan (only facts that come from the database)
$listItems = [];
foreach ($plans as $i => $p) {
    $offer = [
        '@type'         => 'Offer',
        '@id'           => abs_url('plans.php') . '#' . $p['slug'],
        'name'          => $p['name'] . ' membership',
        'url'           => abs_url('plans.php') . '#' . $p['slug'],
        'price'         => number_format((float)$p['price'], 2, '.', ''),
        'priceCurrency' => 'INR',
        'seller'        => ['@id' => abs_url('') . '#gym'],
    ];
    if ($p['tagline'] !== '') {
        $offer['description'] = $p['tagline'];
    }
    $listItems[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $offer];
}
$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'CollectionPage',
    '@id'         => abs_url('plans.php') . '#plans',
    'url'         => abs_url('plans.php'),
    'name'        => $pageTitle,
    'description' => $metaDescription,
    'about'       => ['@id' => abs_url('') . '#gym'],
    'mainEntity'  => ['@type' => 'ItemList', 'itemListElement' => $listItems],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="plans-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Members training together in a high-intensity class at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Membership plans</span>
    <h1 id="plans-banner-title">Pick your <em>plan</em></h1>
    <p class="lead">Memberships built around how you train. Start with a free trial, then pick the plan that fits.</p>
  </div>
</section>

<!-- ============ PLANS ============ -->
<section class="section" id="plans" aria-labelledby="plans-title">
  <div class="container">
    <div class="section__head section__head--center reveal">
      <span class="eyebrow">Plans</span>
      <h2 id="plans-title">Find your membership</h2>
      <hr class="gold-rule">
    </div>

    <?php if (!$plans): ?>
      <div class="alert alert--info">Membership plans are coming soon.</div>
    <?php else: ?>
      <div class="grid grid--3">
        <?php foreach ($plans as $i => $p): ?>
          <?php $popular = (int)$p['is_popular'] === 1; ?>
          <article class="card price-card price-card--full<?= $popular ? ' price-card--popular' : '' ?> reveal" id="<?= e($p['slug']) ?>" data-delay="<?= ($i % 3) + 1 ?>">
            <?php if ($popular): ?><span class="badge badge--solid badge--float">Most popular</span><?php endif; ?>
            <h3><?= e($p['name']) ?></h3>
            <?php if ($p['tagline'] !== ''): ?><p class="price-card__tagline"><?= e($p['tagline']) ?></p><?php endif; ?>
            <div class="price"><?= e(money($p['price'])) ?> <small>/ <?= e($p['billing_period']) ?></small></div>
            <ul class="feature-list">
              <?php foreach (split_lines((string)$p['features']) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
            </ul>
            <p class="price-card__cta">
              <a class="link-arrow" href="<?= e(url('contact.php?interest=' . $p['slug'])) ?>">Choose <?= e($p['name']) ?></a>
            </p>
          </article>
        <?php endforeach; ?>
      </div>

      <p class="pricing-note reveal">Prices are in rupees and billed per <?= e($plans[0]['billing_period']) ?>. Not sure which plan fits? Book a free trial first.</p>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($bandImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Try before you join</span>
    <h2 id="cta-title" class="cinematic__title">Start with a <em>free trial</em></h2>
    <p class="lead cinematic__lead">Tour the club, meet a coach and train with us, no obligation.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>