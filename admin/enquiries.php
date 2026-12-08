<?php
/**
 * Admin: enquiries inbox (messages from the Contact form).
 * URL: /gym/admin/enquiries.php            (all)
 *      /gym/admin/enquiries.php?show=unread (only unread)
 * Actions (each one is a POST form with a CSRF token): mark read, mark unread, mark all read, delete.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php
$admin = current_admin();

// ---------- Which list? (whitelist: anything unknown means "all") ----------
$showParam = $_GET['show'] ?? '';
$show      = ($showParam === 'unread') ? 'unread' : 'all';
$listUrl   = admin_url('enquiries.php') . ($show === 'unread' ? '?show=unread' : '');

// ---------- Handle an action (POST) BEFORE any HTML ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify()) {
        http_response_code(419);
        exit('Your session expired or the form token is invalid. Please go back, refresh the page and try again.');
    }

    // Keep the same filter after the action (whitelisted again, never trusted)
    $backShow = (($_POST['show'] ?? '') === 'unread') ? 'unread' : 'all';
    $backUrl  = admin_url('enquiries.php') . ($backShow === 'unread' ? '?show=unread' : '');

    $action = post_line('action');
    $id     = post_int('id') ?? 0;

    if ($action === 'read' && $id > 0) {
        $n = db_run('UPDATE enquiries SET is_read = ? WHERE id = ?', [1, $id]);
        flash_set($n === null ? 'error' : 'success', $n === null ? 'Could not update the enquiry. Please try again.' : 'Marked as read.');
    } elseif ($action === 'unread' && $id > 0) {
        $n = db_run('UPDATE enquiries SET is_read = ? WHERE id = ?', [0, $id]);
        flash_set($n === null ? 'error' : 'success', $n === null ? 'Could not update the enquiry. Please try again.' : 'Marked as unread.');
    } elseif ($action === 'read_all') {
        $n = db_run('UPDATE enquiries SET is_read = ? WHERE is_read = ?', [1, 0]);
        flash_set($n === null ? 'error' : 'success', $n === null ? 'Could not update the enquiries. Please try again.' : 'All enquiries marked as read.');
    } elseif ($action === 'delete' && $id > 0) {
        if (($admin['role'] ?? '') !== 'admin') {      // editors can read, but only admins can delete
            flash_set('error', 'Only an admin can delete enquiries.');
        } else {
            $n = db_run('DELETE FROM enquiries WHERE id = ?', [$id]);
            flash_set($n === null ? 'error' : 'success', $n === null ? 'Could not delete the enquiry. Please try again.' : 'Enquiry deleted.');
        }
    } else {
        flash_set('error', 'Nothing was changed.');
    }
    redirect($backUrl);                                 // Post/Redirect/Get: refreshing the page will not repeat the action
}

// ---------- Data ----------
$totalCount  = (int)db_value('SELECT COUNT(*) FROM enquiries');
$unreadCount = (int)db_value('SELECT COUNT(*) FROM enquiries WHERE is_read = ?', [0]);

$sql = 'SELECT id, name, email, phone, interest, message, is_read, created_at FROM enquiries';
$params = [];
if ($show === 'unread') {
    $sql .= ' WHERE is_read = ?';
    $params[] = 0;
}
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT ?';
$params[] = 100;
$rows = db_rows($sql, $params);

$canDelete  = ($admin['role'] ?? '') === 'admin';
$adminTitle = 'Enquiries';
$adminPage  = 'enquiries';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="admin-head">
      <div>
        <h1 class="admin-title">Enquiries</h1>
        <p class="admin-sub"><?= $totalCount ?> in total, <?= $unreadCount ?> unread.</p>
      </div>
<?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= e(admin_url('enquiries.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <input type="hidden" name="show" value="<?= e($show) ?>">
        <button type="submit" class="btn btn--ghost btn--sm">Mark all as read</button>
      </form>
<?php endif; ?>
    </div>

    <nav class="filter" aria-label="Filter enquiries">
      <a class="chip" href="<?= e(admin_url('enquiries.php')) ?>"<?= $show === 'all' ? ' aria-current="true"' : '' ?>>All (<?= $totalCount ?>)</a>
      <a class="chip" href="<?= e(admin_url('enquiries.php?show=unread')) ?>"<?= $show === 'unread' ? ' aria-current="true"' : '' ?>>Unread (<?= $unreadCount ?>)</a>
    </nav>

<?php if (!$rows): ?>
    <div class="alert alert--info"><?= $show === 'unread' ? 'No unread enquiries. You are all caught up.' : 'No enquiries yet. They will appear here when someone uses the contact form.' ?></div>
<?php else: ?>
<?php foreach ($rows as $row): $isNew = (int)$row['is_read'] === 0; ?>
    <article class="enq<?= $isNew ? ' enq--new' : '' ?>" id="enquiry-<?= (int)$row['id'] ?>">
      <div class="enq__top">
        <div>
          <h2 class="enq__name"><?= e($row['name']) ?></h2>
          <p class="enq__meta">
            <a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a>
<?php if (!empty($row['phone'])): ?>
            &middot; <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$row['phone'])) ?>"><?= e($row['phone']) ?></a>
<?php endif; ?>
          </p>
        </div>
        <?= $isNew ? '<span class="pill pill--new">New</span>' : '<span class="pill pill--read">Read</span>' ?>
      </div>

      <p class="enq__meta"><?= e(date('d M Y, g:i A', (int)strtotime((string)$row['created_at']))) ?> &middot; Interested in: <strong><?= e($row['interest']) ?></strong></p>
      <p class="enq__msg"><?= nl2br(e($row['message'])) ?></p>

      <div class="admin-actions">
        <form method="post" action="<?= e(admin_url('enquiries.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <input type="hidden" name="show" value="<?= e($show) ?>">
          <input type="hidden" name="action" value="<?= $isNew ? 'read' : 'unread' ?>">
          <button type="submit" class="btn btn--ghost btn--sm"><?= $isNew ? 'Mark as read' : 'Mark as unread' ?></button>
        </form>
<?php if ($canDelete): ?>
        <form method="post" action="<?= e(admin_url('enquiries.php')) ?>" onsubmit="return confirm('Delete this enquiry for good? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <input type="hidden" name="show" value="<?= e($show) ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn--danger btn--sm">Delete</button>
        </form>
<?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
<?php if (count($rows) >= 100): ?>
    <p class="text-muted">Showing the latest 100 enquiries.</p>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>