# ICP Platform

CMS v2 v0.1 is a Yii2 Basic based initialization baseline for the ICP Platform rebuild.

## Version Scope

v0.1 是初始化版本，不包含旧业务逻辑。

This version only provides the new project skeleton, basic Web and Console entry points, AdminLTE based layout, and placeholder pages for the ICP and beian application boundaries. The existing `cms_v2/` directory is retained only as reference material for later rebuild work and is not a runtime dependency of this version.

v0.1 does not restore legacy business flows, database models, data migration, permissions, ICP processing, beian processing, external API processing, or background jobs.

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

For local development, configure `ICP_PLATFORM_COOKIE_KEY` if you need a custom cookie validation key. Without it, the project uses the v0.1 development key from `config/web.php`.

## Start the Web Server

Start the Yii development server from the project root:

```bash
php yii serve --docroot=web
```

If the default port is occupied, choose another port:

```bash
php yii serve --docroot=web --port=8081
```

## Visit Placeholder Pages

With the development server running, open:

- Home: `http://localhost:8080/`
- ICP placeholder: `http://localhost:8080/icp`
- Beian placeholder: `http://localhost:8080/beian`

These pages verify the v0.1 application shell, routing, layout, and module boundaries. They are not real business operation pages.

## Run Console Commands

Run the basic Console command:

```bash
php yii hello
```

You can also pass a custom message:

```bash
php yii hello "CMS v2 baseline ready"
```

The Console surface in v0.1 is limited to baseline project execution checks and Yii built-in commands. It intentionally does not add legacy business commands.
