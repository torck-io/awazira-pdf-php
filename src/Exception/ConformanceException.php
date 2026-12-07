<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * The file or the invoice does not meet a standard, and the library cannot fix it. The message lists the failures (AWZ_ERROR_CONFORMANCE).
 */
final class ConformanceException extends AwaziraPdfException
{
}
