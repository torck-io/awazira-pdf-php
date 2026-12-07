<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A preset for an attachment: the file name, the MIME type, the relationship and the rules of a kind of file (awz_attachment_preset).
 */
enum AttachmentPreset: int
{
    /** An archived e-mail in RFC 5322 format, original.eml unless named (relationship Source). */
    case OriginalEmail = 1;

    /** The data behind the document, such as a spreadsheet (relationship Source). It needs a name. */
    case SourceData = 2;

    /** Evidence that supports the document, such as a signature file (relationship Supplement). It needs a name. */
    case SignedEvidence = 3;

    /** The CII XML of an e-invoice, factur-x.xml or xrechnung.xml; it needs an e-invoice profile. */
    case EInvoice = 4;
}
