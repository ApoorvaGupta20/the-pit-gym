<?php
/**
 * Admin: add or edit ONE membership plan.
 *   /gym/admin/plan-edit.php        => add a new plan
 *   /gym/admin/plan-edit.php?id=3   => edit plan number 3
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php

// ---------- Which plan? (0 = new) ----------
$id      = get_id();
$editing = $id > 0;
$current = null;
if ($editing) {
    $rows    = db_rows('SELECT * FROM plans WHERE id = ? LIMIT ?', [$id, 1]);
    $current = $rows[0] ?? null;
    if ($current === null) {
        flash_set('error', 'That plan was not found.');
        redirect(admin_url('plans.php'));
    }
}

// Billing periods you can choose. If the saved plan has another value, it stays selectable.
$periods = ['month', 'quarter', 'year'];
$savedPeriod = (string)($current['billing_period'] ?? 'month');
if (!in_array($savedPeriod, $periods, true)) {
    $periods[] = $savedPeriod;
}

// ---------- Form values (start with the saved row, or empty defaults) ----------
$values = [
    'name'           => (string)($current['name'] ?? ''),
    'tagline'        => (string)($current['tagline'] ?? ''),
    'price'          => $current !== null ? number_format((float)$current['price'], 2, '.', '') : '',
    'billing_period' => $savedPeriod,
    'features'       => $current !== null ? implode("\n", split_lines((string)$current['features'])) : '',
    'sort_order'     => (string)($current['sort_order'] ?? '0'),
    'is_popular'     => (int)($current['is_popular'] ?? 0),
    'is_active'      => $current !== null ? (int)$current['is_active'] : 1,
];
$errors = [];

// ---------- Save (POST) BEFORE any HTML ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify()) {
        http_response_code(419);
        exit('Your session expired or the form token is invalid. Please go back, refresh the page and try again.');
    }

    // 1) Read (arrays become '' so nothing crashes)
    $values = [
        'name'           => post_line('name'),
        'tagline'        => post_line('tagline'),
        'price'          => post_line('price'),
        'billing_period' => post_line('billing_period'),
        'features'       => post_text('features'),
        'sort_order'     => post_line('sort_order'),
        'is_popular'     => post_flag('is_popular'),
        'is_active'      => post_flag('is_active'),
    ];

    // 2) Validate every field
    if ($values['name'] === '') {
        $errors['name'] = 'Please enter a plan name.';
    } elseif (mb_strlen($values['name']) > 80) {
        $errors['name'] = 'The name must be 80 characters or fewer.';
    }

    if (mb_strlen($values['tagline']) > 160) {
        $errors['tagline'] = 'The tagline must be 160 characters or fewer.';
    }

    // Price: digits with an optional decimal part (commas are ignored), 0 to 9,999,999.99
    $priceText = str_replace(',', '', $values['price']);
    $price     = null;
    if (preg_match('/^\d{1,7}(\.\d{1,2})?$/', $priceText) === 1) {
        $price = number_format((float)$priceText, 2, '.', '');
    } else {
        $errors['price'] = 'Enter the price as a number, for example 8999 or 8999.50.';
    }

    if (!in_array($values['billing_period'], $periods, true)) {
        $errors['billing_period'] = 'Please choose a billing period from the list.';
    }

    // Features: one per line, tidy blank lines
    $featureLines = split_lines($values['features']);
    $badLine      = false;
    foreach ($featureLines as $line) {
        if (mb_strlen($line) > 120) {
            $badLine = true;
        }
    }
    if (!$featureLines) {
        $errors['features'] = 'Add at least one feature (one per line).';
    } elseif (count($featureLines) > 15) {
        $errors['features'] = 'Use 15 features or fewer.';
    } elseif ($badLine) {
        $errors['features'] = 'Each feature line must be 120 characters or fewer.';
    } else {
        $values['features'] = implode("\n", $featureLines);
    }

    $sortOrder = preg_match('/^-?\d{1,5}$/', $values['sort_order']) === 1 ? (int)$values['sort_order'] : null;
    if ($sortOrder === null || $sortOrder < -1000 || $sortOrder > 1000) {
        $errors['sort_order'] = 'Enter a whole number from -1000 to 1000.';
    }

    // 3) Save (a transaction, because "Most popular" can only belong to one plan)
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            if ($editing) {
                // The slug stays the same on purpose: links like plans.php#elite and ?interest=elite keep working.
                $n = db_run(
                    'UPDATE plans
                        SET name = ?, tagline = ?, price = ?, billing_period = ?, features = ?, is_popular = ?, is_active = ?, sort_order = ?
                      WHERE id = ?',
                    [$values['name'], $values['tagline'], $price, $values['billing_period'], $values['features'],
                     (int)$values['is_popular'], (int)$values['is_active'], $sortOrder, $id]
                );
                $savedId = $id;
            } else {
                $slug = unique_slug('plans', make_slug($values['name']) ?: 'plan');
                $n = db_run(
                    'INSERT INTO plans (name, slug, tagline, price, billing_period, features, is_popular, is_active, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$values['name'], $slug, $values['tagline'], $price, $values['billing_period'], $values['features'],
                     (int)$values['is_popular'], (int)$values['is_active'], $sortOrder]
                );
                $savedId = (int)$pdo->lastInsertId();
            }

            if ($n !== null && (int)$values['is_popular'] === 1) {
                $n = db_run('UPDATE plans SET is_popular = ? WHERE id <> ?', [0, $savedId]);   // only one "Most popular"
            }

            if ($n === null) {
                $pdo->rollBack();
            } else {
                $pdo->commit();
            }
        } catch (Throwable $ex) {
            error_log('Plan save failed: ' . $ex->getMessage());
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $n = null;
        }

        if ($n === null) {
            $errors['form'] = 'Could not save the plan. Please try again.';
        } else {
            flash_set('success', 'Plan "' . $values['name'] . '" was saved.');
            redirect(admin_url('plans.php'));           // Post/Redirect/Get
        }
    }
}

// ---------- Page ----------
$adminTitle = $editing ? 'Edit plan' : 'Add plan';
$adminPage  = 'plans';
$formAction = admin_url('plan-edit.php') . ($editing ? '?id=' . $id : '');
require __DIR__ . '/../includes/admin_header.php';

/** Small helpers for the form below */
$err  = static fn(string $k): string => $errors[$k] ?? '';
$attr = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title"><?= $editing ? 'Edit plan' : 'Add a plan' ?></h1>
        <p class="admin-sub"><?= $editing ? 'Web address name (slug): ' . e((string)$current['slug']) . '. It never changes, so existing links keep working.' : 'The web address name (slug) is made from the plan name.' ?></p>
      </div>
      <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('plans.php')) ?>">Back to plans</a>
    </div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert"><?= isset($errors['form']) ? e($errors['form']) : 'Please fix the fields marked below.' ?></div>
