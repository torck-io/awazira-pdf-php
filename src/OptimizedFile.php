<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What Document::optimizeWith() made.
 */
final class OptimizedFile
{
    /**
     * @param string $pdf The optimized file; the original when no smaller file came out.
     * @param string $report The report as JSON: size, originalSize, keptOriginal, bytesSaved (per step), skippedSteps and the image, font and stream counts.
     */
    public function __construct(
        public readonly string $pdf,
        public readonly string $report,
    ) {
    }
}
