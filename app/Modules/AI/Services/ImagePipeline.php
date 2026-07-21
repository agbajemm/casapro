<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Data\AiImage;
use App\Modules\AI\Support\ImageRejectedException;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Vision economy (PLAYBOOK 7B.5, 8A). Every AI-bound image passes here first:
 *  - downscale to the config long-edge cap (1568px) since token cost scales with
 *    pixel area,
 *  - re-encode to JPEG at the config quality (~80), which also strips EXIF/GPS,
 *  - optional crop to a region of interest (meter, plate) before sending,
 *  - a byte threshold above which the caller runs a count_tokens preflight,
 *  - friendly rejection of absurd inputs before spending anything.
 */
class ImagePipeline
{
    // Hard sanity ceiling: refuse inputs no legitimate photo would hit.
    private const MAX_INPUT_BYTES = 25 * 1024 * 1024;

    private const MAX_INPUT_EDGE = 20000;

    public function __construct(private ?ImageManager $manager = null) {}

    private function manager(): ImageManager
    {
        return $this->manager ??= ImageManager::gd();
    }

    /**
     * @param  array{x:int,y:int,width:int,height:int}|null  $crop  region of interest
     */
    public function process(string $binary, ?array $crop = null): AiImage
    {
        if ($binary === '' || strlen($binary) > self::MAX_INPUT_BYTES) {
            throw new ImageRejectedException('That image is too large to process. Please send a normal photo.');
        }

        try {
            $image = $this->manager()->read($binary);
        } catch (Throwable $e) {
            throw new ImageRejectedException('That file could not be read as an image.');
        }

        if ($image->width() > self::MAX_INPUT_EDGE || $image->height() > self::MAX_INPUT_EDGE) {
            throw new ImageRejectedException('That image\'s dimensions are unreasonably large.');
        }

        if ($crop) {
            $image->crop($crop['width'], $crop['height'], $crop['x'], $crop['y']);
        }

        $cap = (int) config('ai.images.max_long_edge', 1568);
        // scaleDown never upscales: it only shrinks the long edge to the cap.
        $image->scaleDown($cap, $cap);

        $quality = (int) config('ai.images.jpeg_quality', 80);
        $encoded = (string) $image->toJpeg($quality); // re-encode strips EXIF incl. GPS

        return new AiImage(
            base64: base64_encode($encoded),
            mediaType: 'image/jpeg',
            bytes: strlen($encoded),
            longEdge: max($image->width(), $image->height()),
        );
    }

    /** Whether the processed image is large enough to warrant a count_tokens preflight. */
    public function needsPreflight(AiImage $image): bool
    {
        return $image->bytes > (int) config('ai.images.preflight_threshold_bytes', 2 * 1024 * 1024);
    }
}
