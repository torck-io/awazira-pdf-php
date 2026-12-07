<?php

declare(strict_types=1);

namespace Awazira\Pdf\Internal;

use Awazira\Pdf\AttachmentOptions;
use Awazira\Pdf\Exception\FileAccessException;
use Awazira\Pdf\Exception\InvalidArgumentException;
use Awazira\Pdf\ImportOptions;
use Awazira\Pdf\OptimizeOptions;
use Awazira\Pdf\OptimizeStep;
use Awazira\Pdf\ShrinkOptions;
use Awazira\Pdf\Status;
use Awazira\Pdf\XmpProperty;
use FFI;
use FFI\CData;

/**
 * Fills the option structs of the C interface.
 *
 * Each struct starts with its size. Most have a set mask: a field with a flag counts only when its
 * bit is set, so the library sees 0 and false as values. A field left at null stays unset.
 *
 * @internal
 */
final class Options
{
    /** @var array<string, int|null> */
    private static array $flags = [];

    private function __construct()
    {
    }

    /**
     * Returns a filled struct.
     *
     * @param string $type The C type, such as awz_text_style.
     * @param string|null $flagPrefix The prefix of the set mask enum, such as AWZ_STYLE_SET_; null when the struct has no mask.
     * @param array<string, mixed> $fields The fields by C name. Null skips a field; strings become C strings; booleans become 0 or 1.
     * @param list<CData> $keep Holds the C strings and arrays until the call ends.
     * @param int $always More bits for the set mask.
     * @throws InvalidArgumentException When a text has a NUL byte or is not UTF-8.
     */
    public static function struct(string $type, ?string $flagPrefix, array $fields, array &$keep, int $always = 0): CData
    {
        $ffi = Native::ffi();
        $options = $ffi->new($type);
        $options->size = FFI::sizeof($options);
        $mask = $always;
        foreach ($fields as $name => $value) {
            if ($value === null) {
                continue;
            }
            if (is_string($value)) {
                $value = Native::cString($value, $keep);
            } elseif (is_bool($value)) {
                $value = $value ? 1 : 0;
            } elseif ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if (is_int($value)) {
                self::checkRange($options, $name, $value);
            }
            $options->{$name} = $value;
            if ($flagPrefix !== null) {
                $mask |= self::flag($flagPrefix . strtoupper($name)) ?? 0;
            }
        }
        if ($flagPrefix !== null) {
            $options->set = $mask;
        }
        $keep[] = $options;

        return $options;
    }

    /**
     * Returns a pointer to a struct for a call, or null for NULL.
     */
    public static function pointer(?CData $options): ?CData
    {
        return $options === null ? null : FFI::addr($options);
    }

    /**
     * Fills an awz_conformance_options struct.
     *
     * @param string|null $fallbackFont The bytes of the font that replaces fonts the file does not embed.
     * @param string|null $fallbackFontFile The path of that font, read here; use it or $fallbackFont.
     * @param string|null $pdfx The PDF/X part, PDF/X-4, or the PDF/VT part, PDF/VT-1.
     * @param string|null $outputProfile The bytes of the ICC profile for the output intent.
     * @param string|null $outputProfileFile The path of that profile, read here; use it or $outputProfile.
     * @param string|null $outputConditionIdentifier The output condition identifier, such as FOGRA39.
     * @param string|null $outputCondition For PDF/X: a description of the printing condition.
     * @param array<mixed> $fonts Fonts by name: the font name, such as Helvetica, to the bytes of the font that replaces it.
     * @param array<mixed> $fontFiles Fonts by name: the font name to the path of the font file, read here.
     * @param list<CData> $keep Holds the buffers until the call ends.
     * @throws InvalidArgumentException When both fonts or both profiles are given, an entry of the fonts by
     *     name is not a text, or a text is not valid.
     * @throws FileAccessException When a font or profile file cannot be read.
     */
    public static function conformance(
        ?string $pdfa,
        ?string $pdfua,
        ?string $fallbackFont,
        ?string $fallbackFontFile,
        ?string $language,
        ?string $title,
        bool $removeForbiddenAttachments,
        bool $reportOnly,
        array &$keep,
        ?string $pdfx = null,
        ?string $outputProfile = null,
        ?string $outputProfileFile = null,
        ?string $outputConditionIdentifier = null,
        ?string $outputCondition = null,
        bool $ignoreFontEmbeddingRestrictions = false,
        string|\DateTimeInterface|null $modificationDate = null,
        array $xmpProperties = [],
        array $fonts = [],
        array $fontFiles = [],
    ): CData {
        if ($fallbackFont !== null && $fallbackFontFile !== null) {
            throw Native::invalidArgument('give fallbackFont or fallbackFontFile, not both');
        }
        if ($outputProfile !== null && $outputProfileFile !== null) {
            throw Native::invalidArgument('give outputProfile or outputProfileFile, not both');
        }
        $font = $fallbackFontFile === null ? $fallbackFont : self::readFile($fallbackFontFile);
        $profile = $outputProfileFile === null ? $outputProfile : self::readFile($outputProfileFile);
        [$replacements, $replacementCount] = self::fontReplacements($fonts, $fontFiles, $keep);

        return self::struct('awz_conformance_options', null, [
            'pdfa' => $pdfa,
            'pdfua' => $pdfua,
            'fallback_font' => self::buffer($font, $keep),
            'fallback_font_length' => $font === null ? null : strlen($font),
            'language' => $language,
            'title' => $title,
            'remove_forbidden_attachments' => $removeForbiddenAttachments,
            'report_only' => $reportOnly,
            'fonts' => $replacements,
            'font_count' => $replacementCount,
            'pdfx' => $pdfx,
            'output_profile' => self::buffer($profile, $keep),
            'output_profile_length' => $profile === null ? null : strlen($profile),
            'output_condition_identifier' => $outputConditionIdentifier,
            'output_condition' => $outputCondition,
            'ignore_font_embedding_restrictions' => $ignoreFontEmbeddingRestrictions,
            'modification_date' => self::time($modificationDate),
            'xmp_properties' => self::xmpProperties($xmpProperties, $keep),
            'xmp_property_count' => $xmpProperties === [] ? null : count($xmpProperties),
        ], $keep);
    }

