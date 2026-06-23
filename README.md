# Company Platform

Company Platform is a Yii2 Basic based single-application admin backend.

The current system exposes the Company admin application as the default business entry. Legacy business modules and external API examples are not part of the current runtime surface.

## Requirements

- PHP 8.0 or later
- Composer
- PHP extensions required by Yii2 and the selected Composer packages

Check the local PHP environment after installing dependencies:

```bash
php requirements.php
```

## Install Dependencies

Install PHP dependencies from the project root:

```bash
composer install
```

## Initialize Local Environment

Run the Yii initialization tool after installing dependencies:

```bash
php init
```

For non-interactive setup, use the Development or Test environment and keep existing local files:

```bash
php init --env=Development --overwrite=n
php init --env=Test --overwrite=n
```

The initialization tool copies the current project templates for `web/index.php`, `yii`, `config/db-local.php`, and `config/params-local.php`. When a generated local file already exists, `--overwrite=n` keeps the existing file, so local configuration is not replaced by default.

Use `config/db-local.php` for environment-specific database connection values and `config/params-local.php` for environment-specific application parameters. These files are local runtime configuration only; the initialization tool does not configure a real database or perform business data migration.

Do not commit `config/db-local.php`, `config/params-local.php`, or any file containing real accounts, passwords, domains, keys, or other sensitive environment values.

For local development, configure `ICP_PLATFORM_COOKIE_KEY` if you need a custom cookie validation key. Without it, the project uses the development key from `config/web.php`.

## Start the Web Server

Start the Yii development server from the project root:

```bash
php yii serve --docroot=web
```

If the default port is occupied, choose another port:

```bash
php yii serve --docroot=web --port=8081
```

## Open Company

With the development server running, open the Company admin backend:

```text
http://localhost:8080/company
```

The login page is available through the normal application guard at `/home/user/login`. After successful authentication, users with Company application access are redirected to `/company`; users with multiple authorized Company entries use the application selection page.

## Run Smoke Checks

Run the authentication and application access smoke checks:

```bash
bash scripts/check-auth.sh
```

Run the Company menu, RBAC, and application log smoke checks:

```bash
bash scripts/check-rbac.sh
```

The two scripts cover the retained Company entry, login authentication, RBAC permission behavior, menu resolution, and log write safeguards.
