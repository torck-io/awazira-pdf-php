<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The size and rotation of a page as a viewer shows it.
 */
final class PageInfo
{
    /**
     * @param float $width The width in points, with the rotation applied.
     * @param float $height The height in points, with the rotation applied.
     * @param int $rotation The clockwise rotation: 0, 90, 180 or 270.
     */
    public function __construct(
        public readonly float $width,
        public readonly float $height,
        public readonly int $rotation,
    ) {
    }
}
