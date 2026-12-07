<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * The password or certificate does not open the file, or the call needs the owner password (AWZ_ERROR_ENCRYPTION).
 */
final class EncryptionException extends AwaziraPdfException
{
}
