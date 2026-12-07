<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The status of a library call (awz_status). Zero is success.
 */
enum Status: int
{
    /** The call succeeded. */
    case Ok = 0;

    /** An argument is not valid. */
    case ErrorInvalidArgument = 1;

    /** A handle was freed already or never came from the library. */
    case ErrorInvalidHandle = 2;

    /** The bytes are not a PDF file the library can read. */
    case ErrorPdf = 3;

    /** An AXT template has errors. */
    case ErrorTemplate = 4;

    /** JSON, an image, a font or an SVG drawing cannot be read. */
    case ErrorData = 5;

    /** A named item does not exist. */
    case ErrorNotFound = 6;

    /** A file could not be read or written. */
    case ErrorIo = 7;

    /** The content does not fit where it has to go. */
    case ErrorLayout = 8;

    /** Memory ran out. */
    case ErrorOutOfMemory = 9;

    /** The call takes another kind of handle. */
    case ErrorWrongHandleKind = 10;

    /** The file or the invoice does not meet a standard. */
    case ErrorConformance = 11;

    /** The password or certificate does not open the file. */
    case ErrorEncryption = 12;

    /** The document cannot take the signature. */
    case ErrorSignature = 13;

    /** A locked feature, and no valid licence enables it. */
    case ErrorLicense = 14;

    /** This platform does not support the call; not a licence problem. */
    case ErrorUnsupported = 15;

    /** An unexpected error inside the library. */
    case ErrorInternal = 100;
}
