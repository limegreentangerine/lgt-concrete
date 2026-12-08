# Changelog

All notable changes to this project skeleton are documented here. Changes affect
every new site created with `composer create-project limegreentangerine/lgt-concrete`;
existing sites need to pull changes in by hand.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.0.18] - 2026-12-08

### Removed

- The hard-coded `version` field in `composer.json`. Composer takes the package
  version from the git tag, so the static field was redundant and drifted out of
  date on each release.

## [0.0.17] - 2026-12-08

### Added

- Pest test suites: `composer test` (Unit + Feature), `composer test:build`
  (checks `public/mix-manifest.json` after `npm run prod`) and
  `composer test:contract` (checks a site created with `create-project`; skipped
  without `SITE_DIR`).
- Feature tests for the `bin/` tooling, run in throw-away temp skeletons.
- `npm run typecheck` (`tsc` + `svelte-check`) via `bin/typecheck-frontend.mjs`.
- `composer typecheck:ci`, which fails on PHPStan errors.
- GitHub Actions CI workflow with `php`, `frontend`, `secrets` (gitleaks) and
  `skeleton-contract` jobs, plus a CI badge in the README.
- php-cs-fixer and PHPStan now cover site-owned packages in `public/packages`
  (any package not listed in `public/packages/.gitignore`), via
  `bin/site-packages.php` and `phpstan-packages.php`.

### Changed

- PHPStan now also analyses `src/` and `bin/`.
- `toHttpsUrl()` / `getOriginHttpsUrl()` moved from `bin/setup-deployer.php` to
  `bin/lib/git-url.php` so they can be tested.
- Deploys now remove `codegraph.json` and `phpstan-packages.php` from releases.
- Applied php-cs-fixer formatting to the deploy recipe.

### Fixed

- Implicitly nullable `AssetList` parameter in `mixAsset()`.

## [0.0.16] - 2026-12-08

### Fixed

- `check:releases` no longer fails when `deploy_path` doesn't exist on the host
  yet.

## [0.0.15] - 2026-12-08

### Changed

- Composer and npm paths are now set per host (`composer_path` / `npm_path`) in
  `host_inventory.yaml` instead of in the deploy recipe.
- `.gitignore` updates.

### Added

- README documents the `GIT_USERNAME` / `GIT_TOKEN` `.env` prerequisite for
  `composer setup-deployer`.

## [0.0.14] - 2026-12-07

### Added

- `codegraph.json` config, with the CodeGraph index ignored in `.gitignore`.

## [0.0.13] - 2026-12-07

### Changed

- Deploy recipe: simplified the Composer/npm availability checks.

## [0.0.12] - 2026-12-02

### Changed

- Deploy recipe and host inventory changes for production deploys.
- Updated LGT toolkit packages.

## [0.0.11] - 2026-12-01

### Added

- Deployer setup: `composer setup-deployer [-- --force]` installs Deployer into
  `tools/deployer`, copies `deploy.php` and `host_inventory.yaml` to the project
  root and writes `deployment_config.json`.
- `composer dep` script for running Deployer tasks.
- Deployment documentation in the README.

### Changed

- Loading `.env` now throws if the file is missing.
- Requires `concretecms/dependency-patches` 1.11 and ignores the Twig and
  Flysystem security advisories that it patches.
- Updated Concrete core and `composer.lock`.

## [0.0.10] - 2026-11-23

Also tagged as `0.0.9`.

### Removed

- The `packages.limegreentangerine.net` repository entry from `composer.json`
  (configure it in global Composer config instead).

## [0.0.8] - 2026-11-19

### Changed

- Updated packages.

### Removed

- Default user registration settings (`email_registration`,
  `display_username_field`) from `public/application/config/concrete.php`.

## [0.0.7] - 2026-11-19

### Removed

- SMTP username/password prompts from `bin/setup-project.php`. Setup now asks
  you to fill in `MAIL_USERNAME` / `MAIL_PASSWORD` in `.env` instead.

## [0.0.6] - 2026-11-19

### Changed

- Input validation for the prompts in `bin/setup-project.php`.

## [0.0.5] - 2026-11-12

### Added

- `npm start` script.

### Changed

- Updated the Node engine requirement.

## [0.0.4] - 2026-11-12

### Fixed

- Node engine requirement in `package.json`.

## [0.0.3] - 2026-11-12

### Added

- SMTP username and password prompts in `bin/setup-project.php`, written to
  `.env`.
- Default Concrete config settings (including SMTP mail) in
  `public/application/config/concrete.php`, plus mail env vars in `.env.dist`
  and `.env.staging`.

## [0.0.2] - 2026-11-05

### Added

- `bin/update-packages-gitignore.php`, run after `composer install` and
  `composer update`, which adds Composer-installed packages to
  `public/packages/.gitignore`.

## [0.0.1] - 2026-11-03

### Added

- Live reload (BrowserSync) in `webpack.mix.js`.

### Changed

- Updated `tsconfig.json`.
- README formatting.

## [0.0.0] - 2026-10-21

First release of the LGT skeleton, forked from
[`concretecms/composer`](https://github.com/concretecms/composer). Pre-release
tags `1.0.0-rc.1` to `1.0.0-rc.5` were made the same day.

### Added

- `bin/setup-project.php`, run by `post-create-project-cmd`: renames the
  package and creates `public/application/files`.
- LGT private package repository and the preinstalled `class_kit`,
  `lgt_toolkit` and `theme_kit` packages.
- Laravel Mix build for `resources/` and per-theme `src/themes/<theme>` assets,
  and Svelte web components listed in `svelte-components.json`.
- `mix()` / `mixAsset()` asset helpers.
- Root `.env` loading and `live` / `staging` environment configs
  (`.env.dist`, `.env.staging`).
- Formatting (php-cs-fixer, Prettier), PHPStan and Pest tooling.
- `composer.lock` and `package-lock.json`.
- README covering setup, private package auth, scripts and the macOS
  `dependency-patches` known issue.

[Unreleased]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.18...HEAD
[0.0.18]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.17...0.0.18
[0.0.17]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.16...0.0.17
[0.0.16]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.15...0.0.16
[0.0.15]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.14...0.0.15
[0.0.14]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.13...0.0.14
[0.0.13]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.12...0.0.13
[0.0.12]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.11...0.0.12
[0.0.11]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.10...0.0.11
[0.0.10]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.8...0.0.10
[0.0.8]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.7...0.0.8
[0.0.7]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.6...0.0.7
[0.0.6]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.5...0.0.6
[0.0.5]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.4...0.0.5
[0.0.4]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.3...0.0.4
[0.0.3]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.2...0.0.3
[0.0.2]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.1...0.0.2
[0.0.1]: https://github.com/limegreentangerine/lgt-concrete/compare/0.0.0...0.0.1
[0.0.0]: https://github.com/limegreentangerine/lgt-concrete/releases/tag/0.0.0
