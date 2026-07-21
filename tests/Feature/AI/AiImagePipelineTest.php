<?php

use App\Modules\AI\Services\ImagePipeline;
use App\Modules\AI\Support\ImageRejectedException;

/* PLAYBOOK 7B.5 / 8A: downscale, JPEG re-encode (EXIF/GPS strip), friendly rejection. */

beforeEach(function () {
    if (! extension_loaded('gd')) {
        $this->markTestSkipped('GD extension not available.');
    }
});

it('rejects an empty or unreadable input with a friendly message', function () {
    expect(fn () => app(ImagePipeline::class)->process(''))->toThrow(ImageRejectedException::class);
    expect(fn () => app(ImagePipeline::class)->process('not-an-image'))->toThrow(ImageRejectedException::class);
});

it('downscales to the configured long-edge cap and re-encodes to JPEG', function () {
    // A 2400x1200 image should be capped to 1568 on the long edge.
    $gd = imagecreatetruecolor(2400, 1200);
    ob_start();
    imagejpeg($gd);
    $binary = ob_get_clean();
    imagedestroy($gd);

    $image = app(ImagePipeline::class)->process($binary);

    expect($image->mediaType)->toBe('image/jpeg');
    expect($image->longEdge)->toBeLessThanOrEqual((int) config('ai.images.max_long_edge'));
    expect($image->base64)->not->toBeEmpty();
});

it('flags oversized processed images for a count-tokens preflight', function () {
    $pipeline = app(ImagePipeline::class);
    $small = new \App\Modules\AI\Data\AiImage('x', 'image/jpeg', bytes: 100);
    $big = new \App\Modules\AI\Data\AiImage('x', 'image/jpeg', bytes: 5 * 1024 * 1024);

    expect($pipeline->needsPreflight($small))->toBeFalse();
    expect($pipeline->needsPreflight($big))->toBeTrue();
});
