<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * The handle is live, but the call takes another kind of handle (AWZ_ERROR_WRONG_HANDLE_KIND).
 */
final class WrongHandleKindException extends AwaziraPdfException
{
}
