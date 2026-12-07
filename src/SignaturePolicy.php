<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A signature policy that an XAdES-EPES signature names (awazira/pdf#1923), for
 * AdesSignatures::signXml() and the known policies of AdesSignatures::xmlSignatures().
 */
final class SignaturePolicy
{
    /**
     * @param string $identifier The policy identifier, a URI or urn:oid: value.
     * @param string $digestAlgorithm The hash algorithm of the digest: SHA1, SHA256, SHA384 or SHA512.
     * @param string $digest The hash of the policy document, as bytes.
     * @param string|null $description A description written next to the identifier.
     */
    public function __construct(
        public readonly string $identifier,
        public readonly string $digestAlgorithm,
        public readonly string $digest,
        public readonly ?string $description = null,
    ) {
    }
}
