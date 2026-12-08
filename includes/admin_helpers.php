<?php
/**
 * Helpers shared by the admin edit pages (Task 12).
 * Only for /admin pages. Load it AFTER config.php, db.php and csrf.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

// ---------- Writing to the database ----------

/**
 * Run an INSERT / UPDATE / DELETE as a prepared statement.
 * Returns the number of rows changed, or null if the query failed (the error is logged).
 *
 * @param array<int, int|float|string|null> $params
 */
function db_run(string $sql, array $params = []): ?int
{
    try {
        $stmt = db()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue($i + 1, $value, $type);
        }
        $stmt->execute();
        return $stmt->rowCount();
    } catch (Throwable $ex) {
        error_log('Admin write failed: ' . $ex->getMessage());
        return null;
    }
}

// ---------- Messages that survive one redirect (Post/Redirect/Get) ----------

/** Remember a message for the next page load. $type: success | error | info */
function flash_set(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

/** Return the saved message as an .alert box (and forget it), or '' if there is none. */
function flash_html(): string
{
    start_secure_session();
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
        return '';
    }
    $type = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
    $role = $type === 'error' ? 'alert' : 'status';
    return '<div class="alert alert--' . $type . '" role="' . $role . '">' . e((string)$flash['message']) . '</div>';
}

// ---------- Reading form fields safely ----------

/** One-line text from $_POST: arrays become '', spaces are collapsed. */
function post_line(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return trim((string)preg_replace('/\s+/u', ' ', str_replace("\0", '', $value)));
}

/** Multi-line text from $_POST (keeps line breaks): arrays become ''. */
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value);
    return trim($value);
}

/** Checkbox: 1 when ticked, else 0. */
function post_flag(string $key): int
{
    return (($_POST[$key] ?? '') === '1') ? 1 : 0;
}

/** Whole number from $_POST, or null when it is not a clean whole number. */
function post_int(string $key): ?int
{
    $value = post_line($key);
    return preg_match('/^-?\d{1,9}$/', $value) === 1 ? (int)$value : null;
}

/** An id from the URL (?id=5). Returns 0 when missing or not a positive whole number. */
function get_id(string $key = 'id'): int
{
    $value = $_GET[$key] ?? '';
    return (is_string($value) && preg_match('/^\d{1,9}$/', $value) === 1) ? (int)$value : 0;
}

// ---------- Slugs ----------

/** "Power Hour!" => "power-hour" (a-z, 0-9 and dashes only). */
function make_slug(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return substr(trim($text, '-'), 0, 80);
}

/** Make a slug that no other row in $table uses. $ignoreId is the row being edited. */
function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    if (!in_array($table, ['classes', 'trainers', 'plans'], true)) {   // table name cannot be a "?" parameter, so whitelist it
        throw new InvalidArgumentException('Unknown table.');
    }
    $base = $base !== '' ? $base : 'item';
    $slug = $base;
    for ($n = 2; $n < 200; $n++) {
        $taken = (int)db_value("SELECT COUNT(*) FROM `{$table}` WHERE slug = ? AND id <> ?", [$slug, $ignoreId]);
        if ($taken === 0) {
            break;
        }
        $slug = $base . '-' . $n;
    }
    return $slug;
}

// ---------- Validation ----------

/** True for a clean https:// link (used for class and trainer photos, which the public pages print as-is). */
function valid_https_url(string $value): bool
{
    return strlen($value) <= 255
        && preg_match('#^https://[^\s<>"\']+$#i', $value) === 1
        && filter_var($value, FILTER_VALIDATE_URL) !== false;
}