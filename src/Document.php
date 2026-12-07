<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * An open PDF document. Create it with open(), openFile(), create(), merge(),
 * Template::renderDocument() or DocumentBuilder::toDocument().
 *
 * Page numbers count from 0. A page argument of null means every page. The object frees its
 * native handle when PHP destroys it, or when you call close().
 */
final class Document
{
    /** The most recipients one saveEncryptedForRecipients() call takes. */
    public const MAX_RECIPIENTS = 1024;

    private ?CData $handle;

    private function __construct(CData $handle)
    {
        $this->handle = $handle;
    }

    /**
     * Frees the native handle when PHP destroys the object.
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Wraps a handle the library returned. The object owns it from now on.
     *
     * @internal
     */
    public static function fromHandle(CData $handle): self
    {
        return new self($handle);
    }

    /**
     * Opens a PDF file from memory. The library copies the bytes.
     *
     * For an encrypted file, give the user or the owner $password, or a PKCS#12 file with the
     * certificate that the file is encrypted for: its bytes as $pkcs12 or its path as $pkcs12File.
     * With any of these options, a file that the options do not open throws EncryptionException.
     * Without them, an encrypted file opens locked: the calls that read its text, form fields,
     * bookmarks, information, attachments, conformance claims, checks, conversions and e-invoice
     * throw EncryptionException. The library reads the options during the call only.
     *
     * @param string $pdf The bytes of the file.
     * @param string|null $password The user or the owner password.
     * @param string|null $pkcs12 The bytes of a .p12 or .pfx file with a certificate and its private key.
     * @param string|null $pkcs12File The path of that file, read here; use it or $pkcs12.
     * @param string|null $pkcs12Password The password of the PKCS#12 file.
     * @param bool $allowLegacyEncryption Decrypts files with old ciphers (RC4, AES-128 and AES-256 revision 5).
     * @throws AwaziraPdfException PdfFormatException when the bytes are not a PDF file;
     *     EncryptionException when the options do not open the file; DataException when the
     *     PKCS#12 file cannot be read.
     */
    public static function open(
        string $pdf,
        #[\SensitiveParameter] ?string $password = null,
        #[\SensitiveParameter] ?string $pkcs12 = null,
        ?string $pkcs12File = null,
        #[\SensitiveParameter] ?string $pkcs12Password = null,
        bool $allowLegacyEncryption = false,
    ): self {
        $key = Options::bytesOrFile($pkcs12, $pkcs12File, 'pkcs12');
        $data = Native::bytes($pdf);
        $handle = Native::ffi()->new('awz_document*');
        if ($password === null && $key === null && $pkcs12Password === null && !$allowLegacyEncryption) {
            Native::check(Native::ffi()->awz_document_open($data, strlen($pdf), FFI::addr($handle)));
        } else {
            $keep = [];
            try {
                $options = Options::open($password, $key, $pkcs12Password, $allowLegacyEncryption, $keep);
                Native::check(Native::ffi()->awz_document_open_with_options($data, strlen($pdf), FFI::addr($options), FFI::addr($handle)));
            } finally {
                Native::clear($keep);
            }
        }

        return new self($handle);
    }

    /**
     * Opens a PDF file from disk. The file is read at once and not kept open.
     *
     * The options for an encrypted file are those of open().
     *
     * @param string $path The path of the file.
     * @param string|null $password The user or the owner password.
     * @param string|null $pkcs12 The bytes of a .p12 or .pfx file with a certificate and its private key.
     * @param string|null $pkcs12File The path of that file, read here; use it or $pkcs12.
     * @param string|null $pkcs12Password The password of the PKCS#12 file.
     * @param bool $allowLegacyEncryption Decrypts files with old ciphers (RC4, AES-128 and AES-256 revision 5).
     * @throws AwaziraPdfException FileAccessException when the file cannot be read; the other
     *     exceptions as for open().
     */
    public static function openFile(
        string $path,
        #[\SensitiveParameter] ?string $password = null,
        #[\SensitiveParameter] ?string $pkcs12 = null,
        ?string $pkcs12File = null,
        #[\SensitiveParameter] ?string $pkcs12Password = null,
        bool $allowLegacyEncryption = false,
    ): self {
        $key = Options::bytesOrFile($pkcs12, $pkcs12File, 'pkcs12');
        $handle = Native::ffi()->new('awz_document*');
        if ($password === null && $key === null && $pkcs12Password === null && !$allowLegacyEncryption) {
            Native::check(Native::ffi()->awz_document_open_file(Native::text($path), FFI::addr($handle)));
        } else {
            $keep = [];
            try {
                $options = Options::open($password, $key, $pkcs12Password, $allowLegacyEncryption, $keep);
                Native::check(Native::ffi()->awz_document_open_file_with_options(Native::text($path), FFI::addr($options), FFI::addr($handle)));
            } finally {
                Native::clear($keep);
            }
        }

        return new self($handle);
    }

    /**
     * Creates an empty document without pages.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public static function create(): self
    {
        $handle = Native::ffi()->new('awz_document*');
        Native::check(Native::ffi()->awz_document_new(FFI::addr($handle)));

        return new self($handle);
    }

    /**
     * Creates a new document with every page of the documents, in order.
     *
     * A document may appear more than once. The documents do not change.
     *
     * @param list<Document> $documents The documents to merge; at least one.
     * @throws AwaziraPdfException InvalidArgumentException without documents, or for an entry that is not a Document.
     */
    public static function merge(array $documents): self
    {
        $count = count($documents);
        if ($count === 0) {
            throw Native::invalidArgument('merge needs at least one document');
        }
        foreach ($documents as $key => $document) {
            if (!$document instanceof self) {
                throw Native::invalidArgument('merge takes Document objects; entry ' . $key . ' is ' . get_debug_type($document));
            }
        }
        $handles = Native::ffi()->new('awz_document*[' . $count . ']');
        foreach (array_values($documents) as $index => $document) {
            $handles[$index] = $document->live();
        }
        $handle = Native::ffi()->new('awz_document*');
        Native::check(Native::ffi()->awz_document_merge($handles, Native::int32($count, 'count'), FFI::addr($handle)));

        return new self($handle);
    }

