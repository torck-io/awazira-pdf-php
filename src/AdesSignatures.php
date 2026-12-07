<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI;
use FFI\CData;

/**
 * XAdES and CAdES signatures of e-invoices (awazira/pdf#1759): sign a UBL, Facturae or FatturaPA
 * invoice as XML, wrap an invoice in a .p7m file, and check both with trust anchors per
 * jurisdiction and trusted lists.
 *
 * Give one key as for Document::sign(): $pkcs12, $pkcs12File, or $certificate with $privateKey.
 * Or give $certificate without a key and $signer, your own signer: it receives the hash (a binary
 * string) and returns the signature value, PKCS #1 v1.5 (or RSASSA-PSS with $rsaPss) for an RSA
 * key or a DER-encoded ECDSA value for an EC key. Signing needs a licence with e-invoicing, and
 * your own signer one with signature workflows too. Checking is free.
 */
final class AdesSignatures
{
    /** The most trust anchors one check takes. */
    public const MAX_TRUST_ANCHORS = 1024;

    /** The most trusted lists one check takes. */
    public const MAX_TRUSTED_LISTS = 64;

    private function __construct()
    {
    }

    /**
     * Signs an XML document with XAdES and returns it.
     *
     * @param string $xml The document, such as a UBL, Facturae or FatturaPA invoice.
     * @param callable(string): string|null $signer Your own signer; null signs with the key.
     * @param XadesProfile $profile Where the signature goes.
     * @param string|null $claimedRole The role the signer claims, such as emisor, receptor or tercero for Facturae.
     * @param string|null $signatureId The Id of the ds:Signature element; derived from the document when null.
     * @param SignaturePolicy|null $policy The policy of an XAdES-EPES signature; when null, the
     *     profile decides: Facturae names the Facturae 3.1 policy, the others none.
     * @param PadesLevel $level The baseline level; the levels above B need $timestampUrl.
     * @throws AwaziraPdfException InvalidArgumentException when no key or two keys are given;
     *     DataException when the key cannot be read or the document is not well-formed XML;
     *     SignatureException when the document does not fit the profile; LicenseRequiredException
     *     without a licence with e-invoicing.
     */
    public static function signXml(
        string $xml,
        #[\SensitiveParameter] ?string $pkcs12 = null,
        ?string $pkcs12File = null,
        #[\SensitiveParameter] ?string $password = null,
        ?string $certificate = null,
        #[\SensitiveParameter] ?string $privateKey = null,
        ?string $chain = null,
        XadesProfile $profile = XadesProfile::Generic,
        string|\DateTimeInterface|null $signingTime = null,
        PadesLevel $level = PadesLevel::B,
        ?string $timestampUrl = null,
        ?string $claimedRole = null,
        ?string $signatureId = null,
        ?callable $signer = null,
        HashAlgorithm $hashAlgorithm = HashAlgorithm::Sha256,
        bool $rsaPss = false,
        ?SignaturePolicy $policy = null,
    ): string {
        $keep = [];
        $policies = $policy === null ? null : self::policies([$policy], $keep);
        $ades = Options::struct('awz_ades_options', null, [
            'profile' => $profile,
            'claimed_role' => $claimedRole,
            'signature_id' => $signatureId,
            'policy' => $policies === null ? null : Native::ffi()->cast('awz_signature_policy*', FFI::addr($policies)),
        ], $keep);

        return self::sign(0, $xml, $pkcs12, $pkcs12File, $password, $certificate, $privateKey, $chain, $signingTime, $level, $timestampUrl, $ades, $signer, $hashAlgorithm, $rsaPss, $keep);
    }

