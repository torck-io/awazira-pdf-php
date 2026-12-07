<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;

/**
 * A bulleted or numbered list.
 */
final class ItemList extends Element
{
    /**
     * Adds an item with text and returns the text. A refused value adds nothing.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function item(
        string $text,
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
    ): Text {
        $keep = [];
        $style = self::textStyle($keep, $font, $size, $color, null, $bold, $italic, $underline, $strike);

        return $this->child(Text::class, 'awz_list_add_item', $this->live(), Native::text($text), Options::pointer($style));
    }

    /**
     * Adds an item and returns its column, for several paragraphs or a nested list.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function itemColumn(): Column
    {
        return $this->child(Column::class, 'awz_list_add_item_column', $this->live());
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
