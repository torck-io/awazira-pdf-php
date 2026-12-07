<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * One element of a document under construction. The {@see DocumentBuilder} owns it.
 *
 * An element keeps its builder alive. After the builder closes, every call throws \LogicException.
 */
abstract class Element
{
    /**
     * @internal Elements come from the builder and from other elements.
     */
    final public function __construct(
        protected readonly DocumentBuilder $document,
        private readonly CData $handle,
    ) {
    }

    /**
     * Returns the native handle, after it checks that the builder is open.
     *
     * @internal
     */
    final public function live(): CData
    {
        $this->document->live();

        return $this->handle;
    }

    /**
     * Makes a child element from a call that ends with an out-parameter for a handle.
     *
     * @template T of Element
     * @param class-string<T> $kind
     * @param mixed ...$arguments The arguments before the out-parameter.
     * @return T
     */
    final protected function child(string $kind, string $function, mixed ...$arguments): Element
    {
        $handle = Native::ffi()->new('awz_elem*');
        $arguments[] = FFI::addr($handle);
        Native::check(Native::ffi()->{$function}(...$arguments));

        return new $kind($this->document, $handle);
    }

    final protected function setAlign(Align $align): void
    {
        Native::check(Native::ffi()->awz_elem_set_align($this->live(), $align->value));
    }

    final protected function setMargins(float $left, float $right): void
    {
        Native::check(Native::ffi()->awz_elem_set_margins($this->live(), $left, $right));
    }

    /**
     * Returns a text style, or null when nothing is set.
     *
     * @param array{float|null, float|null}|null $spacing
     * @param list<CData> $keep
     * @internal
     */
    final public static function textStyle(
        array &$keep,
        ?string $font = null,
        ?float $size = null,
        ?string $color = null,
        ?float $lineHeight = null,
        ?bool $bold = null,
        ?bool $italic = null,
        ?bool $underline = null,
        ?bool $strike = null,
        ?Align $align = null,
        ?array $spacing = null,
    ): ?CData {
        [$before, $after] = $spacing ?? [null, null];
        $settings = [$font, $size, $color, $lineHeight, $bold, $italic, $underline, $strike, $align, $before, $after];
        if (array_filter($settings, static fn (mixed $setting): bool => $setting !== null) === []) {
            return null;
        }

        return Options::struct('awz_text_style', 'AWZ_STYLE_SET_', [
            'font' => $font,
            'font_size' => $size,
            'color' => $color,
            'line_height' => $lineHeight,
            'bold' => $bold,
            'italic' => $italic,
            'underline' => $underline,
            'strike' => $strike,
            'align' => $align,
            'space_before' => $before === null ? null : (float) $before,
            'space_after' => $after === null ? null : (float) $after,
        ], $keep);
    }
}
