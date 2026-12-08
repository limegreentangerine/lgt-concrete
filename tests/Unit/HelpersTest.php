<?php

use function Concrete5\Composer\mix;
use function Concrete5\Composer\mixAsset;

it('mix works', function () {
    expect(mix('/foo', __DIR__ . '/../fixtures'))
        ->toBe('/baz')
        ->and(mix('/foo', __DIR__ . '/../fixtures/hotdir'))
        ->toBe('https://example.com:1337/foo');
});

it('mixAsset works', function () {
    $list = Mockery::spy(\Concrete\Core\Asset\AssetList::class);
    $registered = null;
    $list->expects('registerAsset')->twice()->with(Mockery::capture($registered));

    expect(mixAsset('/foo', 'js', __DIR__ . '/../fixtures', $list))
        ->toBe($registered)
        ->getAssetPosition()->toBe(\Concrete\Core\Asset\AssetInterface::ASSET_POSITION_FOOTER)
        ->getAssetURL()->toBe('/baz')

        // Test with hotdir
        ->and(mixAsset('/foo', 'js', __DIR__ . '/../fixtures/hotdir', $list))
        ->toBe($registered)
        ->getAssetPosition()->toBe(\Concrete\Core\Asset\AssetInterface::ASSET_POSITION_FOOTER)
        ->getAssetURL()->toBe('https://example.com:1337/foo');
});

// mix() caches manifests per directory in a static, so each case below uses
// its own fresh directory.
afterEach(fn() => cleanupSkeletons());

it('mix returns the given path when it is not in the manifest', function () {
    $dir = makeSkeleton(['mix-manifest.json' => '{"/foo": "/foo?id=123"}']);

    expect(mix('/bar', $dir))->toBe('/bar')
        ->and(mix('/foo', $dir))->toBe('/foo?id=123');
});

it('mix returns the given path when there is no manifest or hot file', function () {
    expect(mix('/foo', makeSkeleton()))->toBe('/foo');
});

it('mix falls back to //localhost:8080 for a hot file without an http(s) URL', function () {
    $dir = makeSkeleton(['hot' => "something-else\n"]);

    expect(mix('/foo', $dir))->toBe('//localhost:8080/foo');
});

it('mix prefers the hot file over the manifest and escapes the URL', function () {
    $dir = makeSkeleton([
        'hot' => "http://localhost:3000/\n",
        'mix-manifest.json' => '{"/foo": "/foo?id=123"}',
    ]);

    expect(mix('/foo?a=1&b=2', $dir))->toBe('http://localhost:3000/foo?a=1&amp;b=2');
});

it('mixAsset creates a css asset and infers the extension from the path', function () {
    $dir = makeSkeleton(['mix-manifest.json' => '{"/site.css": "/site.css?id=1"}']);
    $list = Mockery::spy(\Concrete\Core\Asset\AssetList::class);

    $asset = mixAsset('/site.css', null, $dir, $list);

    expect($asset)->toBeInstanceOf(\Concrete\Core\Asset\CssAsset::class)
        ->getAssetURL()->toBe('/site.css?id=1');
    $list->shouldHaveReceived('registerAsset')->once()->with($asset);
});

it('mixAsset rejects unsupported extensions', function () {
    mixAsset('/image.png', null, makeSkeleton(), Mockery::spy(\Concrete\Core\Asset\AssetList::class));
})->throws(InvalidArgumentException::class, 'Only js and css are supported');

it('mixAsset rejects a missing manifest directory', function () {
    mixAsset('/foo.js', 'js', '/does/not/exist', Mockery::spy(\Concrete\Core\Asset\AssetList::class));
})->throws(InvalidArgumentException::class, 'Invalid manifest directory');
