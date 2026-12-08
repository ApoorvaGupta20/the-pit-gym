<?php
/**
 * Admin: trainers list (+ delete).
 * Add / edit happens on trainer-edit.php.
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
        flash_set('error', 'Only an admin can delete trainers.');
    } else {
        $name = (string)db_value('SELECT name FROM trainers WHERE id = ?', [$id]);
        $n    = db_run('DELETE FROM trainers WHERE id = ?', [$id]);   // the database sets that trainer's classes to "no coach"
        if ($n === null) {
            flash_set('error', 'Could not delete the trainer. Please try again.');
        } elseif ($n === 0) {
            flash_set('error', 'That trainer no longer exists.');
        } else {
            flash_set('success', 'Trainer "' . $name . '" was deleted.');
        }
    }
    redirect(admin_url('trainers.php'));                // Post/Redirect/Get
}

// ---------- Data ----------
$trainers = db_rows(
    'SELECT t.id, t.name, t.slug, t.title, t.image, t.is_featured, t.sort_order,
            (SELECT COUNT(*) FROM classes c WHERE c.trainer_id = t.id) AS class_count
       FROM trainers t
      ORDER BY t.sort_order, t.id'
);

$canDelete  = ($admin['role'] ?? '') === 'admin';
$adminTitle = 'Trainers';
$adminPage  = 'trainers';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title">Trainers</h1>
        <p class="admin-sub"><?= count($trainers) ?> in total. The order number decides where a trainer appears on the website (lowest first).</p>
      </div>
      <a class="btn btn--gold btn--sm" href="<?= e(admin_url('trainer-edit.php')) ?>">Add a trainer</a>
    </div>

<?php if (!$trainers): ?>
    <div class="alert alert--info">No trainers yet. Press "Add a trainer" to create the first one.</div>
<?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Photo</th>
            <th scope="col">Trainer</th>
            <th scope="col">Title</th>
            <th scope="col">Classes</th>
            <th scope="col">Featured</th>
            <th scope="col">Order</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($trainers as $t): $classCount = (int)$t['class_count']; ?>
          <tr>
            <td><img class="admin-thumb" src="<?= e($t['image']) ?>" alt="" width="64" height="48" loading="lazy"></td>
            <td><strong><?= e($t['name']) ?></strong><br><span class="text-muted"><?= e($t['slug']) ?></span></td>
            <td><?= e($t['title']) ?></td>
            <td><?= $classCount ?></td>
            <td><?= (int)$t['is_featured'] === 1 ? '<span class="pill pill--new">Featured</span>' : '<span class="text-muted">No</span>' ?></td>
            <td><?= (int)$t['sort_order'] ?></td>
            <td>
              <div class="admin-actions">
                <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('trainer-edit.php?id=' . (int)$t['id'])) ?>">Edit</a>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('trainers.php#' . $t['slug'])) ?>" target="_blank" rel="noopener">View</a>
<?php if ($canDelete): ?>
                <form method="post" action="<?= e(admin_url('trainers.php')) ?>" onsubmit="return confirm(<?= e(json_encode('Delete this trainer for good? ' . ($classCount > 0 ? $classCount . ' class(es) will stay but will have no coach. ' : '') . 'This cannot be undone.', JSON_HEX_APOS | JSON_HEX_QUOT)) ?>);">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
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