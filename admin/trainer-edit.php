<?php
/**
 * Admin: add or edit ONE trainer.
 *   /gym/admin/trainer-edit.php        => add a new trainer
 *   /gym/admin/trainer-edit.php?id=3   => edit trainer number 3
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php

// ---------- Which trainer? (0 = new) ----------
$id      = get_id();
$editing = $id > 0;
$current = null;
if ($editing) {
    $rows    = db_rows('SELECT * FROM trainers WHERE id = ? LIMIT ?', [$id, 1]);
    $current = $rows[0] ?? null;
    if ($current === null) {
        flash_set('error', 'That trainer was not found.');
        redirect(admin_url('trainers.php'));
    }
}

// ---------- Form values (start with the saved row, or empty defaults) ----------
$values = [
    'name'        => (string)($current['name'] ?? ''),
    'title'       => (string)($current['title'] ?? ''),
    'bio'         => (string)($current['bio'] ?? ''),
    'specialties' => (string)($current['specialties'] ?? ''),
    'image'       => (string)($current['image'] ?? ''),
    'instagram'   => (string)($current['instagram'] ?? ''),
    'sort_order'  => (string)($current['sort_order'] ?? '0'),
    'is_featured' => (int)($current['is_featured'] ?? 0),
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
        'name'        => post_line('name'),
        'title'       => post_line('title'),
        'bio'         => post_text('bio'),
        'specialties' => post_line('specialties'),
        'image'       => post_line('image'),
        'instagram'   => post_line('instagram'),
        'sort_order'  => post_line('sort_order'),
        'is_featured' => post_flag('is_featured'),
    ];

    // 2) Validate every field
    if ($values['name'] === '') {
        $errors['name'] = 'Please enter the trainer\'s name.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'The name must be 100 characters or fewer.';
    }

    if ($values['title'] === '') {
        $errors['title'] = 'Please enter a job title, for example "Head of Strength".';
    } elseif (mb_strlen($values['title']) > 120) {
        $errors['title'] = 'The title must be 120 characters or fewer.';
    }

    if (mb_strlen($values['bio']) < 20) {
        $errors['bio'] = 'Please write at least 20 characters.';
    } elseif (mb_strlen($values['bio']) > 2000) {
        $errors['bio'] = 'The bio must be 2000 characters or fewer.';
    }

    // Specialties: comma-separated list. Tidy it into "A, B, C".
    $tags = array_values(array_filter(array_map('trim', explode(',', $values['specialties'])), static fn(string $t): bool => $t !== ''));
    $tooLongTag = false;
    foreach ($tags as $tag) {
        if (mb_strlen($tag) > 40) {
            $tooLongTag = true;
        }
    }
    if (count($tags) > 8) {
        $errors['specialties'] = 'Use 8 specialties or fewer.';
    } elseif ($tooLongTag) {
        $errors['specialties'] = 'Each specialty must be 40 characters or fewer.';
    } else {
        $values['specialties'] = implode(', ', $tags);
        if (mb_strlen($values['specialties']) > 255) {
            $errors['specialties'] = 'The list is too long (max 255 characters).';
        }
    }

    if ($values['image'] === '') {
        $errors['image'] = 'Please add a photo link.';
    } elseif (!valid_https_url($values['image'])) {
        $errors['image'] = 'The photo must be a full link that starts with https:// (max 255 characters).';
    }

    // Instagram: optional. Stored as "@handle".
    $instagram = null;
    if ($values['instagram'] !== '') {
        $handle = ltrim($values['instagram'], '@');
        if (preg_match('/^[A-Za-z0-9._]{1,30}$/', $handle) !== 1) {
            $errors['instagram'] = 'Use only letters, numbers, dots and underscores (max 30), for example @marcus.vale';
        } else {
            $instagram           = '@' . $handle;
            $values['instagram'] = $instagram;
        }
    }

    $sortOrder = preg_match('/^-?\d{1,5}$/', $values['sort_order']) === 1 ? (int)$values['sort_order'] : null;
    if ($sortOrder === null || $sortOrder < -1000 || $sortOrder > 1000) {
        $errors['sort_order'] = 'Enter a whole number from -1000 to 1000.';
    }

    // 3) Save
    if (!$errors) {
        if ($editing) {
            // The slug stays the same on purpose: links like trainers.php#marcus-vale keep working.
            $n = db_run(
                'UPDATE trainers
                    SET name = ?, title = ?, bio = ?, specialties = ?, image = ?, instagram = ?, is_featured = ?, sort_order = ?
                  WHERE id = ?',
                [$values['name'], $values['title'], $values['bio'], $values['specialties'], $values['image'],
                 $instagram, (int)$values['is_featured'], $sortOrder, $id]
            );
        } else {
            $slug = unique_slug('trainers', make_slug($values['name']) ?: 'trainer');
            $n = db_run(
                'INSERT INTO trainers (name, slug, title, bio, specialties, image, instagram, is_featured, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$values['name'], $slug, $values['title'], $values['bio'], $values['specialties'], $values['image'],
                 $instagram, (int)$values['is_featured'], $sortOrder]
            );
        }

        if ($n === null) {
            $errors['form'] = 'Could not save the trainer. Please try again.';
        } else {
            flash_set('success', 'Trainer "' . $values['name'] . '" was saved.');
            redirect(admin_url('trainers.php'));        // Post/Redirect/Get
        }
    }
}

// ---------- Page ----------
$adminTitle = $editing ? 'Edit trainer' : 'Add trainer';
$adminPage  = 'trainers';
$formAction = admin_url('trainer-edit.php') . ($editing ? '?id=' . $id : '');
require __DIR__ . '/../includes/admin_header.php';

/** Small helpers for the form below */
$err  = static fn(string $k): string => $errors[$k] ?? '';
$attr = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title"><?= $editing ? 'Edit trainer' : 'Add a trainer' ?></h1>
        <p class="admin-sub"><?= $editing ? 'Web address name (slug): ' . e((string)$current['slug']) . '. It never changes, so existing links keep working.' : 'The web address name (slug) is made from the trainer\'s name.' ?></p>
      </div>
      <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('trainers.php')) ?>">Back to trainers</a>
    </div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert"><?= isset($errors['form']) ? e($errors['form']) : 'Please fix the fields marked below.' ?></div>
