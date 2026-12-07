<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A step of Document::optimizeWith(), as its bit (awz_optimize_step).
 */
enum OptimizeStep: int
{
    /** Removes objects that nothing refers to. Lossless. */
    case RemoveUnusedObjects = 1;

    /** Packs objects into compressed object streams. Lossless. */
    case ObjectStreams = 2;

    /** Stores poorly compressed streams with the best Flate level. Lossless. */
    case RecompressStreams = 4;

    /** Stores identical streams once. Lossless. */
    case RemoveDuplicates = 8;

    /** Merges the subsets of one font program into one subset. Lossless. */
    case MergeFontSubsets = 16;

    /** Removes the page thumbnails. Lossless. */
    case RemoveThumbnails = 32;

    /** Crops each image to its visible area. Changes image pixels. */
    case CropImages = 64;

    /** Resamples images above the threshold resolution. Changes image pixels. */
    case ResampleImages = 128;

    /** Stores photos as baseline JPEG. Changes image pixels. */
    case JpegImages = 256;

    /** Removes the XMP metadata and private application data. */
    case RemoveMetadata = 512;
}
