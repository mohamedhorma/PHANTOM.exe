# Deployment

The engine is a standard Laravel 12 + Inertia/React application. It needs no queue worker,
no scheduler and no Node.js on the server (the front-end is built ahead of time).

## Requirements

| | |
|---|---|
| PHP | 8.2 or newer (8.3 recommended) with `pdo_sqlite` or `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `gd` (photo resizing), `exif` (photo orientation, optional) |
| Database | SQLite (one file, nothing to install) or MySQL 8 / MariaDB 10.6 |
| Web server | nginx or Apache, document root set to `public/` |
| HTTPS | Required for the offline app: browsers only register service workers on `https://` (and on `localhost`) |
| Build machine | Node.js 22 and Composer 2 (can be your laptop or CI) |

## First deployment

```bash
# 1. Code and dependencies
git clone <repository> engine && cd engine
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # or upload public/build from the build machine

# 2. Configuration
cp .env.example .env
php artisan key:generate
# edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://your-domain,
#            LOG_STACK=daily, LOG_LEVEL=warning, SESSION_SECURE_COOKIE=true, MAIL_* (SMTP)

# 3. Database and files
touch database/database.sqlite     # SQLite only
php artisan migrate --force
php artisan storage:link           # uploaded media are served from public/storage

# 4. First administrator (password printed once if --password is omitted)
php artisan engine:admin you@example.org --name="Your Name"

# 5. Caches and final check
php artisan optimize
php artisan engine:check           # exits with an error if something would break the site
```

`php artisan db:seed` creates nothing in production. To show demo content on a staging site:
`php artisan db:seed --class=EngineDemoSeeder --force`.

Permissions: the PHP user must be able to write `storage/`, `bootstrap/cache/` and, with SQLite,
both `database/database.sqlite` **and** the `database/` folder (SQLite writes a journal next to the file).

## Updating

```bash
php artisan down --retry=15
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize               # rebuilds config, route, view and event caches
php artisan up
php artisan engine:check
```

After `.env` changes, run `php artisan optimize` again (the configuration is cached).
Players get the new front-end on their next visit; the service worker drops the old offline copy itself.

## Web server

### nginx

```nginx
server {
    listen 443 ssl http2;
    server_name example.org;
    root /var/www/engine/public;
    index index.php;
    client_max_body_size 64M;          # largest upload (videos: 50 MB by default)

    location /build/ {
        add_header Cache-Control "public, max-age=31536000, immutable";
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

Also set `upload_max_filesize` and `post_max_size` in `php.ini` to at least the largest upload.

### Apache

Point the virtual host's `DocumentRoot` at `public/` with `AllowOverride All`; the
`public/.htaccess` shipped with the project handles routing and long caching of `/build`
(needs `mod_rewrite` and `mod_headers`).

### Shared hosting without access to the document root

Upload the project outside `public_html`, then make `public_html` a symlink to `engine/public`
(or copy `public/` into it and fix the two paths at the top of `index.php`).

## Configuration reference

Everything visible to players (name, logo, colours, enabled modes, gamification, offline,
texts in each language) is changed in **Administration > Settings / Translations** and
stored in the database, not in `.env`.

| `.env` | Purpose |
|---|---|
| `APP_URL` | Public address; used in emails and for the HTTPS check |
| `APP_LOCALE` | Default language for visitors: `fr`, `en` or `ar` |
| `MAIL_*` | Password reset and email-change messages (`log` only writes them to `storage/logs`) |
| `MEDIA_MAX_IMAGE_DIMENSION` | Longest side of uploaded photos, in pixels (`0` keeps originals) |
| `LOG_STACK` / `LOG_LEVEL` | `daily` / `warning` in production |

## What is already handled

- **Security headers** on every page (`nosniff`, `SAMEORIGIN` framing, referrer policy,
  permissions policy, HSTS over HTTPS). No Content-Security-Policy: add one at the web server if required.
- **Rate limits**: login (5 attempts), registration (10/min), mission submissions (60/min), story choices (120/min).
- **Errors**: with `APP_DEBUG=false`, visitors get translated 403/404/429/500/503 pages (an expired form, 419, returns to the page with a message); details go to `storage/logs`.
- **Roles**: Admin (everything), Editor (content and media), User (plays). Change one with
  `php artisan engine:admin email --role=editor`.

## Backups

Everything to keep is in two places:

- the database: `database/database.sqlite` (copy it while the site is down, or use `sqlite3 database.sqlite ".backup backup.sqlite"`), or a `mysqldump`;
- uploaded media: `storage/app/public/`.

## Troubleshooting

| Symptom | Fix |
|---|---|
| `engine:check` reports a FAIL | Follow the hint in the Details column |
| Uploaded images do not load | `php artisan storage:link`; check `APP_URL` |
| Changes to `.env` ignored | `php artisan optimize` (configuration is cached) |
| "Page expired" after a while | Normal after 2 h idle (`SESSION_LIFETIME`); a reload fixes it |
| No "Save for offline" button | Site must be on HTTPS and offline mode enabled in Settings |
| Password reset email never arrives | `MAIL_MAILER` is `log`: configure SMTP |
| 500 error | `storage/logs/laravel-*.log`; often a non-writable `storage/` or `database/` |

## Checks before going live

```bash
php artisan test                                   # 146 server tests
node tests/browser/offline-smoke.mjs <url> <port>  # offline end to end, see the file header
php artisan engine:check
```
