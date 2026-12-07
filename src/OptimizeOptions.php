<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The options of Document::optimizeWith() (awz_optimize_options): a preset, the steps switched on
 * or off over it, and the values of the image steps. A null keeps the value of the preset.
 */
final class OptimizeOptions
{
    /**
     * @param OptimizePreset $preset The preset that the other options change.
     * @param list<OptimizeStep> $on The steps to run although the preset leaves them out.
     * @param list<OptimizeStep> $off The steps to leave out although the preset runs them.
     * @param int|null $jpegQuality The JPEG quality of photos, from 1 to 100.
     * @param bool $jpegForScreenshots Whether 8-bit images with few colours (screenshots, charts) may be stored as JPEG too.
     * @param float|null $imageDpi The resolution in pixels per inch that resampled images get.
     * @param float|null $imageDpiThreshold The resolution in pixels per inch above which an image is resampled.
     * @param float|null $bilevelDpi The resolution in pixels per inch that resampled 1-bit images get; 600 when null.
     * @param float|null $bilevelDpiThreshold The resolution in pixels per inch above which a 1-bit image is resampled; 900 when null.
     */
    public function __construct(
        public readonly OptimizePreset $preset = OptimizePreset::Default,
        public readonly array $on = [],
        public readonly array $off = [],
        public readonly ?int $jpegQuality = null,
        public readonly bool $jpegForScreenshots = false,
        public readonly ?float $imageDpi = null,
        public readonly ?float $imageDpiThreshold = null,
        public readonly ?float $bilevelDpi = null,
        public readonly ?float $bilevelDpiThreshold = null,
    ) {
    }
}
