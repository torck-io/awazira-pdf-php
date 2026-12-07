<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * How pages are copied from another document (awz_import_options). Leave out what you do not need:
 * the defaults are those of PdfImportOptions in .NET.
 */
final class ImportOptions
{
    /**
     * @param FieldConflict $formFields What happens when a copied form field has the name of a field the target already has.
     * @param LinkPolicy $links What happens to links whose target page is not copied.
     * @param LayerPolicy $layers What happens to the layers of copied pages.
     * @param StructurePolicy $structure What happens to the tags of copied pages.
     * @param AttachmentMerge $attachments What happens to document-level attachments whose name the target already has.
     * @param bool $annotations Whether the annotations of the copied pages, such as comments and links, are copied.
     * @param bool $shareResources Whether fonts and images are shared with pages copied before.
     * @param bool $bookmarks Whether the bookmarks of the copied pages are copied.
     * @param bool $namedDestinations Whether the named destinations of the copied pages are copied.
     */
    public function __construct(
        public readonly FieldConflict $formFields = FieldConflict::Rename,
        public readonly LinkPolicy $links = LinkPolicy::KeepWhereTargetCopied,
        public readonly LayerPolicy $layers = LayerPolicy::MergeByName,
        public readonly StructurePolicy $structure = StructurePolicy::Copy,
        public readonly AttachmentMerge $attachments = AttachmentMerge::RenameDuplicates,
        public readonly bool $annotations = true,
        public readonly bool $shareResources = true,
        public readonly bool $bookmarks = true,
        public readonly bool $namedDestinations = true,
    ) {
    }
}
