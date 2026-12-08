<?php

require_once dirname(__DIR__, 2) . '/bin/lib/git-url.php';

beforeEach(function () {
    $this->env = $_ENV;
    $_ENV['GIT_USERNAME'] = 'deploy-user';
    $_ENV['GIT_TOKEN'] = 'tok3n';
});

afterEach(function () {
    $_ENV = $this->env;
    cleanupSkeletons();
});

it('converts remote URLs to authenticated https URLs', function (string $remote, string $expected) {
    expect(toHttpsUrl($remote))->toBe($expected);
})->with([
    'scp-style' => ['git@github.com:acme/site.git', 'https://deploy-user:tok3n@github.com/acme/site.git'],
    'scp-style without user' => ['github.com:acme/site.git', 'https://deploy-user:tok3n@github.com/acme/site.git'],
    'ssh url with port' => ['ssh://git@github.com:22/acme/site.git', 'https://deploy-user:tok3n@github.com/acme/site.git'],
    'git+ssh url' => ['git+ssh://git@github.com/acme/site.git', 'https://deploy-user:tok3n@github.com/acme/site.git'],
    'https url with credentials' => ['https://old:creds@github.com/acme/site.git', 'https://deploy-user:tok3n@github.com/acme/site.git'],
    'https url' => ['https://github.com/acme/site', 'https://deploy-user:tok3n@github.com/acme/site'],
]);

it('optionally strips the .git suffix', function () {
    expect(toHttpsUrl('git@github.com:acme/site.git', true))
        ->toBe('https://deploy-user:tok3n@github.com/acme/site');
});

it('returns null for local paths', function (string $remote) {
    expect(toHttpsUrl($remote))->toBeNull();
})->with(['/srv/git/site.git', './site.git']);

it('exits with an error when GIT_USERNAME or GIT_TOKEN is missing', function () {
    $root = makeSkeleton([
        'run.php' => "<?php\nrequire 'bin/lib/git-url.php';\n\$_ENV['GIT_USERNAME'] = 'u';\necho toHttpsUrl('git@github.com:acme/site.git');\n",
    ], ['bin/lib/git-url.php']);

    $result = runScript($root, 'run.php');

    expect($result['code'])->toBe(1)
        ->and($result['out'])->toBe('')
        ->and($result['err'])->toContain('GIT USERNAME AND/OR TOKEN MISSING');
});

it('reads the origin remote of a git repository', function () {
    $root = makeSkeleton(['.keep' => '']);
    exec('git -C ' . escapeshellarg($root) . ' init -q && git -C ' . escapeshellarg($root)
        . ' remote add origin git@github.com:acme/site.git');

    expect(getOriginHttpsUrl($root))->toBe('https://deploy-user:tok3n@github.com/acme/site.git')
        ->and(getOriginHttpsUrl($root, true))->toBe('https://deploy-user:tok3n@github.com/acme/site');
});

it('returns null when there is no origin remote', function () {
    $root = makeSkeleton(['.keep' => '']);
    exec('git -C ' . escapeshellarg($root) . ' init -q');

    expect(getOriginHttpsUrl($root))->toBeNull();
});