    /**
     * Signs content, such as a FatturaPA invoice, with CAdES and returns the .p7m file.
     *
     * @param string $content The content.
     * @param callable(string): string|null $signer Your own signer; null signs with the key.
     * @param bool $detached Leaves the content outside the signature: a .p7s file.
     * @param PadesLevel $level PadesLevel::B or PadesLevel::T.
     * @throws AwaziraPdfException As signXml().
     */
    public static function signP7m(
        string $content,
        #[\SensitiveParameter] ?string $pkcs12 = null,
        ?string $pkcs12File = null,
        #[\SensitiveParameter] ?string $password = null,
        ?string $certificate = null,
        #[\SensitiveParameter] ?string $privateKey = null,
        ?string $chain = null,
        string|\DateTimeInterface|null $signingTime = null,
        PadesLevel $level = PadesLevel::B,
        ?string $timestampUrl = null,
        bool $detached = false,
        ?callable $signer = null,
        HashAlgorithm $hashAlgorithm = HashAlgorithm::Sha256,
        bool $rsaPss = false,
    ): string {
        $keep = [];
        $ades = Options::struct('awz_ades_options', null, ['detached' => $detached], $keep);

        return self::sign(1, $content, $pkcs12, $pkcs12File, $password, $certificate, $privateKey, $chain, $signingTime, $level, $timestampUrl, $ades, $signer, $hashAlgorithm, $rsaPss, $keep);
    }

    /**
     * Checks every XML signature of a document and returns the report as JSON: {"all_valid":true,"signatures":[...]}.
     *
     * @param string|null $trustedRoots Roots to trust without a jurisdiction, as PEM, or one certificate as DER.
     * @param list<TrustAnchor> $trustAnchors Anchors with their jurisdiction; each signature lists its qualifications.
     * @param list<TrustedList> $trustedLists Trusted lists whose services are anchors in the list's territory.
     * @param list<string> $requiredCertificatePolicies OIDs the signer's certificate must name at least one of.
     * @param string|null $extraCertificates Certificates to build chains with (PEM or DER); they are not trusted.
     * @param list<SignaturePolicy>|null $knownPolicies The policies whose hash is checked; they replace the Facturae 3.1 policy.
     * @param int|null $maxSignatures The most signatures checked, up to 1024; 16 when null.
     * @throws AwaziraPdfException DataException when the document is not well-formed XML, a
     *     certificate or a trusted list cannot be read; InvalidArgumentException when an option is out of range.
     */
    public static function xmlSignatures(
        string $xml,
        ?string $trustedRoots = null,
        array $trustAnchors = [],
        array $trustedLists = [],
        string|\DateTimeInterface|null $validationTime = null,
        bool $skipChain = false,
        bool $allowCertificateDownloads = false,
        bool $rejectWeakAlgorithms = false,
        bool $requireQualifiedCertificate = false,
        array $requiredCertificatePolicies = [],
        ?string $extraCertificates = null,
        ?array $knownPolicies = null,
        ?int $maxSignatures = null,
    ): string {
        return self::check('awz_xml_signatures', $xml, $trustedRoots, $trustAnchors, $trustedLists, $validationTime, $skipChain, $allowCertificateDownloads, $rejectWeakAlgorithms, $requireQualifiedCertificate, null,
            $requiredCertificatePolicies, $extraCertificates, $knownPolicies, $maxSignatures);
    }

    /**
     * Checks a CAdES signature, such as a signed FatturaPA .p7m file, and returns the report as
     * JSON, with the signed content in base64.
     *
     * @param string|null $detachedContent The content of a detached .p7s file.
     * @param list<TrustAnchor> $trustAnchors As for xmlSignatures().
     * @param list<TrustedList> $trustedLists As for xmlSignatures().
     * @throws AwaziraPdfException As xmlSignatures().
     */
    public static function p7mSignatures(
        string $p7m,
        ?string $detachedContent = null,
        ?string $trustedRoots = null,
        array $trustAnchors = [],
        array $trustedLists = [],
        string|\DateTimeInterface|null $validationTime = null,
        bool $skipChain = false,
        bool $allowCertificateDownloads = false,
        bool $rejectWeakAlgorithms = false,
        bool $requireQualifiedCertificate = false,
        array $requiredCertificatePolicies = [],
        ?string $extraCertificates = null,
        ?int $maxSignatures = null,
    ): string {
        return self::check('awz_p7m_signatures', $p7m, $trustedRoots, $trustAnchors, $trustedLists, $validationTime, $skipChain, $allowCertificateDownloads, $rejectWeakAlgorithms, $requireQualifiedCertificate, $detachedContent,
            $requiredCertificatePolicies, $extraCertificates, null, $maxSignatures);
    }

