<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What happens to links whose target page is not copied (awz_link_policy).
 */
enum LinkPolicy: int
{
    /** Links keep working where their target page is copied too, and others are removed; the default. */
    case KeepWhereTargetCopied = 0;

    /** Every link to a page is removed. Links to web addresses stay. */
    case DropPageLinks = 1;
}
