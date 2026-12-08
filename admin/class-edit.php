<?php
/**
 * Admin: add or edit ONE class.
 *   /gym/admin/class-edit.php        => add a new class
 *   /gym/admin/class-edit.php?id=3   => edit class number 3
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php

const LEVELS = ['beginner', 'intermediate', 'advanced'];   // must match the ENUM in the database

// ---------- Which class? (0 = new) ----------
$id      = get_id();
$editing = $id > 0;
$current = null;
if ($editing) {
    $rows    = db_rows('SELECT * FROM classes WHERE id = ? LIMIT ?', [$id, 1]);
    $current = $rows[0] ?? null;
    if ($current === null) {
        flash_set('error', 'That class was not found.');
        redirect(admin_url('classes.php'));
    }
}

// Coaches for the dropdown
$trainers   = db_rows('SELECT id, name FROM trainers ORDER BY sort_order, id');
$trainerIds = array_map(static fn(array $t): int => (int)$t['id'], $trainers);

// ---------- Form values (start with the saved row, or empty defaults) ----------
$values = [
    'name'             => (string)($current['name'] ?? ''),
    'description'      => (string)($current['description'] ?? ''),
    'image'            => (string)($current['image'] ?? ''),
    'duration_minutes' => (string)($current['duration_minutes'] ?? '45'),
    'difficulty'       => (string)($current['difficulty'] ?? 'beginner'),
    'trainer_id'       => (string)($current['trainer_id'] ?? ''),
    'schedule'         => (string)($current['schedule'] ?? ''),
    'sort_order'       => (string)($current['sort_order'] ?? '0'),
    'is_featured'      => (int)($current['is_featured'] ?? 0),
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
        'name'             => post_line('name'),
        'description'      => post_text('description'),
        'image'            => post_line('image'),
        'duration_minutes' => post_line('duration_minutes'),
        'difficulty'       => post_line('difficulty'),
        'trainer_id'       => post_line('trainer_id'),
        'schedule'         => post_line('schedule'),
        'sort_order'       => post_line('sort_order'),
        'is_featured'      => post_flag('is_featured'),
    ];

    // 2) Validate every field
    if ($values['name'] === '') {
        $errors['name'] = 'Please enter a class name.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'The name must be 100 characters or fewer.';
    }

    if (mb_strlen($values['description']) < 10) {
        $errors['description'] = 'Please write at least 10 characters.';
    } elseif (mb_strlen($values['description']) > 2000) {
        $errors['description'] = 'The description must be 2000 characters or fewer.';
    }

    if ($values['image'] === '') {
        $errors['image'] = 'Please add a photo link.';
    } elseif (!valid_https_url($values['image'])) {
        $errors['image'] = 'The photo must be a full link that starts with https:// (max 255 characters).';
    }

    $duration = preg_match('/^\d{1,3}$/', $values['duration_minutes']) === 1 ? (int)$values['duration_minutes'] : 0;
    if ($duration < 5 || $duration > 300) {
        $errors['duration_minutes'] = 'Enter the length in minutes, from 5 to 300.';
    }

    if (!in_array($values['difficulty'], LEVELS, true)) {
        $errors['difficulty'] = 'Please choose a level from the list.';
    }

    $trainerId = null;                                  // empty = no coach
    if ($values['trainer_id'] !== '') {
        $candidate = preg_match('/^\d{1,9}$/', $values['trainer_id']) === 1 ? (int)$values['trainer_id'] : 0;
        if (!in_array($candidate, $trainerIds, true)) {
            $errors['trainer_id'] = 'Please choose a coach from the list.';
        } else {
            $trainerId = $candidate;
        }
    }

    if (mb_strlen($values['schedule']) > 150) {
        $errors['schedule'] = 'The schedule must be 150 characters or fewer.';
    }

    $sortOrder = preg_match('/^-?\d{1,5}$/', $values['sort_order']) === 1 ? (int)$values['sort_order'] : null;
    if ($sortOrder === null || $sortOrder < -1000 || $sortOrder > 1000) {
        $errors['sort_order'] = 'Enter a whole number from -1000 to 1000.';
    }

    // 3) Save
    if (!$errors) {
        if ($editing) {
            // The slug stays the same on purpose: links like classes.php#power-hour keep working.
            $n = db_run(
                'UPDATE classes
                    SET name = ?, description = ?, image = ?, duration_minutes = ?, difficulty = ?,
                        trainer_id = ?, schedule = ?, is_featured = ?, sort_order = ?
                  WHERE id = ?',
                [$values['name'], $values['description'], $values['image'], $duration, $values['difficulty'],
                 $trainerId, $values['schedule'], (int)$values['is_featured'], $sortOrder, $id]
            );
        } else {
            $slug = unique_slug('classes', make_slug($values['name']) ?: 'class');
            $n = db_run(
                'INSERT INTO classes (name, slug, description, image, duration_minutes, difficulty, trainer_id, schedule, is_featured, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$values['name'], $slug, $values['description'], $values['image'], $duration, $values['difficulty'],
                 $trainerId, $values['schedule'], (int)$values['is_featured'], $sortOrder]
            );
        }

        if ($n === null) {
            $errors['form'] = 'Could not save the class. Please try again.';
        } else {
            flash_set('success', 'Class "' . $values['name'] . '" was saved.');
            redirect(admin_url('classes.php'));         // Post/Redirect/Get
        }
    }
}

// ---------- Page ----------
$adminTitle = $editing ? 'Edit class' : 'Add class';
$adminPage  = 'classes';
$formAction = admin_url('class-edit.php') . ($editing ? '?id=' . $id : '');
require __DIR__ . '/../includes/admin_header.php';

/** Small helpers for the form below */
$err  = static fn(string $k): string => $errors[$k] ?? '';
$attr = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title"><?= $editing ? 'Edit class' : 'Add a class' ?></h1>
        <p class="admin-sub"><?= $editing ? 'Web address name (slug): ' . e((string)$current['slug']) . '. It never changes, so existing links keep working.' : 'The web address name (slug) is made from the class name.' ?></p>
      </div>
      <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('classes.php')) ?>">Back to classes</a>
    </div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert"><?= isset($errors['form']) ? e($errors['form']) : 'Please fix the fields marked below.' ?></div>
