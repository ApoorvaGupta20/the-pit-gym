<?php
/**
 * Admin dashboard: key numbers + the latest enquiries.
 * URL: /gym/admin/index.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';       // starts the session (and loads auth.php)
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_helpers.php';

require_admin();                                       // not logged in => redirected to login.php

// ---------- Numbers for the cards (all prepared queries) ----------
$totalEnquiries  = (int)db_value('SELECT COUNT(*) FROM enquiries');
$unreadEnquiries = (int)db_value('SELECT COUNT(*) FROM enquiries WHERE is_read = ?', [0]);
$classCount      = (int)db_value('SELECT COUNT(*) FROM classes');
$trainerCount    = (int)db_value('SELECT COUNT(*) FROM trainers');
$planCount       = (int)db_value('SELECT COUNT(*) FROM plans WHERE is_active = ?', [1]);

// ---------- Latest 5 enquiries ----------
$latest = db_rows('SELECT id, name, email, interest, message, is_read, created_at FROM enquiries ORDER BY created_at DESC, id DESC LIMIT ?', [5]);

$adminTitle = 'Dashboard';
$adminPage  = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1 class="admin-title">Dashboard</h1>
    <p class="admin-sub">Welcome back, <?= e($admin['username'] ?? '') ?>. Here is where the gym stands today.</p>

    <section class="admin-stats" aria-label="Key numbers">
      <a class="admin-stat<?= $unreadEnquiries > 0 ? ' admin-stat--alert' : '' ?>" href="<?= e(admin_url($unreadEnquiries > 0 ? 'enquiries.php?show=unread' : 'enquiries.php')) ?>">
        <span class="admin-stat__num"><?= $totalEnquiries ?></span>
        <span class="admin-stat__label">Enquiries</span>
        <span class="admin-stat__hint"><?= $unreadEnquiries > 0 ? e((string)$unreadEnquiries) . ' unread' : 'All read' ?></span>
      </a>
      <a class="admin-stat" href="<?= e(admin_url('classes.php')) ?>">
        <span class="admin-stat__num"><?= $classCount ?></span>
        <span class="admin-stat__label">Classes</span>
      </a>
      <a class="admin-stat" href="<?= e(admin_url('trainers.php')) ?>">
        <span class="admin-stat__num"><?= $trainerCount ?></span>
        <span class="admin-stat__label">Trainers</span>
      </a>
      <a class="admin-stat" href="<?= e(admin_url('plans.php')) ?>">
        <span class="admin-stat__num"><?= $planCount ?></span>
        <span class="admin-stat__label">Active plans</span>
      </a>
    </section>

    <section class="admin-panel" aria-labelledby="latest-title">
      <h2 id="latest-title">Latest enquiries</h2>
<?php if (!$latest): ?>
      <p class="text-muted mb-0">No enquiries yet. They will appear here when someone uses the contact form.</p>
<?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th scope="col">Date</th><th scope="col">From</th><th scope="col">Interest</th><th scope="col">Message</th><th scope="col">Status</th></tr>
          </thead>
          <tbody>
<?php foreach ($latest as $row): ?>
            <tr>
              <td><?= e(date('d M Y, g:i A', (int)strtotime((string)$row['created_at']))) ?></td>
              <td><a href="<?= e(admin_url('enquiries.php#enquiry-' . (int)$row['id'])) ?>"><?= e($row['name']) ?></a><br><span class="text-muted"><?= e($row['email']) ?></span></td>
              <td><?= e($row['interest']) ?></td>
              <td><?= e(excerpt((string)$row['message'], 90)) ?></td>
              <td><?= (int)$row['is_read'] === 0 ? '<span class="pill pill--new">New</span>' : '<span class="pill pill--read">Read</span>' ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="mt-2 mb-0"><a class="link-arrow" href="<?= e(admin_url('enquiries.php')) ?>">Open the full inbox</a></p>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>