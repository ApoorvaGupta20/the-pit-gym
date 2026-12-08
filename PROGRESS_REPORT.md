# The Pit Gym — Progress Report

_Last updated: **Task 12 complete** (admin: enquiries inbox, classes, trainers, plans). Next up: **Task 13 — Final QA + 404 page**. Current look: deep green + cream + terracotta orange, Archivo + Outfit (see sections 6 and 7)._

---

## 0. READ THIS FIRST (instructions for a new Claude chat)

You are continuing a website build. The user attaches (1) the latest project ZIP and (2) this file. Read the whole ZIP before writing anything, then wait for / act on the user's "next".

**How the user works**
- They build on **Windows + XAMPP** at `C:\xampp\htdocs\gym\` (Apache 2.4, PHP 8.4, MySQL/MariaDB, phpMyAdmin). URL base: `http://localhost/gym/public/`.
- They write in English/Hinglish. Keep replies plain, short sentences, no jargon without explanation.
- **ONE task per response, then wait for the user to say "next".** Do not start the next task early.
- For each task the user wants a **manual step-by-step walkthrough**, one step per message, each step saying: which file to open/create and its exact folder, the **complete file contents** (never snippets or placeholders), **what the code does and why** (explain it, they asked for this explicitly), and a **check it worked** step. They reply "next" / "stepN" to continue.
- **After every task**, also deliver: (a) full files, (b) folder structure, (c) XAMPP test steps, (d) updated PROGRESS_REPORT.md, (e) a ZIP of the whole project. The user also likes the report pasted in chat as a code block.
- Debugging: the user pastes an error or screenshot. Reply with the cause in 2–3 lines, then the **full fixed file**.
- The user cannot easily use Chrome DevTools device mode. For mobile checks they can use a temporary `public/mobile.html` (a 390px-wide `<iframe>` with buttons for each page (Home / About / Classes / Trainers / Testimonials, plus one per new page) and for widths 360 / 390 / 768; add a button for each new page); it is NOT part of the project, delete after use.
- Common user mistake to watch for: saving a file one folder too deep (e.g. `gym\public\public\index.php`). The symptom is Apache showing "Index of /gym/public". Ask them to check the folder.
- Never mix files from other versions of this project (an earlier abandoned variant used `functions.php`, `GYM_CURRENCY`, `render_stars()`; the current project uses `helpers.php`, `SITE_CURRENCY`, `stars()`).
- **Look & feel (user decision, Task 3): deep green + cream + terracotta orange, fonts Archivo (headings) + Outfit (body).** The CSS variable is still named `--gold` but its value is now orange (`#d26539`; `--gold-light #ee9467` for small accent text). The original black/gold brief in section 1 is superseded for colours and fonts only. Do NOT revert it.
- This is a **sample/portfolio project, not client work** (user statement, Task 6). Placeholder content is fine, but never present stock photos as real members.
- At the start of a new chat the user uploads their whole live `gym` folder as a ZIP plus this report. Their files use Windows (CRLF) line endings and some have no final newline; that is harmless. Use `diff --strip-trailing-cr` to find real changes.
- Sandbox has no real browser, so layout and overflow risks must be reasoned from the CSS, then confirmed by the user in the phone preview.

**Test method Claude used (no MySQL in the sandbox):** copy the project to a temp dir, replace `includes/db.php` with a PDO **SQLite** shim, load the seed INSERTs from `database/schema.sql` into SQLite (replace `\n` escapes with real newlines), run `php -S`, then screenshot with Chrome/Playwright at 1440px and 390px. The real MySQL run is confirmed by the user in XAMPP. Sandbox has no internet, so Google Fonts and Unsplash photos don't load there; that is expected.

**Better test method (used in Task 3):** real MariaDB works in the sandbox: `apt-get install -y mariadb-server php-mysql php-mbstring` (`excerpt()` needs mbstring), then in ONE command (background processes die when a tool call ends) start `mariadbd --user=mysql --socket=/run/mysqld/mysqld.sock --bind-address=127.0.0.1 &`, wait, import `database/schema.sql`, run `ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('')` so the passwordless root in config.php works, start `php -S 127.0.0.1:PORT -t <project> &`, `curl` the pages and check status, PHP errors, one `<h1>`, alt text, CTA count, JSON-LD.

---

## 1. Original project brief (verbatim from the user — keep following it)

Build a luxury gym website "The Pit Gym" using HTML, CSS, vanilla JS, PHP + MySQL, running on XAMPP (C:\xampp\htdocs\gym\). PHP 8, no frameworks/composer. Complete runnable files every time — no snippets, no placeholders.

STRUCTURE: /public (pages), /admin (portal), /includes (db, auth, csrf, header, footer).

SECURITY: PDO prepared statements only | password_hash/verify | CSRF token on EVERY form | role check on /admin (redirect if not logged in) | session_regenerate_id on login | auto-logout after 30 min idle | rate limit: 5 login attempts/IP/10min.

SEO: unique title + meta description per page, semantic HTML5, Open Graph tags, JSON-LD Gym schema on home + FAQ schema, alt text, sitemap.xml, robots.txt (disallow /admin, /includes).

DESIGN: dark luxury (bg `#0d0d0d`, gold `#c9a227`), Bebas Neue headlines + Inter body, cinematic full-width images, whitespace, one CTA per screen ("Book Free Trial"), mobile-first, subtle scroll animations.

> **UPDATE (user decision, Task 3):** colours and fonts are now **deep green + cream + terracotta orange, Archivo + Outfit** (sections 6 and 7). The rest of the DESIGN line still applies. Do NOT revert to black/gold.

FEATURES — build in this exact order, ONE task per response, wait for my "next":
1. DB schema + config.php + csrf/auth helpers + base CSS design system
2. Home (hero, featured classes, trainer preview, testimonial strip, pricing teaser)
3. About  4. Classes (cards: name, image, duration, difficulty, trainer)
5. Trainers  6. Testimonials (member reviews, star ratings)
7. Pricing (3 membership tiers with features + CTA)  8. Contact (form → DB)
9. FAQ  10. SEO files (sitemap.xml, robots.txt, meta pass)
11. Admin login + dashboard (enquiries count, class count)
12. Admin: edit classes, trainers, pricing plans + view enquiries inbox
13. Final QA + 404 page

DB tables: admin_users, classes, trainers, testimonials, plans, enquiries. Seed data for all included.

AFTER EVERY TASK: (a) full files, (b) folder structure, (c) XAMPP test steps, (d) updated PROGRESS_REPORT.md, (e) ZIP everything.

PROGRESS_REPORT.md tracks: task checklist, schema, file tree, decisions, issues.

Debugging: I paste errors — explain cause in 2-3 lines, then full fixed file.

---