<?php endif; ?>

    <form class="admin-form" method="post" action="<?= e($formAction) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="name">Class name</label>
        <input class="form-control" type="text" id="name" name="name" maxlength="100" required value="<?= e($values['name']) ?>"<?= $attr('name') ?>>
<?php if ($err('name')): ?><p class="form-error" id="err-name"><?= e($err('name')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="description">Description</label>
        <textarea class="form-control" id="description" name="description" maxlength="2000" required<?= $attr('description') ?>><?= e($values['description']) ?></textarea>
<?php if ($err('description')): ?><p class="form-error" id="err-description"><?= e($err('description')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="image">Photo link</label>
        <input class="form-control" type="url" id="image" name="image" maxlength="255" required placeholder="https://..." value="<?= e($values['image']) ?>"<?= $attr('image') ?>>
        <p class="form-hint">A full link that starts with https:// (for example from Unsplash). The website shows this photo as it is.</p>
<?php if ($err('image')): ?><p class="form-error" id="err-image"><?= e($err('image')) ?></p><?php endif; ?>
      </div>

      <div class="admin-form__row admin-form__row--3">
        <div class="form-group">
          <label for="duration_minutes">Length (minutes)</label>
          <input class="form-control" type="number" id="duration_minutes" name="duration_minutes" min="5" max="300" step="1" required value="<?= e($values['duration_minutes']) ?>"<?= $attr('duration_minutes') ?>>
<?php if ($err('duration_minutes')): ?><p class="form-error" id="err-duration_minutes"><?= e($err('duration_minutes')) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="difficulty">Level</label>
          <select class="form-control" id="difficulty" name="difficulty"<?= $attr('difficulty') ?>>
<?php foreach (LEVELS as $level): ?>
            <option value="<?= e($level) ?>"<?= $values['difficulty'] === $level ? ' selected' : '' ?>><?= e(difficulty_label($level)) ?></option>
<?php endforeach; ?>
          </select>
<?php if ($err('difficulty')): ?><p class="form-error" id="err-difficulty"><?= e($err('difficulty')) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="trainer_id">Coach</label>
          <select class="form-control" id="trainer_id" name="trainer_id"<?= $attr('trainer_id') ?>>
            <option value="">No coach</option>
<?php foreach ($trainers as $t): ?>
            <option value="<?= (int)$t['id'] ?>"<?= $values['trainer_id'] === (string)$t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
<?php endforeach; ?>
          </select>
<?php if ($err('trainer_id')): ?><p class="form-error" id="err-trainer_id"><?= e($err('trainer_id')) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label for="schedule">Schedule (optional)</label>
        <input class="form-control" type="text" id="schedule" name="schedule" maxlength="150" placeholder="Mon, Wed, Fri at 6:30 AM" value="<?= e($values['schedule']) ?>"<?= $attr('schedule') ?>>
<?php if ($err('schedule')): ?><p class="form-error" id="err-schedule"><?= e($err('schedule')) ?></p><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="sort_order">Order on the website</label>
        <input class="form-control" type="number" id="sort_order" name="sort_order" min="-1000" max="1000" step="1" required value="<?= e($values['sort_order']) ?>"<?= $attr('sort_order') ?>>
        <p class="form-hint">Lowest number comes first.</p>
<?php if ($err('sort_order')): ?><p class="form-error" id="err-sort_order"><?= e($err('sort_order')) ?></p><?php endif; ?>
      </div>

      <fieldset class="admin-checks">
        <legend class="visually-hidden">Options</legend>
        <label class="check"><input type="checkbox" name="is_featured" value="1"<?= (int)$values['is_featured'] === 1 ? ' checked' : '' ?>> Featured (shown on the Home page)</label>
      </fieldset>

      <div class="admin-actions">
        <button type="submit" class="btn btn--gold"><?= $editing ? 'Save changes' : 'Add class' ?></button>
        <a class="btn btn--ghost" href="<?= e(admin_url('classes.php')) ?>">Cancel</a>
      </div>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>