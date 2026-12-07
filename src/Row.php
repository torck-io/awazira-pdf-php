<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;

/**
 * Columns side by side.
 */
final class Row extends Element
{
    /**
     * Adds a column to the row and returns it.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function column(
        ?int $span = null,
        ?int $rowSpan = null,
        ?Align $align = null,
        ?Valign $vertical = null,
        ?string $fill = null,
    ): Column {
        $keep = [];
        $options = Table::cellOptions($keep, $span, $rowSpan, $align, $vertical, $fill);

        return $this->child(Column::class, 'awz_row_add_column', $this->live(), Options::pointer($options));
    }

    /**
     * Sets the width of the column of the cell added last, as Table::cellWidth() does.
     *
     * @param float $width The width in points, from 0 to 1000000; 0 for none.
     *
     * @throws AwaziraPdfException When the call fails, for example when the row has no cell yet.
     */
    public function cellWidth(float $width): self
    {
        Native::check(Native::ffi()->awz_row_set_cell_width($this->live(), $width));

        return $this;
    }

    /**
     * Sets the left and right margins in points. A negative value pulls the block out. Each call
     * replaces both; 0 means no margin.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function margins(float $left, float $right): self
    {
        $this->setMargins($left, $right);

        return $this;
    }
}
