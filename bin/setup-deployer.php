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

require_once __DIR__ . '/lib/git-url.php';

$gitUrl = getOriginHttpsUrl($root) ?? 'No origin remote found';

$deploymentConfig = [
    'applicationName' => $applicationName,
    'repository' => $gitUrl
];
$json = json_encode($deploymentConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
file_put_contents('deployment_config.json', $json . PHP_EOL);

echo "deployment_config.json created." . PHP_EOL;

echo "Update your deployment hosts in {$root}/host_inventory.yaml" . PHP_EOL;
