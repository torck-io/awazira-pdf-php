<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The PAdES baseline level of a new signature (awz_pades_level, ETSI EN 319 142-1).
 */
enum PadesLevel: int
{
    /** B-B: the signature with the signing certificate; the default. It needs no network. */
    case B = 0;

    /** B-T: B-B with a time-stamp from the time-stamping service, which proves when the signature existed. */
    case T = 1;

    /** B-LT: B-T with the certificates and revocation data that a later check needs. */
    case LT = 2;

    /** B-LTA: B-LT with a document time-stamp that protects the validation data. */
    case LTA = 3;
}
