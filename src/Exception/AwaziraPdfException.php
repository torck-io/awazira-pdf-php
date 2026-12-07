<?php

declare(strict_types=1);

namespace Awazira\Pdf\Exception;

/**
 * A failed library call.
 *
 * $status is the number and $statusName the name of the status, such as AWZ_ERROR_TEMPLATE.
 * $nativeMessage is the text of the library. Each status has its own subclass, so
 * catch (LayoutException) catches one kind of failure. The exception code is the status.
 *
 * An error of AwaziraPdf::bridgeCall() also has $bridgeCode, the error code of the browser package
 * such as "invalid-pdf", and $details, the error as JSON with code, message and diagnostics. Other
 * calls leave both null.
 */
class AwaziraPdfException extends \RuntimeException
{
    /** The exception class of each error status. */
    private const CLASSES = [
        1 => InvalidArgumentException::class,
        2 => InvalidHandleException::class,
        3 => PdfFormatException::class,
        4 => TemplateException::class,
        5 => DataException::class,
        6 => NotFoundException::class,
        7 => FileAccessException::class,
        8 => LayoutException::class,
        9 => OutOfMemoryException::class,
        10 => WrongHandleKindException::class,
        11 => ConformanceException::class,
        12 => EncryptionException::class,
        13 => SignatureException::class,
        14 => LicenseRequiredException::class,
        15 => UnsupportedException::class,
        100 => InternalException::class,
    ];

    /**
     * Creates the exception of a failed call.
     *
     * @param int $status The status number.
     * @param string $statusName The name of the status, such as AWZ_ERROR_TEMPLATE.
     * @param string $nativeMessage The message of the library.
     * @param string|null $bridgeCode The error code of the browser package, for an error of AwaziraPdf::bridgeCall().
     * @param string|null $details The error of AwaziraPdf::bridgeCall() as JSON.
     */
    final public function __construct(
        public readonly int $status,
        public readonly string $statusName,
        public readonly string $nativeMessage,
        public readonly ?string $bridgeCode = null,
        public readonly ?string $details = null,
    ) {
        parent::__construct("$statusName: $nativeMessage", $status);
    }

    /**
     * Returns the exception of the right subclass for a status.
     *
     * @param int $status The status number.
     * @param string $statusName The name of the status.
     * @param string $nativeMessage The message of the library.
     * @param string|null $details The error of AwaziraPdf::bridgeCall() as JSON, or null; its code becomes $bridgeCode.
     */
    public static function fromStatus(int $status, string $statusName, string $nativeMessage, ?string $details = null): self
    {
        $class = self::CLASSES[$status] ?? self::class;
        $code = null;
        if ($details !== null) {
            $parsed = json_decode($details, true);
            $code = is_array($parsed) && is_string($parsed['code'] ?? null) ? $parsed['code'] : null;
        }

        return new $class($status, $statusName, $nativeMessage, $code, $details);
    }
}
