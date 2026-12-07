<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The preset of OptimizeOptions: the steps that run and the values of the image steps (awz_optimize_preset).
 */
enum OptimizePreset: int
{
    /** Every step but removing the metadata; images above 450 dpi resampled to 300 dpi, photos as JPEG at quality 85. The same as the print preset; the default. */
    case Default = 0;

    /** The lossless steps only: no step changes image pixels. */
    case Lossless = 1;

    /** As the default, with images above 225 dpi resampled to 150 dpi and photos at quality 75. */
    case Screen = 2;

    /** Every step, with images above 144 dpi resampled to 96 dpi, photos at quality 60 and the metadata removed. */
    case Smallest = 3;
}
