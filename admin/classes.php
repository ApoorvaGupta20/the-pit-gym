<?php
/**
 * Admin: classes list (+ delete).
 * Add / edit happens on class-edit.php (built in the next step).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php
$admin = current_admin();

// ---------- Delete (POST) BEFORE any HTML ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify()) {
        http_response_code(419);
        exit('Your session expired or the form token is invalid. Please go back, refresh the page and try again.');
    }

    $id = post_int('id') ?? 0;
    if (post_line('action') !== 'delete' || $id <= 0) {
        flash_set('error', 'Nothing was changed.');
    } elseif (($admin['role'] ?? '') !== 'admin') {     // editors can edit, but only admins can delete
        flash_set('error', 'Only an admin can delete classes.');
    } else {
        $name = (string)db_value('SELECT name FROM classes WHERE id = ?', [$id]);
        $n    = db_run('DELETE FROM classes WHERE id = ?', [$id]);
        if ($n === null) {
            flash_set('error', 'Could not delete the class. Please try again.');
        } elseif ($n === 0) {
            flash_set('error', 'That class no longer exists.');
        } else {
            flash_set('success', 'Class "' . $name . '" was deleted.');
        }
    }
    redirect(admin_url('classes.php'));                 // Post/Redirect/Get
}

// ---------- Data ----------
$classes = db_rows(
    'SELECT c.id, c.name, c.slug, c.image, c.duration_minutes, c.difficulty, c.is_featured, c.sort_order,
            t.name AS trainer_name
       FROM classes c
       LEFT JOIN trainers t ON t.id = c.trainer_id
      ORDER BY c.sort_order, c.id'
);

$canDelete  = ($admin['role'] ?? '') === 'admin';
$adminTitle = 'Classes';
$adminPage  = 'classes';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title">Classes</h1>
        <p class="admin-sub"><?= count($classes) ?> in total. The order number decides where a class appears on the website (lowest first).</p>
      </div>
      <a class="btn btn--gold btn--sm" href="<?= e(admin_url('class-edit.php')) ?>">Add a class</a>
    </div>

<?php if (!$classes): ?>
    <div class="alert alert--info">No classes yet. Press "Add a class" to create the first one.</div>
<?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Photo</th>
            <th scope="col">Class</th>
            <th scope="col">Level</th>
            <th scope="col">Length</th>
            <th scope="col">Coach</th>
            <th scope="col">Featured</th>
            <th scope="col">Order</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($classes as $c): ?>
          <tr>
            <td><img class="admin-thumb" src="<?= e($c['image']) ?>" alt="" width="64" height="48" loading="lazy"></td>
            <td><strong><?= e($c['name']) ?></strong><br><span class="text-muted"><?= e($c['slug']) ?></span></td>
            <td><?= e(difficulty_label((string)$c['difficulty'])) ?></td>
            <td><?= (int)$c['duration_minutes'] ?> min</td>
            <td><?= $c['trainer_name'] !== null ? e($c['trainer_name']) : '<span class="text-muted">None</span>' ?></td>
            <td><?= (int)$c['is_featured'] === 1 ? '<span class="pill pill--new">Featured</span>' : '<span class="text-muted">No</span>' ?></td>
            <td><?= (int)$c['sort_order'] ?></td>
            <td>
              <div class="admin-actions">
                <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('class-edit.php?id=' . (int)$c['id'])) ?>">Edit</a>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('classes.php#' . $c['slug'])) ?>" target="_blank" rel="noopener">View</a>
<?php if ($canDelete): ?>
                <form method="post" action="<?= e(admin_url('classes.php')) ?>" onsubmit="return confirm('Delete this class for good? This cannot be undone.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                </form>
<?php endif; ?>
              </div>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>