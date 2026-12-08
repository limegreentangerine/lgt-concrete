<?php

// Adds site-owned packages in public/packages (those not listed in
// public/packages/.gitignore) to the PHPStan paths. Included from phpstan.neon.
$packageDirs = require __DIR__ . '/bin/site-packages.php';

$excludePaths = array_values(array_filter(
    array_map(fn (string $dir) => $dir . '/vendor', $packageDirs),
    'is_dir',
));

return [
    'parameters' => [
        'paths' => $packageDirs,
        'excludePaths' => [
            'analyseAndScan' => $excludePaths,
        ],
    ],
];