    /**
     * Returns an awz_font_replacement* to an array of the fonts by name and its length, or null and
     * null for none.
     *
     * Each entry starts with its size. The fonts of $fonts come first, then those of $fontFiles. The
     * library compares the names case-insensitively and refuses a name given twice.
     *
     * @param array<mixed> $fonts The font name to the bytes of the font.
     * @param array<mixed> $fontFiles The font name to the path of the font file, read here.
     * @param list<CData> $keep Holds the array, its names and its fonts until the call ends.
     * @return array{CData|null, int|null}
     * @throws InvalidArgumentException When a font or a path is not a text.
     * @throws FileAccessException When a font file cannot be read.
     */
    public static function fontReplacements(array $fonts, array $fontFiles, array &$keep): array
    {
        $named = [];
        foreach ($fonts as $name => $font) {
            if (!is_string($font)) {
                throw Native::invalidArgument("fonts[$name] must be the bytes of a font");
            }
            $named[] = [(string) $name, $font];
        }
        foreach ($fontFiles as $name => $path) {
            if (!is_string($path)) {
                throw Native::invalidArgument("fontFiles[$name] must be the path of a font file");
            }
            $named[] = [(string) $name, self::readFile($path)];
        }
        $count = count($named);
        if ($count === 0) {
            return [null, null];
        }
        $ffi = Native::ffi();
        $entries = $ffi->new("awz_font_replacement[$count]");
        foreach ($named as $index => [$name, $font]) {
            // An empty name stays NULL, so the library names the field that is missing.
            $entries[$index] = self::struct('awz_font_replacement', null, [
                'name' => $name === '' ? null : $name,
                'font' => self::buffer($font, $keep),
                'font_length' => strlen($font),
            ], $keep);
        }
        $keep[] = $entries;

        return [$ffi->cast('awz_font_replacement*', FFI::addr($entries)), $count];
    }

    /**
     * Returns an awz_xmp_property* to an array of the properties, or null for none.
     *
     * @param array<mixed> $properties XmpProperty values.
     * @param list<CData> $keep Holds the array and its texts until the call ends.
     * @throws InvalidArgumentException When an entry is not an XmpProperty.
     */
    public static function xmpProperties(array $properties, array &$keep): ?CData
    {
        $count = count($properties);
        if ($count === 0) {
            return null;
        }
        $ffi = Native::ffi();
        $entries = $ffi->new("awz_xmp_property[$count]");
        foreach (array_values($properties) as $index => $property) {
            if (!$property instanceof XmpProperty) {
                throw Native::invalidArgument("xmpProperties[$index] must be an XmpProperty");
            }
            // An empty text stays NULL, so the library names the field that is missing.
            $entries[$index] = self::struct('awz_xmp_property', null, [
                'namespace_uri' => $property->namespaceUri === '' ? null : $property->namespaceUri,
                'prefix' => $property->prefix === '' ? null : $property->prefix,
                'name' => $property->name === '' ? null : $property->name,
                'value' => $property->value,
            ], $keep);
        }
        $keep[] = $entries;

        return $ffi->cast('awz_xmp_property*', FFI::addr($entries));
    }

