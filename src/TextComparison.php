<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What Document::compareText() made.
 */
final class TextComparison
{
    /**
     * @param string $diff The diff as JSON: equal, wordsBefore, wordsAfter and changes.
     * @param string|null $report The report file, or null when it was not asked for.
     */
    public function __construct(
        public readonly string $diff,
        public readonly ?string $report,
    ) {
    }
}
