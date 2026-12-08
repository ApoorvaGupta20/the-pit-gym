<?php
/**
 * Home page — hero, stats, featured classes, trainer preview, testimonial strip, pricing teaser, final CTA.
 * URL: /gym/public/
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statements only) ----------
$classes = db_rows(
    'SELECT c.id, c.name, c.slug, c.description, c.image, c.duration_minutes, c.difficulty, c.schedule, t.name AS trainer_name
       FROM classes c
       LEFT JOIN trainers t ON t.id = c.trainer_id
      WHERE c.is_featured = ?
      ORDER BY c.sort_order, c.id
      LIMIT ?',
    [1, 3]
);

$trainers = db_rows(
    'SELECT id, name, slug, title, specialties, image
       FROM trainers
      WHERE is_featured = ?
      ORDER BY sort_order, id
      LIMIT ?',
    [1, 3]
);

$testimonials = db_rows(
    'SELECT id, member_name, member_title, review, rating
       FROM testimonials
      WHERE is_featured = ? AND is_approved = ?
      ORDER BY id
      LIMIT ?',
    [1, 1, 3]
);

$plans = db_rows(
    'SELECT id, name, slug, tagline, price, billing_period, features, is_popular
       FROM plans
      WHERE is_active = ?
      ORDER BY sort_order, id
      LIMIT ?',
    [1, 3]
);

$statTrainers = (int)db_value('SELECT COUNT(*) FROM trainers');
$statClasses  = (int)db_value('SELECT COUNT(*) FROM classes');
$statRating   = db_value('SELECT ROUND(AVG(rating), 1) FROM testimonials WHERE is_approved = ?', [1]);

$priceRange = db_rows('SELECT MIN(price) AS lo, MAX(price) AS hi FROM plans WHERE is_active = ?', [1])[0] ?? null;

// ---------- Page meta ----------
$pageTitle       = 'The Pit Gym | Luxury Gym & Fitness Club in ' . SITE_CITY;
$metaDescription = 'Train at The Pit Gym, ' . SITE_CITY . '’s luxury fitness club: elite coaching, signature classes, premium facilities and flexible memberships. Book your free trial.';
$canonicalPath   = '';
$currentPage     = 'home';
$heroImage       = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1920&q=80';
$preloadImage    = $heroImage;
$bandImage       = 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1920&q=80';
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: Gym (schema.org type "ExerciseGym")
$gymSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'ExerciseGym',
    '@id'         => abs_url('') . '#gym',
    'name'        => SITE_NAME,
    'description' => 'Luxury gym and fitness club offering strength, HIIT, boxing and yoga classes with elite personal coaching.',
    'url'         => abs_url(''),
    'image'       => [$heroImage],
    'telephone'   => CONTACT_PHONE,
    'email'       => CONTACT_EMAIL,
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => SITE_STREET,
        'addressLocality' => SITE_CITY,
        'addressRegion'   => SITE_REGION,
        'postalCode'      => SITE_POSTCODE,
        'addressCountry'  => SITE_COUNTRY,
    ],
    'openingHoursSpecification' => [[
        '@type'     => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        'opens'     => SITE_OPEN_TIME,
        'closes'    => SITE_CLOSE_TIME,
    ]],
];
if ($priceRange && $priceRange['lo'] !== null) {
    $gymSchema['priceRange'] = money($priceRange['lo']) . ' – ' . money($priceRange['hi']);
}
$jsonLd = [$gymSchema];

// Split the tagline ("Forged in Iron. Refined in Gold.") so the second half can be gold
[$headA, $headB] = array_pad(explode('. ', SITE_TAGLINE, 2), 2, '');

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero" aria-labelledby="hero-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Barbell loaded with weight plates in the dark training hall at The Pit Gym" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">The Pit Gym · <?= e(SITE_CITY) ?></span>
    <h1 id="hero-title"><?= e($headA) ?>.<?php if ($headB !== ''): ?> <em><?= e($headB) ?></em><?php endif; ?></h1>
        <p class="lead">A private training club for those who take strength seriously: specialist coaching, signature classes and a space built for focus.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
  <span class="hero__cue" aria-hidden="true"></span>
</section>

<!-- ============ STATS ============ -->
<section class="stats" aria-label="The Pit Gym at a glance">
  <div class="container stats__grid">
    <div class="stat reveal">
      <div class="stat__num"><?= $statTrainers ?></div>
      <div class="stat__label">Expert coaches</div>
    </div>
    <div class="stat reveal" data-delay="1">
      <div class="stat__num"><?= $statClasses ?></div>
      <div class="stat__label">Signature classes</div>
    </div>
    <?php if ($statRating !== null): ?>
    <div class="stat reveal" data-delay="2">
      <div class="stat__num"><?= e(number_format((float)$statRating, 1)) ?></div>
      <div class="stat__label">Member rating</div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FEATURED CLASSES ============ -->
<?php if ($classes): ?>
<section class="section" id="classes" aria-labelledby="classes-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">Train with intent</span>
        <h2 id="classes-title">Signature classes</h2>
      </div>
      <a class="link-arrow" href="<?= e(url('classes.php')) ?>">View all classes</a>
    </div>

    <div class="grid grid--3">
      <?php foreach ($classes as $i => $c): ?>
        <article class="card reveal" data-delay="<?= $i + 1 ?>">
          <div class="card__media">
            <img src="<?= e($c['image']) ?>" alt="<?= e($c['name']) ?> class at <?= e(SITE_NAME) ?>" width="1200" height="900" loading="lazy">
            <span class="badge"><?= e(difficulty_label((string)$c['difficulty'])) ?></span>
          </div>
          <div class="card__body">
            <h3 class="card__title"><a class="card__link" href="<?= e(url('classes.php#' . $c['slug'])) ?>"><?= e($c['name']) ?></a></h3>
            <div class="card__meta">
              <span><?= (int)$c['duration_minutes'] ?> min</span>
              <?php if (!empty($c['trainer_name'])): ?><span>Coach <?= e($c['trainer_name']) ?></span><?php endif; ?>
            </div>
            <p class="card__text"><?= e(excerpt((string)$c['description'], 110)) ?></p>
            <?php if (!empty($c['schedule'])): ?>
              <div class="card__footer text-gold"><?= e($c['schedule']) ?></div>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ CINEMATIC BAND ============ -->
<section class="cinematic" style="background-image:url('<?= e($bandImage) ?>')" aria-label="Our philosophy">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">The Pit philosophy</span>
    <h2 class="cinematic__title">Train like it <em>matters.</em></h2>
    <p class="lead cinematic__lead">No crowds. No shortcuts. Just precision coaching, exceptional equipment and a standard that lifts everyone in the room.</p>
  </div>
</section>

<!-- ============ TRAINER PREVIEW ============ -->
<?php if ($trainers): ?>
<section class="section" id="trainers" aria-labelledby="trainers-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">Coached by specialists</span>
        <h2 id="trainers-title">Meet the trainers</h2>
      </div>
      <a class="link-arrow" href="<?= e(url('trainers.php')) ?>">All trainers</a>
    </div>

    <div class="grid grid--3">
      <?php foreach ($trainers as $i => $t): ?>
        <article class="card card--portrait reveal" data-delay="<?= $i + 1 ?>">
          <div class="card__media">
            <img src="<?= e($t['image']) ?>" alt="<?= e($t['name']) ?>, <?= e($t['title']) ?> at <?= e(SITE_NAME) ?>" width="800" height="1067" loading="lazy">
          </div>
          <div class="card__body">
            <h3 class="card__title"><a class="card__link" href="<?= e(url('trainers.php#' . $t['slug'])) ?>"><?= e($t['name']) ?></a></h3>
            <p class="card__role"><?= e($t['title']) ?></p>
            <?php if ($t['specialties'] !== ''): ?><p class="card__text"><?= e($t['specialties']) ?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ TESTIMONIAL STRIP ============ -->
<?php if ($testimonials): ?>
<section class="section section--alt" id="testimonials" aria-labelledby="testimonials-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">Member stories</span>
        <h2 id="testimonials-title">In their words</h2>
      </div>
      <a class="link-arrow" href="<?= e(url('testimonials.php')) ?>">Read more reviews</a>
    </div>

    <div class="strip" role="region" aria-label="Member testimonials" tabindex="0">
      <?php foreach ($testimonials as $i => $r): ?>
        <figure class="quote quote--card reveal" data-delay="<?= $i + 1 ?>">
          <?= stars((int)$r['rating']) ?>
          <blockquote class="quote__text"><?= e($r['review']) ?></blockquote>
          <figcaption class="quote__author">
            <?= e($r['member_name']) ?>
            <?php if ($r['member_title'] !== ''): ?><small><?= e($r['member_title']) ?></small><?php endif; ?>
          </figcaption>
        </figure>
            <?php endforeach; ?>
    </div>

    <div class="strip-nav">
      <button type="button" class="strip-btn strip-btn--prev" data-strip-prev aria-label="Previous testimonial"></button>
      <button type="button" class="strip-btn strip-btn--next" data-strip-next aria-label="Next testimonial"></button>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ PRICING TEASER ============ -->
<?php if ($plans): ?>
<section class="section" id="plans" aria-labelledby="plans-title">
  <div class="container">
    <div class="section__head section__head--center reveal">
      <span class="eyebrow">Membership</span>
         <h2 id="plans-title">Choose your level</h2>
      <hr class="gold-rule">
      <p class="lead">Three ways to join. Every membership includes access to the full Pit experience.</p>
    </div>

    <div class="grid grid--3">
      <?php foreach ($plans as $i => $p):
          $features = split_lines((string)$p['features']);
          $shown    = array_slice($features, 0, 3);
          $more     = count($features) - count($shown);
      ?>
        <article class="card price-card<?= (int)$p['is_popular'] === 1 ? ' price-card--popular' : '' ?> reveal" data-delay="<?= $i + 1 ?>">
          <?php if ((int)$p['is_popular'] === 1): ?><span class="badge badge--solid badge--float">Most popular</span><?php endif; ?>
          <h3><?= e($p['name']) ?></h3>
          <?php if ($p['tagline'] !== ''): ?><p class="price-card__tagline"><?= e($p['tagline']) ?></p><?php endif; ?>
          <div class="price"><?= e(money($p['price'])) ?> <small>/ <?= e($p['billing_period']) ?></small></div>
          <ul class="feature-list">
            <?php foreach ($shown as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
            <?php if ($more > 0): ?><li class="feature-list__more"><?= $more ?> more benefits</li><?php endif; ?>
          </ul>
        </article>
      <?php endforeach; ?>
    </div>

       <p class="text-center mt-4 reveal"><a class="link-arrow" href="<?= e(url('plans.php')) ?>">Compare all memberships</a></p>
  </div>
</section>
<?php endif; ?>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($heroImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Your first session is on us</span>
    <h2 id="cta-title" class="cinematic__title">Step into <em>The Pit</em></h2>
    <p class="lead cinematic__lead">Tour the club, meet a coach and train with us, no obligation.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>