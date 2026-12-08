<?php

afterEach(fn() => cleanupSkeletons());

const GITIGNORE_HEADER = "# for packages installed through composer add them to this gitignore\n";

function packagesSkeleton(array $files): string
{
    return makeSkeleton($files, ['bin/update-packages-gitignore.php', 'bin/site-packages.php']);
}

function updateGitignore(string $root): array
{
    return runScript($root, 'bin/update-packages-gitignore.php');
}

it('adds packages that have a composer.json and skips site-owned ones', function () {
    $root = packagesSkeleton([
        'public/packages/class_kit/composer.json' => '{}',
        'public/packages/lgt_toolkit/composer.json' => '{}',
        'public/packages/site_package/controller.php' => '<?php',
    ]);

    $result = updateGitignore($root);

    expect($result['code'])->toBe(0)
        ->and(file_get_contents($root . '/public/packages/.gitignore'))
        ->toBe(GITIGNORE_HEADER . "class_kit/\nlgt_toolkit/\n");
});

it('keeps existing entries, de-duplicates and sorts them', function () {
    $root = packagesSkeleton([
        'public/packages/.gitignore' => "# old header\nzeta/\nclass_kit/\n\n",
        'public/packages/class_kit/composer.json' => '{}',
        'public/packages/alpha/composer.json' => '{}',
    ]);

    updateGitignore($root);

    expect(file_get_contents($root . '/public/packages/.gitignore'))
        ->toBe(GITIGNORE_HEADER . "alpha/\nclass_kit/\nzeta/\n");
});

it('is idempotent', function () {
    $root = packagesSkeleton([
        'public/packages/class_kit/composer.json' => '{}',
        'public/packages/site_package' => null,
    ]);

    updateGitignore($root);
    $first = file_get_contents($root . '/public/packages/.gitignore');
    updateGitignore($root);

    expect(file_get_contents($root . '/public/packages/.gitignore'))->toBe($first);
});

it('fails when public/packages does not exist', function () {
    $root = packagesSkeleton([]);

    $result = updateGitignore($root);

    expect($result['code'])->toBe(1)
        ->and($result['out'])->toContain('does not exist');
});

it('leaves exactly the site-owned packages for the lint tooling', function () {
    $root = packagesSkeleton([
        'public/packages/class_kit/composer.json' => '{}',
        'public/packages/lgt_toolkit/composer.json' => '{}',
        'public/packages/site_one/controller.php' => '<?php',
        'public/packages/site_two/controller.php' => '<?php',
    ]);

    updateGitignore($root);

    expect(array_map('basename', requireIsolated($root . '/bin/site-packages.php')))
        ->toBe(['site_one', 'site_two']);
});
