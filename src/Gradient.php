<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The kind of fill of a canvas path (awz_gradient).
 */
enum Gradient: int
{
    /** A plain fill in one colour. */
    case None = 0;

    /** A straight gradient from the fill to the last colour across the path. */
    case Linear = 1;

    /** A round gradient from the fill in the centre of the path to the last colour at its edge. */
    case Radial = 2;
}
