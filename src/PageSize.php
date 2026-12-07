<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A standard page size (awz_page_size).
 */
enum PageSize: int
{
    /** 841 by 1189 mm. */
    case A0 = 0;

    /** 594 by 841 mm. */
    case A1 = 1;

    /** 420 by 594 mm. */
    case A2 = 2;

    /** 297 by 420 mm. */
    case A3 = 3;

    /** 210 by 297 mm, the default. */
    case A4 = 4;

    /** 148 by 210 mm. */
    case A5 = 5;

    /** 105 by 148 mm. */
    case A6 = 6;

    /** 250 by 353 mm. */
    case B4 = 7;

    /** 176 by 250 mm. */
    case B5 = 8;

    /** 8.5 by 11 inches. */
    case Letter = 9;

    /** 8.5 by 14 inches. */
    case Legal = 10;

    /** 11 by 17 inches. */
    case Tabloid = 11;
}