## 2. Task checklist
- [x] 1. DB schema + config.php + csrf/auth helpers + base CSS design system
- [x] 2. Home (hero, featured classes, trainer preview, testimonial strip, pricing teaser) + header.php / footer.php
- [x] 3. About (`public/about.php`)
- [x] 4. Classes (`public/classes.php`)
- [x] 5. Trainers (`public/trainers.php`)
- [x] 6. Testimonials (`public/testimonials.php`), incl. before/after "transformation" cards (user addition)
- [x] 7. Plans (`public/plans.php`; the user renamed "Pricing" to "Plans" everywhere: file, nav label, nav key)
- [x] 8. Contact (`public/contact.php`; form → `enquiries` table)
- [x] 9. FAQ (`public/faq.php`)
- [x] 10. SEO files (`public/robots.txt`, `public/sitemap.xml`, meta pass)
- [x] 11. Admin login + dashboard (`admin/login.php`, `index.php`, `logout.php`, `includes/admin_header.php` + `admin_footer.php`, `public/assets/css/admin.css`)
- [x] 12. Admin: edit classes, trainers, plans + enquiries inbox (`admin/enquiries.php`, `classes.php` + `class-edit.php`, `trainers.php` + `trainer-edit.php`, `plans.php` + `plan-edit.php`, `includes/admin_helpers.php`)
- [ ] 13. Final QA + 404 page

---

## 3. Database schema (`pit_gym`, utf8mb4, InnoDB)
| Table | Key columns |
|---|---|
| admin_users | id, username (unique), email (unique), password_hash, role (admin/editor), last_login |
| trainers | id, name, slug (unique), title, bio, specialties, image, instagram, is_featured, sort_order |
| classes | id, name, slug (unique), description, image, duration_minutes, difficulty (beginner/intermediate/advanced), trainer_id → trainers.id (SET NULL), schedule, is_featured, sort_order |
| testimonials | id, member_name, member_title, review, rating (1–5 CHECK), **before_image, after_image (nullable; a file name in `public/assets/img/transformations/` or a full https link), result_note (text, '' = none)**, is_featured, is_approved |
| plans | id, name, slug (unique), tagline, price, billing_period, features (one per line), is_popular, is_active, sort_order |
| enquiries | id, name, email, phone, interest, message, ip_address, is_read, created_at |
| login_attempts | id, ip_address, username, attempted_at — added for rate limiting |

Seed: 1 admin, 4 trainers (3 featured: Marcus Vale, Sienna Cross, Rafael Okoye), 6 classes (3 featured), 6 testimonials (4 featured; 3 have a sample `result_note` and no photos), 3 plans (Essential ₹4,999 / Elite ₹8,999 popular / Black ₹15,999), 2 enquiries. Full schema + seed in `database/schema.sql`. **Live-DB upgrade used in Task 6** (so existing data is kept): `ALTER TABLE testimonials ADD COLUMN before_image VARCHAR(255) NULL DEFAULT NULL AFTER rating, ADD COLUMN after_image VARCHAR(255) NULL DEFAULT NULL AFTER before_image, ADD COLUMN result_note VARCHAR(120) NOT NULL DEFAULT '' AFTER after_image;` plus three `UPDATE ... SET result_note` rows for Aarav Mehta, Daniel Roberts, Rohan Kapoor.

---

## 4. File tree (current)
```
gym/
├── PROGRESS_REPORT.md
├── index.php                  (redirects to /public/)
├── admin/
│   ├── login.php              admin login form (Task 11)
│   ├── index.php              dashboard: 4 counts + latest 5 enquiries (Task 11)
│   ├── logout.php             POST + CSRF logout (Task 11)
│   ├── enquiries.php          inbox: mark read/unread/all, delete (Task 12)
│   ├── classes.php            list + delete (Task 12)
│   ├── class-edit.php         add / edit one class (Task 12)
│   ├── trainers.php           list + delete (Task 12)
│   ├── trainer-edit.php       add / edit one trainer (Task 12)
│   ├── plans.php              list + delete (Task 12)
│   ├── plan-edit.php          add / edit one plan (Task 12)
│   └── .gitkeep
├── database/
│   ├── .htaccess              (deny web access)
│   └── schema.sql
├── includes/
│   ├── .htaccess              (deny web access)
│   ├── config.php             constants, security headers, e(), url(), asset(), admin_url(), redirect(), money()
│   ├── db.php                 db() PDO singleton (exceptions, native prepares, FETCH_ASSOC)
│   ├── auth.php               hardened sessions, login, rate limit, require_admin()
│   ├── csrf.php               csrf_token(), csrf_field(), csrf_verify(); starts session on include
│   ├── helpers.php            db_rows(), db_value(), abs_url(), stars(), excerpt(), split_lines(), difficulty_label(), nav_items(), json_ld()
│   ├── header.php             <head> SEO/OG/fonts + site header/nav; opens <main id="main">
│   ├── footer.php             closes <main>; site footer; closes </body></html>
│   ├── admin_helpers.php      db_run(), flash_set()/flash_html(), post_line/post_text/post_flag/post_int(), get_id(), make_slug(), unique_slug(), valid_https_url() (Task 12)
│   ├── admin_header.php       ADMIN <head> (noindex, style.css + admin.css) + top bar + menu (Dashboard, Enquiries, Classes, Trainers, Plans) + Log out form; opens <main><div.container> and prints the flash message (Task 11, updated Task 12)
│   └── admin_footer.php       closes the div/main, admin footer line, closes body/html (Task 11)
└── public/
    ├── index.php              Home (Task 2)
    ├── about.php              About (Task 3)
    ├── classes.php            Classes (Task 4)
    ├── trainers.php           Trainers (Task 5)
    ├── testimonials.php       Testimonials + before/after cards (Task 6)
    ├── plans.php              Membership plans (Task 7)
    ├── contact.php            Contact + enquiry form (Task 8)
    ├── faq.php                FAQ accordion + FAQPage JSON-LD (Task 9)
    ├── robots.txt             crawler rules (Task 10)
    ├── sitemap.xml            list of the 8 public pages (Task 10)
    ├── system-check.php       Task 1 test page — DELETE before launch
    └── assets/
        ├── img/transformations/   OPTIONAL, created by the user when real before/after photos exist (not in the ZIP)
        ├── css/style.css      design system (sections 1–20; see section 6)
        ├── css/admin.css      admin-only styles, loaded AFTER style.css (Task 11)
        └── js/main.js         header scroll state, mobile nav (Esc/resize aware), testimonial prev/next buttons, scroll reveal
```
Pages still to create in `public/`: 404.php (Task 13). Admin is complete for the brief (optional extra: a Reviews screen to approve/hide testimonials, and a change-password screen; neither is built). Temporary file (NOT part of the project): `public/mobile.html` phone preview, delete after use.

---

## 5. Page template (use for EVERY public page from Task 3 on)
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';      // FIRST thing — starts session before any HTML
require_once __DIR__ . '/../includes/helpers.php';

// data via db_rows('SELECT … WHERE x = ? LIMIT ?', [1, 3])  (prepared; ints bound as INT)

