<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The side of the page that content continues on after a page break (awz_break_to).
 *
 * Odd pages are right-hand pages. Even pages are left-hand pages.
 */
enum BreakTo: int
{
    /** The next page, whichever side it is on. */
    case Next = 0;

    /** A right-hand page: a page with an odd number. A blank page goes in when the next page is a left-hand page. */
    case Right = 1;

    /** A left-hand page: a page with an even number. A blank page goes in when the next page is a right-hand page. */
    case Left = 2;
}
