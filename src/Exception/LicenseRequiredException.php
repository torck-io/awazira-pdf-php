<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * The call uses a locked feature, and no valid licence enables it. The message names the feature and says how to provide a licence (AWZ_ERROR_LICENSE). It is not a platform problem: see UnsupportedException for that.
 */
final class LicenseRequiredException extends AwaziraPdfException
{
}
