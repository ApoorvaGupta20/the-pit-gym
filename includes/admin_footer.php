<?php
/**
 * Shared ADMIN footer: closes <main>, small footer line, closes <body>/<html>.
 * Include at the end of every admin page (see admin_header.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
?>
  </div>
</main>

<footer class="admin-foot">
  <div class="container">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> admin. Private area: do not share your login.</div>
</footer>
</body>
</html>