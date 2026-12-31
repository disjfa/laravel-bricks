<laravel-boost-guidelines>
=== .ai/bricks rules ===

# Bricks

Bricks is a small CMS: pages and blogs built from bricks, a form builder, a menu builder, a media library, site
settings (title, SEO, PWA, fonts, theme) and a read-only content API. It should run as is in Sail after
`composer setup:sail` (`.env.example` holds the Sail settings), so keep it free of machine-specific setup and
hardcoded infrastructure.

## Where things live

- Content types that plug into an editor are classes, discovered by `BrickServiceProvider`: bricks in `app/Bricks`,
  form fields in `app/FormFields`, menu links in `app/MenuLinks`. A new class there is registered automatically.
- The fields that edit a type's data and settings are in `app/Fields`, with their admin views in `resources/views/fields`.
- Admin screens are Livewire page components in `resources/views/pages/admin` (`pages::admin.*`), routed with
  `Route::livewire()` in `routes/web.php`. The website uses plain controllers and `resources/views/site`.
- Modules that can be turned off (blogs, forms, site menu) are Pennant features in `app/Features`, listed in
  `SiteFeature::All` and switched on the settings page.
- Site settings are `spatie/laravel-settings` classes in `app/Settings`, with their defaults in `database/settings`.
  Give their properties no docblock: with one, the package ignores the native type and an enum is not cast.
- The filters and sorts shared by the API and the admin lists are in `app/Queries`.
- Things others may want to hook into fire an event in `app/Events`; listeners in `app/Listeners` are discovered
  automatically. A new form submission fires `FormSubmissionReceived`, and a queued listener emails it.
- Login (Fortify) needs a verified email address: `App\Actions\Fortify\AuthenticateVerifiedUser`, with the
  verification link on a route that works without being logged in (`VerifyEmailController`).
- Deploys go with Deployer (`deploy.php`, Laravel recipe). The server comes from the `DEPLOY_*` settings in `.env`, so
  never hardcode a host or path in `deploy.php`.

## Architecture choices

- **Spatie packages first.** When a feature needs a package, use the Spatie one if it fits; the project already
  uses laravel-medialibrary, -settings, -tags, -menu, -permission, -query-builder and -sluggable. Do not add a
  package without asking.
- **Interfaces, not enums, for kinds of things.** Something that has several kinds with their own behavior or fields
  (bricks, form fields, menu link types) is an interface with one class per kind, autowired into a registry with
  `#[Tag]` (like Symfony's `AutoconfigureTag`), see `App\Registry\TypeRegistry`. Never a big enum with a `match` per
  kind. Enums are only for a fixed list of values, like `BrickWidth` or `PublishStatus`.
- **Menus with spatie/laravel-menu.** Every menu, in the admin and on the website, is built with `Spatie\Menu` and
  `App\Menu\MenuLink` (macros in `MenuServiceProvider`), not with arrays of links in a view.
- **Website and admin stay separate.** The website (frontend) is `resources/views/site` with plain controllers and
  `<x-site-layout>`; the admin (backend) is Livewire pages in `resources/views/pages/admin` with
  `layouts/admin.blade.php`. They share only the theme and the brick views (which render the live preview).
- **Views only render.** Blade components and layouts get everything they show handed to them (see
  `App\View\Components\SiteLayout`); no queries or settings lookups in `@php` blocks.
- **The same editor everywhere.** Pages, blogs and forms use the side-by-side editor with a live preview, through
  the shared `<x-admin.screen>` layout, so editing works the same in every section.
- **Forms validate on the server.** Website forms use `novalidate` and show the server-side errors only.

## Working agreements

- Cache, queue and session drivers are an `.env` choice (Redis where available, the database and the `deferred`
  queue by default). Write code that works with any driver: use the default store, `Cache::lock()`, and no
  driver-specific features. Slow or failing work (like mail) goes in a queued job or listener, not in the request.
- Local development runs in Sail: run artisan, composer, npm and the tests with `vendor/bin/sail`, so compiled views
  keep the container's paths. Not `composer setup` in Sail but `composer setup:sail` (no `boost:update`).
- Comments explain why, an edge case or where related code lives. No comment that only repeats a name.
- Never edit a migration that has already been committed: existing databases have run it and will not pick up the
  change. Add a new migration (or settings migration) instead.
- After changing Flux or Blade components and not seeing it, run `php artisan view:clear`: Blaze folds some Flux
  components at compile time. After CSS or JS changes, run `npm run build` when the Vite dev server is not running.
- Admin and website share the theme: colors, fonts and corners from the settings page are CSS custom properties on
  `[data-site-theme]` (`resources/views/partials/site-theme.blade.php`).

## Revisions

Pages, blogs and forms keep a full snapshot after every save (`App\Revisions\Revisionable`, `App\Concerns\HasRevisions`),
shown on their Revisions tab with a preview and a revert.

- Wrap every save of such a model and its children in `$model->recordingRevision(fn () => ...)`, and delete it with
  `$model->deleteWithRevision()`, so no change is missed.
- A snapshot is the model's raw fields and its ordered children, made by its resource in `app/Http/Resources/Snapshots`
  (not the API resources, which fill in defaults). A new field on the model goes into its snapshot resource and its
  `restoreSnapshot()`.
- Not in revisions: form submissions, users, media files (bricks refer to them) and the site settings.
- Planned, not started: revisions for menus, and an activity page that shows all changes and restores deleted items.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== dedoc/scramble/core rules ===

## Scramble

This project uses `dedoc/scramble` to generate OpenAPI documentation from application code. Prefer inference over redundant annotations.

Follow the `scramble-development` skill when changing API endpoints or the resources, FormRequests, shared types, and authentication they use, or when configuring or troubleshooting Scramble documentation.

=== spatie/laravel-medialibrary/core rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

=== spatie/guidelines-skills/core rules ===

# Project Coding Guidelines

- This codebase follows Spatie's coding guidelines.
- Always activate the `spatie-laravel-php` skill when writing, editing, reviewing, or formatting Laravel or PHP code.
- Always activate the `spatie-javascript` skill when writing, editing, reviewing, or formatting JavaScript or TypeScript code.
- Always activate the `spatie-version-control` skill when creating commits, branches, or managing Git operations.
- Always activate the `spatie-security` skill when configuring security, signing commits, reviewing authentication, or setting up servers and databases.

</laravel-boost-guidelines>