<?php endif; ?>

    <form class="admin-form" method="post" action="<?= e($formAction) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="admin-form__row admin-form__row--2">
        <div class="form-group">
          <label for="name">Name</label>
          <input class="form-control" type="text" id="name" name="name" maxlength="100" required value="<?= e($values['name']) ?>"<?= $attr('name') ?>>
<?php if ($err('name')): ?><p class="form-error" id="err-name"><?= e($err('name')) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="title">Job title</label>
          <input class="form-control" type="text" id="title" name="title" maxlength="120" required placeholder="Head of Strength" value="<?= e($values['title']) ?>"<?= $attr('title') ?>>
<?php if ($err('title')): ?><p class="form-error" id="err-title"><?= e($err('title')) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label for="bio">Bio</label>
        <textarea class="form-control" id="bio" name="bio" maxlength="2000" required<?= $attr('bio') ?>><?= e($values['bio']) ?></textarea>
<?php if ($err('bio')): ?><p class="form-error" id="err-bio"><?= e($err('bio')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="specialties">Specialties</label>
        <input class="form-control" type="text" id="specialties" name="specialties" maxlength="400" placeholder="Strength, Powerlifting, Mobility" value="<?= e($values['specialties']) ?>"<?= $attr('specialties') ?>>
        <p class="form-hint">Separate with commas. Up to 8. They show as small badges on the website.</p>
<?php if ($err('specialties')): ?><p class="form-error" id="err-specialties"><?= e($err('specialties')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="image">Photo link</label>
        <input class="form-control" type="url" id="image" name="image" maxlength="255" required placeholder="https://..." value="<?= e($values['image']) ?>"<?= $attr('image') ?>>
        <p class="form-hint">A full link that starts with https://. Use a real photo of this person, with their permission. The website shows it as it is.</p>
<?php if ($err('image')): ?><p class="form-error" id="err-image"><?= e($err('image')) ?></p><?php endif; ?>
      </div>

      <div class="admin-form__row admin-form__row--2">
        <div class="form-group">
          <label for="instagram">Instagram (optional)</label>
          <input class="form-control" type="text" id="instagram" name="instagram" maxlength="31" placeholder="@marcus.vale" value="<?= e($values['instagram']) ?>"<?= $attr('instagram') ?>>
<?php if ($err('instagram')): ?><p class="form-error" id="err-instagram"><?= e($err('instagram')) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="sort_order">Order on the website</label>
          <input class="form-control" type="number" id="sort_order" name="sort_order" min="-1000" max="1000" step="1" required value="<?= e($values['sort_order']) ?>"<?= $attr('sort_order') ?>>
          <p class="form-hint">Lowest number comes first.</p>
<?php if ($err('sort_order')): ?><p class="form-error" id="err-sort_order"><?= e($err('sort_order')) ?></p><?php endif; ?>
        </div>
      </div>

      <fieldset class="admin-checks">
        <legend class="visually-hidden">Options</legend>
        <label class="check"><input type="checkbox" name="is_featured" value="1"<?= (int)$values['is_featured'] === 1 ? ' checked' : '' ?>> Featured (shown on the Home page)</label>
      </fieldset>

      <div class="admin-actions">
        <button type="submit" class="btn btn--gold"><?= $editing ? 'Save changes' : 'Add trainer' ?></button>
        <a class="btn btn--ghost" href="<?= e(admin_url('trainers.php')) ?>">Cancel</a>
      </div>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>