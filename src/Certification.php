<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * Whether a new signature certifies the document, and which changes it allows after it (awz_certification).
 */
enum Certification: int
{
    /** An approval signature, which certifies nothing; the default. */
    case None = 0;

    /** A certification signature that allows no changes, only validation data and document time-stamps. */
    case NoChanges = 1;

    /** A certification signature that allows form filling and more signatures. */
    case FormFilling = 2;

    /** A certification signature that allows form filling, more signatures and comments. */
    case FormFillingAndAnnotations = 3;
}
