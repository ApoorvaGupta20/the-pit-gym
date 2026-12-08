<?php
/**
 * Classes page — banner, level filter (plain links), class cards from the database, final CTA.
 * URL: /gym/public/classes.php      Filter: /gym/public/classes.php?level=beginner
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statements only) ----------
$allClasses = db_rows(
    'SELECT c.id, c.name, c.slug, c.description, c.image, c.duration_minutes, c.difficulty, c.schedule,
            t.name AS trainer_name, t.slug AS trainer_slug
     FROM classes c LEFT JOIN trainers t ON t.id = c.trainer_id
     ORDER BY c.sort_order, c.id'
);

// ---------- Level filter (whitelisted: anything else is ignored) ----------
$levels = ['beginner', 'intermediate', 'advanced'];
$level  = (string)($_GET['level'] ?? '');
if (!in_array($level, $levels, true)) {
    $level = '';
}

$counts = array_fill_keys($levels, 0);
foreach ($allClasses as $c) {
    if (isset($counts[$c['difficulty']])) {
        $counts[$c['difficulty']]++;
    }
}

$classes = $level === ''
    ? $allClasses
    : array_values(array_filter($allClasses, static fn(array $c): bool => $c['difficulty'] === $level));

// ---------- Page meta ----------
$pageTitle       = 'Classes at The Pit Gym | Strength, HIIT, Boxing & Yoga';
$metaDescription = 'Browse signature classes at The Pit Gym in ' . SITE_CITY . ': strength, HIIT, boxing, yoga and mobility for every level, led by specialist coaches.';
$canonicalPath   = 'classes.php';                    // always the clean URL, so ?level= pages are not duplicates
$currentPage     = 'classes';
$heroImage       = 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1920&q=80';
$bandImage       = 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: a collection page that lists every class (always the full list, not the filtered one)
$listItems = [];
foreach ($allClasses as $i => $c) {
    $listItems[] = [
        '@type'    => 'ListItem',
        'position' => $i + 1,
        'name'     => $c['name'],
        'url'      => abs_url('classes.php') . '#' . $c['slug'],
    ];
}
$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'CollectionPage',
    '@id'         => abs_url('classes.php') . '#classes',
    'url'         => abs_url('classes.php'),
    'name'        => $pageTitle,
    'description' => $metaDescription,
    'about'       => ['@id' => abs_url('') . '#gym'],
    'mainEntity'  => ['@type' => 'ItemList', 'itemListElement' => $listItems],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="classes-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Barbells and weight plates ready for a strength class at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Classes</span>
    <h1 id="classes-banner-title">Find the class that <em>fits you</em></h1>
    <p class="lead">Strength, conditioning, boxing and mobility, led by specialist coaches. Every class is structured, coached and open to your level.</p>
  </div>
</section>

<!-- ============ FILTER + CLASS CARDS ============ -->
<section class="section" id="class-list" aria-labelledby="classes-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">The timetable</span>
        <h2 id="classes-title">All classes</h2>
      </div>
           <a class="link-arrow" href="<?= e(url('plans.php')) ?>">Membership plans</a>
    </div>

    <nav class="filter" aria-label="Filter classes by level">
      <a class="chip" href="<?= e(url('classes.php')) ?>#class-list"<?= $level === '' ? ' aria-current="true"' : '' ?>>All <small><?= count($allClasses) ?></small></a>
      <?php foreach ($levels as $lv): ?>
        <a class="chip" href="<?= e(url('classes.php?level=' . $lv)) ?>#class-list"<?= $level === $lv ? ' aria-current="true"' : '' ?>><?= e(difficulty_label($lv)) ?> <small><?= (int)$counts[$lv] ?></small></a>
      <?php endforeach; ?>
    </nav>

    <?php if (!$classes): ?>
      <div class="alert alert--info">No classes at this level yet. <a href="<?= e(url('classes.php')) ?>#class-list">See all classes</a>.</div>
    <?php else: ?>
      <div class="grid grid--3">
        <?php foreach ($classes as $i => $c): ?>
          <article class="card reveal" id="<?= e($c['slug']) ?>" data-delay="<?= ($i % 3) + 1 ?>">
            <div class="card__media">
              <img src="<?= e($c['image']) ?>" alt="<?= e($c['name']) ?> class at <?= e(SITE_NAME) ?>" width="1200" height="900" loading="lazy">
              <span class="badge"><?= e(difficulty_label((string)$c['difficulty'])) ?></span>
            </div>
            <div class="card__body">
              <h3 class="card__title"><?= e($c['name']) ?></h3>
              <div class="card__meta">
                <span><?= (int)$c['duration_minutes'] ?> min</span>
                <?php if (!empty($c['trainer_name'])): ?>
                  <span>Coach <a href="<?= e(url('trainers.php#' . $c['trainer_slug'])) ?>"><?= e($c['trainer_name']) ?></a></span>
                <?php endif; ?>
              </div>
              <p class="card__text"><?= e($c['description']) ?></p>
              <?php if (!empty($c['schedule'])): ?>
                <div class="card__footer text-gold"><?= e($c['schedule']) ?></div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($bandImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Not sure which class?</span>
    <h2 id="cta-title" class="cinematic__title">Start with a <em>free trial</em></h2>
    <p class="lead cinematic__lead">Tell us your goals and a coach will point you to the right class.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>