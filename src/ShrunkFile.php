<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What Document::shrinkWith() made.
 */
final class ShrunkFile
{
    /**
     * @param string $pdf The smallest file the library made.
     * @param bool $reached Whether it fits the size asked for.
     * @param float $scale The image scale the file uses; 1 when the images keep their pixels.
     * @param int|null $jpegQuality The JPEG quality photos were stored with, or null when no image was stored as JPEG.
     * @param string|null $optimizeReport The report of the optimize steps as JSON, as OptimizedFile::$report, or null without ShrinkOptions::$optimize.
     */
    public function __construct(
        public readonly string $pdf,
        public readonly bool $reached,
        public readonly float $scale,
        public readonly ?int $jpegQuality = null,
        public readonly ?string $optimizeReport = null,
    ) {
    }
}
