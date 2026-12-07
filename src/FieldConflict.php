<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What happens when a copied form field has the name of a field the target already has (awz_field_conflict).
 */
enum FieldConflict: int
{
    /** The copied field gets a new name, such as name_2; the default. */
    case Rename = 0;

    /** The copied field joins the existing field, so both show the same value. */
    case Merge = 1;

    /** The copied field is left out; its widgets stay as plain appearances. */
    case Drop = 2;

    /** The call fails and nothing is copied. */
    case Fail = 3;
}