    /**
     * @param list<SignaturePolicy> $policies
     * @param list<CData> $keep
     */
    private static function policies(array $policies, array &$keep): CData
    {
        $count = count($policies);
        $entries = Native::ffi()->new('awz_signature_policy[' . max($count, 1) . ']');
        foreach (array_values($policies) as $index => $policy) {
            if (!$policy instanceof SignaturePolicy) {
                throw Native::invalidArgument("policies[$index] must be a SignaturePolicy");
            }
            $entries[$index] = Options::struct('awz_signature_policy', null, [
                'identifier' => $policy->identifier,
                'digest_algorithm' => $policy->digestAlgorithm,
                'digest' => Options::buffer($policy->digest, $keep),
                'digest_length' => strlen($policy->digest),
                'description' => $policy->description,
            ], $keep);
        }
        $keep[] = $entries;

        return $entries;
    }

    /**
     * @param callable(string): string|null $signer
     * @param list<CData> $keep
     */
    private static function sign(
        int $format,
        string $data,
        ?string $pkcs12,
        ?string $pkcs12File,
        ?string $password,
        ?string $certificate,
        ?string $privateKey,
        ?string $chain,
        string|\DateTimeInterface|null $signingTime,
        PadesLevel $level,
        ?string $timestampUrl,
        CData $ades,
        ?callable $signer,
        HashAlgorithm $hashAlgorithm,
        bool $rsaPss,
        array &$keep,
    ): string {
        $ffi = Native::ffi();
        try {
            $options = Options::struct('awz_signature_options', null, [
                'pkcs12' => Options::buffer($pkcs12, $keep),
                'pkcs12_length' => $pkcs12 === null ? null : strlen($pkcs12),
                'pkcs12_path' => $pkcs12File,
                'password' => $password,
                'certificate' => Options::buffer($certificate, $keep),
                'certificate_length' => $certificate === null ? null : strlen($certificate),
                'private_key' => Options::buffer($privateKey, $keep),
                'private_key_length' => $privateKey === null ? null : strlen($privateKey),
                'chain' => Options::buffer($chain, $keep),
                'chain_length' => $chain === null ? null : strlen($chain),
                'signing_time' => Options::time($signingTime),
                'level' => $level,
                'timestamp_url' => $timestampUrl,
            ], $keep);
            $input = Native::bytes($data);
            [$block, $length] = Native::outBytes();
            if ($signer === null) {
                $function = $format === 1 ? 'awz_p7m_sign' : 'awz_xml_sign';
                Native::check($ffi->{$function}($input, strlen($data), FFI::addr($options), FFI::addr($ades), FFI::addr($block), FFI::addr($length)));

                return Native::take($block, $length);
            }
            $external = Options::struct('awz_external_signer', null, ['hash_algorithm' => $hashAlgorithm, 'rsa_pss' => $rsaPss], $keep);
            $signing = $ffi->new('awz_ades_signing*');
            Native::check($ffi->awz_ades_signing_new($format, $input, strlen($data), FFI::addr($options), FFI::addr($ades), FFI::addr($external), FFI::addr($signing)));
        } finally {
            Native::clear($keep);
        }
        try {
            [$hash, $hashLength] = Native::outBytes();
            Native::check($ffi->awz_ades_signing_hash($signing, FFI::addr($hash), FFI::addr($hashLength)));
            $value = (string) $signer(Native::take($hash, $hashLength));
            Native::check($ffi->awz_ades_signing_finish($signing, Native::bytes($value), strlen($value), FFI::addr($block), FFI::addr($length)));

            return Native::take($block, $length);
        } finally {
            $ffi->awz_ades_signing_free($signing);
        }
    }

