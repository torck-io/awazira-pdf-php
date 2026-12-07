<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A root or issuing CA that issues qualified certificates in a jurisdiction, for the checks of
 * AdesSignatures (awazira/pdf#1759).
 */
final class TrustAnchor
{
    /**
     * @param string $certificate The certificate as PEM (several certificates give one anchor each) or DER.
     * @param string $jurisdiction The jurisdiction, such as ES, IT or EU.
     * @param bool $trustOnly An anchor for trust only: it does not issue qualified certificates.
     * @param bool $requiresQcStatement A certificate counts as qualified only with the EU qualified-certificate statement.
     * @param string|null $name The name of the trust service or CA, for the report.
     * @param string|null $serviceType The service type URI of ETSI TS 119 612: a CA/QC anchor counts
     *     only for signers, a TSA/QTST anchor only for time-stamps.
     */
    public function __construct(
        public readonly string $certificate,
        public readonly string $jurisdiction,
        public readonly bool $trustOnly = false,
        public readonly bool $requiresQcStatement = false,
        public readonly ?string $name = null,
        public readonly ?string $serviceType = null,
    ) {
    }
}
