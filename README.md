# Bricks

A small CMS built with Laravel, Livewire and Flux. Build pages and blogs from bricks, with a live preview next to the
editor.

- **Pages and blogs** from bricks, with categories and tags for blogs
- **Form builder**: submissions in the admin and by email, spam protection (Cloudflare Turnstile)
- **Menu builder** for the header and footer
- **Media library** for images and files
- **Revisions** of pages, blogs and forms, with a revert
- **Site settings**: title, logo, SEO, installable app (PWA), fonts, theme colors and corners
- **Content API**: read-only, with tokens and OpenAPI docs
- **Modules**: blogs, forms and the site menu can be turned off
- **Accounts**: users log in after verifying their email address; the admin needs the admin role

## Installation

### With Sail (Docker)

You only need Docker. PHP, Node, MariaDB, Redis and Mailpit run in containers.

```shell
git clone <repository-url> bricks && cd bricks
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs
cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail composer setup:sail
vendor/bin/sail artisan app:make:admin
```

| What | Where |
| --- | --- |
| The website | http://localhost |
| The admin | http://localhost/admin |
| Sent mail (Mailpit) | http://localhost:8025 |

- Run every command through Sail: `vendor/bin/sail artisan …`, `vendor/bin/sail npm run dev`.
- A port taken? Set `APP_PORT`, `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_MAILPIT_PORT` or
  `FORWARD_MAILPIT_DASHBOARD_PORT` in `.env`.

### Without Docker

Needs PHP 8.3+ (tested on 8.5), Composer and Node.js 22+. `.env.example` is set up for Sail: follow the comment at
its database settings to use SQLite instead.

```shell
git clone <repository-url> bricks && cd bricks
cp .env.example .env    # and switch to SQLite, see above
composer setup
php artisan app:make:admin
composer dev            # open http://localhost:8000
```

For demo content, run `php artisan db:seed`: example pages, blogs, a form, menus and the admin
**admin@example.com** / **password**.

## Configuration

Everything is in `.env`:

| Setting | Default | Notes |
| --- | --- | --- |
| `DB_*` | MariaDB in Sail | SQLite without Docker |
| `CACHE_STORE` | `redis` | `database` without Redis |
| `SESSION_DRIVER` | `database` | |
| `QUEUE_CONNECTION` | `deferred` | Runs jobs after the response, no worker needed. With `database` or `redis`, run `php artisan queue:work` |
| `MAIL_MAILER` | `smtp` to Mailpit | `log` without Docker; `brevo` with `BREVO_API_KEY` for [Brevo](https://www.brevo.com) |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | empty | Spam protection for forms; a honeypot without them |

## Emails

| Email | When |
| --- | --- |
| Form submission | A visitor sends a form. Goes to the addresses on the form, or to the admins |
| Verify email address | After registering, and when an unverified user tries to log in |
| Reset password | From "Forgot password" |

To act on a form submission yourself, add a listener for `App\Events\FormSubmissionReceived` in `app/Listeners`.
Laravel picks it up automatically.

## Deploying

Zero-downtime deploys with [Deployer](https://deployer.org). The server needs PHP, Composer, git and SSH access. The
assets are built on your machine, so the server needs no Node.

1. Set the server in your `.env`: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH`. Optional: `DEPLOY_BRANCH` (`main`),
   `DEPLOY_REPOSITORY` (your git remote), `DEPLOY_PHP`.
2. Run `vendor/bin/dep deploy`.
3. After the first deploy, edit `shared/.env` on the server (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`,
   database, cache, mail: it starts with the Sail settings), run `php artisan key:generate --force` and deploy again.
4. Point the web server at `current/public` and run `php artisan app:make:admin` in `current`.

Roll back with `vendor/bin/dep rollback`.

## Working on Bricks

```shell
composer dev     # the app, the queue, the logs and Vite
composer test    # Pint, PHPStan and Pest
composer lint    # fix the code style
```

- The tests use a MariaDB `testing` database. Sail creates it; without Sail, create it yourself.
- Mixing Sail with PHP on your machine? Run `vendor/bin/sail artisan view:clear` when you get `filemtime(): stat failed`.

### AI coding agents

[Laravel Boost](https://laravel.com/docs/boost) gives every agent the same rules:

- `.ai/guidelines/`: how Bricks is built and why
- `.ai/rules/`: rules per folder, mapped in `.ai/rules/index.md`
- `AGENTS.md`: generated from those, committed

To change a rule, edit `.ai/`, run `php artisan boost:update` and commit `AGENTS.md` with it.