    /**
     * Merges documents with import options: form fields, links, layers, tags, annotations,
     * bookmarks and attachments. The documents do not change.
     *
     * @param list<Document> $documents The documents to merge; at least one. A document may appear more than once.
     * @param ImportOptions $options The import options; the defaults when left out.
     * @return array{Document, string} The new document, and the import report as JSON, which says what the copy changed.
     * @throws AwaziraPdfException InvalidArgumentException without documents, for an entry that is not a Document, or when an option is not valid.
     */
    public static function mergeWith(array $documents, ImportOptions $options = new ImportOptions()): array
    {
        $count = count($documents);
        if ($count === 0) {
            throw Native::invalidArgument('mergeWith needs at least one document');
        }
        foreach ($documents as $key => $document) {
            if (!$document instanceof self) {
                throw Native::invalidArgument('mergeWith takes Document objects; entry ' . $key . ' is ' . get_debug_type($document));
            }
        }
        $handles = Native::ffi()->new('awz_document*[' . $count . ']');
        foreach (array_values($documents) as $index => $document) {
            $handles[$index] = $document->live();
        }
        $keep = [];
        $native = Options::import($options, $keep);
        $handle = Native::ffi()->new('awz_document*');
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_merge_with($handles, Native::int32($count, 'count'), FFI::addr($native), FFI::addr($handle), FFI::addr($block), FFI::addr($length)));
        $merged = new self($handle);

