<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;

/**
 * A paragraph. Pieces of it can have a style of their own. The methods return the paragraph, so they chain.
 */
final class Text extends Element
{
    /**
     * Changes the style of the whole paragraph. Null changes nothing; a refused value changes nothing.
     *
     * @param array{float|null, float|null}|null $spacing The space above and below, in points.
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function style(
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
    ): self {
        $keep = [];
        $style = self::textStyle($keep, $font, $size, $color, $lineHeight, $bold, $italic, $underline, $strike, $align, $spacing);
        if ($style !== null) {
            Native::check(Native::ffi()->awz_text_set_style($this->live(), \FFI::addr($style)));
        }

        return $this;
    }

    /**
     * Appends text. Without a style, the piece follows the paragraph.
     *
     * bold: false and the like switch a setting of the paragraph off for this piece. The piece can
     * use a registered family.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function append(
        string $value,
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
    ): self {
        $keep = [];
        $style = self::textStyle($keep, $font, $size, $color, null, $bold, $italic, $underline, $strike);
        Native::check(Native::ffi()->awz_text_append($this->live(), Native::text($value), Options::pointer($style)));

        return $this;
    }

    /**
     * Appends the number of the current page. Use it in a header or a footer.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function appendPageNumber(): self
    {
        Native::check(Native::ffi()->awz_text_append_page_number($this->live()));

        return $this;
    }

    /**
     * Appends the number of pages of the document.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function appendPageCount(): self
    {
        Native::check(Native::ffi()->awz_text_append_page_count($this->live()));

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
