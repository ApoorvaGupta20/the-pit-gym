<?php
/**
 * Admin: membership plans list (+ delete).
 * Add / edit happens on plan-edit.php.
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
        flash_set('error', 'Only an admin can delete plans.');
    } else {
        $name = (string)db_value('SELECT name FROM plans WHERE id = ?', [$id]);
        $n    = db_run('DELETE FROM plans WHERE id = ?', [$id]);
        if ($n === null) {
            flash_set('error', 'Could not delete the plan. Please try again.');
        } elseif ($n === 0) {
            flash_set('error', 'That plan no longer exists.');
        } else {
            flash_set('success', 'Plan "' . $name . '" was deleted.');
        }
    }
    redirect(admin_url('plans.php'));                   // Post/Redirect/Get
}

// ---------- Data ----------
$plans = db_rows('SELECT id, name, slug, price, billing_period, features, is_popular, is_active, sort_order FROM plans ORDER BY sort_order, id');

$canDelete  = ($admin['role'] ?? '') === 'admin';
$adminTitle = 'Plans';
$adminPage  = 'plans';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title">Plans</h1>
        <p class="admin-sub"><?= count($plans) ?> in total. Hidden plans do not show on the website. The order number decides the order (lowest first).</p>
      </div>
      <a class="btn btn--gold btn--sm" href="<?= e(admin_url('plan-edit.php')) ?>">Add a plan</a>
    </div>

<?php if (!$plans): ?>
    <div class="alert alert--info">No plans yet. Press "Add a plan" to create the first one.</div>
<?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Plan</th>
            <th scope="col">Price</th>
            <th scope="col">Features</th>
            <th scope="col">Status</th>
            <th scope="col">Order</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($plans as $p): $isActive = (int)$p['is_active'] === 1; ?>
          <tr>
            <td><strong><?= e($p['name']) ?></strong><br><span class="text-muted"><?= e($p['slug']) ?></span></td>
            <td><?= e(money($p['price'])) ?> <span class="text-muted">/ <?= e($p['billing_period']) ?></span></td>
            <td><?= count(split_lines((string)$p['features'])) ?></td>
            <td>
              <?= $isActive ? '<span class="pill pill--read">Active</span>' : '<span class="pill pill--off">Hidden</span>' ?>
              <?= (int)$p['is_popular'] === 1 ? '<span class="pill pill--new">Most popular</span>' : '' ?>
            </td>
            <td><?= (int)$p['sort_order'] ?></td>
            <td>
              <div class="admin-actions">
                <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('plan-edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
<?php if ($isActive): ?>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('plans.php#' . $p['slug'])) ?>" target="_blank" rel="noopener">View</a>
<?php endif; ?>
<?php if ($canDelete): ?>
                <form method="post" action="<?= e(admin_url('plans.php')) ?>" onsubmit="return confirm('Delete this plan for good? This cannot be undone. (To only hide it from the website, use Edit and untick Show on the website.)');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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