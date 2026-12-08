<?php
/**
 * Trainers page — banner, one wide card per trainer (photo, bio, specialties, classes they teach), final CTA.
 * URL: /gym/public/trainers.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statements only) ----------
$trainers = db_rows(
    'SELECT id, name, slug, title, bio, specialties, image, instagram
     FROM trainers ORDER BY sort_order, id'
);

// Classes grouped by trainer: [trainer_id => [class, class, ...]]
$classesByTrainer = [];
foreach (db_rows('SELECT name, slug, trainer_id FROM classes WHERE trainer_id IS NOT NULL ORDER BY sort_order, id') as $c) {
    $classesByTrainer[(int)$c['trainer_id']][] = $c;
}

// "Powerlifting, Hypertrophy, Strength Programming" -> ['Powerlifting', 'Hypertrophy', 'Strength Programming']
function trainer_tags(string $specialties): array
{
    return array_values(array_filter(array_map('trim', explode(',', $specialties)), static fn(string $t): bool => $t !== ''));
}

// ---------- Page meta ----------
$pageTitle       = 'Our Trainers | Specialist Coaches at The Pit Gym';
$metaDescription = 'Meet the specialist coaches at The Pit Gym in ' . SITE_CITY . ': strength, HIIT, boxing and yoga experts who build precise programmes around you.';
$canonicalPath   = 'trainers.php';
$currentPage     = 'trainers';
$heroImage       = 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&w=1920&q=80';
$bandImage       = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: a collection page with one Person per trainer (only facts that come from the database)
$listItems = [];
foreach ($trainers as $i => $t) {
    $listItems[] = [
        '@type'    => 'ListItem',
        'position' => $i + 1,
        'item'     => [
            '@type'      => 'Person',
            '@id'        => abs_url('trainers.php') . '#' . $t['slug'],
            'name'       => $t['name'],
            'jobTitle'   => $t['title'],
            'image'      => $t['image'],
            'url'        => abs_url('trainers.php') . '#' . $t['slug'],
            'knowsAbout' => trainer_tags((string)$t['specialties']),
            'worksFor'   => ['@id' => abs_url('') . '#gym'],
        ],
    ];
}
$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'CollectionPage',
    '@id'         => abs_url('trainers.php') . '#trainers',
    'url'         => abs_url('trainers.php'),
    'name'        => $pageTitle,
    'description' => $metaDescription,
    'about'       => ['@id' => abs_url('') . '#gym'],
    'mainEntity'  => ['@type' => 'ItemList', 'itemListElement' => $listItems],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="trainers-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="A coach holding pads for a boxing session at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Trainers</span>
    <h1 id="trainers-banner-title">Meet the coaches <em>behind The Pit</em></h1>
    <p class="lead">Every discipline has its own specialist. They plan your sessions, watch your technique and keep you progressing.</p>
  </div>
</section>

<!-- ============ TRAINERS ============ -->
<section class="section" id="team" aria-labelledby="team-title">
  <div class="container">
    <div class="section__head section__head--split reveal">
      <div>
        <span class="eyebrow">The team</span>
        <h2 id="team-title">Our specialists</h2>
      </div>
      <a class="link-arrow" href="<?= e(url('classes.php')) ?>">Browse classes</a>
    </div>

    <?php if (!$trainers): ?>
      <div class="alert alert--info">Our trainer profiles are coming soon.</div>
    <?php else: ?>
      <div class="trainer-list">
        <?php foreach ($trainers as $t): ?>
          <?php
            $tags    = trainer_tags((string)$t['specialties']);
            $teaches = $classesByTrainer[(int)$t['id']] ?? [];
          ?>
          <article class="trainer reveal" id="<?= e($t['slug']) ?>">
            <div class="trainer__media">
              <img src="<?= e($t['image']) ?>" alt="<?= e($t['name']) ?>, <?= e($t['title']) ?> at <?= e(SITE_NAME) ?>" width="800" height="1000" loading="lazy">
            </div>
            <div class="trainer__body">
              <h3 class="trainer__name"><?= e($t['name']) ?></h3>
              <p class="card__role"><?= e($t['title']) ?></p>
              <p class="trainer__bio"><?= e($t['bio']) ?></p>

              <?php if ($tags): ?>
                <ul class="trainer__tags" aria-label="Specialties">
                  <?php foreach ($tags as $tag): ?><li class="badge"><?= e($tag) ?></li><?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($teaches): ?>
                <p class="trainer__classes">
                  <strong>Teaches</strong>
                  <?php foreach ($teaches as $k => $c): ?><?= $k > 0 ? ', ' : '' ?><a href="<?= e(url('classes.php#' . $c['slug'])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
                </p>
              <?php endif; ?>

              <?php if (!empty($t['instagram'])): ?>
                <p class="trainer__social">Instagram <?= e($t['instagram']) ?></p>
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
    <span class="eyebrow">Train with the best</span>
    <h2 id="cta-title" class="cinematic__title">Meet your coach on a <em>free trial</em></h2>
    <p class="lead cinematic__lead">Pick a class, meet the coach and see how we train, no obligation.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>