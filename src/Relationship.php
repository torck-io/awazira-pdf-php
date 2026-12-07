<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * How an embedded file relates to the content it belongs to, the /AFRelationship of PDF/A-3 (awz_relationship).
 */
enum Relationship: int
{
    /** Unspecified. */
    case Unspecified = 0;

    /** The original content the PDF was created from, such as a spreadsheet or an e-mail. */
    case Source = 1;

    /** Data the visible content is derived from, such as the values behind a chart. */
    case Data = 2;

    /** An alternative form of the content, such as the XML of an e-invoice. */
    case Alternative = 3;

    /** A supplement to the content, such as a signed evidence file. */
    case Supplement = 4;

    /** An encrypted payload document (PDF 2.0). */
    case EncryptedPayload = 5;

    /** The data of a form, such as an XFDF export of the fields. */
    case FormData = 6;

    /** A schema for the content, such as an XSD. */
    case Schema = 7;
}
