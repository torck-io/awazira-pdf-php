<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What happens to document-level attachments whose name the target already has (awz_attachment_merge).
 */
enum AttachmentMerge: int
{
    /** The copied file gets a new name; the default. */
    case RenameDuplicates = 0;

    /** The file of the target stays and the copy is left out. */
    case KeepExisting = 1;

    /** The copy replaces the file of the target. */
    case ReplaceExisting = 2;

    /** No attachments are copied. */
    case Drop = 3;
}