<?php endif; ?>

    <form class="admin-form" method="post" action="<?= e($formAction) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="name">Plan name</label>
        <input class="form-control" type="text" id="name" name="name" maxlength="80" required value="<?= e($values['name']) ?>"<?= $attr('name') ?>>
<?php if ($err('name')): ?><p class="form-error" id="err-name"><?= e($err('name')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="tagline">Tagline (optional)</label>
        <input class="form-control" type="text" id="tagline" name="tagline" maxlength="160" placeholder="Everything you need to start strong" value="<?= e($values['tagline']) ?>"<?= $attr('tagline') ?>>
<?php if ($err('tagline')): ?><p class="form-error" id="err-tagline"><?= e($err('tagline')) ?></p><?php endif; ?>
      </div>

      <div class="admin-form__row admin-form__row--2">
        <div class="form-group">
          <label for="price">Price (<?= e(SITE_CURRENCY) ?>)</label>
          <input class="form-control" type="text" inputmode="decimal" id="price" name="price" maxlength="12" required placeholder="8999" value="<?= e($values['price']) ?>"<?= $attr('price') ?>>
<?php if ($err('price')): ?><p class="form-error" id="err-price"><?= e($err('price')) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="billing_period">Billed every</label>
          <select class="form-control" id="billing_period" name="billing_period"<?= $attr('billing_period') ?>>
<?php foreach ($periods as $period): ?>
            <option value="<?= e($period) ?>"<?= $values['billing_period'] === $period ? ' selected' : '' ?>><?= e(ucfirst($period)) ?></option>
<?php endforeach; ?>
          </select>
<?php if ($err('billing_period')): ?><p class="form-error" id="err-billing_period"><?= e($err('billing_period')) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label for="features">Features</label>
        <textarea class="form-control" id="features" name="features" required<?= $attr('features') ?>><?= e($values['features']) ?></textarea>
        <p class="form-hint">One feature per line, up to 15. The Home page shows the first 3 and the Plans page shows all of them.</p>
<?php if ($err('features')): ?><p class="form-error" id="err-features"><?= e($err('features')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="sort_order">Order on the website</label>
        <input class="form-control" type="number" id="sort_order" name="sort_order" min="-1000" max="1000" step="1" required value="<?= e($values['sort_order']) ?>"<?= $attr('sort_order') ?>>
        <p class="form-hint">Lowest number comes first.</p>
<?php if ($err('sort_order')): ?><p class="form-error" id="err-sort_order"><?= e($err('sort_order')) ?></p><?php endif; ?>
      </div>

      <fieldset class="admin-checks">
        <legend class="visually-hidden">Options</legend>
        <label class="check"><input type="checkbox" name="is_active" value="1"<?= (int)$values['is_active'] === 1 ? ' checked' : '' ?>> Show on the website (untick to hide it)</label>
        <label class="check"><input type="checkbox" name="is_popular" value="1"<?= (int)$values['is_popular'] === 1 ? ' checked' : '' ?>> Mark as "Most popular" (removes the badge from every other plan)</label>
      </fieldset>

      <div class="admin-actions">
        <button type="submit" class="btn btn--gold"><?= $editing ? 'Save changes' : 'Add plan' ?></button>
        <a class="btn btn--ghost" href="<?= e(admin_url('plans.php')) ?>">Cancel</a>
      </div>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>