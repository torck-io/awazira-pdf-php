<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * How the rule between flowing columns is drawn (awz_border_style); CSS calls it column-rule-style.
 */
enum BorderStyle: int
{
    /** One solid line; the default. */
    case Solid = 0;

    /** Dashes three times as long as the line is wide. */
    case Dashed = 1;

    /** Round dots as wide as the line. */
    case Dotted = 2;

    /** Two solid lines with a gap between them. */
    case Double = 3;

    /** Two shades that look carved into the page. */
    case Groove = 4;

    /** Two shades that look raised from the page. */
    case Ridge = 5;

    /** Drawn as Ridge, as CSS draws an inset column rule. */
    case Inset = 6;

    /** Drawn as Groove, as CSS draws an outset column rule. */
    case Outset = 7;
}
