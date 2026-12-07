<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * A compiled AXT template. Render it as often as needed, with different data.
 *
 * The object frees its native handle when PHP destroys it, or when you call close().
 */
final class Template
{
    private ?CData $handle;

    /**
     * Parses and checks a template.
     *
     * Without $files, the template reads includes, images and style sheets from files under the
     * working directory. The template keeps $files for every render.
     *
     * @param string $axt The AXT template.
     * @param TemplateFiles|null $files Where the template reads files.
     * @throws AwaziraPdfException TemplateException when the template has errors;
     *     InvalidArgumentException when settings of $files do not go together.
     */
    public function __construct(string $axt, ?TemplateFiles $files = null)
    {
        $this->handle = null;
        $handle = Native::ffi()->new('awz_template*');
        if ($files === null) {
            Native::check(Native::ffi()->awz_template_parse(Native::text($axt), FFI::addr($handle)));
        } else {
            $keep = [];
            $options = $files->struct($keep);
            Native::check(Native::ffi()->awz_template_parse_with_options(Native::text($axt), FFI::addr($options), FFI::addr($handle)));
        }
        $this->handle = $handle;
    }

    /**
     * Parses and checks a template, with the fonts and the printing condition that the standards of
     * its conformance="..." attribute need.
     *
     * The template names its standards, so the options give only what they need. $fallbackFont
     * (bytes) or $fallbackFontFile (a path) is embedded in place of every font the pages do not
     * embed. $fonts maps font names, such as Helvetica, to the bytes of a font, and $fontFiles maps
     * them to the path of a font file. For conformance="PDF/X-4", $outputProfile (bytes) or
     * $outputProfileFile (a path) is the printer profile of the print shop, and
     * $outputConditionIdentifier names it, such as FOGRA39. With a PDF/A level as well, both output
     * intents share that profile. A template with conformance="PDF/X-4" and no printer profile
     * throws ConformanceException on render.
     *
     * @param string $axt The AXT template.
     * @param array<string, string> $fonts The font name to the bytes of the font that replaces it.
     * @param array<string, string> $fontFiles The font name to the path of the font file that replaces it.
     * @throws AwaziraPdfException TemplateException when the template has errors;
     *     InvalidArgumentException when both fonts or both profiles are given; DataException when a
     *     font does not read.
     */
    public static function withConformance(
        string $axt,
        ?string $fallbackFont = null,
        ?string $fallbackFontFile = null,
        ?string $outputProfile = null,
        ?string $outputProfileFile = null,
        ?string $outputConditionIdentifier = null,
        ?string $outputCondition = null,
        bool $ignoreFontEmbeddingRestrictions = false,
        array $fonts = [],
        array $fontFiles = [],
    ): self {
        $keep = [];
        $options = Options::conformance(null, null, $fallbackFont, $fallbackFontFile, null, null, false, false, $keep, null, $outputProfile, $outputProfileFile, $outputConditionIdentifier, $outputCondition, $ignoreFontEmbeddingRestrictions, null, [], $fonts, $fontFiles);
        $handle = Native::ffi()->new('awz_template*');
        Native::check(Native::ffi()->awz_template_parse_with_conformance(Native::text($axt), FFI::addr($options), FFI::addr($handle)));
        $template = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $template->handle = $handle;

        return $template;
    }

    /**
     * Frees the native handle when PHP destroys the object.
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Frees the native handle. The object cannot be used afterwards. A second call does nothing.
     */
    public function close(): void
    {
        $handle = $this->handle;
        $this->handle = null;
        if ($handle !== null) {
            Native::ffi()->awz_template_free($handle);
        }
    }

    /**
     * Renders into PDF bytes. The same input always gives the same bytes.
     *
     * @param string|null $json The data as JSON.
     * @param string|null $culture The culture, such as de-DE.
     * @throws AwaziraPdfException When the data does not fit the template.
     */
    public function render(?string $json = null, ?string $culture = null): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_template_render($this->live(), Native::text($json), Native::text($culture), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Renders into an open document, to change it further before saving.
     *
     * @param string|null $json The data as JSON.
     * @param string|null $culture The culture, such as de-DE.
     * @throws AwaziraPdfException When the data does not fit the template.
     */
    public function renderDocument(?string $json = null, ?string $culture = null): Document
    {
        $handle = Native::ffi()->new('awz_document*');
        Native::check(Native::ffi()->awz_template_render_document($this->live(), Native::text($json), Native::text($culture), FFI::addr($handle)));

        return Document::fromHandle($handle);
    }

    /**
     * The native handle, for the calls that take a template, such as {@see AwaziraPdf::viewEInvoicePdf()}.
     *
     * @internal
     */
    public function nativeHandle(): CData
    {
        return $this->live();
    }

    private function live(): CData
    {
        return $this->handle ?? throw new \LogicException('this Template is closed');
    }
}
