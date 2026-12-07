<?php

declare(strict_types=1);

namespace Awazira\Pdf\Internal;

/**
 * Turns the C header awazira_pdf.h into declarations that the PHP FFI parser reads.
 *
 * PHP FFI has no preprocessor. So this class removes the comments, the preprocessor lines, the
 * C++ guard and the macros AWZ_API and AWZ_CALL. Everything else stays as it is. The tool
 * tools/generate-ffi-header.php writes the result to resources/awazira_pdf.ffi.h.
 *
 * @internal
 */
final class FfiHeader
{
    /** The first line of the generated file. */
    public const BANNER = '/* Generated from src/Awazira.Pdf.Native/include/awazira_pdf.h by bindings/php/tools/generate-ffi-header.php. Do not edit. */';

    private function __construct()
    {
    }

    /**
     * Returns the FFI declarations of a C header.
     *
     * @param string $header The text of awazira_pdf.h.
     * @return string The declarations, with LF line ends and a final line end.
     * @throws \UnexpectedValueException When a preprocessor block does not end.
     */
    public static function fromCHeader(string $header): string
    {
        $text = str_replace("\r\n", "\n", $header);
        $text = (string) preg_replace('~/\*.*?\*/~s', '', $text);

        $lines = [self::BANNER];
        $skipDepth = 0;
        foreach (explode("\n", $text) as $line) {
            $trimmed = trim($line);
            if ($skipDepth > 0) {
                if (preg_match('/^#\s*if/', $trimmed) === 1) {
                    $skipDepth++;
                } elseif (preg_match('/^#\s*endif\b/', $trimmed) === 1) {
                    $skipDepth--;
                }
                continue;
            }
            if (preg_match('/^#\s*ifdef\s+__cplusplus\b/', $trimmed) === 1) {
                $skipDepth = 1;
                continue;
            }
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $line = (string) preg_replace('/\b(?:AWZ_API|AWZ_CALL)\s+/', '', $line);
            $lines[] = rtrim($line);
        }
        if ($skipDepth > 0) {
            throw new \UnexpectedValueException('the header has an #ifdef __cplusplus block without its #endif');
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Returns the ABI version that the header defines in AWZ_ABI_VERSION.
     *
     * @param string $header The text of awazira_pdf.h.
     * @throws \UnexpectedValueException When the header has no AWZ_ABI_VERSION.
     */
    public static function abiVersion(string $header): int
    {
        if (preg_match('/^#define\s+AWZ_ABI_VERSION\s+(\d+)u?\s*$/m', $header, $match) !== 1) {
            throw new \UnexpectedValueException('the header has no AWZ_ABI_VERSION');
        }

        return (int) $match[1];
    }
}
