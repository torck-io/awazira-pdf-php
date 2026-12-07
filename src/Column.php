<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * A vertical stack of elements: the content of a page, a cell, a list item or a box.
 */
final class Column extends Element
{
    /** The most columns a table can have. It bounds the array of column alignments. */
    public const MAX_TABLE_COLUMNS = 1000;

    /**
     * Sets the alignment the children take.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function align(Align $align): self
    {
        $this->setAlign($align);

        return $this;
    }

    /**
     * Puts the column into a box. Each call replaces the whole box.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function box(
        ?float $padding = null,
        ?string $fill = null,
        ?string $stroke = null,
        ?float $strokeWidth = null,
        ?float $radius = null,
        ?float $spaceBefore = null,
        ?float $spaceAfter = null,
    ): self {
        $keep = [];
        $options = Options::struct('awz_box_options', 'AWZ_BOX_SET_', [
            'padding' => $padding,
            'fill' => $fill,
            'stroke' => $stroke,
            'stroke_width' => $strokeWidth,
            'radius' => $radius,
            'space_before' => $spaceBefore,
            'space_after' => $spaceAfter,
        ], $keep);
        Native::check(Native::ffi()->awz_column_set_box($this->live(), FFI::addr($options)));

        return $this;
    }

    /**
     * Sets the padding of each side in points. The column needs a box, or must be the column of a
     * table or row cell. It wins over the padding of the box and of the table.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid or the column
     *     has no box and is no cell.
     */
    public function padding(float $top, float $right, float $bottom, float $left): self
    {
        Native::check(Native::ffi()->awz_column_set_padding($this->live(), $top, $right, $bottom, $left));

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

    /**
     * Keeps the column on one page. If it does not fit, it moves to the next page.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function keepTogether(bool $keep = true): self
    {
        Native::check(Native::ffi()->awz_column_set_keep_together($this->live(), $keep ? 1 : 0));

        return $this;
    }

    /**
     * Adds a nested column.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function column(): Column
    {
        return $this->child(Column::class, 'awz_column_add_column', $this->live());
    }

    /**
     * Adds content that runs down $count columns side by side (1 to 12) and continues on the next
     * page, and returns the column of that content. A page break cannot go into it.
     *
     * $gap is the space between two columns in points (12 by default). $fillInOrder fills the
     * columns of the last page one after the other. $ruleColor (#RRGGBB) draws a rule in the middle
     * of each gap, $ruleWidth points wide (0.5 by default), and $ruleStyle draws it dashed, dotted,
     * double or in two shades. $verticalJustify spreads the lines of a full column to fill its height.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function columns(
        int $count,
        ?float $gap = null,
        bool $fillInOrder = false,
        ?string $ruleColor = null,
        ?float $ruleWidth = null,
        BorderStyle $ruleStyle = BorderStyle::Solid,
        bool $verticalJustify = false,
    ): Column {
        $keep = [];
        $options = Options::struct('awz_columns_options', 'AWZ_COLUMNS_SET_', [
            'gap' => $gap,
            'fill_in_order' => $fillInOrder,
            'rule_color' => $ruleColor,
            'rule_width' => $ruleWidth,
            'rule_style' => $ruleStyle,
            'vertical_justify' => $verticalJustify,
        ], $keep);

        return $this->child(Column::class, 'awz_column_add_columns', $this->live(), $count, FFI::addr($options));
    }

    /**
     * Adds a row: columns side by side.
     *
     * $tracks gives the widths, separated by spaces: 120 points, 30%, 2fr for a share of the rest,
     * auto for the content. Without it, the cells share the width.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function row(?string $tracks = null, ?float $gap = null): Row
    {
        $keep = [];
        $options = Options::struct('awz_row_options', 'AWZ_ROW_SET_', ['tracks' => $tracks, 'gap' => $gap], $keep);

        return $this->child(Row::class, 'awz_column_add_row', $this->live(), FFI::addr($options));
    }

    /**
     * Adds a paragraph. A line feed starts a new line. A refused value adds nothing.
     *
     * Characters outside Windows-1252 show as a question mark in Helvetica, Times and Courier.
     * Register a font for other scripts.
     *
     * @param array{float|null, float|null}|null $spacing The space above and below, in points.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function text(
        string $text = '',
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
        ?float $lineHeight = null,
        ?array $spacing = null,
        ?Align $align = null,
    ): Text {
        $keep = [];
        $style = self::textStyle($keep, $font, $size, $color, $lineHeight, $bold, $italic, $underline, $strike, $align, $spacing);

        return $this->child(Text::class, 'awz_column_add_text', $this->live(), Native::text($text), Options::pointer($style));
    }

    /**
     * Adds a heading of level 1 to 6. The style goes on top of the look of the level.
     *
     * @param array{float|null, float|null}|null $spacing The space above and below, in points.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function heading(
        string $text,
        int $level = 1,
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
        ?float $lineHeight = null,
        ?array $spacing = null,
        ?Align $align = null,
    ): Heading {
        $keep = [];
        $style = self::textStyle($keep, $font, $size, $color, $lineHeight, $bold, $italic, $underline, $strike, $align, $spacing);

        return $this->child(Heading::class, 'awz_column_add_heading', $this->live(), Native::int32($level, 'level'), Native::text($text), Options::pointer($style));
    }

    /**
     * Adds empty vertical space.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the height is not valid.
     */
    public function space(float $height): self
    {
        Native::check(Native::ffi()->awz_column_add_space($this->live(), $height));

        return $this;
    }

    /**
     * Continues on a new page. Use it in page content, a column in it or a list item there. In a
     * header, footer, cell, box or kept-together column it throws here.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function pageBreak(): self
    {
        Native::check(Native::ffi()->awz_column_add_page_break($this->live()));

        return $this;
    }

    /**
     * Continues on a new page on the given side. Odd pages are right-hand pages, and even pages
     * are left-hand pages. A blank page goes in only when the next page would be on the other
     * side. $suppressMasterContent leaves the header and footer off that blank page.
     *
     * Like pageBreak(), a break at the top of an empty page adds no page, unless that page is on
     * the wrong side. In a header, footer, cell, box or kept-together column it throws here.
     *
     * @throws AwaziraPdfException LayoutException when the column cannot break.
     */
    public function pageBreakTo(BreakTo $side, bool $suppressMasterContent = false): self
    {
        Native::check(Native::ffi()->awz_column_add_page_break_to($this->live(), $side->value, $suppressMasterContent ? 1 : 0));

        return $this;
    }

    /**
     * Adds a blank page on purpose. Content after it goes on the next page.
     *
     * A plain pageBreak() at the top of an empty page adds no page. A blank page always adds one.
     * $suppressMasterContent leaves the header and footer off the blank page. A document can have
     * at most 10,000 blank pages. In a header, footer, cell, box or kept-together column it
     * throws here.
     *
     * @throws AwaziraPdfException LayoutException when the column cannot break.
     */
    public function blankPage(bool $suppressMasterContent = false): self
    {
        Native::check(Native::ffi()->awz_column_add_blank_page($this->live(), $suppressMasterContent ? 1 : 0));

        return $this;
    }

    /**
     * Adds a raster image from its bytes: PNG, JPEG, GIF, TIFF or WebP.
     *
     * $alt describes the picture for screen readers. An empty string marks it as decoration.
     *
     * @throws AwaziraPdfException DataException when the image cannot be read.
     */
    public function image(string $data, ?float $width = null, ?float $height = null, ?Align $align = null, ?string $alt = null): Picture
    {
        $keep = [];
        $options = self::imageOptions($keep, $width, $height, $align, $alt);
        $buffer = Native::bytes($data);

        return $this->child(Picture::class, 'awz_column_add_image', $this->live(), $buffer, strlen($data), FFI::addr($options));
    }

    /**
     * Adds a raster image from a file. See {@see image()}.
     *
     * @throws AwaziraPdfException FileAccessException when the file cannot be read.
     */
    public function imageFile(string $path, ?float $width = null, ?float $height = null, ?Align $align = null, ?string $alt = null): Picture
    {
        $keep = [];
        $options = self::imageOptions($keep, $width, $height, $align, $alt);

        return $this->child(Picture::class, 'awz_column_add_image_file', $this->live(), Native::text($path), FFI::addr($options));
    }

    /**
     * Adds an SVG drawing. It stays vector graphics.
     *
     * @throws AwaziraPdfException DataException when the drawing cannot be read.
     */
    public function svg(string $markup, ?float $width = null, ?float $height = null, ?Align $align = null, ?string $alt = null): Picture
    {
        $keep = [];
        $options = self::imageOptions($keep, $width, $height, $align, $alt);

        return $this->child(Picture::class, 'awz_column_add_svg', $this->live(), Native::text($markup), FFI::addr($options));
    }

    /**
     * Adds a table with 1 to 1000 columns.
     *
     * $tracks works as in row(). $columnAlign maps zero-based columns to alignments. $padding is
     * the horizontal and the vertical cell padding. $zebra fills every other body row. $head and
     * $foot count the rows at the start and the end of the table. Head rows repeat on every page
     * the table runs over.
     *
     * @param array<int, Align>|null $columnAlign
     * @param int|null $lines A combination of the {@see TableLines} values.
     * @param array{float, float}|null $padding
     * @param array{float|null, float|null}|null $spacing The space above and below, in points.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function table(
        int $columns,
        ?string $tracks = null,
        ?array $columnAlign = null,
        ?int $lines = null,
        ?string $lineColor = null,
        ?float $lineWidth = null,
        ?array $padding = null,
        ?string $zebra = null,
        ?array $spacing = null,
        int $head = 0,
        int $foot = 0,
    ): Table {
        Native::int32($columns, 'columns');
        [$horizontal, $vertical] = $padding ?? [null, null];
        [$before, $after] = $spacing ?? [null, null];
        $keep = [];
        $options = Options::struct('awz_table_options', 'AWZ_TABLE_SET_', [
            'tracks' => $tracks,
            'column_align' => self::columnAlign($columns, $columnAlign, $keep),
            'lines' => $lines === null ? null : Native::int32($lines, 'lines'),
            'line_color' => $lineColor,
            'line_width' => $lineWidth,
            'padding_horizontal' => $horizontal === null ? null : (float) $horizontal,
            'padding_vertical' => $vertical === null ? null : (float) $vertical,
            'zebra' => $zebra,
            'space_before' => $before === null ? null : (float) $before,
            'space_after' => $after === null ? null : (float) $after,
            'head' => Native::int32($head, 'head'),
            'foot' => Native::int32($foot, 'foot'),
        ], $keep, $padding !== null ? (int) Native::ffi()->AWZ_TABLE_SET_PADDING : 0);

        return $this->child(Table::class, 'awz_column_add_table', $this->live(), $columns, FFI::addr($options));
    }

    /**
     * Adds a list. $start is the first number of a numbered list.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function list(ListStyle $style = ListStyle::Bullet, ?int $start = null, ?float $indent = null): ItemList
    {
        $keep = [];
        $options = Options::struct('awz_list_options', 'AWZ_LIST_SET_', [
            'start' => $start === null ? null : Native::int32($start, 'start'),
            'indent' => $indent,
        ], $keep);

        return $this->child(ItemList::class, 'awz_column_add_list', $this->live(), $style->value, FFI::addr($options));
    }

    /**
     * Adds an area to draw on, as wide as the column and $height points high.
     *
     * $alt describes the drawing for screen readers in a tagged document; an empty string marks it
     * as decoration; null gives it no description.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function canvas(float $height, ?string $alt = null): Canvas
    {
        return $this->child(Canvas::class, 'awz_column_add_canvas', $this->live(), $height, Native::text($alt));
    }

    /**
     * Adds a chart as wide as the column. Add its categories first, then its series.
     *
     * $kind is "column", "stacked-column", "bar", "line", "area", "pie", "donut" or another kind
     * the C interface lists. $alt describes the chart in a tagged document; without it, the library
     * describes the chart from its title, kind and data. $dataTable adds a table with the data
     * below the chart. $valueMin and $valueMax fix the ends of the value axis.
     *
     * @throws AwaziraPdfException InvalidArgumentException for an unknown kind or a refused option.
     *     Then no chart is added.
     */
    public function chart(
        string $kind,
        float $height,
        ?string $title = null,
        ?string $alt = null,
        ?bool $dataTable = null,
        ?float $valueMin = null,
        ?float $valueMax = null,
    ): Chart {
        $keep = [];
        $options = Options::struct('awz_chart_options', 'AWZ_CHART_SET_', [
            'title' => $title,
            'alt' => $alt,
            'data_table' => $dataTable,
            'value_min' => $valueMin,
            'value_max' => $valueMax,
        ], $keep);

        return $this->child(Chart::class, 'awz_column_add_chart', $this->live(), Native::text($kind), $height, FFI::addr($options));
    }

    /**
     * Adds a table of contents: the headings of the whole document with their page numbers, also
     * the headings after it.
     *
     * $depth is the deepest heading level listed, 1 to 6, 3 by default. $leaders draws a dotted
     * line to each page number, and $links makes each entry a link to its heading. Both are on by
     * default.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function tableOfContents(?int $depth = null, ?string $title = null, ?bool $leaders = null, ?bool $links = null): self
    {
        $keep = [];
        $options = Options::struct('awz_toc_options', 'AWZ_TOC_SET_', [
            'depth' => $depth === null ? null : Native::int32($depth, 'depth'),
            'title' => $title,
            'leaders' => $leaders,
            'links' => $links,
        ], $keep);
        Native::check(Native::ffi()->awz_column_add_toc($this->live(), FFI::addr($options)));

        return $this;
    }

    /**
     * @param list<CData> $keep
     */
    private static function imageOptions(array &$keep, ?float $width, ?float $height, ?Align $align, ?string $alt): CData
    {
        return Options::struct('awz_image_options', 'AWZ_IMAGE_SET_', ['width' => $width, 'height' => $height, 'align' => $align, 'alt' => $alt], $keep);
    }

    /**
     * Returns one alignment per column for the C array, or null when no column has one.
     *
     * @param array<int, Align>|null $aligns
     * @param list<CData> $keep
     */
    private static function columnAlign(int $columns, ?array $aligns, array &$keep): ?CData
    {
        if ($aligns === null || $aligns === []) {
            return null;
        }
        if ($columns < 1 || $columns > self::MAX_TABLE_COLUMNS) {
            throw Native::invalidArgument('columns must be from 1 to ' . self::MAX_TABLE_COLUMNS);
        }
        $ffi = Native::ffi();
        $array = $ffi->new("awz_align[$columns]");
        foreach ($aligns as $column => $alignment) {
            if (!is_int($column) || $column < 0 || $column >= $columns) {
                throw Native::invalidArgument('columnAlign: column must be from 0 to ' . ($columns - 1));
            }
            $array[$column] = $alignment->value;
        }
        $keep[] = $array;

        return $ffi->cast('awz_align*', FFI::addr($array));
    }
}
