<?php
/**
 * Contact page — banner, enquiry form (saved to the database), contact details.
 * URL: /gym/public/contact.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // starts the session BEFORE any HTML output
require_once __DIR__ . '/../includes/helpers.php';

// ---------- Interest choices (whitelist) ----------
// key = value sent by the form and used in ?interest=..., value = label shown and saved
$interestOptions = ['free-trial' => 'Free Trial'];
foreach (db_rows('SELECT name, slug FROM plans WHERE is_active = ? ORDER BY sort_order, id', [1]) as $plan) {
    $interestOptions[$plan['slug']] = $plan['name'] . ' plan';
}
$interestOptions['general'] = 'General question';

// ?interest=elite pre-selects "Elite plan". Anything not in the whitelist is ignored.
$wanted   = $_GET['interest'] ?? '';
$interest = (is_string($wanted) && array_key_exists($wanted, $interestOptions)) ? $wanted : 'free-trial';

// ---------- Form state ----------
const ENQUIRY_LIMIT_PER_HOUR = 5;                // max enquiries saved per IP address per hour

$errors    = [];                                 // field name => message shown under that field
$formError = '';                                 // one general message (bad token, too many enquiries, DB problem)
$old       = ['name' => '', 'email' => '', 'phone' => '', 'interest' => $interest, 'message' => ''];
$success   = false;                              // true once, right after a saved enquiry

// ---------- Handle the form ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    // Read one POST value as a plain string (an attacker can send arrays; those become '')
    $input = static fn(string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';

    if (!csrf_verify()) {
        // 1) CSRF token missing or wrong
        http_response_code(419);
        $formError = 'Your session expired. Please try sending the form again.';
        $old['name']    = trim($input('name'));
        $old['email']   = trim($input('email'));
        $old['phone']   = trim($input('phone'));
        $old['message'] = trim($input('message'));
        $postedInterest = $input('interest');
        $old['interest'] = array_key_exists($postedInterest, $interestOptions) ? $postedInterest : $interest;

       } elseif (trim($input('fax_number')) !== '') {
        // 2) Honeypot filled in: a bot. Pretend it worked, save nothing.
        $_SESSION['contact_success'] = true;
        redirect(url('contact.php'));

    } else {
        // 3) Clean the values
        $old['name']    = trim((string)preg_replace('/\s+/u', ' ', $input('name')));
        $old['email']   = trim($input('email'));
        $old['phone']   = trim((string)preg_replace('/\s+/u', ' ', $input('phone')));
        $old['message'] = trim(str_replace(["\r\n", "\r"], "\n", $input('message')));
        $postedInterest = $input('interest');
        $old['interest'] = array_key_exists($postedInterest, $interestOptions) ? $postedInterest : 'free-trial';

        // 4) Validate (limits match the database columns)
        if ($old['name'] === '') {
            $errors['name'] = 'Please enter your name.';
        } elseif (mb_strlen($old['name']) > 100) {
            $errors['name'] = 'Name is too long (100 characters at most).';
        }

        if ($old['email'] === '') {
            $errors['email'] = 'Please enter your email.';
        } elseif (mb_strlen($old['email']) > 150 || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($old['phone'] !== '') {
            if (mb_strlen($old['phone']) > 30 || !preg_match('/^[0-9+()\s.\-]{6,30}$/', $old['phone'])) {
                $errors['phone'] = 'Please enter a valid phone number, or leave it empty.';
            }
        }

        if (mb_strlen($old['message']) < 10) {
            $errors['message'] = 'Please write a short message (at least 10 characters).';
        } elseif (mb_strlen($old['message']) > 2000) {
            $errors['message'] = 'Message is too long (2000 characters at most).';
        }

        // 5) Save
        if (!$errors) {
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            try {
                // Rate limit: count this IP's enquiries in the last hour (prepared statement)
                $recent = (int)db_value(
                    'SELECT COUNT(*) FROM enquiries WHERE ip_address = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)',
                    [$ip]
                );

                if ($recent >= ENQUIRY_LIMIT_PER_HOUR) {
                    $formError = 'You have sent several enquiries already. Please wait a while, or call us on ' . CONTACT_PHONE . '.';
                } else {
                    $stmt = db()->prepare(
                        'INSERT INTO enquiries (name, email, phone, interest, message, ip_address)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $old['name'],
                        $old['email'],
                        $old['phone'] !== '' ? $old['phone'] : null,
                        $interestOptions[$old['interest']],   // readable label, e.g. "Elite plan"
                        $old['message'],
                        $ip,
                    ]);

                    // Post/Redirect/Get: a refresh must not send the enquiry twice
                    $_SESSION['contact_success'] = true;
                    redirect(url('contact.php'));
                }
            } catch (PDOException $ex) {
                error_log('Enquiry could not be saved: ' . $ex->getMessage());
                $formError = 'Sorry, something went wrong on our side. Please try again, or call us on ' . CONTACT_PHONE . '.';
            }
        }
    }

} elseif (!empty($_SESSION['contact_success'])) {
    // Back after the redirect: show the thank-you message once
    unset($_SESSION['contact_success']);
    $success = true;
}

// ---------- Page meta ----------
$pageTitle       = 'Contact & Free Trial | The Pit Gym';
$metaDescription = 'Book a free trial or ask a question. Visit The Pit Gym at ' . SITE_STREET . ', ' . SITE_CITY . ' or send us an enquiry and we will get back to you.';
$canonicalPath   = 'contact.php';
$currentPage     = 'contact';
$heroImage       = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1920&q=80';
$ogImage         = 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1200&h=630&q=80';
$preloadImage    = $heroImage;

$phoneLink  = 'tel:' . preg_replace('/[^0-9+]/', '', CONTACT_PHONE);
$mapsLink   = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(CONTACT_ADDRESS);

// JSON-LD: a contact page that points at the gym entity on Home
$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'ContactPage',
    '@id'         => abs_url('contact.php') . '#contact',
    'url'         => abs_url('contact.php'),
    'name'        => $pageTitle,
    'description' => $metaDescription,
    'about'       => ['@id' => abs_url('') . '#gym'],
]];

require __DIR__ . '/../includes/header.php';
?>

<!-- ============ PAGE BANNER ============ -->
<section class="hero page-hero" aria-labelledby="contact-banner-title">
  <img class="hero__bg" src="<?= e($heroImage) ?>" alt="Weights and training floor at <?= e(SITE_NAME) ?>" width="1920" height="1280" fetchpriority="high">
  <div class="container hero__content">
    <span class="eyebrow">Contact</span>
    <h1 id="contact-banner-title">Start with a <em>free trial</em></h1>
    <p class="lead">Tell us what you are after and we will get back to you. Or just walk in.</p>
  </div>
</section>

<!-- ============ FORM + DETAILS ============ -->
<section class="section" aria-labelledby="contact-title">
  <div class="container">
    <div class="split split--top">

      <!-- Form -->
      <div class="reveal">
        <span class="eyebrow">Send an enquiry</span>
        <h2 id="contact-title">How can we help?</h2>
        <hr class="gold-rule">

        <?php if ($success): ?>
          <div class="alert alert--success" role="status">Thank you! Your enquiry has been received. We will get back to you soon.</div>
        <?php endif; ?>

        <?php if ($formError !== ''): ?>
          <div class="alert alert--error" role="alert"><?= e($formError) ?></div>
        <?php elseif ($errors): ?>
          <div class="alert alert--error" role="alert">Please fix the highlighted fields and try again.</div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('contact.php')) ?>" novalidate>
          <?= csrf_field() ?>

          <!-- Honeypot: hidden from people, bots tend to fill it -->
          <div class="hp-field" aria-hidden="true">
             <label for="fax_number">Leave this field empty</label>
            <input type="text" id="fax_number" name="fax_number" tabindex="-1" autocomplete="off">
          </div>

          <div class="form-group">
            <label for="name">Your name</label>
            <input class="form-control" type="text" id="name" name="name" maxlength="100" required autocomplete="name"
                   value="<?= e($old['name']) ?>"
                   <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
            <?php if (isset($errors['name'])): ?><p class="form-error" id="name-error"><?= e($errors['name']) ?></p><?php endif; ?>
          </div>

          <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" maxlength="150" required autocomplete="email"
                   value="<?= e($old['email']) ?>"
                   <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
            <?php if (isset($errors['email'])): ?><p class="form-error" id="email-error"><?= e($errors['email']) ?></p><?php endif; ?>
          </div>

          <div class="form-group">
            <label for="phone">Phone <span class="text-muted">(optional)</span></label>
            <input class="form-control" type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel"
                   value="<?= e($old['phone']) ?>"
                   <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="phone-error"' : '' ?>>
            <?php if (isset($errors['phone'])): ?><p class="form-error" id="phone-error"><?= e($errors['phone']) ?></p><?php endif; ?>
          </div>

          <div class="form-group">
            <label for="interest">I am interested in</label>
            <select class="form-control" id="interest" name="interest">
              <?php foreach ($interestOptions as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $old['interest'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="message">Message</label>
            <textarea class="form-control" id="message" name="message" rows="5" maxlength="2000" required
                      <?= isset($errors['message']) ? 'aria-invalid="true" aria-describedby="message-error"' : '' ?>><?= e($old['message']) ?></textarea>
            <?php if (isset($errors['message'])): ?><p class="form-error" id="message-error"><?= e($errors['message']) ?></p><?php endif; ?>
          </div>

          <button class="btn btn--gold btn--block" type="submit">Book Free Trial</button>
        </form>
      </div>

      <!-- Details -->
      <aside class="contact-details reveal" data-delay="2" aria-labelledby="visit-title">
        <span class="eyebrow">Visit us</span>
        <h2 id="visit-title">Find the gym</h2>
        <hr class="gold-rule">

        <dl class="contact-list">
          <div>
            <dt>Address</dt>
            <dd><?= e(CONTACT_ADDRESS) ?><br><a class="link-arrow" href="<?= e($mapsLink) ?>" target="_blank" rel="noopener noreferrer">Get directions</a></dd>
          </div>
          <div>
            <dt>Opening hours</dt>
            <dd><?= e(SITE_HOURS_TEXT) ?></dd>
          </div>
          <div>
            <dt>Phone</dt>
            <dd><a href="<?= e($phoneLink) ?>"><?= e(CONTACT_PHONE) ?></a></dd>
          </div>
          <div>
            <dt>Email</dt>
            <dd><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></dd>
          </div>
        </dl>
      </aside>

    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>