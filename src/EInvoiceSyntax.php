<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The XML syntax of an invoice (awz_einvoice_syntax).
 */
enum EInvoiceSyntax: int
{
    /** UN/CEFACT Cross Industry Invoice. */
    case Cii = 0;

    /** OASIS Universal Business Language. */
    case Ubl = 1;

    /** ebInterface 6.1, the Austrian syntax; written for the EN 16931 profile only. */
    case Ebinterface = 2;
}
