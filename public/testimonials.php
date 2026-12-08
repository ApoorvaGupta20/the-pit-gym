<?php
/**
 * Testimonials page — banner, rating summary, transformation cards (before/after), all other approved reviews, final CTA.
 * URL: /gym/public/testimonials.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statement; only approved reviews are ever shown) ----------
$reviews = db_rows(
    'SELECT id, member_name, member_title, review, rating, before_image, after_image, result_note
       FROM testimonials
      WHERE is_approved = ?
      ORDER BY is_featured DESC, id',
    [1]
);

// A review with a result line or a photo becomes a "transformation" card; the rest go in the normal reviews grid
$results = array_values(array_filter($reviews, static fn(array $r): bool =>
    trim((string)$r['result_note']) !== '' || trim((string)$r['before_image']) !== '' || trim((string)$r['after_image']) !== ''));
$others  = array_values(array_filter($reviews, static fn(array $r): bool => !in_array($r, $results, true)));

// Summary numbers are worked out from ALL approved reviews, so they always match what the visitor can read
$total    = count($reviews);
$average  = $total > 0 ? array_sum(array_column($reviews, 'rating')) / $total : 0.0;
$fiveStar = count(array_filter($reviews, static fn(array $r): bool => (int)$r['rating'] === 5));
$fivePct  = $total > 0 ? (int)round($fiveStar / $total * 100) : 0;

// A photo may be saved as a full https:// link or as a file name inside public/assets/img/transformations/
function result_img_url(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    return preg_match('#^https?://#i', $value) ? $value : asset('img/transformations/' . ltrim($value, '/'));
}

$hasPhotos = false;
foreach ($results as $r) {
    if (result_img_url($r['before_image']) !== '' || result_img_url($r['after_image']) !== '') {
        $hasPhotos = true;
    }
}

// ---------- Page meta ----------
$pageTitle       = 'Member Reviews | What People Say About The Pit Gym';
$metaDescription = 'Read what members say about The Pit Gym in ' . SITE_CITY . ': ratings, results and stories from people who train with our specialist coaches.';
$canonicalPath   = 'testimonials.php';
$currentPage     = 'testimonials';
$heroImage       = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1920&q=80';
$bandImage       = 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: a collection page listing each review (facts only: no aggregateRating is added for the gym itself)
$listItems = [];
foreach ($reviews as $i => $r) {
    $listItems[] = [
        '@type'    => 'ListItem',
        'position' => $i + 1,
        'item'     => [
            '@type'        => 'Review',
            'author'       => ['@type' => 'Person', 'name' => $r['member_name']],
            'reviewBody'   => $r['review'],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5, 'worstRating' => 1],
            'itemReviewed' => ['@id' => abs_url('') . '#gym'],
        ],
    ];
}
$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'CollectionPage',
    '@id'         => abs_url('testimonials.php') . '#reviews',
    'url'         => abs_url('testimonials.php'),
    'name'        => $pageTitle,
    'description' => $metaDescription,
    'about'       => ['@id' => abs_url('') . '#gym'],
    'mainEntity'  => ['@type' => 'ItemList', 'itemListElement' => $listItems],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="reviews-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="A loaded barbell in the training hall at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Testimonials</span>
    <h1 id="reviews-banner-title">Members say it <em>best</em></h1>
    <p class="lead">Honest words from the people who train here every week.</p>
  </div>
</section>

<?php if ($reviews): ?>
<!-- ============ RATING SUMMARY ============ -->
<section class="stats" aria-label="Review summary">
  <div class="container">
    <div class="stats__grid">
      <div class="stat reveal">
        <div class="stat__num"><?= e(number_format($average, 1)) ?></div>
        <div class="stat__label">Average rating</div>
      </div>
      <div class="stat reveal" data-delay="1">
        <div class="stat__num"><?= e((string)$total) ?></div>
        <div class="stat__label">Member reviews</div>
      </div>
      <div class="stat reveal" data-delay="2">
        <div class="stat__num"><?= e((string)$fivePct) ?>%</div>
        <div class="stat__label">Five-star</div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($results): ?>
<!-- ============ TRANSFORMATIONS (before / after) ============ -->
<section class="section" id="results" aria-labelledby="results-title">
  <div class="container">
    <div class="section__head reveal">
      <span class="eyebrow">Real results</span>
      <h2 id="results-title">Before and after</h2>
      <p class="lead">Progress our members are proud to share.</p>
    </div>

    <div class="grid grid--3">
      <?php foreach ($results as $i => $r): ?>
        <?php
          $before = result_img_url($r['before_image']);
          $after  = result_img_url($r['after_image']);
          $who    = $r['member_name'];
        ?>
        <article class="result reveal" data-delay="<?= ($i % 3) + 1 ?>">
          <div class="result__photos">
            <figure class="result__photo">
              <?php if ($before !== ''): ?>
                <img src="<?= e($before) ?>" alt="Before: <?= e($who) ?> at the start of training at <?= e(SITE_NAME) ?>" width="600" height="800" loading="lazy">
              <?php else: ?>
                <div class="result__ph" role="img" aria-label="Before photo placeholder">Sample photo</div>
              <?php endif; ?>
              <figcaption>Before</figcaption>
            </figure>
            <figure class="result__photo result__photo--after">
              <?php if ($after !== ''): ?>
                <img src="<?= e($after) ?>" alt="After: <?= e($who) ?> after training at <?= e(SITE_NAME) ?>" width="600" height="800" loading="lazy">
              <?php else: ?>
                <div class="result__ph" role="img" aria-label="After photo placeholder">Sample photo</div>
              <?php endif; ?>
              <figcaption>After</figcaption>
            </figure>
          </div>
          <div class="result__body">
            <?php if (trim((string)$r['result_note']) !== ''): ?>
              <p class="result__note"><?= e($r['result_note']) ?></p>
            <?php endif; ?>
            <?= stars((int)$r['rating']) ?>
            <blockquote class="quote__text"><?= e($r['review']) ?></blockquote>
            <p class="quote__author">
              <?= e($r['member_name']) ?>
              <?php if ($r['member_title'] !== ''): ?><small><?= e($r['member_title']) ?></small><?php endif; ?>
            </p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($hasPhotos): ?>
      <p class="results-note">Results vary from member to member. Photos are shared with each member's consent.</p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============ REVIEWS ============ -->
<section class="section section--alt" id="reviews" aria-labelledby="reviews-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">Reviews</span>
        <h2 id="reviews-title">In their words</h2>
      </div>
            <a class="link-arrow" href="<?= e(url('plans.php')) ?>">See memberships</a>
    </div>

    <?php if (!$reviews): ?>
      <div class="alert alert--info">Member reviews are coming soon.</div>
    <?php elseif (!$others): ?>
      <p class="text-muted">Every review is shown in the results above.</p>
    <?php else: ?>
      <div class="grid grid--3">
        <?php foreach ($others as $i => $r): ?>
          <figure class="quote quote--card reveal" data-delay="<?= ($i % 3) + 1 ?>">
            <?= stars((int)$r['rating']) ?>
            <blockquote class="quote__text"><?= e($r['review']) ?></blockquote>
            <figcaption class="quote__author">
              <?= e($r['member_name']) ?>
              <?php if ($r['member_title'] !== ''): ?><small><?= e($r['member_title']) ?></small><?php endif; ?>
            </figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($bandImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Your turn</span>
    <h2 id="cta-title" class="cinematic__title">Feel it for <em>yourself</em></h2>
    <p class="lead cinematic__lead">Come in for a free trial, meet the coaches and see why members stay.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>