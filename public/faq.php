<?php
/**
 * FAQ page — first-timer questions and answers, plus FAQPage structured data.
 * URL: /gym/public/faq.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Data used inside the answers ----------
$plans  = db_rows('SELECT name FROM plans WHERE is_active = ? ORDER BY sort_order, id', [1]);
$levels = db_rows('SELECT difficulty, COUNT(*) AS total FROM classes GROUP BY difficulty');

$levelCount = ['beginner' => 0, 'intermediate' => 0, 'advanced' => 0];
foreach ($levels as $row) {
    $levelCount[$row['difficulty']] = (int)$row['total'];
}

// ---------- Questions and answers ----------
// ONE list feeds both the visible accordion and the JSON-LD, so the two can never disagree.
// Answers are plain text (no HTML).
// These questions are the doubts a first-time visitor still has AFTER reading the other pages
// (hours, address, prices and coaches are already visible elsewhere, so they are not repeated here).
// SAMPLE COPY: the owner must confirm every answer matches how the gym really works.
$faqs = [];

$faqs[] = [
    'q' => 'I have never trained before. Is that okay?',
    'a' => 'Yes. You do not need any experience. '
         . ($levelCount['beginner'] > 0
             ? 'We run ' . $levelCount['beginner'] . ' beginner-level ' . ($levelCount['beginner'] === 1 ? 'class' : 'classes') . ' that are a good place to start, and our coaches will show you the basics.'
             : 'Tell us where you are starting from and our coaches will show you the basics.')
         . ' Everyone begins somewhere.',
];

$faqs[] = [
    'q' => 'How does the free trial work?',
    'a' => 'Send us a request from the contact page. We will get in touch to agree a day and time, you come in, and a coach shows you around and helps you try the gym.',
];

$faqs[] = [
    'q' => 'What should I bring to my first session?',
    'a' => 'Comfortable workout clothes, sports shoes, a water bottle and a small towel. If you are not sure about anything else, ask us when we confirm your trial.',
];

$faqs[] = [
    'q' => 'I have an injury or a health condition. Can I still train?',
    'a' => 'Please tell us before your first session so a coach can adjust the workout for you. If you are unsure whether it is safe to exercise, check with your doctor first.',
];

$faqs[] = [
    'q' => 'Do I need to book a class in advance?',
    'a' => 'Class days and times are on the Classes page. If you want to be sure there is a place for you, call or message us before you come.',
];

$faqs[] = [
    'q' => 'How do I know which plan is right for me?',
    'a' => 'Start with a free trial and tell us what you want from your training. We will point you to the plan that fits'
         . ($plans ? ', and you can compare ' . implode(', ', array_column($plans, 'name')) . ' on the Plans page.' : '.'),
];

$faqs[] = [
    'q' => 'Can I pause or cancel my membership later?',
    'a' => 'Please ask us before you sign up. We will explain the terms of the plan you choose, including how to pause or cancel it, so you know what to expect.',
];

// ---------- Page meta ----------
$pageTitle       = 'FAQ: Trials, Beginners & Plans | The Pit Gym';
$metaDescription = 'First-timer questions about The Pit Gym in ' . SITE_CITY . ': training as a beginner, how the free trial works, what to bring, injuries, classes and plans.';
$canonicalPath   = 'faq.php';
$currentPage     = 'faq';
$heroImage       = 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;
$trialUrl        = url('contact.php?interest=free-trial');
$bandImage       = 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1920&q=80';

// JSON-LD: FAQPage (brief requirement). The text is exactly what the visitor can read below.
$questions = [];
foreach ($faqs as $item) {
    $questions[] = [
        '@type'          => 'Question',
        'name'           => $item['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
    ];
}
$jsonLd = [[
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    '@id'        => abs_url('faq.php') . '#faq',
    'url'        => abs_url('faq.php'),
    'name'       => $pageTitle,
    'about'      => ['@id' => abs_url('') . '#gym'],
    'mainEntity' => $questions,
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="faq-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Members training on the gym floor at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">FAQ</span>
    <h1 id="faq-banner-title">Questions, <em>answered</em></h1>
    <p class="lead">The doubts people have before their first visit, answered.</p>
  </div>
</section>

<!-- ============ QUESTIONS ============ -->
<section class="section" aria-labelledby="faq-title">
  <div class="container container--narrow">
    <div class="section__head reveal">
      <span class="eyebrow">Good to know</span>
      <h2 id="faq-title">Frequently asked questions</h2>
      <hr class="gold-rule">
    </div>

    <div class="faq reveal">
      <?php foreach ($faqs as $item): ?>
        <details>
          <summary><?= e($item['q']) ?></summary>
          <p><?= e($item['a']) ?></p>
        </details>
      <?php endforeach; ?>
    </div>

    <p class="mt-4 reveal">Still have a question? <a class="link-arrow" href="<?= e(url('contact.php?interest=general')) ?>">Ask us</a></p>
  </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="cinematic cinematic--cta" style="background-image:url('<?= e($bandImage) ?>')" aria-labelledby="cta-title">
  <div class="container reveal reveal--fade">
    <span class="eyebrow">Try before you join</span>
    <h2 id="cta-title" class="cinematic__title">Start with a <em>free trial</em></h2>
    <p class="lead cinematic__lead">Book a free trial and see the gym for yourself.</p>
    <a class="btn btn--gold" href="<?= e($trialUrl) ?>">Book Free Trial</a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>