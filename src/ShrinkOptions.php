<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * How Document::shrinkWith() stores images with fewer pixels (awz_shrink_options).
 */
final class ShrinkOptions
{
    /**
     * @param list<float>|null $scales The image scales to try, in order, each above 0 and at most 1; 0.75, 0.5, 0.35 and 0.25 when null.
     * @param int|null $minimumPixels The smallest width or height in pixels that an image keeps; 32 when null.
     * @param list<int>|null $jpegQualities The JPEG qualities to try for photos, best first, each from 1 to 100; 80 and 60 when null. An empty list stores every image losslessly.
     * @param OptimizeOptions|null $optimize The steps of Document::optimizeWith() that run first, before the search for the size; null for the lossless save alone.
     */
    public function __construct(
        public readonly ?array $scales = null,
        public readonly ?int $minimumPixels = null,
        public readonly ?array $jpegQualities = null,
        public readonly ?OptimizeOptions $optimize = null,
    ) {
    }
}
