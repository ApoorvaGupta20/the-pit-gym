<?php
/**
 * About page — page banner, brand story, numbers, values, coach teaser, final CTA.
 * URL: /gym/public/about.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data (prepared statements only) ----------
$statTrainers = (int)db_value('SELECT COUNT(*) FROM trainers');
$statClasses  = (int)db_value('SELECT COUNT(*) FROM classes');
$statPlans    = (int)db_value('SELECT COUNT(*) FROM plans WHERE is_active = ?', [1]);

$coaches = db_rows(
    'SELECT name FROM trainers WHERE is_featured = ? ORDER BY sort_order, id LIMIT ?',
    [1, 3]
);

// "Marcus Vale, Sienna Cross and Rafael Okoye"
$coachNames = array_column($coaches, 'name');
$lastCoach  = array_pop($coachNames);
$coachList  = $lastCoach === null ? '' : ($coachNames ? implode(', ', $coachNames) . ' and ' . $lastCoach : (string)$lastCoach);

// ---------- Page meta ----------
$pageTitle       = 'About The Pit Gym | Our Story & Philosophy';
$metaDescription = 'The Pit Gym is a private training club in ' . SITE_CITY . ' built on precision coaching, uncompromising standards and proper recovery. Meet the people behind it.';
$canonicalPath   = 'about.php';
$currentPage     = 'about';
$heroImage       = 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1920&q=80';
$storyImage      = 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&w=1000&q=80';
$bandImage       = 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');

// JSON-LD: AboutPage that points at the Gym entity defined on the home page
$jsonLd = [[
    '@context'   => 'https://schema.org',
    '@type'      => 'AboutPage',
    '@id'        => abs_url('about.php') . '#about',
    'url'        => abs_url('about.php'),
    'name'       => $pageTitle,
    'description'=> $metaDescription,
    'about'      => ['@id' => abs_url('') . '#gym'],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="about-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Members training together in the main hall at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">About <?= e(SITE_NAME) ?></span>
    <h1 id="about-title">Built for people who <em>train seriously</em></h1>
    <p class="lead">A private training club in <?= e(SITE_CITY) ?> where precision coaching, calm spaces and high standards come together.</p>
  </div>
</section>

<!-- ============ OUR STORY ============ -->
<section class="section" id="story" aria-labelledby="story-title">
  <div class="container split">
    <div class="reveal">
      <span class="eyebrow">Our story</span>
      <h2 id="story-title">Not just a gym. A standard.</h2>
      <hr class="gold-rule">
      <p class="lead">The Pit started with one frustration: most gyms are built to sell memberships, not to build people.</p>
      <p>Crowded floors, rushed coaching and no real plan. So we built the opposite: a private club with a limited member list, a specialist coach for every discipline, and a floor designed so you never wait for a rack.</p>
      <p>Every programme here, from heavy barbell sessions to quiet mobility work, follows one rule: train with intent, recover properly, repeat.</p>
    </div>
    <figure class="frame reveal">
      <img src="<?= e($storyImage) ?>" alt="A coach guiding a member through a boxing session at <?= e(SITE_NAME) ?>" width="1000" height="1250" loading="lazy">
    </figure>
  </div>
</section>

<!-- ============ BY THE NUMBERS (live from the database) ============ -->
<section class="stats" aria-label="<?= e(SITE_NAME) ?> by the numbers">
  <div class="container stats__grid">
    <div class="stat reveal">
      <div class="stat__num"><?= $statTrainers ?></div>
      <div class="stat__label">Expert coaches</div>
    </div>
    <div class="stat reveal" data-delay="1">
      <div class="stat__num"><?= $statClasses ?></div>
      <div class="stat__label">Signature classes</div>
    </div>
    <div class="stat reveal" data-delay="2">
      <div class="stat__num"><?= $statPlans ?></div>
      <div class="stat__label">Membership levels</div>
    </div>
  </div>
</section>

<!-- ============ VALUES ============ -->
<section class="section" id="values" aria-labelledby="values-title">
  <div class="container">
    <div class="section__head section__head--center reveal">
      <span class="eyebrow">What we stand for</span>
      <h2 id="values-title">Three rules we never bend</h2>
    </div>

    <div class="grid grid--3">
      <article class="value reveal" data-delay="1">
        <span class="value__num" aria-hidden="true">01</span>
        <h3>Precision</h3>
        <p>Every session has a plan. Our coaches track your lifts, your recovery and your progress, so effort always turns into results.</p>
      </article>
      <article class="value reveal" data-delay="2">
        <span class="value__num" aria-hidden="true">02</span>
        <h3>Standards</h3>
        <p>Equipment is checked daily, spaces are spotless and the room stays uncrowded. The details you notice are the ones we obsess over.</p>
      </article>
      <article class="value reveal" data-delay="3">
        <span class="value__num" aria-hidden="true">03</span>
        <h3>Respect</h3>
        <p>No ego and no judgement. Beginners and elite athletes train side by side, and everyone gets the same level of coaching.</p>
      </article>
    </div>
  </div>
</section>

<!-- ============ COACH TEASER ============ -->
<section class="section section--alt" id="team" aria-labelledby="team-title">
  <div class="container">
    <div class="section__head section__head--center reveal">
      <span class="eyebrow">The team</span>
      <h2 id="team-title">Coached by specialists</h2>
      <hr class="gold-rule">
      <p class="lead">Strength, conditioning, boxing and mobility each have a dedicated specialist.<?php if ($coachList !== ''): ?> Train with <?= e($coachList) ?>, plus the rest of the team.<?php endif; ?></p>
      <a class="link-arrow" href="<?= e(url('trainers.php')) ?>">Meet the trainers</a>
    </div>
  </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($bandImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Your first session is on us</span>
    <h2 id="cta-title" class="cinematic__title">Come and see <em>The Pit</em></h2>
    <p class="lead cinematic__lead">Tour the club, meet a coach and train with us, no obligation.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>