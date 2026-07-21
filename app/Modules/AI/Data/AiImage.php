<?php

namespace App\Modules\AI\Data;

/**
 * A vision-ready image block after ImagePipeline processing (downscaled, JPEG,
 * EXIF-stripped). base64 payload for the Anthropic image content block.
 */
class AiImage
{
    public function __construct(
        public readonly string $base64,
        public readonly string $mediaType = 'image/jpeg',
        public readonly int $bytes = 0,
        public readonly int $longEdge = 0,
    ) {}

    public function toContentBlock(): array
    {
        return [
            'type' => 'image',
            'source' => [
                'type' => 'base64',
                'media_type' => $this->mediaType,
                'data' => $this->base64,
            ],
        ];
    }
}
