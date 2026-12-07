<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The text shaper that turns the text of embedded fonts into glyphs (awz_text_shaper).
 */
enum TextShaper: int
{
    /** The managed shaper: Latin, Greek, Cyrillic, Hebrew, Arabic, Thai and Lao. The default. */
    case Managed = 0;

    /** HarfBuzz: Devanagari and all other complex scripts. It needs the HarfBuzz library (libHarfBuzzSharp) next to the library. */
    case HarfBuzz = 1;
}
