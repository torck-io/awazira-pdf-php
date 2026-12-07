<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The horizontal alignment (awz_align).
 */
enum Align: int
{
    /** The alignment the element inherits. */
    case Default = 0;

    /** Left. */
    case Left = 1;

    /** Centred. */
    case Center = 2;

    /** Right. */
    case Right = 3;

    /** Justified: lines fill the width. */
    case Justify = 4;
}