    /**
     * @param list<TrustAnchor> $trustAnchors
     * @param list<TrustedList> $trustedLists
     * @param list<string> $requiredCertificatePolicies
     * @param list<SignaturePolicy>|null $knownPolicies
     */
    private static function check(
        string $function,
        string $data,
        ?string $trustedRoots,
        array $trustAnchors,
        array $trustedLists,
        string|\DateTimeInterface|null $validationTime,
        bool $skipChain,
        bool $allowCertificateDownloads,
        bool $rejectWeakAlgorithms,
        bool $requireQualifiedCertificate,
        ?string $detachedContent,
        array $requiredCertificatePolicies,
        ?string $extraCertificates,
        ?array $knownPolicies,
        ?int $maxSignatures,
    ): string {
        $anchorCount = count($trustAnchors);
        $listCount = count($trustedLists);
        if ($anchorCount > self::MAX_TRUST_ANCHORS || $listCount > self::MAX_TRUSTED_LISTS) {
            throw Native::invalidArgument("$anchorCount trust anchors and $listCount trusted lists: the most are " . self::MAX_TRUST_ANCHORS . ' and ' . self::MAX_TRUSTED_LISTS);
        }
        $ffi = Native::ffi();
        $keep = [];
        $anchors = null;
        if ($anchorCount > 0) {
            $anchors = $ffi->new("awz_trust_anchor[$anchorCount]");
            foreach (array_values($trustAnchors) as $index => $anchor) {
                if (!$anchor instanceof TrustAnchor) {
                    throw Native::invalidArgument("trustAnchors[$index] must be a TrustAnchor");
                }
                $anchors[$index] = Options::struct('awz_trust_anchor', null, [
                    'certificate' => Options::buffer($anchor->certificate, $keep),
                    'certificate_length' => strlen($anchor->certificate),
                    'jurisdiction' => $anchor->jurisdiction,
                    'trust_only' => $anchor->trustOnly,
                    'requires_qc_statement' => $anchor->requiresQcStatement,
                    'name' => $anchor->name,
                    'service_type' => $anchor->serviceType,
                ], $keep);
            }
            $keep[] = $anchors;
        }
        $lists = null;
        if ($listCount > 0) {
            $lists = $ffi->new("awz_trusted_list[$listCount]");
            foreach (array_values($trustedLists) as $index => $list) {
                if (!$list instanceof TrustedList) {
                    throw Native::invalidArgument("trustedLists[$index] must be a TrustedList");
                }
                $lists[$index] = Options::struct('awz_trusted_list', null, [
                    'xml' => Options::buffer($list->xml, $keep),
                    'xml_length' => strlen($list->xml),
                    'signing_certificates' => Options::buffer($list->signingCertificates, $keep),
                    'signing_certificates_length' => $list->signingCertificates === null ? null : strlen($list->signingCertificates),
                ], $keep);
            }
            $keep[] = $lists;
        }
        $policies = $knownPolicies === null ? null : self::policies($knownPolicies, $keep);
        $options = Options::struct('awz_ades_verify_options', null, [
            'trusted_roots' => Options::buffer($trustedRoots, $keep),
            'trusted_roots_length' => $trustedRoots === null ? null : strlen($trustedRoots),
            'trust_anchors' => $anchors === null ? null : $ffi->cast('awz_trust_anchor*', FFI::addr($anchors)),
            'trust_anchor_count' => $anchorCount === 0 ? null : $anchorCount,
            'trusted_lists' => $lists === null ? null : $ffi->cast('awz_trusted_list*', FFI::addr($lists)),
            'trusted_list_count' => $listCount === 0 ? null : $listCount,
            'validation_time' => Options::time($validationTime),
            'skip_chain' => $skipChain,
            'allow_certificate_downloads' => $allowCertificateDownloads,
            'reject_weak_algorithms' => $rejectWeakAlgorithms,
            'require_qualified_certificate' => $requireQualifiedCertificate,
            'detached_content' => Options::buffer($detachedContent, $keep),
            'detached_content_length' => $detachedContent === null ? null : strlen($detachedContent),
            'required_certificate_policies' => $requiredCertificatePolicies === [] ? null : implode(' ', $requiredCertificatePolicies),
            'extra_certificates' => Options::buffer($extraCertificates, $keep),
            'extra_certificates_length' => $extraCertificates === null ? null : strlen($extraCertificates),
            'known_policies' => $policies === null ? null : $ffi->cast('awz_signature_policy*', FFI::addr($policies)),
            'known_policy_count' => $knownPolicies === null ? null : count($knownPolicies),
            'max_signatures' => $maxSignatures,
        ], $keep);
        [$block, $length] = Native::outText();
        Native::check($ffi->{$function}(Native::bytes($data), strlen($data), FFI::addr($options), FFI::addr($block), FFI::addr($length)));

        return Native::take($block, $length);
    }
}
