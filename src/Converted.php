<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A file a conversion made, and its report.
 */
final class Converted
{
    /**
     * @param string $pdf The bytes of the new file.
     * @param string $report What changed and the check, as JSON.
     */
    public function __construct(
        public readonly string $pdf,
        public readonly string $report,
    ) {
    }
}