$pageTitle       = 'About | The Pit Gym';             // unique, ≤ 60 chars
$metaDescription = '…';                              // unique, ≤ 160 chars
$canonicalPath   = 'about.php';                      // relative to /public ('' = home)
$currentPage     = 'about';                          // key from nav_items(): home about classes trainers testimonials plans faq contact
// optional: $ogImage, $ogType, $noindex = true, $jsonLd = [schemaArray, …], $preloadImage = 'url'
require __DIR__ . '/../includes/header.php';
?>
<!-- sections here; <main id="main"> is already open -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
```
Rules: exactly one `<h1>` per page; every dynamic value through `e()`; every `<img>` has descriptive alt, `width`/`height`, and `loading="lazy"` unless it is the first screen; every form includes `csrf_field()` and verifies with `csrf_verify()` on POST; sections use `aria-labelledby` pointing at their heading id.

Reference implementations: `public/classes.php` (list page: banner, filter, cards with `id=<slug>`, JSON-LD list, CTA band) and `public/trainers.php` (list page with one wide card per row; the best models for Tasks 8–9; `public/testimonials.php` is the model for a simple data-driven list page), `public/about.php` (small data-driven page) and `public/index.php`.

## 6. CSS component inventory (style.css) — reuse, don't reinvent
- **Layout:** `.container`, `.container--narrow`, `.section`, `.section--alt`, `.section__head` (+ `--center`, `--split`), `.grid` + `.grid--2/3/4`, `.split`, `.eyebrow`, `.lead`, `.gold-rule`
- **Hero:** `.hero` (full-screen, uses `<img class="hero__bg">`), `.page-hero` (shorter inner-page banner, min-height 56svh), `.hero__content`, `.hero__cue`, `.cinematic` (+ `__title`, `__lead`, `--cta`) full-bleed photo band
- **Buttons:** `.btn`, `.btn--gold` (the ONE CTA), `.btn--ghost`, `.btn--sm`, `.btn--block`; quiet link: `.link-arrow`
- **Cards:** `.card`, `.card__media`, `.card__body`, `.card__title`, `.card__meta`, `.card__text`, `.card__footer`, `.card__link` (stretched whole-card link), `.card--portrait` (3:4 trainer photo), `.card__role`, `.badge` (+ `--solid`, `--float`), `.card:target` (highlight when a card is opened through `#slug`), `.card__meta a` (coach links)
- **Transformations (Task 6):** `.result` (card), `.result__photos` (2-column Before/After grid), `.result__photo` (+ `--after`, 3:4, with a `figcaption` label), `.result__ph` (striped "Sample photo" placeholder), `.result__body`, `.result__note` (orange result line), `.results-note` (disclaimer line)
- **Plans (Task 7):** `.price-card--full` (equal-height card), `.price-card__cta` (quiet link row at the bottom of a card), `.pricing-note` (small grey note; the class name kept "pricing" on purpose). Also reuses `.card.price-card`, `.price-card--popular`, `.badge--float`, `.feature-list`, `.gold-rule` from sections 7/13.
- **Content:** `.stars`/`.star.is-on`, `.quote`/`.quote--card`/`.quote__text`/`.quote__author`, `.strip` (testimonial row; swipe on mobile), `.stats`/`.stat`/`.stat__num`/`.stat__label`, `.price-card` (+ `--popular`), `.price`, `.feature-list` (+ `__more`), `.frame` (photo with an offset outline; put it on a `<figure>`), `.value` + `.value__num` (text-only principle cards, no buttons)
- **Forms:** `.form-group`, `.form-control` (red border when `aria-invalid="true"`), `.form-error`, `.hp-field` (honeypot), `.alert` (+ `--success/--error/--info`)
- **Contact (Task 8):** `.split--top` (two columns start at the same top line), `.contact-details` (green box), `.contact-list` (a `<dl>` of `<div><dt><dd>` rows; links inside are cream with a thin underline; long e-mails wrap)
- **FAQ:** `.faq` > `<details><summary>…</summary><p>…</p></details>`
- **Trainers (Task 5):** `.trainer-list`, `.trainer` (wide card: photo + details; `:target` highlight; sides alternate on desktop), `.trainer__media`, `.trainer__body`, `.trainer__name`, `.trainer__bio`, `.trainer__tags` (a `<ul>` of `.badge` items), `.trainer__classes`, `.trainer__social`
- **Admin (Task 11, in `admin.css`, NOT style.css):** `.admin-body`, `.admin-main`, `.admin-title`, `.admin-sub`, `.admin-foot`, `.admin-bar` (+ `__inner`, `__tag`), `.admin-nav` (links and the logout button; `a[aria-current="page"]` is highlighted), `.admin-user`, `.admin-stats` (2 columns on phones, 4 from 900px) + `.admin-stat` (+ `--alert`, `__num`, `__label`, `__hint`), `.admin-panel`, `.pill` (+ `--new`, `--read`), login screen `.admin-login`, `.admin-login__card`, `__logo`, `__back`. Admin pages also reuse style.css: `.container`, `.btn`, `.form-group`, `.form-control`, `.form-error`, `.alert`, `.table-wrap`/`.table`, `.text-muted`, `.mb-0`. Admin does not load `main.js` (no `.js` class, so no `.reveal`).
- **Admin lists, forms, inbox (Task 12, in `admin.css` sections 6-8):** `.admin-head` (title + button row), `.admin-actions` (button row, forms inside have no margin), `.btn--danger` (red outline Delete), `.admin-thumb` (64x48 list photo), `.admin-form` (max 760px), `.admin-form__row` + `--2` / `--3` (columns from 640px), `.form-hint`, `.admin-checks` (fieldset) + `.check` (tick-box row), `.pill--off` (grey "Hidden"), inbox cards `.enq` (+ `--new`, `__top`, `__name`, `__meta`, `__msg`), dashboard cards as links `a.admin-stat`. The inbox reuses `.filter` + `.chip`.
- **Misc:** `.filter` + `.chip` (level filter links; the active one has `aria-current="true"`), `.strip-nav` + `.strip-btn--prev/--next` (triangle buttons for the testimonial swipe row), `.table-wrap`/`.table`, `.reveal` (+ `--left/--right/--fade`, `data-delay="1..4"`), utilities `.text-gold .text-muted .text-center .mt-1..4 .mb-0/2/4 .flex .flex-wrap .gap-2 .items-center`, `.visually-hidden`
- Tokens (current theme): surfaces `--bg #17291d`, `--bg-2 #26452d`, `--bg-3 #1f3826`, `--bg-footer #101d15`; accent `--gold #d26539` (orange fills), `--gold-light #ee9467` (accent text and hover), `--gold-dark`, `--on-accent #120d0a` (text on orange); text `--text #efe9df`, `--muted #a9b5a8`; lines `--line`, `--line-soft`; fonts `--font-head` Archivo 800 uppercase, `--font-body` Outfit; spacing `--space-1..6`, `--header-h 72px`. Breakpoints: nav desktop ≥ 960px, grid 2-col ≥ 640px, 3-col ≥ 960px, split ≥ 900px.
- **style.css section order:** 1 tokens, 2 reset/base, 3 layout, 4 buttons, 5 header/nav, 6 hero, 7 cards, 8 forms, 9 FAQ, 10 footer, 11 tables, 12 reveal animations, 13 Home components (Task 2; includes the testimonial strip and its prev/next buttons), 14 About components (Task 3), 15 Classes components (Task 4), 16 Trainers components (Task 5), 17 Transformation cards (Task 6), 18 Plans page components (Task 7), 19 Contact page components (Task 8), 20 Utilities. **New CSS goes in a new numbered section BEFORE Utilities (Utilities is section 20 now, so the next new section is 20 and Utilities becomes 21); ship the complete file or exact insertion instructions.**

---

