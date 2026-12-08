<?php
/**
 * Shared view/data helpers used by every public page.
 * All database access still goes through PDO prepared statements.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Run a prepared SELECT and return all rows. Integers are bound as INT (needed for LIMIT).
 * On failure it logs the error and returns [] so one broken query never takes the whole page down.
 *
 * @param array<int, int|float|string|null> $params
 * @return array<int, array<string, mixed>>
 */
function db_rows(string $sql, array $params = []): array
{
    try {
        $stmt = db()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $ex) {
        error_log('Query failed: ' . $ex->getMessage());
        return [];
    }
}

/** First column of the first row, or null. */
function db_value(string $sql, array $params = []): mixed
{
    $rows = db_rows($sql, $params);
    return $rows ? array_values($rows[0])[0] : null;
}

/** Absolute URL for canonical / Open Graph / sitemap: abs_url('about.php') */
function abs_url(string $path = ''): string
{
    return SITE_URL . url($path);
}

/** Star rating markup (the only helper that returns HTML — built from an int, so it is safe). */
function stars(int $rating, int $max = 5): string
{
    $rating = max(0, min($max, $rating));
    $html = '<span class="stars" role="img" aria-label="' . $rating . ' out of ' . $max . ' stars">';
    for ($i = 1; $i <= $max; $i++) {
        $html .= '<span class="star' . ($i <= $rating ? ' is-on' : '') . '" aria-hidden="true">★</span>';
    }
    return $html . '</span>';
}

/** Trim text to a readable length without cutting mid-word. */
function excerpt(string $text, int $max = 120): string
{
    $text = trim((string)preg_replace('/\s+/', ' ', $text));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $max * 0.6) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " ,.;:-") . '…';
}

/** Split a multi-line text column (e.g. plans.features) into a clean array. */
function split_lines(string $text): array
{
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn(string $l): bool => $l !== ''));
}

/** Pretty label for a difficulty ENUM value. */
function difficulty_label(string $difficulty): string
{
    return ucfirst($difficulty);
}

/** Main navigation: key => [label, path]. The key is matched against $currentPage in header.php. */
function nav_items(): array
{
    return [
        'home'         => ['Home',         ''],
        'about'        => ['About',        'about.php'],
        'classes'      => ['Classes',      'classes.php'],
        'trainers'     => ['Trainers',     'trainers.php'],
        'testimonials' => ['Testimonials', 'testimonials.php'],
                'plans'        => ['Plans',        'plans.php'],
        'faq'          => ['FAQ',          'faq.php'],
        'contact'      => ['Contact',      'contact.php'],
    ];
}

/** <script type="application/ld+json"> block. JSON_HEX_TAG stops a stray "</script>" in data breaking out. */
function json_ld(array $data): string
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
    );
    return '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>';
}