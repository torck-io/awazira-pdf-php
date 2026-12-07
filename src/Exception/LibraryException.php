<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * The native library cannot be used: FFI is off, the library is missing, or the package and the
 * library are from different builds. No library call ran.
 */
final class LibraryException extends \RuntimeException
{
}
