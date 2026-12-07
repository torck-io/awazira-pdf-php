<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The icon of a file attachment on a page (awz_attachment_icon).
 */
enum AttachmentIcon: int
{
    /** A push pin; the default. */
    case PushPin = 0;

    /** A paperclip. */
    case Paperclip = 1;

    /** A small chart. */
    case Graph = 2;

    /** A tag. */
    case Tag = 3;
}
