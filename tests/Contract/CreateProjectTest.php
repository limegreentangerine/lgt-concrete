<?php

/*
 * Skeleton contract: checks a site created with
 * `composer create-project limegreentangerine/lgt-concrete`.
 *
 * Run inside (or against) the new site with SITE_DIR set, e.g.
 *   SITE_DIR=$PWD SITE_PACKAGE_NAME=acme/test-site composer test:contract
 * Skipped when SITE_DIR is not set.
 */

beforeEach(function () {
    $siteDir = getenv('SITE_DIR');
    if (!$siteDir) {
        $this->markTestSkipped('SITE_DIR is not set; run against a site made by composer create-project.');
    }
    $this->site = rtrim($siteDir, '/');
});

it('renames the package and removes the create-project hook', function () {
    $composer = json_decode(file_get_contents($this->site . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['name'])->not->toBe('limegreentangerine/lgt-concrete')
        ->and($composer['scripts'])->not->toHaveKey('post-create-project-cmd');

    if ($expected = getenv('SITE_PACKAGE_NAME')) {
        expect($composer['name'])->toBe($expected);
    }
});

it('creates a private .env file', function () {
    expect($this->site . '/.env')->toBeFile()
        ->and(fileperms($this->site . '/.env') & 0777)->toBe(0600);
});

it('creates the application files directory', function () {
    expect($this->site . '/public/application/files')->toBeDirectory();
});

it('installs Concrete core and the LGT packages', function () {
    expect($this->site . '/public/concrete')->toBeDirectory()
        ->and($this->site . '/public/packages/class_kit')->toBeDirectory()
        ->and($this->site . '/public/packages/lgt_toolkit')->toBeDirectory();
});

it('gitignores the Composer-installed packages', function () {
    expect(file_get_contents($this->site . '/public/packages/.gitignore'))
        ->toContain("class_kit/\n")
        ->toContain("lgt_toolkit/\n");
});

it('installs the npm dependencies', function () {
    expect($this->site . '/node_modules')->toBeDirectory();
});

it('ships the CI workflow to the new site', function () {
    expect($this->site . '/.github/workflows/ci.yml')->toBeFile();
});
