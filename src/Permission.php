<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What someone who opens an encrypted file with the user password may do (awz_permission).
 *
 * Combine the values with the | operator, such as Permission::PRINT | Permission::COPY.
 * Permission::NONE allows only viewing. Permissions are a request to the viewer, not a lock.
 */
final class Permission
{
    /** Only viewing. */
    public const NONE = 0;

    /** Print the document, at low resolution unless PRINT_HIGH_QUALITY is also set. */
    public const PRINT = 4;

    /** Change the content in ways that the other permissions do not cover. */
    public const MODIFY = 8;

    /** Copy or extract text and images. */
    public const COPY = 16;

    /** Add or change comments and fill in form fields. */
    public const ANNOTATE = 32;

    /** Fill in existing form fields, including signature fields, also without ANNOTATE. */
    public const FILL_FORMS = 256;

    /** Extract text and images for accessibility, such as a screen reader. */
    public const COPY_FOR_ACCESSIBILITY = 512;

    /** Insert, rotate or delete pages and make bookmarks and thumbnails, also without MODIFY. */
    public const ASSEMBLE = 1024;

    /** Print at full resolution. */
    public const PRINT_HIGH_QUALITY = 2048;

    /** Every permission. */
    public const ALL = 3900;

    private function __construct()
    {
    }
}
