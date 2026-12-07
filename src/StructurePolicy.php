<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What happens to the tags of copied pages (awz_structure_policy).
 */
enum StructurePolicy: int
{
    /** The tags are copied, so a tagged file stays tagged; the default. */
    case Copy = 0;

    /** The tags are left out. */
    case Drop = 1;
}
