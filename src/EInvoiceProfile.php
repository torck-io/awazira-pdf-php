<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The profile of an e-invoice (awz_einvoice_profile).
 */
enum EInvoiceProfile: int
{
    /** The profile the invoice XML names. */
    case Auto = 0;

    /** ZUGFeRD and Factur-X MINIMUM. */
    case Minimum = 1;

    /** ZUGFeRD and Factur-X BASIC WL. */
    case BasicWl = 2;

    /** ZUGFeRD and Factur-X BASIC. */
    case Basic = 3;

    /** EN 16931 (COMFORT). */
    case En16931 = 4;

    /** ZUGFeRD and Factur-X EXTENDED. */
    case Extended = 5;

    /** XRechnung. */
    case XRechnung = 6;
}
