#!/usr/bin/env php
<?php

declare(strict_types=1);

/** use `composer setup-deployer -- --force` in command line to overwrite existing files */
$force = in_array('--force', $argv, true);
$root = dirname(__DIR__);
$path = 'tools/deployer';
$dir = $root . DIRECTORY_SEPARATOR . $path;


$cmd = 'composer install --no-interaction --working-dir=' . escapeshellarg($dir) . ' 2>&1';

exec($cmd, $output, $exitCode);

if ($exitCode !== 0) {
    throw new RuntimeException("Composer failed:\n" . implode("\n", $output));
} else {
    echo "Composer installed deployer to $path." . PHP_EOL;
}

require $path . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$resources = $dir . DIRECTORY_SEPARATOR . 'resources';
$resourcesIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($resources, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($resourcesIterator as $item) {
    $relativePath = substr($item->getPathname(), strlen($resources) + 1);
    $destination = $root . DIRECTORY_SEPARATOR . $relativePath;

    if (file_exists($destination) && !$force) {
        echo "{$relativePath} exists at {$destination} -- (ignored)\n";
        continue;
    } elseif (!copy($item->getPathname(), $destination)) {
        fwrite(STDERR, "Unable to copy: {$relativePath}\n");
        exit(1);
    } else {
        echo "{$relativePath} created." . PHP_EOL;
    }
}

$composerFile = $root . '/composer.json';
$composer = json_decode(
    file_get_contents($composerFile),
    true,
    512,
    JSON_THROW_ON_ERROR
);
$applicationName = $composer['name'];

function getOriginHttpsUrl(string $dir, bool $stripDotGit = false): ?string
{
    $url = trim((string) shell_exec(
        'git -C ' . escapeshellarg($dir) . ' config --get remote.origin.url 2>/dev/null'
    ));

    if ($url === '') {
        return null;
    }

    return toHttpsUrl($url, $stripDotGit);
}

function toHttpsUrl(string $url, bool $stripDotGit = false): ?string
{
    // SCP-style: git@github.com:user/repo.git
    if (preg_match('#^(?:[^@/]+@)?([^:/]+):(?!//)(.+)$#', $url, $m)) {
        $host = $m[1];
        $path = $m[2];
    }
    // URL-style: ssh://, git://, http://, https://, git+ssh://
    elseif (preg_match('#^[a-z+]+://(?:[^@/]+@)?([^/:]+)(?::\d+)?/(.+)$#i', $url, $m)) {
        $host = $m[1];
        $path = $m[2];
    } else {
        return null; // local path or unrecognised format
    }

    $path = ltrim($path, '/');

    if ($stripDotGit) {
        $path = preg_replace('#\.git$#', '', $path);
    }

    $username = $_ENV['GIT_USERNAME'] ?? null;
    $token = $_ENV['GIT_TOKEN'] ?? null;

    if (empty($username) || empty($token)) {
        fwrite(STDERR, "\nGIT USERNAME AND/OR TOKEN MISSING FROM .env FILE.\n");
        exit(1);
    }

    return "https://{$username}:{$token}@{$host}/{$path}";
}

$gitUrl = getOriginHttpsUrl($root) ?? 'No origin remote found';

$deploymentConfig = [
    'applicationName' => $applicationName,
    'repository' => $gitUrl
];
$json = json_encode($deploymentConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
file_put_contents('deployment_config.json', $json . PHP_EOL);

echo "deployment_config.json created." . PHP_EOL;

echo "Update your deployment hosts in {$root}/host_inventory.yaml" . PHP_EOL;
