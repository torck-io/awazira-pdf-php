<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use FFI;

/**
 * A chart. Add its categories first, then its series.
 */
final class Chart extends Element
{
    /**
     * Adds categories: labels on the category axis, or the slices of a pie.
     *
     * @throws AwaziraPdfException InvalidArgumentException once the chart has a series.
     */
    public function category(string ...$labels): self
    {
        foreach ($labels as $label) {
            Native::check(Native::ffi()->awz_chart_add_category($this->live(), Native::text($label)));
        }

        return $this;
    }

    /**
     * Adds a series with one value per category, in category order. A NAN leaves a gap.
     *
     * @param list<float|int> $values The values.
     * @param string|null $color The colour as #RRGGBB; null takes the next colour of the theme.
     * @throws AwaziraPdfException InvalidArgumentException for a wrong count, an infinite value or a
     *     colour that is not valid.
     */
    public function series(string $name, array $values, ?string $color = null): self
    {
        $ffi = Native::ffi();
        $count = count($values);
        $data = null;
        if ($count > 0) {
            $array = $ffi->new('double[' . $count . ']');
            foreach (array_values($values) as $index => $value) {
                $array[$index] = (float) $value;
            }
            $data = $ffi->cast('const double*', FFI::addr($array));
        }
        Native::check($ffi->awz_chart_add_series($this->live(), Native::text($name), $data, $count, Native::text($color)));

        return $this;
    }
}