    /**
     * Returns a uint8_t* to a copy of bytes for a field of an option struct, or null for null.
     *
     * @param list<CData> $keep Holds the buffer until the call ends.
     */
    public static function buffer(?string $data, array &$keep): ?CData
    {
        if ($data === null) {
            return null;
        }
        $buffer = Native::bytes($data);
        $keep[] = $buffer;

        return Native::ffi()->cast('uint8_t*', FFI::addr($buffer));
    }

    /**
     * Returns the bytes of a value or of a file, or null when both are null.
     *
     * @param string $name The name of the value argument, for the message.
     * @throws InvalidArgumentException When both are given.
     * @throws FileAccessException When the file cannot be read.
     */
    public static function bytesOrFile(?string $data, ?string $path, string $name): ?string
    {
        if ($data !== null && $path !== null) {
            throw Native::invalidArgument("give $name or {$name}File, not both");
        }

        return $path === null ? $data : self::readFile($path);
    }

    /**
     * Writes a time as ISO 8601 with an offset, such as 2026-11-03T10:00:00+01:00. A text is passed on as it is.
     */
    public static function time(string|\DateTimeInterface|null $time): ?string
    {
        return $time instanceof \DateTimeInterface ? $time->format('Y-m-d\TH:i:sP') : $time;
    }

    /**
     * Fills an awz_open_options struct.
     *
     * @param list<CData> $keep Holds the buffers until the call ends.
     * @throws InvalidArgumentException When a text is not valid.
     */
    public static function open(?string $password, ?string $pkcs12, ?string $pkcs12Password, bool $allowLegacyEncryption, array &$keep): CData
    {
        return self::struct('awz_open_options', null, [
            'password' => $password,
            'pkcs12' => self::buffer($pkcs12, $keep),
            'pkcs12_length' => $pkcs12 === null ? null : strlen($pkcs12),
            'pkcs12_password' => $pkcs12Password,
            'allow_legacy_encryption' => $allowLegacyEncryption,
        ], $keep);
    }

    /**
     * Fills an awz_import_options struct.
     *
     * @param list<CData> $keep Holds the struct until the call ends.
     */
    public static function import(ImportOptions $options, array &$keep): CData
    {
        return self::struct('awz_import_options', null, [
            'form_fields' => $options->formFields,
            'links' => $options->links,
            'layers' => $options->layers,
            'structure' => $options->structure,
            'attachments' => $options->attachments,
            'drop_annotations' => !$options->annotations,
            'separate_resources' => !$options->shareResources,
            'drop_bookmarks' => !$options->bookmarks,
            'drop_named_destinations' => !$options->namedDestinations,
        ], $keep);
    }

    /**
     * Fills an awz_attachment_options struct. A page sets its bit of the set mask, so page 0 counts.
     *
     * @param list<CData> $keep Holds the struct and its C strings until the call ends.
     * @throws InvalidArgumentException When a text has a NUL byte or is not UTF-8, or the page is out of range.
     */
    public static function attachment(AttachmentOptions $options, array &$keep): CData
    {
        $icon = $options->icon;

        return self::struct('awz_attachment_options', 'AWZ_ATTACHMENT_SET_', [
            'preset' => $options->preset,
            'einvoice_profile' => $options->einvoiceProfile,
            'relationship' => $options->relationship,
            'mime_type' => $options->mimeType,
            'description' => $options->description,
            'folder' => $options->folder,
            'page' => $options->page,
            'icon' => $icon?->icon,
            'x' => $icon?->x,
            'y' => $icon?->y,
            'width' => $icon?->width,
            'height' => $icon?->height,
        ], $keep);
    }

