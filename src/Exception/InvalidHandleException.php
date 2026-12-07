<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * A handle was freed already or never came from the library (AWZ_ERROR_INVALID_HANDLE).
 */
final class InvalidHandleException extends AwaziraPdfException
{
}
