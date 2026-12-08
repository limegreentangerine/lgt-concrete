# Composer Based Skeleton for LGT Concrete sites

[![CI](https://github.com/limegreentangerine/lgt-concrete/actions/workflows/ci.yml/badge.svg)](https://github.com/limegreentangerine/lgt-concrete/actions/workflows/ci.yml)

This is a customised version for use by Limegreentangerine for quick project setup. Forked from [`concretecms/composer`][concrete-composer-link].

## Contents

- [Creating a new project](#creating-a-new-project)
- [Known issue with patcher hanging on `concretecms/dependency-patches`](#known-issue-with-patcher-hanging-on-concretecmsdependency-patches)
- [Installing Concrete](#installing-concrete)
- [Preinstalled LGT Packages](#preinstalled-lgt-packages)
- [Install a Concrete package using Composer](#install-a-concrete-package-using-composer)
- [packages.limegreentangerine.net](#packageslimegreentangerinenet)
- [Compiling JS / CSS assets](#compiling-js--css-assets)
  - [Hot Module Replacement](#hot-module-replacement)
- [Scripts](#scripts)
  - [Creating a new theme](#creating-a-new-theme)
  - [Custom System Pages](#custom-system-pages)
  - [Svelte Components](#svelte-components)
- [Testing](#testing)
- [Deployment](#deployment)
- [Code Formatting](#code-formatting)
  - [Typechecking](#typechecking)
  - [Formatting](#formatting)

## Creating a new project

First choose a name for your project. In this example, our project is called "new_site"

```bash
$ composer create-project -n limegreentangerine/lgt-concrete new_site
```

Now you have the latest version of Concrete and you're ready to install!

Note: This is a skeleton project. So once you create a project, you can install your own VCS and change the README and all that.

## Known Issue with patcher hanging on `concretecms/dependency-patches`

There is an issue on Mac when composer runs concrete dependency patches.

If the `concretecms/dependency-patches` hangs on install, run the following:

```bash
$ brew install gpatch
$ brew link gpatch --force --overwrite
$ composer install
```

If you've already done this before and it still hangs, the issue can also be solved by agreeing to the `xcodebuild` terms and conditions, run:

```bash
$ sudo xcodebuild -license
$ composer install
```

## Installing Concrete

Navigate into your new Concrete project

```bash
$ cd new_site
```

and use the interactive install commmand that comes with Concrete's CLI tool

```bash
$ ./vendor/bin/concrete c5:install -i
```
Follow directions and your site will begin installing!


Note: You can also run the CLI tool directly with PHP

```bash
$ ./public/concrete/bin/concrete
```

## Preinstalled LGT Packages

Comes with three packages installed as standard, [limegreentangerine/class_kit][classkit-link], [limegreentangerine/lgt_toolkit][toolkit-link] and [limegreentangerine/theme_kit][themekit-link].

Other LGT packages are available from the [LGT Packagist][lgt-packagist-link] or our [private package repository](#packageslimegreentangerinenet).

## Install a Concrete package using composer

Find the package you'd like to install on [packagist.org](https://packagist.org) (in this case [`concretecms/sample_composer_package`](https://packagist.org/packages/concretecms/sample_composer_package))

Note: You can also use composer's repository functionality to manage private packages using composer

```bash
$ composer require concretecms/sample_composer_package
$ ./vendor/bin/concrete c5:package-install sample_composer_package
```

***PLEASE NOTE:* If you are installing packages through composer you may want to add their folder to packages folders [`.gitignore`][link-packages-gitignore] to keep repo size down, these will get installed on deployment anyway.**

## packages.limegreentangerine.net

Private pacakges can be found at the LGT [private composer package website][lgt-satis-link] *(a limegreentangerine email address is required for web access)*. These can be installed in the normal way after some authentication headers are added to your global composer configuration.

To authenticate with the private registry, configure Composer to send the Cloudflare Access service token headers for `packages.limegreentangerine.net`, you should only have to do this setup once to make it available for all future projects.

After obtaining the correct ID and Secret, run the following in terminal:

```bash
composer config --global custom-headers.packages.limegreentangerine.net \
  "CF-Access-Client-Id: YOUR_CLIENT_ID" \
  "CF-Access-Client-Secret: YOUR_CLIENT_SECRET"
```


## Compiling JS / CSS assets
This library uses [Laravel Mix][link-mix]. See [webpack.mix.js][link-webpack-mix-file].
To build assets:

```bash
npm install
npm run dev   # Build for development
npm run hot   # Build with hot reloading enabled (See hot reloading section)
npm run watch # Build with a watcher that rebuilds when files change
npm run prod  # Build for production
```

### Hot Module Replacement

Hot module replacement (hot reloading) allows you to write code and instantly see the changes in your browser, without reloading the page.
In order to use hot reloading with Concrete, you'll want to use the `mix` and `mixAsset` helper functions to wrap your
js and css urls. These functions make it so that your assets automatically detect hot reloading mode and output the
appropriate urls, they are safe to use in production:

In a page theme:
```php
<?php
use function Concrete5\Composer\mixAsset;
...

class PageTheme extends Theme
{
  public function registerAssets()
  {
    $this->requireAsset(mixAsset('/path/to/file.js'));
  }
}
```

```php
<?php
use function Concrete5\Composer\mixAsset;
...

class Controller extends BlockController
{
    public function registerViewAssets()
    {
        $this->requireAsset(mixAsset('/path/to/js/file.js'));
        $this->requireAsset(mixAsset('/path/to/css/file.css'));
    }
}
```
or in a theme template:
```php
<?php
use function Concrete5\Composer\mix;
?>

<script src='<?= mix('/path/to/your/asset.js') ?>'></script>
<link href='<?= mix('/path/to/your/asset.css') ?>' />
```

## Scripts

### Creating a new theme

To create a new theme layout, run the following:

```bash
$ ./vendor/bin/create-new-theme
```

This will add source `ts` and `scss` files into `/src/themes/THEME_NAME` and a theme skeleton into `/public/application/themes/THEME_NAME`. [Laravel mix](#compiling-js--css-assets) is preconfigured for this so running any of these commands will compile it.

### Custom System Pages

After creating a theme you may want custom 404, 403 and Maintenance pages. Run this command:

```bash
$ ./vendor/bin/install-system-pages
```

They will be added to `/public/application/views` and the site config will be updated.

### Svelte Components

Svelte components can be created for UI elements in blocks, elements and pages. Run:

```bash
$ ./vendor/bin/create-svelte-component
```

[Laravel mix](#compiling-js--css-assets) is preconfigured for this so running any of these commands will compile it.


## Testing

Testing can be run using:

```bash
$ composer test
```

## Code Formatting

### Typechecking

You can check PHP types are correct by running:

```bash
$ composer typecheck
```

### Formatting

Formatting for PHP and TS/JS is included, to check run:

```bash
$ composer format:check
```
To format run:

```bash
$ composer format
```

## Deployment

This project uses [Deployer](https://deployer.org/) to publish releases to the
hosts configured in `host_inventory.yaml`.

### One-time setup

Before running any of the commands below, add the `GIT_USERNAME` and
`GIT_TOKEN` keys to your local `.env` file.

Run setup from the project root:

```bash
composer setup-deployer
```

The setup command installs Deployer under `tools/deployer`, copies its
`deploy.php` recipe and `host_inventory.yaml` template into the project root,
and creates `deployment_config.json`. It reads the repository URL from the
Git `origin` remote and converts it to an HTTPS URL using `GIT_USERNAME` and
`GIT_TOKEN` from the root `.env` file. Set those values to a Git account/token
that can read the repository, and make sure the `origin` remote is configured
before running setup.

The generated `deployment_config.json` contains the authenticated repository
URL. It is gitignored; keep it private and do not commit or share it. The
setup command also installs Deployer dependencies, so `composer install` in
the `tools/deployer` directory is handled automatically.

For example, `deployment_config.json` can contain:

```json
{
  "applicationName": "example/my-site",
  "repository": "https://GIT_USERNAME:GIT_TOKEN@github.com/example/my-site.git",
  "keepReleases": 2,
  "sshMultiplexing": false
}
```

Setup generates `applicationName` and `repository`; the other fields are
optional and shown with their default values. Replace the example credentials
with values appropriate for your project. Composer and Node.js paths are
configured per host in `host_inventory.yaml` (see below).

### Configure hosts

Edit the root `host_inventory.yaml` and set each environment's values:

- `hostname`: host or SSH alias that Deployer connects to.
- `stage`: environment name used by the deployment recipe.
- `branch`: Git branch deployed for that environment.
- `env_example`: environment template to use, such as `.env.staging` or
  `.env.dist`.
- `deploy_path`: directory on the host where releases are managed. For a path
  under the SSH user's home directory, prefix it with `~/` (for example,
  `~/sites/my-site`) so it resolves from the home directory rather than the
  current working directory.
- `config_file`: SSH configuration path recorded for the host and shown by the
  configuration check.
- `slack_notify`: notification setting (Slack notification tasks are currently
  placeholders).
- `composer_path`: Composer executable on the host, either a file path (for
  example, `/usr/local/psa/var/modules/composer/composer.phar`) or a command
  available on the host's `PATH`.
- `npm_path`: directory containing the `npm` executable (for example,
  `/opt/plesk/node/26/bin`). It is prepended to `PATH` when the release's
  frontend assets are built.

The included inventory defaults to `develop` for staging and `main` for
production. Set the hostnames and deployment paths for your project before
deploying. The SSH host must be reachable using the configured SSH settings.
The template's `composer_path` and `npm_path` values point at Plesk's Composer
and Node.js 26 locations; change them to match each server. `keepReleases` and
`sshMultiplexing` are set in `deployment_config.json`.

The selected environment template is used to initialize the shared `.env`
when needed. The deployed `.env` and `public/sitemap.xml` are shared between
releases. Concrete files, generated configuration, and site-language
directories are also kept in shared storage. The recipe does not manage
writable directory permissions, so make sure the web server can write to the
shared `public/application/files` and
`public/application/config/generated_overrides` directories on the host.

### Deployment commands

Check the selected host configuration before deploying:

```bash
composer dep config:check staging
```

This displays the application, repository, host, stage, branch, deploy path,
SSH config file, Slack setting, and the host's `composer_path` and `npm_path`
values as written in `host_inventory.yaml`. It does not check that those tools
exist on the server; that happens during deployment. For production, the check asks for confirmation.
You can also display the selected configuration without running the combined
check task:

```bash
composer dep config:display staging
```

Deploy to the configured environment with:

```bash
composer dep deploy staging
composer dep deploy production
```

The deployment uses the branch assigned to that host unless a Deployer option
overrides it. Before preparing a release, it runs these checks in order:

1. Asks for confirmation when deploying to production.
2. Checks that the target revision differs from the currently deployed
   revision. If they match, it stops with "Already up-to-date."
3. Inspects existing releases to decide whether this is a fresh install.
4. Checks that Composer exists at the host's `composer_path` and that
   `npm_path` contains an executable `npm`, stopping with an error if either
   is missing. These checks only run on hosts with existing releases; on a
   fresh install they are skipped.

It then installs Composer dependencies, runs `npm ci` and `npm run prod` on
the host, publishes the release, and performs Concrete package updates,
Doctrine proxy generation, cache clearing, and release cleanup. Run these
commands from the project root; `composer dep list` lists available Deployer
tasks.

To reinstall setup files, use:

```bash
composer setup-deployer -- --force
```

Without `--force`, existing copied files are left untouched. With it, setup
overwrites the copied `deploy.php` and `host_inventory.yaml`, so preserve any
local customizations before rerunning it.

[link-mix]: https://laravel.com/docs/5.5/mix
[link-webpack-mix-file]: ./webpack.mix.js
[link-packages-gitignore]: ./public/packages/.gitignore
[concrete-composer-link]: https://github.com/concretecms/composer
[classkit-link]: https://packagist.org/packages/limegreentangerine/class_kit
[toolkit-link]: https://packagist.org/packages/limegreentangerine/lgt_toolkit
[themekit-link]: https://packagist.org/packages/limegreentangerine/lgt_toolkit
[lgt-packagist-link]: https://packagist.org/packages/limegreentangerine
[lgt-satis-link]: https://packages.limegreentangerine.net
