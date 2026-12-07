<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;

/**
 * A heading. It becomes a bookmark and a heading in the document structure.
 */
final class Heading extends Element
{
    /**
     * Changes the style on top of the look of the level. Null changes nothing; a refused value changes nothing.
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
     * Sets the horizontal alignment.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function align(Align $align): self
    {
        $this->setAlign($align);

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
