<?php

/*
 * Build contract: run after `npm run prod` (see `composer test:build`).
 * Checks that every source the asset pipeline should compile ended up in
 * public/mix-manifest.json and on disk.
 */

function projectRoot(): string
{
    return dirname(__DIR__, 2);
}

function mixManifest(): array
{
    $file = projectRoot() . '/public/mix-manifest.json';
    expect($file)->toBeFile();

    return json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, string> manifest key => description
 */
function expectedBuildOutputs(): array
{
    $root = projectRoot();
    $outputs = [
        '/application/js/main.js' => 'resources/js/main.js',
        '/application/css/main.css' => 'resources/css/main.scss',
    ];

    foreach (glob($root . '/src/themes/*', GLOB_ONLYDIR) ?: [] as $themeDir) {
        $theme = basename($themeDir);
        if (is_file($themeDir . '/scss/site.scss')) {
            $outputs["/application/themes/{$theme}/css/site.css"] = "src/themes/{$theme}/scss/site.scss";
        }
        if (is_file($themeDir . '/ts/site.ts')) {
            $outputs["/application/themes/{$theme}/js/site.js"] = "src/themes/{$theme}/ts/site.ts";
        }
    }

    $components = json_decode(file_get_contents($root . '/svelte-components.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($components as $dir) {
        $key = '/' . preg_replace('#^/?public/#', '', rtrim($dir, '/')) . '/view.js';
        $outputs[$key] = "{$dir}/ts/index.ts";
    }

    return $outputs;
}

it('compiles every asset source into the mix manifest', function () {
    $manifest = mixManifest();

    foreach (expectedBuildOutputs() as $key => $source) {
        $this->assertArrayHasKey($key, $manifest, "{$source} was not compiled to {$key}");
    }
});

it('writes every manifest entry to disk', function () {
    foreach (array_keys(mixManifest()) as $key) {
        expect(projectRoot() . '/public' . $key)->toBeFile();
    }
});
