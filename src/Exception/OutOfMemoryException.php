<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * Memory ran out, or the thread stack is too small for the nesting of the document (AWZ_ERROR_OUT_OF_MEMORY).
 */
final class OutOfMemoryException extends AwaziraPdfException
{
}
