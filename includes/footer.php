<?php
/**
 * Shared page footer: closes <main>, site footer, closes <body>/<html>.
 * Include at the end of every public page (see header.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

$telHref = 'tel:' . preg_replace('/[^\d+]/', '', CONTACT_PHONE);
?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer__grid">
      <div class="footer__brand">
                <a class="logo" href="<?= e(url('')) ?>" aria-label="<?= e(SITE_NAME) ?> — home">THE <span>PIT</span> GYM</a>
        <p><?= e(SITE_TAGLINE) ?></p>
        <p>A private training club for people who take strength, conditioning and recovery seriously.</p>
      </div>

      <nav aria-label="Explore">
        <h4>Explore</h4>
        <ul>
          <li><a href="<?= e(url('about.php')) ?>">About</a></li>
          <li><a href="<?= e(url('classes.php')) ?>">Classes</a></li>
          <li><a href="<?= e(url('trainers.php')) ?>">Trainers</a></li>
          <li><a href="<?= e(url('testimonials.php')) ?>">Testimonials</a></li>
        </ul>
      </nav>

      <nav aria-label="Membership">
        <h4>Membership</h4>
        <ul>
                    <li><a href="<?= e(url('plans.php')) ?>">Plans</a></li>
          <li><a href="<?= e(url('faq.php')) ?>">FAQ</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
        </ul>
      </nav>

      <div>
        <h4>Visit</h4>
        <address>
          <p><?= e(SITE_STREET) ?><br><?= e(SITE_CITY) ?>, <?= e(SITE_REGION) ?> <?= e(SITE_POSTCODE) ?></p>
          <p><?= e(SITE_HOURS_TEXT) ?></p>
          <p><a href="<?= e($telHref) ?>"><?= e(CONTACT_PHONE) ?></a><br><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></p>
        </address>
      </div>
    </div>

    <div class="footer__bottom">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</div>
  </div>
</footer>
</body>
</html>