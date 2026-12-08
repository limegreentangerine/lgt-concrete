<?php

afterEach(fn() => cleanupSkeletons());

function lintSkeleton(array $files): string
{
    $repo = dirname(__DIR__, 2);

    // Create every directory the cs-fixer config passes to Finder::in().
    preg_match_all("#__DIR__ \\. '/([^']+)'#", file_get_contents($repo . '/.php-cs-fixer.dist.php'), $matches);
    foreach ($matches[1] as $dir) {
        $files[$dir] ??= null;
    }

    return makeSkeleton($files + [
        'public/packages/.gitignore' => "class_kit/\n",
        'public/packages/class_kit/controller.php' => "<?php\n",
        'public/packages/site_package/controller.php' => "<?php\n",
        'public/packages/site_package/vendor/autoload.php' => "<?php\n",
    ], ['.php-cs-fixer.dist.php', 'phpstan-packages.php', 'bin/site-packages.php']);
}

it('includes site packages in php-cs-fixer but not composer-installed ones', function () {
    $root = lintSkeleton([]);

    $config = requireIsolated($root . '/.php-cs-fixer.dist.php');
    $files = array_map(
        fn(SplFileInfo $file) => substr($file->getPathname(), strlen($root) + 1),
        iterator_to_array($config->getFinder(), false),
    );

    expect($config)->toBeInstanceOf(PhpCsFixer\Config::class)
        ->and($files)->toContain('public/packages/site_package/controller.php')
        ->not->toContain('public/packages/class_kit/controller.php')
        ->not->toContain('public/packages/site_package/vendor/autoload.php');
});

it('adds site packages to the PHPStan paths and excludes their vendor directories', function () {
    $root = lintSkeleton([
        'public/packages/other_package/controller.php' => "<?php\n",
    ]);

    $config = requireIsolated($root . '/phpstan-packages.php');

    expect($config['parameters']['paths'])->toBe([
        $root . '/public/packages/other_package',
        $root . '/public/packages/site_package',
    ])->and($config['parameters']['excludePaths']['analyseAndScan'])->toBe([
        $root . '/public/packages/site_package/vendor',
    ]);
});
