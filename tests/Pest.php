<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

// uses(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create a throw-away copy of the project skeleton in the system temp dir.
 *
 * @param array<string, string|null> $files map of relative path => contents
 *                                          (null creates an empty directory)
 * @param string[]                   $copy  repo-relative paths to copy in as-is
 *                                          (e.g. 'bin/site-packages.php')
 */
function makeSkeleton(array $files = [], array $copy = [], string $name = ''): string
{
    $root = sys_get_temp_dir() . '/lgt-test-' . bin2hex(random_bytes(6)) . ($name !== '' ? '/' . $name : '');
    mkdir($root, 0777, true);
    // Resolve symlinks (macOS /var -> /private/var) so paths match __DIR__ in copied scripts.
    $root = realpath($root);
    $GLOBALS['__lgtSkeletons'][] = $name !== '' ? dirname($root) : $root;

    foreach ($copy as $path) {
        $files[$path] = file_get_contents(dirname(__DIR__) . '/' . $path);
    }

    foreach ($files as $path => $contents) {
        $target = $root . '/' . $path;
        if ($contents === null) {
            @mkdir($target, 0777, true);
            continue;
        }
        @mkdir(dirname($target), 0777, true);
        file_put_contents($target, $contents);
    }

    return $root;
}

/**
 * Remove every skeleton created by makeSkeleton() during the current test.
 */
function cleanupSkeletons(): void
{
    foreach ($GLOBALS['__lgtSkeletons'] ?? [] as $dir) {
        removeDirectory($dir);
    }
    $GLOBALS['__lgtSkeletons'] = [];
}

function removeDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($items as $item) {
        $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($dir);
}

/**
 * Run a PHP script inside a skeleton as a separate process.
 *
 * @param  array<string, string>                      $env
 * @return array{code: int, out: string, err: string}
 */
function runScript(string $root, string $script, ?string $stdin = '', array $env = []): array
{
    $process = proc_open(
        [PHP_BINARY, '-d', 'error_reporting=' . (E_ALL & ~E_DEPRECATED), $script],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $env + ['PATH' => (string) getenv('PATH')],
    );

    if ($stdin !== null) {
        fwrite($pipes[0], $stdin);
    }
    fclose($pipes[0]);

    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return ['code' => proc_close($process), 'out' => (string) $out, 'err' => (string) $err];
}

/**
 * Require a PHP file in an isolated scope and return its result.
 */
function requireIsolated(string $file): mixed
{
    return (static fn(string $__file) => require $__file)($file);
}
