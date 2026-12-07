<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The marker of a list (awz_list_style).
 */
enum ListStyle: int
{
    /** A bullet. */
    case Bullet = 0;

    /** A number with a full stop: 1., 2., 3. */
    case Decimal = 1;
}