## 7. Decisions
**Security / auth (Task 1)**
- Include order: public pages require config.php + db.php + csrf.php (+ helpers.php); admin pages require auth.php. csrf.php loads auth.php, which starts the hardened session at include time (must run before any HTML).
- Rate limiting in `login_attempts` table (survives cookie clearing). Every attempt counted; the 6th attempt within 10 minutes from one IP is blocked; success clears that IP's attempts. Only REMOTE_ADDR is trusted.
- Sessions: HttpOnly, SameSite=Lax, strict mode; Secure flag auto on HTTPS; `session_regenerate_id(true)` on login; 30-minute idle timeout; CSRF token reset on login.
- Login always runs `password_verify` (dummy hash when user missing) for timing safety. Roles: admin, editor; `require_admin(['admin'])` restricts a page to admins.
- Logout is a POST form with CSRF (built in Task 11, see decisions below).
- Seed admin: `admin / PitAdmin@2026` — change after first login.

**Config / structure**
- URL paths `/gym/public`, `/gym/admin` (BASE_URL, ADMIN_URL). SITE_URL `http://localhost` (set to https domain at launch).
- Currency: `SITE_CURRENCY` (₹) via `money()`. (Renamed from CURRENCY_SYMBOL, which collides with a constant PHP predefines on Linux.)
- Address/hours constants in config.php: SITE_STREET, SITE_CITY (Gurugram), SITE_REGION, SITE_POSTCODE, SITE_COUNTRY, CONTACT_ADDRESS, SITE_OPEN_TIME `06:00`, SITE_CLOSE_TIME `22:00`, SITE_HOURS_TEXT. **Opening hours are an assumption** (daily 6 AM–10 PM, matching the Essential plan); the user may change them.
- Images: seed data hot-links Unsplash photos; swap via admin editing (Task 12) or by editing URLs.

