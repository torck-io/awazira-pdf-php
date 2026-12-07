<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * Where a stamp goes on the page (awz_stamp_position).
 */
enum StampPosition: int
{
    /** The middle of the page. */
    case Center = 0;

    /** Top left. */
    case TopLeft = 1;

    /** Top centre. */
    case TopCenter = 2;

    /** Top right. */
    case TopRight = 3;

    /** Middle left. */
    case MiddleLeft = 4;

    /** Middle right. */
    case MiddleRight = 5;

    /** Bottom left. */
    case BottomLeft = 6;

    /** Bottom centre. */
    case BottomCenter = 7;

    /** Bottom right. */
    case BottomRight = 8;
}
