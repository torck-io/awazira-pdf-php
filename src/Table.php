<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI\CData;

/**
 * A table. Cells fill the rows from left to right, and a full row starts the next one.
 */
final class Table extends Element
{
    /**
     * Adds a cell with text and returns the table.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function cell(
        string $text,
        ?int $span = null,
        ?int $rowSpan = null,
        ?Align $align = null,
        ?Valign $vertical = null,
        ?string $fill = null,
        ?bool $bold = null,
        ?float $size = null,
        ?string $color = null,
    ): self {
        $keep = [];
        $options = self::cellOptions($keep, $span, $rowSpan, $align, $vertical, $fill, $bold, $size, $color);
        if ($options === null) {
            Native::check(Native::ffi()->awz_table_add_cell_text($this->live(), Native::text($text)));
        } else {
            Native::check(Native::ffi()->awz_table_add_cell_styled($this->live(), Native::text($text), \FFI::addr($options)));
        }

        return $this;
    }

    /**
     * Adds one cell per text and returns the table.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a text is not valid.
     */
    public function row(string ...$cells): self
    {
        foreach ($cells as $text) {
            $this->cell($text);
        }

        return $this;
    }

    /**
     * Adds a cell and returns its column, for images, lists or several paragraphs.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function cellColumn(
        ?int $span = null,
        ?int $rowSpan = null,
        ?Align $align = null,
        ?Valign $vertical = null,
        ?string $fill = null,
    ): Column {
        $keep = [];
        $options = self::cellOptions($keep, $span, $rowSpan, $align, $vertical, $fill);

        return $this->child(Column::class, 'awz_table_add_cell', $this->live(), Options::pointer($options));
    }

    /**
     * Ends the current row before it is full. Use it when a cell from above reaches into it.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function endRow(): self
    {
        Native::check(Native::ffi()->awz_table_end_row($this->live()));

        return $this;
    }

    /**
     * Makes a row at least this tall, padding included. Taller content still grows the row.
     *
     * @param int $row The row, counted from 0 over the rows added so far, head and foot rows included.
     * @param float $height The least height in points, from 0 to 1000000; 0 for none.
     *
     * @throws AwaziraPdfException When the call fails, for example for a row the table does not have yet.
     */
    public function rowMinHeight(int $row, float $height): self
    {
        Native::check(Native::ffi()->awz_table_set_row_min_height($this->live(), Native::int32($row, 'row'), $height));

        return $this;
    }

    /**
     * Makes the cell added last at least this tall, padding included.
     *
     * @param float $height The least height in points, from 0 to 1000000; 0 for none.
     *
     * @throws AwaziraPdfException When the call fails, for example when the table has no cell yet.
     */
    public function cellMinHeight(float $height): self
    {
        Native::check(Native::ffi()->awz_table_set_cell_min_height($this->live(), $height));

        return $this;
    }

    /**
     * Sets the width of the column of the cell added last, padding included. It applies to an auto
     * or fr column and to a table without tracks; the widest width of a column counts, and a cell
     * that spans several columns sets none.
     *
     * @param float $width The width in points, from 0 to 1000000; 0 for none.
     *
     * @throws AwaziraPdfException When the call fails, for example when the table has no cell yet.
     */
    public function cellWidth(float $width): self
    {
        Native::check(Native::ffi()->awz_table_set_cell_width($this->live(), $width));

        return $this;
    }

    /**
     * Returns the options of a cell, or null when nothing is set.
     *
     * @param list<CData> $keep
     * @internal
     */
    public static function cellOptions(
        array &$keep,
        ?int $span = null,
        ?int $rowSpan = null,
        ?Align $align = null,
        ?Valign $vertical = null,
        ?string $fill = null,
        ?bool $bold = null,
        ?float $size = null,
        ?string $color = null,
    ): ?CData {
        $settings = [$span, $rowSpan, $align, $vertical, $fill, $bold, $size, $color];
        if (array_filter($settings, static fn (mixed $setting): bool => $setting !== null) === []) {
            return null;
        }

        return Options::struct('awz_cell_options', 'AWZ_CELL_SET_', [
            'span' => $span === null ? null : Native::int32($span, 'span'),
            'row_span' => $rowSpan === null ? null : Native::int32($rowSpan, 'rowSpan'),
            'align' => $align,
            'vertical' => $vertical,
            'fill' => $fill,
            'bold' => $bold,
            'font_size' => $size,
            'color' => $color,
        ], $keep);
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
