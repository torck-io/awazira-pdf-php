<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * A document under construction. Build it with PHP code; you do not need a template.
 *
 * The builder owns every page and element made from it. They work until it closes. The builder
 * frees its native handle when PHP destroys it, or when you call close(). Sizes are in points.
 * Colours are strings such as "#1F3A5F". An argument left at null stays unset, and the layout
 * default applies. Any other value counts, also 0 and false. The same calls always give the same
 * bytes.
 */
final class DocumentBuilder
{
    private ?CData $handle;

    /**
     * Creates an empty document.
     *
     * @param string|null $keywords Keywords, separated by commas.
     * @param string|null $lang A language tag, such as de-DE.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function __construct(
        ?string $title = null,
        ?string $author = null,
        ?string $subject = null,
        ?string $keywords = null,
        ?string $creator = null,
        ?string $lang = null,
    ) {
        $this->handle = null;
        $handle = Native::ffi()->new('awz_builder*');
        Native::check(Native::ffi()->awz_builder_new(FFI::addr($handle)));
        $this->handle = $handle;
        $fields = ['title' => $title, 'author' => $author, 'subject' => $subject, 'keywords' => $keywords, 'creator' => $creator, 'lang' => $lang];
        if (array_filter($fields, static fn (?string $value): bool => $value !== null) !== []) {
            $keep = [];
            $info = Options::struct('awz_builder_info', null, $fields, $keep);
            Native::check(Native::ffi()->awz_builder_set_info($handle, FFI::addr($info)));
        }
    }

    /**
     * Frees the native handle when PHP destroys the object.
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Frees the document with its pages and elements. They cannot be used afterwards.
     */
    public function close(): void
    {
        $handle = $this->handle;
        $this->handle = null;
        if ($handle !== null) {
            Native::ffi()->awz_builder_free($handle);
        }
    }

    /**
     * Sets the style all text starts from. The font must be Helvetica, Times or Courier.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function baseStyle(
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?float $lineHeight = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
    ): self {
        $keep = [];
        $style = Element::textStyle($keep, $font, $size, $color, $lineHeight, $bold, $italic, $underline, $strike);
        Native::check(Native::ffi()->awz_builder_set_base_style($this->live(), Options::pointer($style)));

        return $this;
    }

    /**
     * Registers a TrueType or OpenType font from its bytes.
     *
     * Register the bold and italic faces under the same family name. $faceIndex picks a face of a
     * font collection (.ttc).
     *
     * @throws AwaziraPdfException DataException when the font cannot be read.
     */
    public function registerFont(string $family, string $data, bool $bold = false, bool $italic = false, int $faceIndex = 0): self
    {
        $keep = [];
        $options = self::fontOptions($keep, $bold, $italic, $faceIndex);
        $buffer = Native::bytes($data);
        Native::check(Native::ffi()->awz_builder_register_font($this->live(), Native::text($family), $buffer, strlen($data), FFI::addr($options)));

        return $this;
    }

    /**
     * Registers a TrueType or OpenType font from a file. See {@see registerFont()}.
     *
     * @throws AwaziraPdfException FileAccessException when the file cannot be read.
     */
    public function registerFontFile(string $family, string $path, bool $bold = false, bool $italic = false, int $faceIndex = 0): self
    {
        $keep = [];
        $options = self::fontOptions($keep, $bold, $italic, $faceIndex);
        Native::check(Native::ffi()->awz_builder_register_font_file($this->live(), Native::text($family), Native::text($path), FFI::addr($options)));

        return $this;
    }

    /**
     * Sets whether the document is a tagged PDF, which it is by default. PDF/UA and PDF/A level a need tags.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function tagged(bool $tagged = true): self
    {
        Native::check(Native::ffi()->awz_builder_set_tagged($this->live(), $tagged ? 1 : 0));

        return $this;
    }

    /**
     * Sets whether a table cell with one paragraph keeps a P element in a tagged document.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function tagCellParagraphs(bool $paragraphs = true): self
    {
        Native::check(Native::ffi()->awz_builder_set_tag_cell_paragraphs($this->live(), $paragraphs ? 1 : 0));

        return $this;
    }

    /**
     * Makes every save meet PDF/A (pdfa: "PDF/A-3a"), PDF/UA (pdfua: "PDF/UA-1"), PDF/X
     * (pdfx: "PDF/X-4") or a combination.
     *
     * Without any argument, the saves meet no standard. Other options without $pdfa, $pdfua or
     * $pdfx throw InvalidArgumentException. PDF/A and PDF/X need every font embedded: use
     * registered fonts, give fonts by name for the standard fonts ($fonts: the name, such as
     * Helvetica, to font bytes; $fontFiles: the name to a path, as in {@see Document::convert()}),
     * or give $fallbackFont (bytes) or $fallbackFontFile (a path) for the other standard fonts. PDF/X needs a printer profile: $outputProfile (bytes) or $outputProfileFile
     * (a path), with $outputConditionIdentifier (such as FOGRA39) and $outputCondition. A save
     * throws ConformanceException when the file still fails, unless $reportOnly is set. PDF/A is a
     * locked feature.
     *
     * $ignoreFontEmbeddingRestrictions embeds fonts whose licence restricts embedding; set it only
     * when you hold the right. $modificationDate (ISO 8601 text or a DateTimeInterface) needs
     * $pdfa or $pdfx and makes every save give the same bytes. $xmpProperties (XmpProperty
     * values) needs $pdfa and writes them into the XMP metadata.
     *
     * @param array<string, string> $fonts The font name to the bytes of the font that replaces it.
     * @param array<string, string> $fontFiles The font name to the path of the font file that replaces it.
     * @throws AwaziraPdfException InvalidArgumentException when a level is unknown or the options have no standard.
     */
    public function conformance(
        ?string $pdfa = null,
        ?string $pdfua = null,
        ?string $fallbackFont = null,
        ?string $fallbackFontFile = null,
        ?string $language = null,
        ?string $title = null,
        bool $removeForbiddenAttachments = false,
        bool $reportOnly = false,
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
    ): self {
        $settings = [$pdfa, $pdfua, $fallbackFont, $fallbackFontFile, $language, $title, $pdfx, $outputProfile, $outputProfileFile, $outputConditionIdentifier, $outputCondition];
        if (array_filter($settings, static fn (?string $value): bool => $value !== null) === [] && !$removeForbiddenAttachments && !$reportOnly
            && !$ignoreFontEmbeddingRestrictions && $modificationDate === null && $xmpProperties === [] && $fonts === [] && $fontFiles === []) {
            Native::check(Native::ffi()->awz_builder_set_conformance($this->live(), null));

            return $this;
        }
        $keep = [];
        $options = Options::conformance($pdfa, $pdfua, $fallbackFont, $fallbackFontFile, $language, $title, $removeForbiddenAttachments, $reportOnly, $keep, $pdfx, $outputProfile, $outputProfileFile, $outputConditionIdentifier, $outputCondition, $ignoreFontEmbeddingRestrictions, $modificationDate, $xmpProperties, $fonts, $fontFiles);
        Native::check(Native::ffi()->awz_builder_set_conformance($this->live(), FFI::addr($options)));

        return $this;
    }

