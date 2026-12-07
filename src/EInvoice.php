<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * An e-invoice attached to a PDF file.
 */
final class EInvoice
{
    /**
     * @param string $xml The bytes of the invoice XML.
     * @param string $facts The facts as JSON: file name, profile, syntax, number and the result of the invoice rules.
     */
    public function __construct(
        public readonly string $xml,
        public readonly string $facts,
    ) {
    }
}
