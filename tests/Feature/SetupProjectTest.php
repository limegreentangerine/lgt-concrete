<?php

afterEach(fn() => cleanupSkeletons());

function setupSkeleton(array $files = [], string $name = 'my.site.local'): string
{
    $composer = [
        'name' => 'limegreentangerine/lgt-concrete',
        'scripts' => [
            'post-create-project-cmd' => ['@php bin/setup-project.php', 'npm install'],
            'test' => ['@test:unit'],
        ],
    ];

    return makeSkeleton(
        $files + ['composer.json' => json_encode($composer), 'public/application' => null],
        ['bin/setup-project.php'],
        $name,
    );
}

function composerJson(string $root): array
{
    return json_decode(file_get_contents($root . '/composer.json'), true);
}

it('defaults the package name from the directory name', function () {
    $root = setupSkeleton();

    $result = runScript($root, 'bin/setup-project.php', "\n");

    expect($result['code'])->toBe(0)
        ->and(composerJson($root)['name'])->toBe('limegreentangerine/my-site');
});

it('uses the default name when STDIN is closed (non-interactive create-project)', function () {
    $root = setupSkeleton();

    $result = runScript($root, 'bin/setup-project.php', null);

    expect($result['code'])->toBe(0)
        ->and(composerJson($root)['name'])->toBe('limegreentangerine/my-site');
});

it('accepts a custom package name', function () {
    $root = setupSkeleton();

    runScript($root, 'bin/setup-project.php', "acme/test-site\n");

    expect(composerJson($root)['name'])->toBe('acme/test-site');
});

it('prompts again for an invalid package name', function () {
    $root = setupSkeleton();

    $result = runScript($root, 'bin/setup-project.php', "Bad Name\nacme/ok\n");

    expect($result['out'])->toContain('Invalid package name')
        ->and(composerJson($root)['name'])->toBe('acme/ok');
});

it('removes post-create-project-cmd and keeps the other scripts', function () {
    $root = setupSkeleton();

    runScript($root, 'bin/setup-project.php', "\n");

    expect(composerJson($root)['scripts'])
        ->not->toHaveKey('post-create-project-cmd')
        ->toHaveKey('test');
});

it('creates the application files directory', function () {
    $root = setupSkeleton();

    runScript($root, 'bin/setup-project.php', "\n");

    expect($root . '/public/application/files')->toBeDirectory();
});

it('creates a private .env with the mail credential keys', function () {
    $root = setupSkeleton();

    runScript($root, 'bin/setup-project.php', "\n");

    // TODO: $smtpUsername / $smtpPassword are never defined in setup-project.php,
    // so the values are always empty. Update this when that is fixed.
    expect(file_get_contents($root . '/.env'))->toBe("MAIL_USERNAME=''\nMAIL_PASSWORD=''\n")
        ->and(fileperms($root . '/.env') & 0777)->toBe(0600);
});

it('updates existing .env keys in place and preserves other lines and CRLF endings', function () {
    $root = setupSkeleton([
        '.env' => "DB_USERNAME=root\r\nexport MAIL_USERNAME=old\r\nMAIL_PASSWORD = secret\r\nOTHER=1",
    ]);

    runScript($root, 'bin/setup-project.php', "\n");

    expect(file_get_contents($root . '/.env'))
        ->toBe("DB_USERNAME=root\r\nexport MAIL_USERNAME=''\r\nMAIL_PASSWORD =''\r\nOTHER=1\r\n");
});