    /**
     * Adds a run of pages of a standard size, or of $width by $height points. A refused value adds no page.
     *
     * @param float|array{float, float, float, float}|null $margins One value for all sides, or the top, right, bottom and left margins.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function page(
        PageSize $size = PageSize::A4,
        ?float $width = null,
        ?float $height = null,
        bool $landscape = false,
        float|array|null $margins = null,
    ): Page {
        $sides = [null, null, null, null];
        if ($margins !== null) {
            $sides = is_array($margins) ? array_values($margins) : array_fill(0, 4, $margins);
            if (count($sides) !== 4) {
                throw Native::invalidArgument('give one margin, or the top, right, bottom and left margins');
            }
        }
        $keep = [];
        $options = Options::struct('awz_page_options', 'AWZ_PAGE_SET_', [
            'width' => $width,
            'height' => $height,
            'landscape' => $landscape,
            'margin_top' => $sides[0] === null ? null : (float) $sides[0],
            'margin_right' => $sides[1] === null ? null : (float) $sides[1],
            'margin_bottom' => $sides[2] === null ? null : (float) $sides[2],
            'margin_left' => $sides[3] === null ? null : (float) $sides[3],
        ], $keep, $margins !== null ? (int) Native::ffi()->AWZ_PAGE_SET_MARGINS : 0);
        $handle = Native::ffi()->new('awz_page*');
        Native::check(Native::ffi()->awz_builder_add_page($this->live(), $size->value, FFI::addr($options), FFI::addr($handle)));

        return new Page($this, $handle);
    }

    /**
     * Lays the document out and returns the number of pages.
     *
     * @throws AwaziraPdfException LayoutException when the content does not fit.
     */
    public function pageCount(): int
    {
        $count = Native::ffi()->new('int32_t');
        Native::check(Native::ffi()->awz_builder_page_count($this->live(), FFI::addr($count)));

        return (int) $count->cdata;
    }

    /**
     * Lays the document out and opens the result as a {@see Document}, for example to add form fields.
     *
     * The builder stays open, and the Document does not depend on it.
     *
     * @throws AwaziraPdfException LayoutException when the content does not fit.
     */
    public function toDocument(): Document
    {
        $handle = Native::ffi()->new('awz_document*');
        Native::check(Native::ffi()->awz_builder_to_document($this->live(), FFI::addr($handle)));

        return Document::fromHandle($handle);
    }

    /**
     * Lays the document out and returns the PDF bytes. The builder stays open.
     *
     * @throws AwaziraPdfException LayoutException when the content does not fit; ConformanceException
     *     when a standard is set and the file fails it.
     */
    public function save(): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_builder_save($this->live(), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Lays the document out and writes the PDF file. An existing file is replaced.
     *
     * @throws AwaziraPdfException FileAccessException when the file cannot be written.
     */
    public function saveFile(string $path): void
    {
        Native::check(Native::ffi()->awz_builder_save_file($this->live(), Native::text($path)));
    }

    /**
     * Returns the native handle, after it checks that the builder is open.
     *
     * @internal
     */
    public function live(): CData
    {
        return $this->handle ?? throw new \LogicException('this DocumentBuilder is closed');
    }

    /**
     * @param list<CData> $keep
     */
    private static function fontOptions(array &$keep, bool $bold, bool $italic, int $faceIndex): CData
    {
        return Options::struct('awz_font_options', null, [
            'bold' => $bold,
            'italic' => $italic,
            'face_index' => Native::int32($faceIndex, 'faceIndex'),
        ], $keep);
    }
}
