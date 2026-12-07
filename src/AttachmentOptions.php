<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * Where an embedded file goes and what kind of file it is (awz_attachment_options). Leave out what
 * you do not need. Without a page the file is a document-level attachment; with a page it belongs
 * to that page, and with an icon it shows on it.
 */
final class AttachmentOptions
{
    /**
     * @param AttachmentPreset|null $preset The preset, which gives the file name, the MIME type, the relationship and the rules of a kind of file.
     * @param EInvoiceProfile|null $einvoiceProfile The profile of AttachmentPreset::EInvoice, which needs one: from Minimum to XRechnung.
     * @param Relationship|null $relationship The relationship of a file without a preset.
     * @param string|null $mimeType The MIME type; the preset's type, or a guess from the name, when null.
     * @param string|null $description The description viewers show.
     * @param string|null $folder The portfolio folder of a document-level file, such as 2026/October. Missing folders are created.
     * @param int|null $page The zero-based page the file belongs to, or null for a document-level file.
     * @param AttachmentIconPlace|null $icon Where the file shows as an icon on its page; null makes it an associated file of the page.
     */
    public function __construct(
        public readonly ?AttachmentPreset $preset = null,
        public readonly ?EInvoiceProfile $einvoiceProfile = null,
        public readonly ?Relationship $relationship = null,
        public readonly ?string $mimeType = null,
        public readonly ?string $description = null,
        public readonly ?string $folder = null,
        public readonly ?int $page = null,
        public readonly ?AttachmentIconPlace $icon = null,
    ) {
    }
}
