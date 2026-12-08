# The Pit Gym

A luxury gym website built as a sample/portfolio project: plain HTML, CSS, vanilla JavaScript, PHP 8 and MySQL. No frameworks, no Composer.
## Screenshots

![Home page](screenshots/homepage.png)
![footer page](screenshots/footer.png)
![Admin dashboard](screenshots/dashboardadmin.png)

Design: deep green, cream and terracotta orange, with Archivo and Outfit fonts. Mobile-first, one main call to action per screen ("Book Free Trial").

## Pages

Public: Home, About, Classes, Trainers, Testimonials (with before/after cards), Plans, FAQ, Contact, custom 404.
Admin: login, dashboard, enquiries inbox, add/edit/delete classes, trainers and plans.

## Security

- PDO prepared statements only
- `password_hash` / `password_verify`
- CSRF token on every form
- Admin role check on every admin page (only admins can delete)
- `session_regenerate_id` on login, 30-minute idle logout
- Login rate limit: 5 attempts per IP per 10 minutes; contact form limit: 5 per hour
- Honeypot field on the contact form
- Security headers and a Content-Security-Policy (`includes/config.php`)

## SEO

Unique title and description per page, Open Graph tags, JSON-LD (Gym schema on Home, FAQPage schema on FAQ), sitemap.xml, robots.txt.

## Run it locally (XAMPP on Windows)

1. Copy this folder to `C:\xampp\htdocs\gym\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin, then **Import**, and choose `database/schema.sql`. This creates the `pit_gym` database with sample data.
4. In `includes/`, copy `config.example.php` to `config.php` and put in your own database user and password (XAMPP default is user `root` with an empty password).
5. Open `http://localhost/gym/public/`.
6. Admin: `http://localhost/gym/admin/login.php`

## Admin account

The sample data creates the user `admin`, but you must set your own password before logging in:

1. Make a hash in a terminal:
   `C:\xampp\php\php.exe -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"`
2. In phpMyAdmin, open table `admin_users` and put that hash into `password_hash` for the user `admin`.

## Folders

```
admin/      admin pages
includes/   config, database, auth, CSRF, helpers, header/footer
database/   schema.sql (tables + sample data)
public/     the website, assets (css, js), robots.txt, sitemap.xml
```

## Before going live

Set `SITE_URL`, `BASE_URL`, `ADMIN_URL` and `APP_ENV = 'production'` in `config.php`, use a real database user, enable the HTTPS redirect in `public/.htaccess`, update the URLs in `robots.txt` and `sitemap.xml`, and replace the sample text, phone number and address.

All gym names, trainers, reviews and prices are sample content. Photos are hot-linked from Unsplash.
