<?php

afterEach(fn() => cleanupSkeletons());

function sitePackages(array $files): array
{
    $root = makeSkeleton($files, ['bin/site-packages.php']);

    return array_map('basename', requireIsolated($root . '/bin/site-packages.php'));
}

it('returns every package directory when there is no .gitignore', function () {
    expect(sitePackages([
        'public/packages/alpha' => null,
        'public/packages/beta' => null,
    ]))->toBe(['alpha', 'beta']);
});

it('excludes packages listed in .gitignore, with or without a trailing slash', function () {
    expect(sitePackages([
        'public/packages/.gitignore' => "class_kit/\nlgt_toolkit\n",
        'public/packages/class_kit' => null,
        'public/packages/lgt_toolkit' => null,
        'public/packages/site_package' => null,
    ]))->toBe(['site_package']);
});

it('ignores comments and blank lines in .gitignore', function () {
    expect(sitePackages([
        'public/packages/.gitignore' => "# site_package/\n\n   \nclass_kit/\n",
        'public/packages/class_kit' => null,
        'public/packages/site_package' => null,
    ]))->toBe(['site_package']);
});

it('only returns directories', function () {
    expect(sitePackages([
        'public/packages/README.md' => 'not a package',
        'public/packages/site_package' => null,
    ]))->toBe(['site_package']);
});

it('matches whole package names, not prefixes', function () {
    expect(sitePackages([
        'public/packages/.gitignore' => "foo/\n",
        'public/packages/foo' => null,
        'public/packages/foobar' => null,
    ]))->toBe(['foobar']);
});

it('returns an empty list when public/packages is empty or missing', function () {
    expect(sitePackages(['public/packages' => null]))->toBe([])
        ->and(sitePackages([]))->toBe([]);
});
