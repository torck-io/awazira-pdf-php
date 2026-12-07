<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A trusted list of ETSI TS 119 612, such as a national list of an EU member state, for the checks
 * of AdesSignatures (awazira/pdf#1759). Its qualified services become trust anchors in its territory.
 */
final class TrustedList
{
    /**
     * @param string $xml The XML of the list.
     * @param string|null $signingCertificates The certificates the list must be signed with, as PEM or DER;
     *     null skips the check of its signature. Use that only for a list from a source you trust.
     */
    public function __construct(
        public readonly string $xml,
        public readonly ?string $signingCertificates = null,
    ) {
    }
}
