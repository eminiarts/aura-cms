# Installation

Add Aura CMS 1.0 to a fresh Laravel 13 application, create the first administrator and sign in at `/admin`. For existing installations, read the [migration guide](/docs/migration) first.

## Requirements

- PHP 8.4 or newer
- Laravel 13
- Livewire 4, installed by Composer
- Composer 2
- The PHP GD extension for image thumbnails
- A configured database connection

Configure the database in `.env` before running the installer. A fresh Laravel application can use its default SQLite database. If you use Laravel Herd, open the application's `.test` URL after installation instead of running `php artisan serve`.

## Install Aura CMS

Create a Laravel 13 application without authentication scaffolding:

```bash
composer create-project laravel/laravel:^13.0 aura-new
cd aura-new
```

Set the application name and URL in `.env`. Aura shows the name on the sign-in pages and in emails. With Herd, the URL is the application's `.test` address:

```dotenv
APP_NAME="Aura New"
APP_URL=http://aura-new.test
```

Without Herd, keep the URL that matches `php artisan serve`, such as `http://localhost:8000`.

From your application directory, start the guided installer.

```bash
composer require 'eminiarts/aura-cms:^1.0'
php artisan aura:install
```

Follow the prompts to update Laravel's standard user model, configure Aura, run the migrations, and create the first administrator. The installer creates the public storage link if it is missing.

The first administrator is a **Global Admin** by default and can manage all teams. Public registration lets visitors create accounts. Turn it off for an invitation-only admin panel. You can still invite people with registration disabled.

<a id="without-teams"></a>

## Install without teams

Answer **No** to the teams prompt or use `--teams=false` as shown below. Aura applies this choice before creating the tables. Changing the setting on an existing installation requires a planned schema and data migration.

## Scripted installation

For automation, supply all administrator options or pass `--no-admin` and run `php artisan aura:user` later. Set `AURA_ADMIN_PASSWORD` in the calling environment before running this example. The installer validates its options before it publishes files or changes the database.

```bash
php artisan aura:install \
    --no-interaction \
    --teams=false \
    --registration=false \
    --admin-name="Aura Admin" \
    --admin-email="admin@example.com" \
    --admin-password="${AURA_ADMIN_PASSWORD:?Set an administrator password}"
```

The password must contain at least eight characters. Prefer the interactive prompt on a shared machine, where command arguments can be visible to other users. To install with teams, use `--teams=true` and optionally set `--team-name="Studio"`. Add `--no-global-admin` for an administrator whose role applies only inside the team.

<a id="local-checkout"></a>

## Use a local checkout

For package development, point Composer at a sibling clone checked out on `main`. The following commands run in the Laravel application, with Aura in `../aura-cms`.

```bash
composer config repositories.aura-cms path ../aura-cms
composer require 'eminiarts/aura-cms:dev-main'
php artisan aura:install
```

Substitute the appropriate `dev-branch-name` constraint if the clone is on a different branch. Use the `^1.0` constraint above for the published package.

## What `aura:install` does

The installer publishes Aura's two configuration files, Laravel AI's `config/ai.php` when it is not already present, compiled assets, and Aura migrations. It does not publish Laravel AI's optional conversation migration. The assets go in `public/vendor/aura`. Depending on your answers to the prompts, it then updates the user model, applies your configuration choices, runs the migrations, and creates an administrator. The Aura migration creates Aura's tables and adds the required columns to Laravel's existing users table.

The user model command, `aura:extend-user-model`, updates the standard Laravel model in `app/Models/User.php`. It expects the model to extend `Authenticatable`. If your application has a custom user model, update it manually to extend `Aura\Base\Resources\User` while preserving its existing contracts and behavior.

To republish Aura's compiled assets, run the following command. You do not need to build Aura with npm or change the application's Vite configuration:

```bash
php artisan aura:publish
```

Aura's media library uses Laravel's public disk by default. Uploaded media will only be accessible once the public storage link exists. The installer creates it for you.

## Sign in

The default admin path is `/admin`, and the login path is `/login`. Sign in with the administrator credentials entered during installation. On a local `.test` host, disable the development shortcut by setting `auth.local_login` to `false` in `config/aura.php`.

For the `aura-new` Herd application, the usual URL is:

```text
http://aura-new.test/login
```

Without Herd, start the development server and open `http://localhost:8000/login`:

```bash
php artisan serve
```

After signing in, open `/admin`. See [Configuration](/docs/configuration) for the path and domain settings.

![Login page](/images/docs/installation/login-page.png)

![Dashboard](/images/docs/installation/dashboard-overview.png)

## Create a resource

Follow the [Movie quick start](/docs/quick-start) to create your first resource, upload a poster, and save a record.

## Troubleshooting

### Aura-owned tables already exist

The migration stops if the database already contains tables with names Aura needs, such as `posts`, `meta`, `roles`, or `permissions`. Use a database without these conflicts, or plan how to resolve the conflicting schemas. Do not drop an existing application's tables as an installation shortcut.

### The User model was not updated

If you declined the prompt to update the user model, run the following command and accept it:

```bash
php artisan aura:extend-user-model
```

The command only edits a standard user model that contains `extends Authenticatable`. Review custom user models manually.

### Configuration changes have no effect

The installer preserves `env()` expressions in the published configuration. Check `AURA_TEAMS` and `AURA_REGISTRATION` in `.env`. If the application has cached configuration, run `php artisan config:clear`.

### Assets or media are missing

Republish assets, create the storage link, and verify that GD is enabled:

```bash
php artisan aura:publish
php artisan storage:link
php -m | grep -i '^gd$'
```

If a new resource is missing from the sidebar, check its namespace and permissions in [Troubleshooting](/docs/troubleshooting).

<a id="deployment"></a>

## Deployment

Commit the published Aura configuration and migrations with the application. During deployment, run `php artisan migrate --force`. After updating the Aura package, republish its assets with `php artisan aura:publish`.

## Next steps

- [Quick Start](/docs/quick-start)
- [Resources](/docs/resources)
- [Fields](/docs/fields)
- [Configuration](/docs/configuration)