**Design / UX**
- **Theme: deep green + cream + terracotta orange, Archivo + Outfit (user decision, Task 3).** Sharp 2px radii, orange hairlines, fluid type, `.reveal` animations (reduced-motion safe), mobile-first nav drawer.
- **One CTA per screen:** the gold "Book Free Trial" button is used only in the hero and the final CTA band. Everything else is a quiet text link (`.link-arrow`) or a whole-card link. The header has no button. Keep this on every page (inner pages: one gold CTA band near the end).
- Free-trial CTAs go to `contact.php?interest=free-trial`. **Task 8 must read `?interest=` and pre-select the interest dropdown (whitelist the value).**
- Card links go to `classes.php#<slug>` and `trainers.php#<slug>`: **Tasks 4/5 must give each card `id="<slug>"`.**
- Home sections hide themselves if their query returns no rows. Home stats bar is computed live from the DB.
- Header/footer are shared; nav list lives in `nav_items()` (8 links incl. Testimonials). Footer reads address/hours/contact from config constants.
- Favicon is an inline SVG orange "P" on green in header.php (no file needed). The logo text is **THE PIT GYM** ("PIT" in orange) in header and footer.
- **About page (Task 3):** one `<h1>`, no button in the banner, 3 live stats (coaches, classes, active plans) via `db_value()`, 3 value cards, a coach teaser sentence built from the featured trainers' names plus a quiet link, and the single gold CTA band at the end. Story and values text is sample copy the user may rewrite. JSON-LD `AboutPage` points at the Home `#gym` entity.
- **Classes page (Task 4):** one `<h1>`, no button in the banner. One query joins classes and trainers; filtering by level is done in PHP with plain links `?level=beginner|intermediate|advanced` (whitelisted with `in_array`, anything else means All; chip counts come from the same list). Canonical is always `classes.php` so filtered URLs are not duplicates. JSON-LD is a `CollectionPage` with an `ItemList` of ALL classes (`classes.php#<slug>`), linked to the Home `#gym`. Every card is `<article id="<class slug>">` and `.card:target` highlights it when opened from Home. Each card shows image, difficulty badge, duration, coach (link to `trainers.php#<trainer slug>`), description and schedule. The card title is NOT a stretched link here, because the card already contains the coach link. Empty level shows an `.alert--info` message. Single gold CTA band at the end.
- **Trainers page (Task 5):** one `<h1>`, no button in the banner. One query lists all trainers (`ORDER BY sort_order, id`), a second query groups classes by `trainer_id`, so each trainer shows the classes they teach as links to `classes.php#<class slug>`. Each trainer is one wide `<article class="trainer" id="<trainer slug>">`: photo and details side by side on desktop (sides alternate, 5fr/7fr), stacked on phones (4:5 photo capped at 560px). Specialties come from the comma-separated column through the page's own `trainer_tags()` function and show as `.badge` items in a `<ul>`. Instagram handle is plain text (seed handles are made up). Empty list shows an `.alert--info`. JSON-LD is a `CollectionPage` with an `ItemList` of `Person` (name, jobTitle, image, url `trainers.php#<slug>`, knowsAbout, worksFor = Home `#gym`). Single gold CTA band at the end. All 4 trainers appear (not only the 3 featured ones).
- **Testimonials page (Task 6):** one `<h1>`, no button in the banner, reuses `.stats`, `.quote--card`, `.grid--3`, `.section__head--split`, `.link-arrow`, plus the new section 17 for the before/after cards. One query lists only approved reviews (`WHERE is_approved = ?`, `ORDER BY is_featured DESC, id`). The summary bar (average rating, review count, five-star %) is computed in PHP from that same list, so it always matches what the visitor can read (it uses ALL approved reviews, also the ones shown as before/after cards); 3 cells on purpose (4 overlap at 390px). **Transformations (user addition):** a review that has a `result_note` or a photo is shown as a `.result` card in a "Before and after" section (3-column grid; Before and After photos side by side even on phones, 3:4 each); all other reviews go in the normal `.grid--3` quote grid in a `.section--alt`, so a review never appears twice. A missing photo shows a striped "Sample photo" placeholder. The disclaimer "Results vary... shared with each member's consent" appears ONLY when at least one real photo is set. Photo values: bare file name (resolved to `assets/img/transformations/<file>` through `asset()`) or a full https link; alt text is built per photo. `result_img_url()` is defined inside `testimonials.php` (move to helpers.php before reusing it). The seed result lines and the lack of photos are **sample content** (the user said this is a sample project, not client work); real photos need real, consenting members. The reviews grid is not the Home swipe strip (that is Home only). If there are no approved reviews the summary bar is hidden and an `.alert--info` shows. JSON-LD is a `CollectionPage` with an `ItemList` of `Review` items (author, reviewBody, reviewRating, itemReviewed = Home `#gym`); still no `aggregateRating` on the gym. One quiet link to `plans.php` ("See memberships") and the single gold CTA band at the end.
- **Plans page (Task 7):** the user asked to call it **Plans, not Pricing** (nav label "Plans", file `plans.php`, `$currentPage = 'plans'`, nav key `plans` in `nav_items()`, footer link, Home section id `plans`). All links in Home, Classes and Testimonials point to `plans.php`; there is no `pricing.php` (it 404s). One `<h1>` ("Pick your plan"), no button in the banner. Active plans only (`WHERE is_active = ?`, `ORDER BY sort_order, id`), 3 equal-height `.card.price-card.price-card--full` cards in `.grid--3`, each `<article id="<plan slug>">` (so `plans.php#elite` works); popular plan gets `.price-card--popular` + "Most popular" `.badge--float`; price through `money()` + billing period; features through `split_lines()`. **CTA rule:** each card ends with a quiet `.link-arrow` "Choose <plan>" to `contact.php?interest=<plan slug>`; the only gold button is "Book Free Trial" in the final band (one-CTA-per-screen rule kept; the user was told and can ask for gold buttons instead). Footnote line uses the first plan's billing period. Empty list shows an `.alert--info`. JSON-LD: `CollectionPage` with an `ItemList` of `Offer` (name "<plan> membership", price with 2 decimals, `priceCurrency` INR, url `plans.php#<slug>`, seller = Home `#gym`, tagline as description). Copy avoids facts not in the DB (no "upgrade anytime", no "no joining fee").
- **Contact page (Task 8):** one `<h1>` ("Start with a free trial"), no button in the banner. **The only gold button is the form's submit button** ("Book Free Trial"); no separate CTA band. Two columns (`.split.split--top`): form on the left, a `.contact-details` box on the right (address, hours, phone as `tel:`, email as `mailto:`, "Get directions" link to Google Maps; all from config constants). **Interest whitelist:** `free-trial` + the slugs of active plans + `general`; labels "Free Trial", "<Plan> plan", "General question"; `?interest=` is used only when it is in the list (else Free Trial); the saved `enquiries.interest` is the readable LABEL. **Form handling (all in `contact.php`, PHP runs before any HTML):** (1) `csrf_verify()` fails → HTTP 419 + friendly message, values kept; (2) honeypot filled → silent fake success (redirect, nothing saved); (3) trim/collapse spaces, whitelist interest; (4) validate: name required ≤100, email required + `FILTER_VALIDATE_EMAIL` ≤150, phone optional `/^[0-9+()\s.\-]{6,30}$/`, message 10–2000 chars; (5) rate limit: `ENQUIRY_LIMIT_PER_HOUR = 5` per `REMOTE_ADDR`, counted with `created_at >= (NOW() - INTERVAL 1 HOUR)` (MySQL syntax), then a prepared INSERT (name, email, phone or NULL, interest label, message, ip_address). Post/Redirect/Get with `$_SESSION['contact_success']`: the green "Thank you" shows once. POST values are read through a helper that turns arrays into '' (no warnings). PDOException is logged with `error_log` and shown as a friendly message. Errors show a red summary box plus `.form-error` under each field with `aria-invalid` + `aria-describedby`. No e-mail is sent (XAMPP has no mail server); enquiries are read in the admin inbox in Task 12. JSON-LD `ContactPage` (about = Home `#gym`). Title "Contact & Free Trial | The Pit Gym" (34 chars), description 138 chars, canonical `contact.php`.
- **FAQ page (Task 9):** one `<h1>` ("Questions, answered"), no button in the banner. ONE PHP array `$faqs` (q/a, plain text) feeds both the visible `.faq` accordion (`<details>`) and the FAQPage JSON-LD, so they always match. 7 questions about first-timer doubts that other pages do not already answer (beginner, free trial, what to bring, injury, booking classes, which plan, pause/cancel). Live bits: beginner-class count from `classes`, plan names from `plans`. No FAQ table (not in the brief). Quiet link "Ask us" → `contact.php?interest=general`; single gold CTA band at the end. **All answers are SAMPLE COPY; the owner must confirm** (no refund/age/parking/joining-fee claims were invented). Title "FAQ: Trials, Beginners & Plans | The Pit Gym" (44), description 146.
- **SEO files (Task 10):** `public/robots.txt` = `User-agent: *`, Disallow `/gym/admin/`, `/gym/includes/`, `/gym/database/`, `/gym/public/system-check.php` plus the root-layout forms `/admin/`, `/includes/`, `/database/`, and a `Sitemap:` line with the full URL. `public/sitemap.xml` is a STATIC file with the 8 public pages (Home, About, Classes, Trainers, Testimonials, Plans, FAQ, Contact); every `<loc>` equals that page's canonical URL (verified by script); no `?level=` pages, no `#slug` links, no admin, no system-check. Bots read both files only at the DOMAIN ROOT, so they do nothing real on `localhost/gym/public/`; they matter at go-live. **Meta pass:** all 8 titles ≤ 60 and all 8 descriptions ≤ 160, all unique; fixed Home description (161 → 155, removed "today") and FAQ title (17 → 44). `system-check.php` already had `noindex, nofollow`. **Copy fix (user approved, point 2):** tagline is now "Forged in Iron. Refined in Fire." (`SITE_TAGLINE`; the Home H1 splits it at ". ", so keep two sentences) and the Home lead ends "...a space built for focus." (no more black/gold wording).
- **Admin (Task 11):** `admin_url('x.php')` helper in config.php (like `url()`, from `ADMIN_URL`). Every admin page starts with: require config + db + csrf (+ helpers), then `require_admin()` BEFORE any output, then set `$adminTitle` and `$adminPage` and `require` `includes/admin_header.php`; ends with `admin_footer.php`. The header builds the menu from the `$adminNav` array (key => [label, file]); **Task 12 adds Classes, Trainers, Plans, Enquiries there**. The Log out button is a `<form method="post" action="logout.php">` with `csrf_field()` and shows only when `current_admin()` is not null. All admin pages (and login) carry `<meta name="robots" content="noindex, nofollow">`; `require_admin()` already sends no-store cache headers. **login.php:** own small page (no admin header); already logged in => redirect to index.php; POST: array-safe reads, `csrf_verify()` (fail => 419 + friendly text), empty-field message, `attempt_login()` (rate limit 5/10 min, `password_verify`, `session_regenerate_id`), try/catch Throwable => friendly message + `error_log`; one generic error "Invalid username or password."; username is kept in the field, the password never is; notices `?timeout=1` (30-minute idle) and `?logged_out=1`. There is no `?next=` redirect on purpose (open-redirect risk); success always goes to index.php. **index.php (dashboard):** 4 cards (Enquiries total + "N unread" with orange border when unread > 0, Classes, Trainers, Active plans) through `db_value()`, and a table of the latest 5 enquiries (date, name + email, interest, message cut to 90 chars with `excerpt()`, New/Read pill); everything through `e()`. The 2 seed enquiries are unread, so the dashboard shows "2 unread" until Task 12 can mark them read. **logout.php:** GET => redirect to index.php (a link or image cannot log you out); POST when already logged out => login.php; POST with bad token => 419 and nothing happens; valid POST => `logout_admin()` then `login.php?logged_out=1`. **There is no change-password screen yet** (not in the brief): the seed password `PitAdmin@2026` must be changed through phpMyAdmin (`admin_users.password_hash`, generate with `password_hash()`) before go-live; consider adding a small screen in Task 12 or 13 if the user wants it.
- **Admin (Task 12):** shared tools live in `includes/admin_helpers.php` (loaded by `admin_header.php`; pages that run POST code BEFORE the header must require it themselves). **Pattern for every page:** require config/db/csrf/helpers/admin_helpers, `require_admin()`, handle POST first (`csrf_verify()` fail => HTTP 419 + plain message; then validate; `db_run()` prepared write; `flash_set()`; `redirect()` = Post/Redirect/Get), then data, then `admin_header.php`. `db_run()` returns affected rows or `null` on error (error is logged). Flash messages show once at the top of every admin page (`flash_html()` is called in `admin_header.php`). **Roles:** editors and admins can add/edit/mark read; **only the `admin` role can delete** (button hidden for editors AND checked on the server). **Slugs** are made once on create (`make_slug()` + `unique_slug()`, table name whitelisted) and NEVER change on edit, so `classes.php#slug`, `trainers.php#slug`, `plans.php#slug`, `?interest=<plan slug>` and the sitemap stay valid. **Images:** classes and trainers store a full `https://` link only (`valid_https_url()`), because the public pages print `image` as-is; a bare file name would break the page (only testimonial before/after photos resolve file names). **Enquiries (`enquiries.php`):** cards, not a table; `?show=unread` whitelisted (anything else = all); actions `read`, `unread`, `read_all`, `delete` all POST + CSRF and return to the same filter; latest 100 shown. **Classes:** name 1-100, description 10-2000, duration 5-300, level ENUM whitelist, coach must be an existing trainer or empty, schedule max 150, order -1000..1000. **Trainers:** name, title, bio 20-2000, specialties comma list tidied to "A, B" (max 8, each max 40), Instagram optional stored as `@handle`; deleting a trainer sets that trainer's classes to "no coach" (FK `ON DELETE SET NULL`; the confirm popup says how many). **Plans:** price `^\d{1,7}(\.\d{1,2})?$` (commas ignored) stored with 2 decimals; billing period is a dropdown (month / quarter / year; an existing other value stays selectable); features one per line (1-15, each max 120); `is_active` = "Show on the website" (hidden plans vanish from Home, Plans and the Contact interest list); `is_popular` is exclusive: saving a plan as popular clears the badge on all others inside one transaction. **Dashboard:** the 4 cards are links (Enquiries card goes to `?show=unread` when there are unread ones), sender names link to that message in the inbox, plus an "Open the full inbox" link. The delete popup is an inline `onsubmit` confirm (admin pages do not load `main.js`).
- **Testimonial strip (Home, fixed in Task 4):** on phones/tablets (< 900px) it is a swipe row with native scrollbars hidden and two round triangle buttons (`[data-strip-prev]`, `[data-strip-next]`) driven by `main.js`; the buttons grey out at the ends and move one card per click (smooth unless reduced motion). Hidden on desktop where the 3 cards sit in a grid.

