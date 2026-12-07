<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;

/**
 * A raster image or an SVG drawing.
 */
final class Picture extends Element
{
    /**
     * Sets the position in the column.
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