        return [$merged, Native::take($block, $length)];
    }

    /**
     * Frees the native handle. The object cannot be used afterwards. A second call does nothing.
     */
    public function close(): void
    {
        $handle = $this->handle;
        $this->handle = null;
        if ($handle !== null) {
            Native::ffi()->awz_document_free($handle);
        }
    }

    /**
     * Returns the number of pages.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function pageCount(): int
    {
        $count = Native::ffi()->new('int32_t');
        Native::check(Native::ffi()->awz_document_page_count($this->live(), FFI::addr($count)));

        return (int) $count->cdata;
    }

    /**
     * Extracts the text of one page, or of every page with null.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the page does not exist.
     */
    public function text(?int $page = null): string
    {
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_extract_text($this->live(), self::page($page), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Lists the form fields as a JSON array of name, kind and values objects.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function formFields(): string
    {
        return $this->json('awz_document_form_fields');
    }

    /**
     * Adds a text field. Coordinates are points from the bottom left of the page.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the name is used already.
     */
    public function addTextField(string $name, int $page, float $left, float $bottom, float $right, float $top): void
    {
        Native::check(Native::ffi()->awz_document_add_text_field($this->live(), Native::text($name), Native::int32($page, 'page'), $left, $bottom, $right, $top));
    }

    /**
     * Adds an unchecked check box. Coordinates are points from the bottom left of the page.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the name is used already.
     */
    public function addCheckBox(string $name, int $page, float $left, float $bottom, float $right, float $top): void
    {
        Native::check(Native::ffi()->awz_document_add_check_box($this->live(), Native::text($name), Native::int32($page, 'page'), $left, $bottom, $right, $top));
    }

    /**
     * Sets one form field; null clears it.
     *
     * @throws AwaziraPdfException NotFoundException when the field does not exist.
     */
    public function setField(string $name, ?string $value): void
    {
        Native::check(Native::ffi()->awz_document_set_field($this->live(), Native::text($name), Native::text($value)));
    }

    /**
     * Fills fields from a JSON object. Returns the numbers of filled and unknown fields.
     *
     * @return array{int, int} The filled fields and the unknown names.
     * @throws AwaziraPdfException DataException when the text is not a JSON object.
     */
    public function fillForm(string $json): array
    {
        $filled = Native::ffi()->new('int32_t');
        $unknown = Native::ffi()->new('int32_t');
        Native::check(Native::ffi()->awz_document_fill_form($this->live(), Native::text($json), FFI::addr($filled), FFI::addr($unknown)));

        return [(int) $filled->cdata, (int) $unknown->cdata];
    }

    /**
     * Makes the field values page content and returns the number of fields flattened.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function flattenForm(): int
    {
        $flattened = Native::ffi()->new('int32_t');
        Native::check(Native::ffi()->awz_document_flatten_form($this->live(), FFI::addr($flattened)));

        return (int) $flattened->cdata;
    }

    /**
     * Saves the document to memory. It stays open.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function save(): string
    {
        return $this->bytes('awz_document_save');
    }

    /**
     * Saves the document to a file, replacing it. It stays open.
     *
     * @throws AwaziraPdfException FileAccessException when the file cannot be written.
     */
    public function saveFile(string $path): void
    {
        Native::check(Native::ffi()->awz_document_save_file($this->live(), Native::text($path)));
    }

    /**
     * Copies $count pages from $first into a new document: split a document with it.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the pages do not exist.
     */
    public function extractPages(int $first, int $count, ?ImportOptions $options = null): self
    {
        $handle = Native::ffi()->new('awz_document*');
        if ($options === null) {
            Native::check(Native::ffi()->awz_document_extract_pages($this->live(), Native::int32($first, 'first'), Native::int32($count, 'count'), FFI::addr($handle)));
        } else {
            $keep = [];
            $native = Options::import($options, $keep);
            Native::check(Native::ffi()->awz_document_extract_pages_with($this->live(), Native::int32($first, 'first'), Native::int32($count, 'count'), FFI::addr($native), FFI::addr($handle)));
        }

        return new self($handle);
    }

    /**
     * Copies pages of $source, which may be this document, to $index (0 to the page count).
     *
     * @throws AwaziraPdfException InvalidArgumentException when the pages do not exist.
     */
    public function insertPages(int $index, Document $source, int $first, int $count): void
    {
        Native::check(Native::ffi()->awz_document_insert_pages($this->live(), Native::int32($index, 'index'), $source->live(), Native::int32($first, 'first'), Native::int32($count, 'count')));
    }

    /**
     * Copies pages of $source, which may be this document, to $index (0 to the page count), with import options.
     *
     * @return string The import report as JSON.
     * @throws AwaziraPdfException InvalidArgumentException when the pages do not exist or an option is not valid.
     */
    public function insertPagesWith(int $index, Document $source, int $first, int $count, ImportOptions $options = new ImportOptions()): string
    {
        $keep = [];
        $native = Options::import($options, $keep);
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_insert_pages_with($this->live(), Native::int32($index, 'index'), $source->live(), Native::int32($first, 'first'), Native::int32($count, 'count'), FFI::addr($native), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Puts the pages in a new order: for each new position, the current index of its page. [1, 0] swaps two pages.
     *
     * @param list<int> $order Every page index once.
     * @throws AwaziraPdfException InvalidArgumentException when the order does not name every page once.
     */
    public function reorderPages(array $order): void
    {
        $count = count($order);
        $values = Native::ffi()->new('int32_t[' . max($count, 1) . ']');
        foreach (array_values($order) as $position => $page) {
            $values[$position] = Native::int32($page, 'order');
        }
        Native::check(Native::ffi()->awz_document_reorder_pages($this->live(), $values, Native::int32($count, 'count')));
    }

    /**
     * Lists the parts a split by bookmarks makes, as a JSON array of name, first and count objects.
     * Pass first and count of each part to extractPages().
     *
     * @param int $level The outline level to split at: 1 for the top-level bookmarks.
     * @throws AwaziraPdfException InvalidArgumentException when the level is less than 1.
     */
    public function outlineParts(int $level = 1): string
    {
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_outline_parts($this->live(), Native::int32($level, 'level'), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Inserts an empty page of $width by $height points at $index.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the index or size is not valid.
     */
    public function insertBlankPage(int $index, float $width, float $height): void
    {
        Native::check(Native::ffi()->awz_document_insert_blank_page($this->live(), Native::int32($index, 'index'), $width, $height));
    }

    /**
     * Removes $count pages from $first, with their fields and annotations.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the pages do not exist.
     */
    public function removePages(int $first, int $count = 1): void
    {
        Native::check(Native::ffi()->awz_document_remove_pages($this->live(), Native::int32($first, 'first'), Native::int32($count, 'count')));
    }

    /**
     * Moves a page to another position.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a position does not exist.
     */
    public function movePage(int $page, int $to): void
    {
        Native::check(Native::ffi()->awz_document_move_page($this->live(), Native::int32($page, 'page'), Native::int32($to, 'to')));
    }

    /**
     * Turns one page, or every page with null, by a multiple of 90 degrees, clockwise when positive.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the angle is not a multiple of 90.
     */
    public function rotatePage(?int $page, int $degrees): void
    {
        Native::check(Native::ffi()->awz_document_rotate_page($this->live(), self::page($page), Native::int32($degrees, 'degrees')));
    }

    /**
     * Returns the size and rotation of a page as a viewer shows it.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the page does not exist.
     */
    public function pageInfo(int $page): PageInfo
    {
        $ffi = Native::ffi();
        $width = $ffi->new('double');
        $height = $ffi->new('double');
        $rotation = $ffi->new('int32_t');
        Native::check($ffi->awz_document_page_info($this->live(), Native::int32($page, 'page'), FFI::addr($width), FFI::addr($height), FFI::addr($rotation)));

        return new PageInfo((float) $width->cdata, (float) $height->cdata, (int) $rotation->cdata);
    }

    /**
     * Lists the bookmarks as a JSON array of title, page, uri, open, bold, italic and children objects.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function outline(): string
    {
        return $this->json('awz_document_outline');
    }

    /**
     * Replaces the bookmarks with a JSON array in the shape outline() returns.
     *
     * @throws AwaziraPdfException DataException when the JSON has another shape.
     */
    public function setOutline(string $json): void
    {
        Native::check(Native::ffi()->awz_document_set_outline($this->live(), Native::text($json)));
    }

    /**
     * Returns the document information as a JSON object: title, author, subject, keywords, creator, producer, lang, created and modified; the dates are ISO 8601 text.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function info(): string
    {
        return $this->json('awz_document_info');
    }

    /**
     * Changes the document information from a JSON object. A string sets a value; null removes it.
     *
     * @throws AwaziraPdfException DataException when the text is not a JSON object.
     */
    public function setInfo(string $json): void
    {
        Native::check(Native::ffi()->awz_document_set_info($this->live(), Native::text($json)));
    }

    /**
     * Lists the attachments as a JSON array of name, mime_type, size and description objects.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function attachments(): string
    {
        return $this->json('awz_document_attachments');
    }

    /**
     * Embeds a file. Without $mimeType, the library guesses it from the name.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the name is used already.
     */
    public function addAttachment(string $name, string $data, ?string $mimeType = null, ?string $description = null): void
    {
        $buffer = Native::bytes($data);
        Native::check(Native::ffi()->awz_document_add_attachment($this->live(), Native::text($name), $buffer, strlen($data), Native::text($mimeType), Native::text($description)));
    }

    /**
     * Returns the bytes of an attachment.
     *
     * @throws AwaziraPdfException NotFoundException when the attachment does not exist.
     */
    public function attachmentData(string $name): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_document_attachment_data($this->live(), Native::text($name), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Removes an attachment.
     *
     * @throws AwaziraPdfException NotFoundException when the attachment does not exist.
     */
    public function removeAttachment(string $name): void
    {
        Native::check(Native::ffi()->awz_document_remove_attachment($this->live(), Native::text($name)));
    }

    /**
     * Embeds a file with a preset, on a page, as an icon or in a portfolio folder.
     *
     * @param string|null $name The file name; null for a preset with a default name, such as AttachmentPreset::OriginalEmail.
     * @throws AwaziraPdfException InvalidArgumentException when the name is missing or used, the page does not exist, or an option is not valid.
     */
    public function addAttachmentWith(?string $name, string $data, AttachmentOptions $options): void
    {
        $keep = [];
        $native = Options::attachment($options, $keep);
        $buffer = Native::bytes($data);
        Native::check(Native::ffi()->awz_document_add_attachment_with($this->live(), Native::text($name), $buffer, strlen($data), FFI::addr($native)));
    }

    /**
     * Returns the portfolio settings as JSON: portfolio, view, initial_file, fields, sort and
     * folders. A document that is not a portfolio gives "portfolio": false with the other keys empty.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function portfolio(): string
    {
        return $this->json('awz_document_portfolio');
    }

    /**
     * Makes the document a portfolio with the settings of a JSON object: view, initial_file,
     * fields, sort and folders. Keys that are left out keep their values. The JSON text null makes
     * it an ordinary document again; the attachments stay.
     *
     * @throws AwaziraPdfException DataException when the JSON does not have this shape.
     */
    public function setPortfolio(string $json): void
    {
        Native::check(Native::ffi()->awz_document_set_portfolio($this->live(), Native::text($json)));
    }

    /**
     * Places a line of text on one page, or on every page with null: a watermark or a label.
     *
     * @param string|null $font A standard PDF font, such as Helvetica-Bold.
     * @param array{float, float}|null $margins The distances from the left or right edge and from the top or bottom edge, in points.
     * @param bool $behind Puts the stamp under the page content.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function stamp(
        ?int $page,
        string $text,
        ?StampPosition $position = null,
        ?string $font = null,
        ?float $fontSize = null,
        ?string $color = null,
        ?float $opacity = null,
        ?float $rotation = null,
        ?array $margins = null,
        bool $behind = false,
    ): void {
        $keep = [];
        $options = Options::struct('awz_stamp_options', 'AWZ_STAMP_SET_', [
            'position' => $position,
            'font' => $font,
            'font_size' => $fontSize,
            'color' => $color,
            'opacity' => $opacity,
            'rotation' => $rotation,
            'margin_x' => $margins === null ? null : (float) $margins[0],
            'margin_y' => $margins === null ? null : (float) $margins[1],
            'behind' => $behind,
        ], $keep, $margins !== null ? (int) Native::ffi()->AWZ_STAMP_SET_MARGINS : 0);
        Native::check(Native::ffi()->awz_document_stamp($this->live(), self::page($page), Native::text($text), FFI::addr($options)));
    }

    /**
     * Places a line of text in an embedded font on one page, or on every page with null, for text
     * the standard fonts cannot show.
     *
     * @param string $font The bytes of a TrueType or OpenType file.
     * @param array{float, float}|null $margins The distances from the left or right edge and from the top or bottom edge, in points.
     * @param bool $behind Puts the stamp under the page content.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid; DataException when the font cannot be read.
     */
    public function stampWithFont(
        ?int $page,
        string $text,
        string $font,
        ?StampPosition $position = null,
        ?float $fontSize = null,
        ?string $color = null,
        ?float $opacity = null,
        ?float $rotation = null,
        ?array $margins = null,
        bool $behind = false,
    ): void {
        $keep = [];
        $options = Options::struct('awz_stamp_options', 'AWZ_STAMP_SET_', [
            'position' => $position,
            'font_size' => $fontSize,
            'color' => $color,
            'opacity' => $opacity,
            'rotation' => $rotation,
            'margin_x' => $margins === null ? null : (float) $margins[0],
            'margin_y' => $margins === null ? null : (float) $margins[1],
            'behind' => $behind,
        ], $keep, $margins !== null ? (int) Native::ffi()->AWZ_STAMP_SET_MARGINS : 0);
        $buffer = Native::bytes($font);
        Native::check(Native::ffi()->awz_document_stamp_with_font($this->live(), self::page($page), Native::text($text), $buffer, strlen($font), FFI::addr($options)));
    }

    /**
     * Draws a page of $source, which may be this document, over or under one page, or every page with null.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a page does not exist.
     */
    public function overlayPage(?int $page, Document $source, int $sourcePage, bool $behind = false): void
    {
        Native::check(Native::ffi()->awz_document_overlay_page($this->live(), self::page($page), $source->live(), Native::int32($sourcePage, 'sourcePage'), $behind ? 1 : 0));
    }

    /**
     * Saves the document to memory as a small file, without any loss. It stays open.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function saveOptimized(): string
    {
        return $this->bytes('awz_document_save_optimized');
    }

    /**
     * Saves the document as small as needed to fit $maxBytes, if it can.
     *
     * @return array{string, bool} The smallest file the library made, and whether it fits.
     * @throws AwaziraPdfException When the call fails.
     */
    public function shrink(int $maxBytes): array
    {
        if ($maxBytes < 0) {
            throw Native::invalidArgument('maxBytes must not be negative');
        }
        [$block, $length] = Native::outBytes();
        $reached = Native::ffi()->new('int32_t');
        Native::check(Native::ffi()->awz_document_shrink($this->live(), $maxBytes, FFI::addr($block), FFI::addr($length), FFI::addr($reached)));

        return [Native::take($block, $length), $reached->cdata !== 0];
    }

    /**
     * Saves the document as small as needed to fit $maxBytes, with the image scales of the options.
     *
     * @throws AwaziraPdfException InvalidArgumentException when $maxBytes is 0 or an option is not valid.
     */
    public function shrinkWith(int $maxBytes, ShrinkOptions $options = new ShrinkOptions()): ShrunkFile
    {
        if ($maxBytes < 0) {
            throw Native::invalidArgument('maxBytes must not be negative');
        }
        $keep = [];
        $quality = Native::ffi()->new('int32_t');
        $report = Native::ffi()->new('char*');
        $native = Options::shrink($options, $keep, $quality, $report);
        [$block, $length] = Native::outBytes();
        $reached = Native::ffi()->new('int32_t');
        $scale = Native::ffi()->new('double');
        Native::check(Native::ffi()->awz_document_shrink_with($this->live(), $maxBytes, FFI::addr($native), FFI::addr($block), FFI::addr($length), FFI::addr($reached), FFI::addr($scale)));
        $pdf = Native::take($block, $length);
        $optimizeReport = null;
        if (!FFI::isNull($report)) {
            try {
                $optimizeReport = FFI::string($report);
            } finally {
                Native::ffi()->awz_free($report);
            }
        }

        return new ShrunkFile($pdf, $reached->cdata !== 0, (float) $scale->cdata, $quality->cdata > 0 ? $quality->cdata : null, $optimizeReport);
    }

    /**
     * Makes the file smaller with the steps of a preset, each with a switch of its own, and reports
     * what each step did. The document does not change; the same options give the bytes of
     * PdfOptimize.Optimize in .NET.
     *
     * @throws AwaziraPdfException When the call fails; InvalidArgumentException when an option is not valid or the file is signed.
     */
    public function optimizeWith(OptimizeOptions $options = new OptimizeOptions()): OptimizedFile
    {
        $keep = [];
        $native = Options::optimize($options, $keep);
        [$block, $length] = Native::outBytes();
        [$text, $textLength] = Native::outText();
        Native::check(Native::ffi()->awz_document_optimize_with($this->live(), FFI::addr($native), FFI::addr($block), FFI::addr($length), FFI::addr($text), FFI::addr($textLength)));
        $pdf = Native::take($block, $length);

        return new OptimizedFile($pdf, Native::take($text, $textLength));
    }

    /**
     * Places the pages onto new sheets: several pages per sheet (n-up), a booklet, or each page
     * scaled to a paper size. The document does not change.
     *
     * @param string|null $optionsJson The options as a JSON object, such as
     *     {"layout":"n-up","pagesPerSheet":2,"sheet":"A4"}, as for impose() in the browser package;
     *     null places two pages per sheet.
     * @return string The new PDF file.
     * @throws AwaziraPdfException When the call fails; InvalidArgumentException when an option is not valid.
     */
    public function impose(?string $optionsJson = null): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_document_impose($this->live(), Native::text($optionsJson), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Compares the text of this version with a newer one, word by word. Neither document changes.
     *
     * @param Document $after The newer version; it may be this document.
     * @param string|null $optionsJson The options as a JSON object, such as {"ignoreCase":true}, or null.
     * @param bool $report Whether to make a report file: a summary page, then both versions side by
     *     side with the changes highlighted.
     * @throws AwaziraPdfException When the call fails.
     */
    public function compareText(Document $after, ?string $optionsJson = null, bool $report = false): TextComparison
    {
        [$text, $textLength] = Native::outText();
        $options = Native::text($optionsJson);
        if (!$report) {
            Native::check(Native::ffi()->awz_document_compare_text($this->live(), $after->live(), $options, FFI::addr($text), FFI::addr($textLength), null, null));

            return new TextComparison(Native::take($text, $textLength), null);
        }
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_document_compare_text($this->live(), $after->live(), $options, FFI::addr($text), FFI::addr($textLength), FFI::addr($block), FFI::addr($length)));
        $diff = Native::take($text, $textLength);

        return new TextComparison($diff, Native::take($block, $length));
    }

    /**
     * Returns the PDF/A level, the PDF/UA part and the PDF/X part the document claims, as JSON: {"pdfa":"PDF/A-3b","pdfua":null,"pdfx":null}.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function conformance(): string
    {
        return $this->json('awz_document_conformance');
    }

    /**
     * Checks the document against standards, such as ["PDF/A-3b", "PDF/UA-1"].
     *
     * Without standards it checks the standards the document claims. Returns the report as JSON,
     * also when the document fails.
     *
     * @param string|list<string>|null $standards The standards, as a list or as text separated by commas.
     * @param bool $recommendations True to list the recommendations of the standards too, each failure
     *     with "severity":"recommendation". They never make the document fail.
     * @throws AwaziraPdfException InvalidArgumentException for an unknown standard, or without
     *     standards when the document claims none.
     */
    public function validate(string|array|null $standards = null, bool $recommendations = false): string
    {
        $names = is_array($standards) ? implode(',', $standards) : $standards;
        [$block, $length] = Native::outText();
        if ($recommendations) {
            $keep = [];
            $options = Options::struct('awz_validate_options', null, ['recommendations' => true], $keep);
            Native::check(Native::ffi()->awz_document_validate_with_options($this->live(), Native::text($names), FFI::addr($options), FFI::addr($block), FFI::addr($length)));
        } else {
            Native::check(Native::ffi()->awz_document_validate($this->live(), Native::text($names), FFI::addr($block), FFI::addr($length)));
        }

        return Native::take($block, $length);
    }

    /**
     * Converts the document to PDF/A, PDF/UA, PDF/X or a combination, and returns the new file and the report.
     *
     * The document does not change. $fonts maps font names, such as Helvetica or Arial,Bold, to
     * the bytes of a font, and $fontFiles maps them to the path of a font file: each one is embedded
     * in place of the font of that name, embedded or not. Names compare case-insensitively, and a
     * name given twice, also in another case or in both arrays, throws InvalidArgumentException.
     * $fallbackFont (bytes) or $fallbackFontFile (a path) is embedded in place of every other font
     * the file does not embed. This is a locked feature.
     *
     * PDF/X ($pdfx: "PDF/X-4", or "PDF/VT-1") needs a printer profile: $outputProfile (bytes) or
     * $outputProfileFile (a path), or one the file has. $outputConditionIdentifier (such as
     * FOGRA39) and $outputCondition (such as "Offset printing, coated paper") describe the
     * printing condition. PDF/X-4 is PDF 1.6, so it cannot be combined with PDF/A-4 or PDF/UA-2.
     *
     * $ignoreFontEmbeddingRestrictions embeds fonts whose licence restricts embedding; set it only
     * when you hold the right. $modificationDate (ISO 8601 text or a DateTimeInterface) needs
     * $pdfa or $pdfx; without it, the file keeps its date. $xmpProperties (XmpProperty values)
     * needs $pdfa and writes them into the XMP metadata.
     *
     * @param array<string, string> $fonts The font name to the bytes of the font that replaces it.
     * @param array<string, string> $fontFiles The font name to the path of the font file that replaces it.
     * @throws AwaziraPdfException ConformanceException when the file still fails, unless
     *     $reportOnly is set; InvalidArgumentException for standards that cannot be combined;
     *     LicenseRequiredException without a licence.
     */
    public function convert(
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
    ): Converted {
        $keep = [];
        $options = Options::conformance($pdfa, $pdfua, $fallbackFont, $fallbackFontFile, $language, $title, $removeForbiddenAttachments, $reportOnly, $keep, $pdfx, $outputProfile, $outputProfileFile, $outputConditionIdentifier, $outputCondition, $ignoreFontEmbeddingRestrictions, $modificationDate, $xmpProperties, $fonts, $fontFiles);
        [$pdf, $length] = Native::outBytes();
        [$report, $reportLength] = Native::outText();
        Native::check(Native::ffi()->awz_document_convert($this->live(), FFI::addr($options), FFI::addr($pdf), FFI::addr($length), FFI::addr($report), FFI::addr($reportLength)));

        return new Converted(Native::take($pdf, $length), Native::take($report, $reportLength));
    }

    /**
     * Reads the attached e-invoice (ZUGFeRD, Factur-X or XRechnung), or returns null without one.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function einvoice(): ?EInvoice
    {
        [$xml, $length] = Native::outBytes();
        [$facts, $factsLength] = Native::outText();
        Native::check(Native::ffi()->awz_document_einvoice($this->live(), FFI::addr($xml), FFI::addr($length), FFI::addr($facts), FFI::addr($factsLength)));
        if (FFI::isNull($facts)) {
            Native::take($xml, $length);

            return null;
        }

        return new EInvoice(Native::take($xml, $length), Native::take($facts, $factsLength));
    }

    /**
     * Reads the attached e-invoice into the EN 16931 JSON form and checks it, or returns null without one.
     *
     * The JSON has file_name, relationship, is_viewing_copy and visual_totals_match, then the members
     * of AwaziraPdf::readEInvoiceXml(); warnings ends with the warnings about the PDF, such as a
     * viewing copy.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function einvoiceModel(): ?string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_einvoice_read($this->live(), FFI::addr($text), FFI::addr($length)));
        if (FFI::isNull($text)) {
            return null;
        }

        return Native::take($text, $length);
    }

    /**
     * Makes a ZUGFeRD or Factur-X e-invoice of this visible invoice and an invoice XML (CII or UBL).
     *
     * The file becomes PDF/A-3: PDF/A-3b unless $pdfa names another part 3 level. The document does
     * not change. $fonts and $fontFiles give fonts by name, as in {@see convert()}. This is a locked
     * feature.
     *
     * @param string $xml The invoice XML.
     * @param array<string, string> $fonts The font name to the bytes of the font that replaces it.
     * @param array<string, string> $fontFiles The font name to the path of the font file that replaces it.
     * @throws AwaziraPdfException ConformanceException when the invoice breaks a rule of its profile
     *     or the file does not meet PDF/A, unless $reportOnly is set; DataException when the XML
     *     cannot be read; LicenseRequiredException without a licence.
     */
    public function createEInvoice(
        string $xml,
        EInvoiceProfile $profile = EInvoiceProfile::Auto,
        ?string $pdfa = null,
        ?string $fallbackFont = null,
        ?string $fallbackFontFile = null,
        bool $removeForbiddenAttachments = false,
        bool $reportOnly = false,
        bool $ignoreFontEmbeddingRestrictions = false,
        string|\DateTimeInterface|null $modificationDate = null,
        array $xmpProperties = [],
        array $fonts = [],
        array $fontFiles = [],
    ): Converted {
        $keep = [];
        $data = Native::bytes($xml);
        $options = Options::conformance($pdfa, null, $fallbackFont, $fallbackFontFile, null, null, $removeForbiddenAttachments, $reportOnly, $keep, ignoreFontEmbeddingRestrictions: $ignoreFontEmbeddingRestrictions, modificationDate: $modificationDate, xmpProperties: $xmpProperties, fonts: $fonts, fontFiles: $fontFiles);
        [$pdf, $length] = Native::outBytes();
        [$report, $reportLength] = Native::outText();
        Native::check(Native::ffi()->awz_document_create_einvoice($this->live(), $data, strlen($xml), $profile->value, FFI::addr($options), FFI::addr($pdf), FFI::addr($length), FFI::addr($report), FFI::addr($reportLength)));

        return new Converted(Native::take($pdf, $length), Native::take($report, $reportLength));
    }

    /**
     * Makes a hybrid e-invoice PDF of this visible invoice and an invoice XML in a profile of the
     * registry, named by its identifier.
     *
     * The profile is "en16931", "xrechnung" or a profile of your own in $profilesJson (the format of
     * {@see AwaziraPdf::einvoiceProfiles()}). The XML is attached with the file name and relationship
     * of the profile, and the report also has profile_id. The other arguments are those of
     * {@see createEInvoice()}. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $profile The identifier of the profile; null for the one the XML names.
     * @param string|null $profilesJson Further profiles as JSON, or null for the shipped ones only.
     * @param array<string, string> $fonts The font name to the bytes of the font that replaces it.
     * @param array<string, string> $fontFiles The font name to the path of the font file that replaces it.
     * @throws AwaziraPdfException InvalidArgumentException for an unknown profile or one without a
     *     PDF form with CII; otherwise as {@see createEInvoice()}.
     */
    public function createEInvoiceProfile(
        string $xml,
        ?string $profile,
        ?string $profilesJson = null,
        ?string $pdfa = null,
        ?string $fallbackFont = null,
        ?string $fallbackFontFile = null,
        bool $removeForbiddenAttachments = false,
        bool $reportOnly = false,
        array $fonts = [],
        array $fontFiles = [],
    ): Converted {
        $keep = [];
        $data = Native::bytes($xml);
        $options = Options::conformance($pdfa, null, $fallbackFont, $fallbackFontFile, null, null, $removeForbiddenAttachments, $reportOnly, $keep, fonts: $fonts, fontFiles: $fontFiles);
        [$pdf, $length] = Native::outBytes();
        [$report, $reportLength] = Native::outText();
        Native::check(Native::ffi()->awz_document_create_einvoice_profile(
            $this->live(),
            $data,
            strlen($xml),
            Native::text($profile),
            Native::text($profilesJson),
            FFI::addr($options),
            FFI::addr($pdf),
            FFI::addr($length),
            FFI::addr($report),
            FFI::addr($reportLength),
        ));

        return new Converted(Native::take($pdf, $length), Native::take($report, $reportLength));
    }

    /**
     * Returns the encryption of the document and what opening it allows, as JSON.
     *
     * The object has encrypted, handler, algorithm, key_length, revision, legacy,
     * encrypt_metadata, attachments_only, unlocked, owner_access, permissions (the Permission
     * bits) and allowed (their names, such as print). A file without encryption gives encrypted
     * false and every permission.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function security(): string
    {
        return $this->json('awz_document_security');
    }

    /**
     * Saves the document with a new AES-256 password encryption. The document does not change.
     *
     * $userPassword opens the file with $permissions. $ownerPassword opens it with every
     * permission; without it, the library makes a random one that nobody knows. The file key is
     * random, so two saves give other bytes. An encrypted document needs the owner password to
     * change its encryption.
     *
     * @param string|null $userPassword The password that opens the file with the permissions; null or empty lets anyone open it.
     * @param string|null $ownerPassword The password that opens the file with every permission. It must differ from a non-empty user password.
     * @param int|null $permissions Permission values combined with |; every permission when null, Permission::NONE for view only.
     * @param bool $plainMetadata Leaves the XMP metadata unencrypted, so search tools can read it.
     * @param bool $attachmentsOnly Encrypts only the attached files. It needs a user password.
     * @throws AwaziraPdfException InvalidArgumentException when the owner password equals a
     *     non-empty user password, attachmentsOnly has no user password, or permissions holds an
     *     unknown bit; EncryptionException when the document is encrypted and was not opened with
     *     the owner password.
     */
    public function saveEncrypted(
        #[\SensitiveParameter] ?string $userPassword = null,
        #[\SensitiveParameter] ?string $ownerPassword = null,
        ?int $permissions = null,
        bool $plainMetadata = false,
        bool $attachmentsOnly = false,
    ): string {
        $keep = [];
        [$block, $length] = Native::outBytes();
        try {
            $options = Options::struct('awz_encryption_options', 'AWZ_ENCRYPTION_SET_', [
                'user_password' => $userPassword,
                'owner_password' => $ownerPassword,
                'permissions' => $permissions,
                'plain_metadata' => $plainMetadata,
                'attachments_only' => $attachmentsOnly,
            ], $keep);
            Native::check(Native::ffi()->awz_document_save_encrypted($this->live(), FFI::addr($options), FFI::addr($block), FFI::addr($length)));
        } finally {
            Native::clear($keep);
        }

        return Native::take($block, $length);
    }

    /**
     * Saves the document with a new AES-256 encryption for certificate holders. The document does not change.
     *
     * Each recipient opens the file with the private key of its certificate, for example with
     * Document::open($pdf, pkcs12: ..., pkcs12Password: ...), and gets its own permissions. A
     * string in $recipients is a certificate (PEM or DER) with every permission. The file needs no
     * password. The file key is random, so two saves give other bytes.
     *
     * @param list<Recipient|string> $recipients From 1 to MAX_RECIPIENTS recipients.
     * @param KeyTransport $keyTransport How the file key is wrapped for RSA recipients. EC recipients always get key agreement.
     * @param bool $plainMetadata Leaves the XMP metadata unencrypted, so search tools can read it.
     * @throws AwaziraPdfException InvalidArgumentException when there is no recipient, too many,
     *     an empty certificate or an unknown permission bit; DataException when a certificate
     *     cannot be read; EncryptionException when the document is encrypted and was not opened
     *     with the owner password.
     */
    public function saveEncryptedForRecipients(
        array $recipients,
        KeyTransport $keyTransport = KeyTransport::RsaPkcs1,
        bool $plainMetadata = false,
    ): string {
        $count = count($recipients);
        if ($count < 1 || $count > self::MAX_RECIPIENTS) {
            throw Native::invalidArgument('give from 1 to ' . self::MAX_RECIPIENTS . " recipients, not $count");
        }
        $keep = [];
        $ffi = Native::ffi();
        $entries = $ffi->new("awz_recipient[$count]");
        foreach (array_values($recipients) as $index => $recipient) {
            if (is_string($recipient)) {
                $recipient = new Recipient($recipient);
            } elseif (!$recipient instanceof Recipient) {
                throw Native::invalidArgument("recipients[$index] must be a Recipient or a certificate");
            }
            if ($recipient->certificate === '') {
                throw Native::invalidArgument("recipients[$index].certificate is empty");
            }
            $entries[$index] = Options::struct('awz_recipient', 'AWZ_RECIPIENT_SET_', [
                'permissions' => $recipient->permissions,
                'certificate' => Options::buffer($recipient->certificate, $keep),
                'certificate_length' => strlen($recipient->certificate),
            ], $keep);
        }
        $keep[] = $entries;
        $options = Options::struct('awz_recipient_encryption_options', null, [
            'recipients' => $ffi->cast('awz_recipient*', FFI::addr($entries)),
            'recipient_count' => $count,
            'key_transport' => $keyTransport,
            'plain_metadata' => $plainMetadata,
        ], $keep);
        [$block, $length] = Native::outBytes();
        Native::check($ffi->awz_document_save_encrypted_for_recipients($this->live(), FFI::addr($options), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Saves the document without encryption. The document does not change.
     *
     * @throws AwaziraPdfException EncryptionException when the document is encrypted and was not
     *     opened with the owner password.
     */
    public function saveDecrypted(): string
    {
        return $this->bytes('awz_document_save_decrypted');
    }

    /**
     * Signs the document with a PAdES signature and returns the signed file. The document does not change.
     *
     * Give one key: a PKCS#12 file ($pkcs12 as bytes or $pkcs12File as a path), or a PEM or DER
     * $certificate with its PEM $privateKey. $password opens the PKCS#12 file or an encrypted PEM
     * key. A $rectangle makes a visible signature on $page. The levels above PadesLevel::B need
     * $timestampUrl; the call then waits for the time-stamping service. Signing works on files
     * without encryption only.
     *
     * @param string|null $pkcs12 The bytes of a .p12 or .pfx file with the certificate and its RSA or ECDSA private key.
     * @param string|null $pkcs12File The path of that file, which the library reads; use it or $pkcs12.
     * @param string|null $password The password of the PKCS#12 file or of an encrypted PEM private key.
     * @param string|null $certificate The signer's certificate as PEM or DER, in place of a PKCS#12 file.
     * @param string|null $privateKey The private key of $certificate as PEM.
     * @param string|null $chain The certificates that issued the signer's certificate, as PEM, one after another.
     * @param string|null $field The name of the signature field; Signature1 when null. An empty field with this name is signed.
     * @param string|null $reason The reason for signing, such as Approved.
     * @param string|null $location Where the signature was made, such as Hamburg.
     * @param string|null $contactInfo How to reach the signer.
     * @param string|null $signerName The signer's name; the common name of the certificate when null.
     * @param string|\DateTimeInterface|null $signingTime The signing time the signature claims, as ISO 8601 text with an offset or as a date; now when null.
     * @param int $page The zero-based page of a new field.
     * @param array{float, float, float, float}|null $rectangle Left, bottom, right and top in points from the bottom left of the page; null for an invisible signature.
     * @param string|null $appearanceText The text of a visible signature, with {SignerName}, {Date}, {Reason} and {Location} filled in.
     * @param PadesLevel $level The PAdES level.
     * @param string|null $timestampUrl The address of an RFC 3161 time-stamping service; needed from PadesLevel::T on.
     * @param Certification $certification Whether the signature certifies the document.
     * @throws AwaziraPdfException InvalidArgumentException when no key or two keys are given, or a
     *     level above B has no timestamp URL; DataException when the key cannot be read, for
     *     example with a wrong password; FileAccessException when $pkcs12File cannot be read;
     *     SignatureException when the field is signed already or a certification signature or a
     *     lock forbids more signatures; EncryptionException when the document was opened without
     *     its key, or with a user password that allows neither filling in forms nor adding
     *     annotations (an encrypted document opened with its key is signed with that key, and the
     *     signed file keeps its encryption);
     *     LicenseRequiredException for B-LT and B-LTA without a licence.
     */
    public function sign(
        #[\SensitiveParameter] ?string $pkcs12 = null,
        ?string $pkcs12File = null,
        #[\SensitiveParameter] ?string $password = null,
        ?string $certificate = null,
        #[\SensitiveParameter] ?string $privateKey = null,
        ?string $chain = null,
        ?string $field = null,
        ?string $reason = null,
        ?string $location = null,
        ?string $contactInfo = null,
        ?string $signerName = null,
        string|\DateTimeInterface|null $signingTime = null,
        int $page = 0,
        ?array $rectangle = null,
        ?string $appearanceText = null,
        PadesLevel $level = PadesLevel::B,
        ?string $timestampUrl = null,
        Certification $certification = Certification::None,
    ): string {
        if ($rectangle !== null && count($rectangle) !== 4) {
            throw Native::invalidArgument('rectangle takes four numbers: left, bottom, right and top');
        }
        $edges = $rectangle === null ? [null, null, null, null] : array_map(static fn (mixed $edge): float => (float) $edge, array_values($rectangle));
        $keep = [];
        [$block, $length] = Native::outBytes();
        try {
            $options = Options::struct('awz_signature_options', null, [
                'pkcs12' => Options::buffer($pkcs12, $keep),
                'pkcs12_length' => $pkcs12 === null ? null : strlen($pkcs12),
                'pkcs12_path' => $pkcs12File,
                'password' => $password,
                'certificate' => Options::buffer($certificate, $keep),
                'certificate_length' => $certificate === null ? null : strlen($certificate),
                'private_key' => Options::buffer($privateKey, $keep),
                'private_key_length' => $privateKey === null ? null : strlen($privateKey),
                'chain' => Options::buffer($chain, $keep),
                'chain_length' => $chain === null ? null : strlen($chain),
                'field' => $field,
                'reason' => $reason,
                'location' => $location,
                'contact_info' => $contactInfo,
                'signer_name' => $signerName,
                'signing_time' => Options::time($signingTime),
                'page' => $page,
                'left' => $edges[0],
                'bottom' => $edges[1],
                'right' => $edges[2],
                'top' => $edges[3],
                'appearance_text' => $appearanceText,
                'level' => $level,
                'timestamp_url' => $timestampUrl,
                'certification' => $certification,
            ], $keep);
            Native::check(Native::ffi()->awz_document_sign($this->live(), FFI::addr($options), FFI::addr($block), FFI::addr($length)));
        } finally {
            Native::clear($keep);
        }

        return Native::take($block, $length);
    }

    /**
     * Checks every signature of the document and returns the report as JSON: {"all_valid":true,"signatures":[...]}.
     *
     * Each signature has field, kind, signer_name, signing_time, integrity, trust, revocation,
     * level, modifications and valid, among others. A document without signatures gives all_valid
     * false and an empty list. The library checks the bytes the document was opened from, with
     * the key it was opened with when the file is encrypted.
     *
     * @param string|null $trustedRoots The root certificates to trust in place of the system's, as PEM, or one certificate as DER.
     * @param string|\DateTimeInterface|null $validationTime The time to check the certificates at; a trusted time-stamp or now when null.
     * @param bool $skipChain Skips the check of the certificate chains; trust is then not_checked.
     * @param bool $allowCertificateDownloads Lets the chain check download missing issuer certificates from the
     *     addresses in the certificates of the file. Off by default: the file chooses those addresses.
     * @param bool $rejectWeakAlgorithms Refuses signatures that use weak algorithms (SHA-1, short RSA or EC keys);
     *     their integrity is then unsupported.
     * @throws AwaziraPdfException DataException when the trusted roots cannot be read;
     *     InvalidArgumentException when the validation time is not a time.
     */
    public function signatures(
        ?string $trustedRoots = null,
        string|\DateTimeInterface|null $validationTime = null,
        bool $skipChain = false,
        bool $allowCertificateDownloads = false,
        bool $rejectWeakAlgorithms = false,
    ): string
    {
        $keep = [];
        $options = Options::struct('awz_verify_options', null, [
            'trusted_roots' => Options::buffer($trustedRoots, $keep),
            'trusted_roots_length' => $trustedRoots === null ? null : strlen($trustedRoots),
            'validation_time' => Options::time($validationTime),
            'skip_chain' => $skipChain,
            'allow_certificate_downloads' => $allowCertificateDownloads,
            'reject_weak_algorithms' => $rejectWeakAlgorithms,
        ], $keep);
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_document_signatures($this->live(), FFI::addr($options), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Returns the native handle for another call of this package.
     *
     * @internal
     */
    public function live(): CData
    {
        return $this->handle ?? throw new \LogicException('this Document is closed');
    }

    private static function page(?int $page): int
    {
        return $page === null ? -1 : Native::int32($page, 'page');
    }

    private function json(string $function): string
    {
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->{$function}($this->live(), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }

    private function bytes(string $function): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->{$function}($this->live(), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }
}