**SEO**
- Per page: unique title/description, canonical, Open Graph + Twitter tags, `meta robots` (`$noindex` option). Home has JSON-LD `ExerciseGym` (address, phone, hours, price range from active plans). No self-serving `aggregateRating` on purpose. FAQ page (Task 9) needs FAQPage JSON-LD.
- Hero is a real `<img>` with alt, preloaded via `$preloadImage`, `fetchpriority="high"`.

**Gotchas learned (don't repeat)**
- Never put `backdrop-filter`, `filter`, `transform` or `will-change` on an **ancestor** of a `position: fixed` element: it becomes the containing block (this broke the mobile menu after scrolling). The header blur now lives on `.site-header::after`.
- Use `db_rows()` for lists so a failed query logs and returns `[]` instead of crashing the page; `LIMIT ?` needs ints bound as INT (helper does it).
- No CSP header yet (inline JSON-LD + Google Fonts + Unsplash); revisit in Task 13.
- **`.stats__grid` fits at most 3 cells at 390px** (labels are wide and letter-spaced and overlap with 4). For 4 numbers a 2×2 mobile layout needs new CSS.
- **Do not use `.reveal--left` / `.reveal--right` on elements near the screen edge:** their start position is outside the viewport and causes sideways scrolling on phones. Use `.reveal` or `.reveal--fade`.
- **`overflow-x: auto` also turns `overflow-y` on.** On any swipe row add `overflow-y: hidden` (otherwise a stray up-down scrollbar appears, worse because `.reveal` cards start 32px lower). Hide the native scrollbar (`scrollbar-width: none` and `::-webkit-scrollbar { display: none }`) and offer prev/next buttons instead.
- **Honeypot field names:** never call the honeypot `website`, `url`, `email2` and the like. Chrome autofills such hidden fields, the form then looks like a bot and nothing is saved while the visitor still sees "Thank you". The honeypot is named `fax_number` (found by the user in Task 8).
- **Rate limit and the seed data:** the 2 seed enquiries have `ip_address 127.0.0.1` and `created_at` = import time, so on XAMPP (visitor = 127.0.0.1) they count toward the 5-per-hour limit for the first hour after importing `schema.sql`. Not a bug; delete the 2 sample rows or wait an hour.
- **Changing a table after the user has data:** give them an `ALTER TABLE` to run in phpMyAdmin (and sync `schema.sql` separately). Re-importing `schema.sql` drops the tables and resets all data.

**Go-live checklist (Task 13):** put `robots.txt` and `sitemap.xml` at the domain root (or point the domain at `public/`); in `robots.txt` change the `Sitemap:` line and in `sitemap.xml` replace every `http://localhost/gym/public` with the real https domain, and update `<lastmod>` when pages change; set SITE_URL to the https domain; APP_ENV to `production`; add HTTPS redirect in .htaccess; delete `public/system-check.php`; change the seed admin password; confirm opening hours; remove `public/mobile.html` (phone preview); **log in once and test with a second, non-admin (editor) account if one is created**; there is still no change-password screen, so change the seed password through phpMyAdmin (`admin_users.password_hash`, made with `password_hash()`).

---

## 8. Issues log
- **Fixed (Task 2):** after scrolling, the mobile menu was only 72px tall and links spilled over the page with no background (found by the user on a 390px preview). Cause: `backdrop-filter` on `.site-header`. Fix: blur moved to `::after` pseudo-element, header cross-fades two layers, menu got `overflow-y: auto`.
- **Fixed (Task 2):** `CURRENCY_SYMBOL` → `SITE_CURRENCY` (Linux constant clash would have shown prices as "262145 8,999" on a Linux host).
- **Fixed (Task 2):** hero broken-image alt text flashing while loading (`color: transparent` on `.hero__bg`); doubled "+ +" in the "more benefits" pricing line.
- **Fixed (Task 1):** "headers already sent" on system-check.php (session now starts at top of csrf.php).
- **Note:** phpMyAdmin may show "#1046 No database selected" when schema.sql is pasted at server level; cosmetic. Use the Import tab or select `pit_gym` first.
- **Note:** nav/footer links to FAQ and Contact return 404 until their tasks are built. Expected. (The "Choose <plan>" links on the Plans page and every free-trial CTA now work: they open `contact.php?interest=<slug>`.)
- **Fixed (Task 3):** the logo said only "THE PIT"; it now says "THE PIT GYM" in header and footer (spotted by the user in the phone preview).
- **Fixed (Task 3, found by code review before the phone test):** 4 stat cells would overlap on 390px (now 3); `reveal--right` on the story photo would cause sideways scroll (now `reveal`).
- **Fixed (Task 4):** Home testimonial strip on phones showed an up-down scrollbar and a heavy native sideways scrollbar (found by the user in the phone preview). Fix: `overflow-y: hidden`, scrollbars hidden, triangle prev/next buttons added (CSS in section 13, HTML in `public/index.php`, logic in `main.js`).
- **Note:** if a pasted `main.js` has `el.classList.add('reveal-watch')` in the last `items.forEach(...)` line, that is a stray harmless class; the correct line is `items.forEach(function (el) { io.observe(el); });`.
- **Note (Task 5):** `trainer_tags()` is defined inside `trainers.php`. If another page needs it later (for example Home or Admin), move it to `includes/helpers.php` first, otherwise PHP will say "cannot redeclare" when both are included.
- **Note (Task 5):** `style.css` line `.trainer__media { aspect-ratio: auto; ... }` inside the 900px media query has extra indentation; harmless.
- **Note (Task 6):** never fill `before_image`/`after_image` with stock photos presented as members: that would be a fake testimonial. The seed `result_note` lines ("9 kg lighter in 12 weeks" etc.) are invented sample claims. Review text in the seed is sample copy too. Task 12 (admin) will let the owner approve, hide or edit reviews; hiding a review changes the Testimonials page and its summary numbers automatically.
- **Fixed (Task 8):** after the Step 2 handler the user saw "Thank you" but no row appeared in `enquiries`. Cause: the honeypot was named `website` and Chrome autofilled it. Fix: renamed to `fax_number` (see Gotchas).
- **Note (Task 7):** the class `.pricing-note` keeps its name (cosmetic; the section 18 CSS comment now says "Plans page components"). The Home teaser (`index.php`) shows only 3 features per plan and says "N more benefits"; the Plans page shows all of them.
- **Fixed (Task 10):** orange-theme copy: tagline now "Forged in Iron. Refined in Fire." and the Home lead no longer says "black and gold".
- **Note (Task 10):** `sitemap.xml` is static, so add a `<url>` by hand if a new public page is created (the 404 page is NOT listed on purpose) and keep `<loc>` equal to the canonical.
- **Open:** `public/system-check.php` still loads Bebas Neue/Inter and the old logo text (cosmetic; the file is deleted at launch).
- **Note (Task 8):** the Contact page uses the table `enquiries` only; there is no admin screen for it until Task 12, so the user checks rows in phpMyAdmin (`pit_gym` → `enquiries` → Browse).
- **Fixed (Task 12, user):** clicking Add/Edit on Classes gave 404 because the file had been saved as `edit-class.php` instead of `class-edit.php` (words swapped). Fix: rename. Use the exact file names given; the pairs are `class-edit.php`, `trainer-edit.php`, `plan-edit.php`.
- **Note (Task 12):** the admin menu now lists Enquiries, Classes, Trainers, Plans; no Reviews screen exists, so testimonials are still changed in phpMyAdmin (`testimonials.is_approved`, `is_featured`). Candidate for a later task.
- **Note (Task 12):** `trainer_tags()` still lives only inside `public/trainers.php`; `trainer-edit.php` has its own small split so nothing is redeclared.
- **Note (Task 12):** the sandbox test shell does not support `$'..'` quoting; a multi-line test value broke once (the page was fine). Use `printf` for newlines in curl tests.
- **Open:** the user should delete `public/mobile.html` (temporary phone preview) when finished.
- **Open:** `system-check.php` and the seed admin password must be removed/changed before going live.

---

## 9. Task 2 verification status
Confirmed by the user on XAMPP: Home page loads with correct structure, `main.js` runs, hero alt text present, mobile menu works after the fix. Sandbox-verified (SQLite stand-in + Chrome at 1440px/390px): all sections render from seed data, one `<h1>`, JSON-LD valid, no PHP warnings, no horizontal scroll, Esc closes menu.

---

## 9b. Task 3 verification status
Sandbox-verified (real MariaDB + `php -S`, no browser): `about.php` returns 200, no PHP errors, one `<h1>`, one gold CTA, all images have alt, title 46 chars and description 152 chars, canonical and Open Graph present, `AboutPage` JSON-LD valid, live numbers 4 / 6 / 3, every CSS class used exists in style.css (only `footer__brand` has no rule, harmless). The user reviewed the site in XAMPP and in the 390px phone preview and asked for the logo text fix (applied).

---

## 9c. Task 4 verification status
Sandbox-verified (real MariaDB + `php -S`, no browser): `classes.php` returns 200 with no PHP errors, one `<h1>`, one gold CTA, 6 cards with `id=<slug>`, chip counts 6 / 2 / 2 / 2, each level filter returns the right cards, `?level=<script>…` and `?level=nonsense` fall back to All (nothing echoed), an empty level shows the info message, all three Home `classes.php#<slug>` links match card ids, title 55 chars / description 138 chars, canonical `classes.php`, `CollectionPage` JSON-LD with 6 items, every CSS class used exists. `main.js` prev/next logic was run in a simulated DOM (disabled states, one-card steps, no errors). The user reviewed in XAMPP and the phone preview and found the testimonial-strip scrollbar issue (fixed).

---

## 9d. Task 5 verification status
Sandbox-verified (PHP built-in server + SQLite stand-in loaded with the real seed, no browser): `trainers.php` returns 200, no PHP warnings, one `<h1>`, one gold CTA, 4 trainer cards with ids `marcus-vale`, `sienna-cross`, `rafael-okoye`, `anika-rao`, every `<img>` has non-empty alt, title 48 chars, the three Home `trainers.php#<slug>` links match card ids, `php -l` clean. The user's `style.css` equals the Task 4 file plus section 16 only (no other drift). Visual layout at 390 / 768 / 1440px must be confirmed by the user (sandbox has no real browser).

---

## 9e. Task 6 verification status
Sandbox-verified (PHP built-in server + SQLite stand-in loaded with the real seed, no browser): `testimonials.php` returns 200, no PHP warnings, one `<h1>`, one gold CTA, 6 review figures, summary 4.8 / 6 / 83%, title 50 chars, description 132 chars, the nav item Testimonials has `aria-current="page"`, JSON-LD parses and holds 6 `Review` items, an unapproved review (with HTML in its name) never appears, and with zero approved reviews the summary bar disappears and the "coming soon" message shows. After the transformation addition: 3 `.result` cards + 3 normal quote figures, 15 `result__ph` markup lines (6 placeholders), no disclaimer without photos, disclaimer present once a photo is set, a bare file name resolves to `/gym/public/assets/img/transformations/<file>` and an https link is used as is, per-photo alt text present, and when no review has a result line or photo the Before/After section is not rendered at all. Visual layout at 390 / 768 / 1440px must be confirmed by the user (sandbox has no real browser).

---

## 9f. Task 7 verification status
Sandbox-verified (PHP built-in server + SQLite stand-in loaded with the real seed, no browser): `plans.php` returns 200, no PHP warnings, one `<h1>`, one gold CTA, 3 plan cards with ids `essential`, `elite`, `black`, one "Most popular" badge, prices ₹4,999 / ₹8,999 / ₹15,999, four `contact.php?interest=` links (`essential`, `elite`, `black`, `free-trial`), title 31 chars, description 141 chars, nav item Plans has `aria-current="page"`, JSON-LD holds 3 `Offer` items (first price 4999.00), with zero active plans the "coming soon" message shows. After the rename: Home, About, Classes, Trainers, Testimonials and Plans all return 200, every one of them links to `plans.php` (none to `pricing.php`) and `pricing.php` returns 404. Visual layout at 390 / 768 / 1440px must be confirmed by the user (sandbox has no real browser).

---

## 9g. Task 8 verification status
Sandbox-verified (PHP built-in server + SQLite stand-in with the real seed and a shim that rewrites `NOW() - INTERVAL 1 HOUR`; no browser): all 7 public pages return 200 with one `<h1>`; `contact.php` has one gold button, title/description/canonical correct, nav item Contact has `aria-current="page"`, `tel:` and `mailto:` links, 5 labelled fields plus the honeypot label, one CSRF field, honeypot `fax_number` (no `website` left), no image without alt, `ContactPage` JSON-LD valid. Form: `?interest=elite` pre-selects Elite plan, `?interest=<script>` is ignored; empty name, bad email and short message give 3 field errors and save nothing; HTML in a name is escaped when re-shown; POST without token → 419, nothing saved; filled honeypot → redirect, nothing saved; valid POST → 1 row with the readable interest label and the IP, then "Thank you" once; an array value (`name[]`) does not crash; 6th enquiry from one IP in an hour is refused with a message; no PHP warnings; `php -l` clean; CSS braces balanced (304/304). **The user confirmed on XAMPP** that a submitted enquiry appears in the `enquiries` table. Visual layout at 390 / 768 / 1440px must still be confirmed by the user (sandbox has no real browser).

---

## 9h. Task 9 / 10 verification status
Sandbox-verified: `php -l` clean on all 18 PHP files; Task 10 files: `robots.txt` served `200 text/plain`, `sitemap.xml` parses as valid XML with 8 URLs, sitemap `<loc>` list equals the canonical paths of all 8 pages, title/description lengths audited for all pages (see Decisions). The FAQ page was read in full (not run: the sandbox had no MySQL this time). Visual and browser checks are done by the user in XAMPP.

---

## 9i. Task 11 verification status
Sandbox-verified (PHP built-in server + SQLite stand-in with admin_users, login_attempts, enquiries, classes, trainers, plans; no browser): `php -l` clean on all PHP files; `login.php` 200 with noindex, one `<h1>`, CSRF field; POST without token 419; empty username/array username does not crash; 5 wrong passwords show the generic error, the 6th attempt (even with the right password) is blocked with the 10-minute message; after clearing attempts the right password redirects (302) to `admin/index.php`; logged-in visit to `login.php` redirects to the dashboard; `?timeout=1` shows the idle notice; dashboard without login redirects to `login.php`, with login returns 200 with `Cache-Control: no-store`, counts 2 / 6 / 4 / 3 (unread 1 in the test data, card gets `admin-stat--alert`), HTML in an enquirer name is shown as text (escaped), long messages are cut with an ellipsis, date shows like `29 Nov 2026, 10:00 AM`, Log out button present; `logout.php`: GET redirects and keeps the session, POST without token 419 and keeps the session, POST with token logs out and redirects to `login.php?logged_out=1`, dashboard then redirects to login, POST when already logged out redirects to login. The seed hash in `database/schema.sql` was checked with `password_verify` against `PitAdmin@2026` (true). The real MySQL run, the look at 390 / 768 / 1440px and the idle timeout (temporarily set `SESSION_IDLE_TIMEOUT` to 20) must be confirmed by the user in XAMPP.

---

## 9j. Task 12 verification status
Sandbox-verified (real MariaDB + `php -S`, curl with a login cookie, no browser): `php -l` clean on every PHP file; all 8 admin pages redirect to `login.php` when logged out and return 200 when logged in (also `?id=1` edit forms, `?show=unread`); unknown ids redirect to the list with a message. **Enquiries:** mark read/unread/all, delete; POST without token => 419 and data unchanged; array values (`action[]`, `id[]`) do not crash; bad `?show=` shows all. **Classes / trainers / plans:** an empty or bad form shows one error per wrong field (7 / 7 / 5) and saves nothing; a good POST creates a row with a unique slug (a second "Power Hour" became `power-hour-b-2`); HTML in names is escaped when shown again; edit keeps the slug; delete works, a second delete says "no longer exists"; deleting a trainer with 2 classes left all 6 classes (coach set to none); plan price `3,499.5` saved as `3499.50`, features tidied, making a plan popular cleared the badge on the others, a hidden plan disappeared from `plans.php` and from the Contact interest list. Dashboard cards link to the right pages. No PHP warnings in the server log. **The user must confirm in XAMPP:** the look at 390 / 768 / 1440px (tables scroll sideways on phones), the Unsplash thumbnails, and the editor-role delete rule (only one `admin` account exists in the seed).

---

## 10. (done) Task 9 — FAQ (`public/faq.php`), kept for reference
Follow the page template (section 5) and the step-by-step style (section 0). Suggested scope:
- `$currentPage = 'faq'`, unique title/description, canonical `faq.php`.
- Banner (`.hero.page-hero`, real `<img class="hero__bg">`, one `<h1>`, no button).
- Questions and answers as the existing `.faq` accordion (`<details><summary>…</summary><p>…</p></details>`, section 9 CSS). Keep the Q&A list in a PHP array at the top of the page so the visible text and the JSON-LD come from the same data (they must match exactly or Google ignores the schema). No FAQ table exists; do NOT add one unless the user asks (admin editing of FAQs is not in the brief).
- **FAQPage JSON-LD** (brief requirement): `@type FAQPage`, `mainEntity` = list of `Question` with `acceptedAnswer` `Answer` (plain text, no HTML).
- Only state facts that exist in the project: opening hours from `SITE_HOURS_TEXT`, address from `CONTACT_ADDRESS`, plans from the `plans` table (names and prices through `money()`), the free trial (the site offers one), classes/levels from the DB. Do not invent policies (refunds, freezing, age limits, parking, joining fees); mark anything the owner must confirm as sample copy in the report, like earlier tasks.
- One gold CTA band at the end ("Book Free Trial" → `contact.php?interest=free-trial`); a quiet link to `contact.php?interest=general` ("Still have a question?") is allowed.
- Add a **FAQ** button to `mobile.html` and test at 390px (long questions must wrap; check no sideways scroll).
- New CSS (if any) goes in section 20 before Utilities (Utilities becomes 21).
- Test checklist for Claude (sandbox): 200, one `<h1>`, one gold CTA, JSON-LD parses and has the same number of questions as `<details>`, answers in JSON-LD equal the visible text, `aria-current` on FAQ, every nav/footer link to `faq.php` now works.
- After Task 9: full files, folder structure, XAMPP test steps, updated report, ZIP.

---

## 11. (done) Task 11 — Admin login + dashboard
Done: see Decisions ("Admin (Task 11)") and section 9i.

---

## 12. (done) Task 12 — Admin: edit classes, trainers, plans + enquiries inbox
Done: see Decisions ("Admin (Task 12)") and section 9j.

---

## 13. Next: Task 13 — Final QA + 404 page
Scope (from the brief and the go-live checklist in section 7): (1) `public/404.php` in the site design (page template from section 5, `$noindex = true`, one `<h1>`, quiet links back to Home / Classes / Contact, no gold button needed); tell Apache to use it (`.htaccess` `ErrorDocument 404` in `public/`, check the path works under `/gym/public/`) and send `http_response_code(404)`; do NOT add it to `sitemap.xml`. (2) QA pass over every public and admin page: one `<h1>`, titles/descriptions, alt text, broken links (nav, footer, cards, `?interest=`), sideways scroll at 390px using `mobile.html`, keyboard focus and contrast, `php -l` on all files, PHP error log check. (3) Security review: CSRF on every form, prepared statements only, role checks, headers; decide on a Content-Security-Policy (inline JSON-LD, Google Fonts, Unsplash, inline `onsubmit` confirms in admin). (4) Clean up: delete `public/system-check.php` and `public/mobile.html`, go-live checklist (section 7), final report + ZIP. Optional if the user wants: a Reviews admin screen and a change-password screen. Follow section 0 (one step per message, full files, explain, check, then full files + folder structure + XAMPP test steps + updated report + ZIP).