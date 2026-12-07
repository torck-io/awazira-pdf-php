<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * Where an XML signature goes and which signed properties it carries (awz_xades_profile, awazira/pdf#1759).
 */
enum XadesProfile: int
{
    /** An enveloped signature as the last child of the root element, with the signed properties of XAdES B-B; the default. */
    case Generic = 0;

    /** A UBL 2.1 invoice or credit note: the signature goes into a UBL extension. */
    case Ubl = 1;

    /** A Spanish Facturae invoice: XAdES-EPES with the Facturae signature policy 3.1 and the role emisor. */
    case Facturae = 2;

    /** An Italian FatturaPA invoice: XAdES-BES as the last child of the root element. */
    case FatturaPa = 3;
}
