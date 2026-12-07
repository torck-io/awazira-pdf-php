<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;

/**
 * An area to draw on with paths, lines, fills and gradients.
 *
 * The origin is the bottom-left corner, x grows to the right and y grows upwards, in points. Build
 * a path, then paint it. Each call returns the canvas.
 */
final class Canvas extends Element
{
    /**
     * Starts a new part of the path at a point.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function moveTo(float $x, float $y): self
    {
        Native::check(Native::ffi()->awz_canvas_move_to($this->live(), $x, $y));

        return $this;
    }

    /**
     * Adds a straight line from the current point to a point.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the path has no current point yet.
     */
    public function lineTo(float $x, float $y): self
    {
        Native::check(Native::ffi()->awz_canvas_line_to($this->live(), $x, $y));

        return $this;
    }

    /**
     * Adds a cubic Bézier curve from the current point to ($x, $y), with two control points.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the path has no current point yet.
     */
    public function curveTo(float $x1, float $y1, float $x2, float $y2, float $x, float $y): self
    {
        Native::check(Native::ffi()->awz_canvas_curve_to($this->live(), $x1, $y1, $x2, $y2, $x, $y));

        return $this;
    }

    /**
     * Closes the current part of the path with a straight line back to its start.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the path has no current point yet.
     */
    public function closePath(): self
    {
        Native::check(Native::ffi()->awz_canvas_close_path($this->live()));

        return $this;
    }

    /**
     * Adds a rectangle from its bottom-left corner, with round corners of $radius points.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function rect(float $x, float $y, float $width, float $height, float $radius = 0.0): self
    {
        Native::check(Native::ffi()->awz_canvas_add_rect($this->live(), $x, $y, $width, $height, $radius));

        return $this;
    }

    /**
     * Adds an ellipse around a centre. Without $ry it is a circle.
     *
     * @throws AwaziraPdfException InvalidArgumentException when a value is not valid.
     */
    public function ellipse(float $cx, float $cy, float $rx, ?float $ry = null): self
    {
        Native::check(Native::ffi()->awz_canvas_add_ellipse($this->live(), $cx, $cy, $rx, $ry ?? $rx));

        return $this;
    }

    /**
     * Paints the path built since the last paint: a fill, a line or both. It needs $fill or $stroke.
     *
     * $fillTo is the last colour of a gradient. $gradientAngle is the direction of a linear
     * gradient in degrees, counter-clockwise; 90 runs from bottom to top. $evenOdd fills with the
     * even-odd rule, so that an inner shape cuts a hole. The next path call starts a new path.
     *
     * @throws AwaziraPdfException InvalidArgumentException when the path is empty or the paint is
     *     not valid. A refused paint keeps the path.
     */
    public function paint(
        ?string $fill = null,
        ?string $fillTo = null,
        ?Gradient $gradient = null,
        ?float $gradientAngle = null,
        ?string $stroke = null,
        ?float $strokeWidth = null,
        ?bool $evenOdd = null,
        ?float $opacity = null,
    ): self {
        $keep = [];
        $paint = Options::struct('awz_paint', 'AWZ_PAINT_SET_', [
            'fill' => $fill,
            'fill_to' => $fillTo,
            'gradient' => $gradient,
            'gradient_angle' => $gradientAngle,
            'stroke' => $stroke,
            'stroke_width' => $strokeWidth,
            'even_odd' => $evenOdd,
            'opacity' => $opacity,
        ], $keep);
        Native::check(Native::ffi()->awz_canvas_paint($this->live(), FFI::addr($paint)));

        return $this;
    }
}
