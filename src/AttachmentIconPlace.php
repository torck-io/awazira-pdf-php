<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * Where the icon of a file attachment sits on its page, in points from the bottom-left corner.
 */
final class AttachmentIconPlace
{
    /**
     * @param float $x The left edge.
     * @param float $y The bottom edge.
     * @param float $width The width; viewers draw icons about 16 points wide.
     * @param float $height The height; viewers draw icons about 20 points high.
     * @param AttachmentIcon $icon The icon.
     */
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly float $width = 16.0,
        public readonly float $height = 20.0,
        public readonly AttachmentIcon $icon = AttachmentIcon::PushPin,
    ) {
    }
}