    /**
     * Fills an awz_shrink_options struct.
     *
     * @param list<CData> $keep Holds the struct and the arrays of scales and qualities until the call ends.
     * @param CData|null $quality The int32_t the library writes the JPEG quality it used to.
     * @throws InvalidArgumentException When the minimum size is out of range.
     */
    public static function shrink(ShrinkOptions $options, array &$keep, ?CData $quality = null, ?CData $report = null): CData
    {
        $ffi = Native::ffi();
        $scales = null;
        $count = $options->scales === null ? 0 : count($options->scales);
        if ($count > 0) {
            $array = $ffi->new('double[' . $count . ']');
            foreach (array_values($options->scales) as $index => $scale) {
                $array[$index] = (float) $scale;
            }
            $keep[] = $array;
            $scales = $ffi->cast('const double*', FFI::addr($array));
        }

        $qualities = null;
        $qualityCount = $options->jpegQualities === null ? 0 : count($options->jpegQualities);
        if ($qualityCount > 0) {
            $array = $ffi->new('int32_t[' . $qualityCount . ']');
            foreach (array_values($options->jpegQualities) as $index => $value) {
                $array[$index] = (int) $value;
            }
            $keep[] = $array;
            $qualities = $ffi->cast('const int32_t*', FFI::addr($array));
        }

        $native = self::struct('awz_shrink_options', null, [
            'scales' => $scales,
            'scale_count' => $count === 0 ? null : $count,
            'minimum_pixels' => $options->minimumPixels,
            'jpeg_qualities' => $qualities,
            'jpeg_quality_count' => $qualityCount === 0 ? null : $qualityCount,
            'lossless' => $options->jpegQualities !== null && $qualityCount === 0 ? 1 : null,
        ], $keep);
        if ($quality !== null) {
            $native->out_jpeg_quality = FFI::addr($quality);
        }
        if ($options->optimize !== null) {
            $native->optimize = FFI::addr(self::optimize($options->optimize, $keep));
            if ($report !== null) {
                $native->out_optimize_report = FFI::addr($report);
            }
        }

        return $native;
    }

    /**
     * Fills an awz_optimize_options struct (awazira/pdf#1756).
     *
     * @param list<CData> $keep Holds the C memory until the call is done.
     */
    public static function optimize(OptimizeOptions $options, array &$keep): CData
    {
        $bits = static fn (array $steps): int => array_reduce($steps, static fn (int $all, OptimizeStep $step): int => $all | $step->value, 0);

        return self::struct('awz_optimize_options', null, [
            'preset' => $options->preset,
            'steps_on' => $bits($options->on),
            'steps_off' => $bits($options->off),
            'jpeg_quality' => $options->jpegQuality,
            'jpeg_for_screenshots' => $options->jpegForScreenshots,
            'image_dpi' => $options->imageDpi,
            'image_dpi_threshold' => $options->imageDpiThreshold,
            'bilevel_dpi' => $options->bilevelDpi,
            'bilevel_dpi_threshold' => $options->bilevelDpiThreshold,
        ], $keep);
    }

    /**
     * Reads a whole file.
     *
     * @throws InvalidArgumentException When the path has a NUL byte or is not UTF-8.
     * @throws FileAccessException When the file cannot be read.
     */
    public static function readFile(string $path): string
    {
        Native::text($path);
        $data = is_file($path) ? @file_get_contents($path) : false;
        if ($data === false) {
            throw new FileAccessException(Status::ErrorIo->value, 'AWZ_ERROR_IO', "cannot read the file $path");
        }

        return $data;
    }

    /**
     * Refuses a number that does not fit its field. FFI would cut it without a word.
     *
     * @throws InvalidArgumentException When the number does not fit.
     */
    private static function checkRange(CData $options, string $name, int $value): void
    {
        $kind = FFI::typeof($options)->getStructFieldType($name)->getKind();
        [$min, $max] = match ($kind) {
            FFI\CType::TYPE_SINT8 => [-128, 127],
            FFI\CType::TYPE_UINT8 => [0, 255],
            FFI\CType::TYPE_SINT16 => [-32768, 32767],
            FFI\CType::TYPE_UINT16 => [0, 65535],
            FFI\CType::TYPE_SINT32, FFI\CType::TYPE_ENUM => [-2147483648, 2147483647],
            FFI\CType::TYPE_UINT32 => [0, 4294967295],
            FFI\CType::TYPE_UINT64 => [0, PHP_INT_MAX],
            default => [PHP_INT_MIN, PHP_INT_MAX],
        };
        if ($value < $min || $value > $max) {
            throw Native::invalidArgument("$name $value is out of range");
        }
    }

    private static function flag(string $name): ?int
    {
        if (!array_key_exists($name, self::$flags)) {
            try {
                $value = Native::ffi()->{$name};
                self::$flags[$name] = is_int($value) ? $value : null;
            } catch (\FFI\Exception) {
                self::$flags[$name] = null;
            }
        }

        return self::$flags[$name];
    }
}
