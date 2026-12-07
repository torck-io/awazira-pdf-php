<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What a coarse operation of AwaziraPdf::bridgeCall() gives: bytes, text or both.
 */
final class BridgeResult
{
    /**
     * @param string|null $data The bytes, such as the PDF file of "render" and "fill"; null for an operation that gives none.
     * @param string|null $text JSON for every operation but "extract-text", which gives plain text; null for "render".
     */
    public function __construct(
        public readonly ?string $data,
        public readonly ?string $text,
    ) {
    }
}
