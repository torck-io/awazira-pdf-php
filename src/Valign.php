<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The vertical alignment of a cell or a column in a row (awz_valign).
 */
enum Valign: int
{
    /** The default: top. */
    case Default = 0;

    /** Top. */
    case Top = 1;

    /** Middle. */
    case Middle = 2;

    /** Bottom. */
    case Bottom = 3;
}
