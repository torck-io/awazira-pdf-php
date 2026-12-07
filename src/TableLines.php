<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The lines of a table (awz_table_lines). Combine them with |, as in TableLines::OUTER | TableLines::HEAD.
 */
final class TableLines
{
    /** No lines. */
    public const NONE = 0;

    /** The outer border. */
    public const OUTER = 1;

    /** A line under the head rows. */
    public const HEAD = 2;

    /** Lines between the rows. */
    public const ROWS = 4;

    /** Lines between the columns. */
    public const COLUMNS = 8;

    /** Every line. */
    public const ALL = 15;

    private function __construct()
    {
    }
}
