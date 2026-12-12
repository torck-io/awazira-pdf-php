<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Exception\LibraryException;
use Awazira\Pdf\Exception\LicenseRequiredException;
use Awazira\Pdf\Exception\UnsupportedException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;

/**
 * Calls that need no handle: the version, one-call rendering, invoice XML conversion and the licence.
 *
 * Without a licence registered in code, the library reads the variables AWAZIRA_PDF_LICENSE (the
 * licence text) and AWAZIRA_PDF_LICENSE_FILE (the path of the licence file). Set them before the
 * first call.
 */
final class AwaziraPdf
{
    /** The ABI version this package expects. The library must report the same one. */
    public const ABI_VERSION = 1;

    /** The variable that holds the licence text: PEM, or one Base64 line. */
    public const LICENSE_VARIABLE = 'AWAZIRA_PDF_LICENSE';

    /** The variable that holds the path of the licence file. */
    public const LICENSE_FILE_VARIABLE = 'AWAZIRA_PDF_LICENSE_FILE';

    private function __construct()
    {
    }

    /**
     * Returns the ABI version of the loaded library.
     *
     * @throws LibraryException When the library cannot be loaded.
     */
    public static function abiVersion(): int
    {
        return (int) Native::ffi()->awz_abi_version();
    }

    /**
     * Returns the version of the loaded library, such as 1.2.0.
     *
     * @throws LibraryException When the library cannot be loaded.
     */
    public static function version(): string
    {
        return Native::string(Native::ffi()->awz_version());
    }

    /**
     * Chooses the text shaper for the text of embedded fonts in the whole process.
     *
     * TextShaper::HarfBuzz shapes Devanagari and the other complex scripts. It needs the HarfBuzz
     * library (libHarfBuzzSharp) in the folder of the Awazira.PDF library. The shaper applies to
     * registered fonts when a builder saves, and to the @font-face fonts of templates parsed after
     * the call. Call it once at start-up.
     *
     * @throws UnsupportedException When the HarfBuzz library cannot be loaded; the shaper in use stays.
     */
    public static function setTextShaper(TextShaper $shaper): void
    {
        Native::check((int) Native::ffi()->awz_text_shaper_set($shaper->value));
    }

    /**
     * Returns the text shaper in use: TextShaper::Managed until setTextShaper() chose another.
     */
    public static function textShaper(): TextShaper
    {
        return TextShaper::tryFrom((int) Native::ffi()->awz_text_shaper_get()) ?? TextShaper::Managed;
    }

    /**
     * Tells whether setTextShaper() would accept the shaper; for TextShaper::HarfBuzz, whether the
     * HarfBuzz library loads.
     */
    public static function isTextShaperAvailable(TextShaper $shaper): bool
    {
        return (int) Native::ffi()->awz_text_shaper_available($shaper->value) !== 0;
    }

    /**
     * Parses a template and renders it in one call. For many documents, use {@see Template}.
     *
     * @param string $axt The AXT template.
     * @param string|null $json The data as JSON.
     * @param string|null $culture The culture, such as de-DE; null for the culture of the template.
     * @param TemplateFiles|null $files Where the template reads its includes, images and style sheets;
     *     null for files under the working directory.
     * @return string The PDF bytes.
     * @throws AwaziraPdfException When the template or the data has errors.
     */
    public static function render(string $axt, ?string $json = null, ?string $culture = null, ?TemplateFiles $files = null): string
    {
        [$block, $length] = Native::outBytes();
        if ($files === null) {
            Native::check(Native::ffi()->awz_render(Native::text($axt), Native::text($json), Native::text($culture), \FFI::addr($block), \FFI::addr($length)));
        } else {
            $keep = [];
            $options = $files->struct($keep);
            Native::check(Native::ffi()->awz_render_with_options(
                Native::text($axt),
                Native::text($json),
                Native::text($culture),
                \FFI::addr($options),
                \FFI::addr($block),
                \FFI::addr($length),
            ));
        }

        return Native::take($block, $length);
    }

    /**
     * Signs many files with one call of your own signer and returns the signed files, in order:
     * batch signing (awazira/pdf#887).
     *
     * A smart card or HSM asks for its PIN once, and a remote signing service asks for one
     * approval. $signer runs once with the hash of every file (a list of binary strings) and
     * returns one signature value per hash, in the same order: PKCS #1 v1.5 (or RSASSA-PSS with
     * $rsaPss) for an RSA key, a DER-encoded ECDSA value for an EC key. Sign each hash as it is,
     * without hashing it again. The other options are those of Document::sign() and apply to every
     * file.
     *
     * @param list<string> $pdfs The files to sign.
     * @param callable(list<string>): list<string> $signer Your own signer.
     * @param string $certificate The signer's certificate as PEM or DER, without its private key.
     * @param string|null $chain The certificates that issued the signer's certificate, as PEM.
     * @param HashAlgorithm $hashAlgorithm The hash algorithm of the signatures.
     * @param bool $rsaPss Your signer signs with RSASSA-PSS in place of PKCS #1 v1.5; only for an RSA key.
     * @param array{float, float, float, float}|null $rectangle Left, bottom, right and top in points; null for an invisible signature.
     * @return list<string> The signed files.
     * @throws AwaziraPdfException LicenseRequiredException without a licence that enables signature
     *     workflows, before any file is read or $signer runs; SignatureException when a file cannot
     *     take the signature, and then $signer does not run for any file; InvalidArgumentException
     *     when $signer returns too few or too many values.
     */
    public static function signBatch(
        array $pdfs,
        callable $signer,
        string $certificate,
        ?string $chain = null,
        HashAlgorithm $hashAlgorithm = HashAlgorithm::Sha256,
        bool $rsaPss = false,
        ?string $field = null,
        ?string $reason = null,
        ?string $location = null,
        ?string $contactInfo = null,
        ?string $signerName = null,
        string|\DateTimeInterface|null $signingTime = null,
        int $page = 0,
        ?array $rectangle = null,
        ?string $appearanceText = null,
        PadesLevel $level = PadesLevel::B,
        ?string $timestampUrl = null,
        Certification $certification = Certification::None,
    ): array {
        if ($rectangle !== null && count($rectangle) !== 4) {
            throw Native::invalidArgument('rectangle takes four numbers: left, bottom, right and top');
        }
        $edges = $rectangle === null ? [null, null, null, null] : array_map(static fn (mixed $edge): float => (float) $edge, array_values($rectangle));
        $keep = [];
        $options = Options::struct('awz_signature_options', null, [
            'certificate' => Options::buffer($certificate, $keep),
            'certificate_length' => strlen($certificate),
            'chain' => Options::buffer($chain, $keep),
            'chain_length' => $chain === null ? null : strlen($chain),
            'field' => $field,
            'reason' => $reason,
            'location' => $location,
            'contact_info' => $contactInfo,
            'signer_name' => $signerName,
            'signing_time' => Options::time($signingTime),
            'page' => $page,
            'left' => $edges[0],
            'bottom' => $edges[1],
            'right' => $edges[2],
            'top' => $edges[3],
            'appearance_text' => $appearanceText,
            'level' => $level,
            'timestamp_url' => $timestampUrl,
            'certification' => $certification,
        ], $keep);
        $external = Options::struct('awz_external_signer', null, ['hash_algorithm' => $hashAlgorithm, 'rsa_pss' => $rsaPss], $keep);
        $ffi = Native::ffi();
        $batch = $ffi->new('awz_signing_batch*');
        Native::check($ffi->awz_signing_batch_new(\FFI::addr($options), \FFI::addr($external), \FFI::addr($batch)));
        try {
            foreach ($pdfs as $pdf) {
                Native::check($ffi->awz_signing_batch_add($batch, Native::bytes($pdf), strlen($pdf)));
            }
            $count = $ffi->new('size_t');
            Native::check($ffi->awz_signing_batch_prepare($batch, \FFI::addr($count)));
            $hashes = [];
            for ($index = 0; $index < $count->cdata; $index++) {
                [$block, $length] = Native::outBytes();
                Native::check($ffi->awz_signing_batch_hash($batch, $index, \FFI::addr($block), \FFI::addr($length)));
                $hashes[] = Native::take($block, $length);
            }
            $values = array_values($signer($hashes));
            if (count($values) !== count($hashes)) {
                throw Native::invalidArgument('the signer returned ' . count($values) . ' signature values for ' . count($hashes) . ' hashes');
            }
            foreach ($values as $index => $value) {
                Native::check($ffi->awz_signing_batch_set_signature($batch, $index, Native::bytes((string) $value), strlen((string) $value)));
            }
            Native::check($ffi->awz_signing_batch_finish($batch));
            $signed = [];
            for ($index = 0; $index < $count->cdata; $index++) {
                [$block, $length] = Native::outBytes();
                Native::check($ffi->awz_signing_batch_result($batch, $index, \FFI::addr($block), \FFI::addr($length)));
                $signed[] = Native::take($block, $length);
            }

            return $signed;
        } finally {
            $ffi->awz_signing_batch_free($batch);
        }
    }

    /**
     * Runs a coarse operation of the browser package by name: "render", "check", "page-count",
     * "extract-text", "extract-pages", "fields", "fill", "edit", "merge", "split" or "inspect".
     *
     * The browser package runs the same code, so the result has the same bytes. The page "The
     * coarse operations" of the documentation describes each request.
     *
     * @param string $operation The name of the operation.
     * @param string|null $requestJson The request as a JSON object, or null for none.
     * @param string|null $pdf The PDF file of the operations on a file, or null for "render" and "check".
     * @return BridgeResult The bytes and the text of the operation.
     * @throws AwaziraPdfException The exception of the status, such as TemplateException or
     *     PdfFormatException, with the code of the browser package in $bridgeCode, such as
     *     "template" or "invalid-pdf".
     */
    public static function bridgeCall(string $operation, ?string $requestJson = null, ?string $pdf = null): BridgeResult
    {
        $ffi = Native::ffi();
        $name = Native::text($operation);
        $request = Native::text($requestJson);
        $input = $pdf === null || $pdf === '' ? null : Native::bytes($pdf);
        [$block, $length] = Native::outBytes();
        [$text, $textLength] = Native::outText();
        $error = $ffi->new('char*');
        $status = $ffi->awz_bridge_call(
            $name,
            $request,
            $input,
            $pdf === null ? 0 : strlen($pdf),
            \FFI::addr($block),
            \FFI::addr($length),
            \FFI::addr($text),
            \FFI::addr($textLength),
            \FFI::addr($error),
        );
        if ($status !== 0) {
            // The message first: other calls may clear it.
            $message = Native::string($ffi->awz_last_error_message());
            $details = null;
            if (!\FFI::isNull($error)) {
                try {
                    $details = \FFI::string($error);
                } finally {
                    $ffi->awz_free($error);
                }
            }
            throw AwaziraPdfException::fromStatus($status, Native::string($ffi->awz_status_name($status)), $message, $details);
        }
        $hasData = !\FFI::isNull($block);
        $hasText = !\FFI::isNull($text);
        $data = Native::take($block, $length);
        $content = Native::take($text, $textLength);

        return new BridgeResult($hasData ? $data : null, $hasText ? $content : null);
    }

    /**
     * Reads an invoice XML (CII, UBL or ebInterface 4.3 to 6.1) and writes it again with a profile
     * and a syntax.
     *
     * For example, convertEInvoiceXml($cii, EInvoiceProfile::XRechnung, EInvoiceSyntax::Ubl) writes
     * an XRechnung in UBL. ebInterface is written as version 6.1, for the EN 16931 profile only. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @return string The new XML.
     * @throws AwaziraPdfException ConformanceException when the invoice breaks a rule of the profile,
     *     DataException when the XML cannot be read, LicenseRequiredException without a licence.
     */
    public static function convertEInvoiceXml(string $xml, EInvoiceProfile $profile = EInvoiceProfile::Auto, EInvoiceSyntax $syntax = EInvoiceSyntax::Cii): string
    {
        $data = Native::bytes($xml);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_convert_xml($data, strlen($xml), $profile->value, $syntax->value, \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Reads an invoice XML and writes it again with a profile of the registry, named by its
     * identifier, and a syntax.
     *
     * The identifier is, for example, "en16931", "xrechnung", "peppol" or "ro-cius"
     * ({@see einvoiceProfiles()} lists them). A profile without an EInvoiceProfile case, such as
     * RO_CIUS, works the same way. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $profile The identifier of the profile; null for the one the XML names.
     * @param EInvoiceSyntax $syntax The syntax to write; the profile must be defined for it.
     * @param string|null $profilesJson Further profiles as JSON in the format of {@see einvoiceProfiles()}, or null.
     * @return string The new XML.
     * @throws AwaziraPdfException InvalidArgumentException for an unknown profile or a syntax the
     *     profile is not defined for, ConformanceException when the invoice breaks a rule of the
     *     profile, DataException when the XML cannot be read, LicenseRequiredException without a licence.
     */
    public static function convertEInvoiceXmlProfile(
        string $xml,
        ?string $profile,
        EInvoiceSyntax $syntax = EInvoiceSyntax::Cii,
        ?string $profilesJson = null,
    ): string {
        $data = Native::bytes($xml);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_convert_xml_profile(
            $data,
            strlen($xml),
            Native::text($profile),
            Native::text($profilesJson),
            $syntax->value,
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Returns the e-invoice profiles the library ships, as JSON.
     *
     * Each profile has its identifier, base, specification identifier (BT-24), syntaxes, PDF form,
     * schema sets, rule packs, code-list overlays and key dates.
     *
     * @return string The JSON, in the format $profilesJson of {@see convertEInvoiceXmlProfile()} reads.
     */
    public static function einvoiceProfiles(): string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_profiles(\FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Returns the e-invoice rule packs the library ships, as JSON.
     *
     * Each pack has its identifier, family, version, upstream publication date, the date it
     * applies from, its code lists and its rule settings.
     *
     * @return string The JSON, in the format $rulePacksJson of {@see validateEInvoiceXml()} reads.
     */
    public static function einvoiceRulePacks(): string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_rule_packs(\FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Reads an invoice XML (CII, UBL or ebInterface 4.3 to 6.1) into the EN 16931 JSON form, and
     * checks it.
     *
     * The JSON has syntax, standard, profile, profile_id, guideline_id, edition, warnings, valid,
     * violations, rule_packs and invoice, the invoice in the JSON form of .NET. A broken rule does
     * not throw: valid is then false. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @return string The JSON.
     * @throws AwaziraPdfException DataException when the XML cannot be read, LicenseRequiredException without a licence.
     */
    public static function readEInvoiceXml(string $xml, ?string $profilesJson = null): string
    {
        return self::einvoiceJson('awz_einvoice_read_xml', $xml, $profilesJson);
    }

    /**
     * Writes the XML of an e-invoice from invoice data in the EN 16931 JSON form, with a profile
     * and a syntax.
     *
     * The JSON is the invoice in the JSON form of .NET: number, issueDate, seller, buyer, lines,
     * payment and so on. The result of readEInvoiceXml() works too. Name the profile:
     * EInvoiceProfile::Auto is refused. This is a locked feature.
     *
     * @param string $invoiceJson The invoice in the EN 16931 JSON form.
     * @param EInvoiceProfile $profile The profile to write.
     * @param EInvoiceSyntax $syntax The syntax to write.
     * @return string The XML.
     * @throws AwaziraPdfException DataException when a required business term is missing or a value
     *     has the wrong form, ConformanceException when the invoice breaks a rule of the profile,
     *     InvalidArgumentException for EInvoiceProfile::Auto or a syntax the profile is not defined
     *     for, LicenseRequiredException without a licence.
     */
    public static function writeEInvoiceJson(string $invoiceJson, EInvoiceProfile $profile, EInvoiceSyntax $syntax = EInvoiceSyntax::Cii): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_write_json(Native::text($invoiceJson), $profile->value, $syntax->value, \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Checks invoice data in the EN 16931 JSON form against the rules of a profile, without
     * writing XML.
     *
     * The report is JSON with profile, edition, valid, violations, rule_packs,
     * uncovered_rule_packs and rule_pack_notice. A broken rule does not throw: valid is then
     * false. This is a locked feature.
     *
     * @param string $invoiceJson The invoice in the EN 16931 JSON form.
     * @param EInvoiceProfile $profile The profile to check.
     * @return string The report as JSON.
     * @throws AwaziraPdfException DataException when a required business term is missing or a value
     *     has the wrong form, InvalidArgumentException for EInvoiceProfile::Auto,
     *     LicenseRequiredException without a licence.
     */
    public static function validateEInvoiceJson(string $invoiceJson, EInvoiceProfile $profile): string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_validate_json(Native::text($invoiceJson), $profile->value, \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Writes the XML of an e-invoice from invoice data in the EN 16931 JSON form, with a profile of
     * the profile registry, such as "ro-cius" or "cius-fr" ({@see einvoiceProfiles()} lists them).
     * This is a locked feature.
     *
     * @param string $invoiceJson The invoice in the EN 16931 JSON form.
     * @param string $profileId The identifier of the profile to write.
     * @param EInvoiceSyntax $syntax The syntax to write.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @return string The XML.
     * @throws AwaziraPdfException InvalidArgumentException for an empty or unknown profile or a syntax
     *     the profile is not defined for, DataException when a required business term is missing,
     *     ConformanceException when the invoice breaks a rule, LicenseRequiredException without a licence.
     */
    public static function writeEInvoiceJsonProfile(
        string $invoiceJson,
        string $profileId,
        EInvoiceSyntax $syntax = EInvoiceSyntax::Cii,
        ?string $profilesJson = null,
    ): string {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_write_json_profile(
            Native::text($invoiceJson),
            Native::text($profileId),
            Native::text($profilesJson),
            $syntax->value,
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Checks invoice data in the EN 16931 JSON form against the rules of a profile of the profile
     * registry, with the rule packs you choose, without writing XML.
     *
     * The report is JSON with profile, profile_id, edition, valid, violations, rule_packs,
     * uncovered_rule_packs and rule_pack_notice. A broken rule does not throw: valid is then
     * false. This is a locked feature.
     *
     * @param string $invoiceJson The invoice in the EN 16931 JSON form.
     * @param string $profileId The identifier of the profile to check.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @param string|null $rulePacksJson Further rule packs as JSON in the format of {@see einvoiceRulePacks()}, or null.
     * @param string|null $pins Pinned packs as family=pack items, comma-separated, such as "peppol=3.0.21", or null.
     * @param string|null $date The day the packs are selected for, yyyy-MM-dd, or null for the issue date.
     * @return string The report as JSON.
     * @throws AwaziraPdfException InvalidArgumentException for an empty or unknown profile or wrong
     *     rule pack settings, DataException when a required business term is missing,
     *     LicenseRequiredException without a licence.
     */
    public static function validateEInvoiceJsonProfile(
        string $invoiceJson,
        string $profileId,
        ?string $profilesJson = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): string {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_validate_json_profile(
            Native::text($invoiceJson),
            Native::text($profileId),
            Native::text($profilesJson),
            Native::text($rulePacksJson),
            Native::text($pins),
            Native::text($date),
            \FFI::addr($text),
            \FFI::addr($length),
        ));

        return Native::take($text, $length);
    }

    /**
     * Checks an invoice XML against the schema of its syntax and the rules of its profile.
     *
     * The report is JSON with the members of readEInvoiceXml() without invoice. rule_packs names
     * the rule packs used. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @param string|null $rulePacksJson Further rule packs as JSON in the format of {@see einvoiceRulePacks()}, or null.
     * @param string|null $pins Pinned packs as family=pack items, comma-separated, such as "peppol=3.0.21", or null.
     * @param string|null $date The day the packs are selected for, yyyy-MM-dd, or null for the issue date.
     * @return string The report as JSON.
     * @throws AwaziraPdfException DataException when the XML cannot be read, InvalidArgumentException for wrong rule pack settings, LicenseRequiredException without a licence.
     */
    public static function validateEInvoiceXml(
        string $xml,
        ?string $profilesJson = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): string {
        if ($rulePacksJson === null && $pins === null && $date === null) {
            return self::einvoiceJson('awz_einvoice_validate_xml', $xml, $profilesJson);
        }

        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_validate_xml_rule_packs(
            $data,
            strlen($xml),
            Native::text($profilesJson),
            Native::text($rulePacksJson),
            Native::text($pins),
            Native::text($date),
            \FFI::addr($text),
            \FFI::addr($length),
        ));

        return Native::take($text, $length);
    }

    /**
     * Checks an invoice XML and returns the report in English, German or French.
     *
     * The JSON has report, version, language, title, valid, lossless, syntax, profile, errors,
     * warnings, violations (rule, severity, the text in the language, the English message and
     * message_localized, the message in the language), lost_terms and rule_packs. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $language "en", "de" or "fr"; null for English.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @param string|null $rulePacksJson Further rule packs as JSON in the format of {@see einvoiceRulePacks()}, or null.
     * @param string|null $pins Pinned packs as family=pack items, comma-separated, such as "peppol=3.0.21", or null.
     * @param string|null $date The day the packs are selected for, yyyy-MM-dd, or null for the issue date.
     * @return string The report as JSON.
     * @throws AwaziraPdfException DataException when the XML cannot be read, InvalidArgumentException for another language or wrong rule pack settings.
     */
    public static function reportEInvoiceXml(
        string $xml,
        ?string $language = null,
        ?string $profilesJson = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): string {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        if ($rulePacksJson === null && $pins === null && $date === null) {
            Native::check(Native::ffi()->awz_einvoice_report_xml($data, strlen($xml), Native::text($profilesJson), Native::text($language), \FFI::addr($text), \FFI::addr($length)));
        } else {
            Native::check(Native::ffi()->awz_einvoice_report_xml_rule_packs(
                $data,
                strlen($xml),
                Native::text($profilesJson),
                Native::text($rulePacksJson),
                Native::text($pins),
                Native::text($date),
                Native::text($language),
                \FFI::addr($text),
                \FFI::addr($length),
            ));
        }

        return Native::take($text, $length);
    }

    /**
     * Checks an invoice XML and returns the report in English, German or French as a PDF/A file
     * that is also PDF/UA-1.
     *
     * The PDF shows what {@see reportEInvoiceXml()} returns as JSON: the profile, the result, the
     * errors and the warnings with the rule texts in the language. PDF/A embeds every font, so the
     * report needs a TrueType or OpenType font, as bytes or as a file. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $font The bytes of the font, or null to give $fontFile.
     * @param string|null $fontFile The path of the font file, or null to give $font.
     * @param string|null $language "en", "de" or "fr"; null for English.
     * @param string|null $pdfa "pdfa-2a", "pdfa-2b", "pdfa-2u", "pdfa-3a", "pdfa-3b" or "pdfa-3u"; null for pdfa-2a.
     * @param string|null $profilesJson Further profiles as JSON in the format of {@see einvoiceProfiles()}, or null.
     * @return string The PDF.
     * @throws AwaziraPdfException DataException when the XML cannot be read, InvalidArgumentException
     *     for a missing font, another language or another PDF/A level.
     */
    public static function reportEInvoicePdf(
        string $xml,
        ?string $font = null,
        ?string $fontFile = null,
        ?string $language = null,
        ?string $pdfa = null,
        ?string $profilesJson = null,
    ): string {
        $face = Options::bytesOrFile($font, $fontFile, 'font') ?? '';
        $data = Native::bytes($xml);
        $fontData = Native::bytes($face);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_report_pdf(
            $data,
            strlen($xml),
            Native::text($profilesJson),
            Native::text($language),
            $fontData,
            strlen($face),
            Native::text($pdfa),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Reads an invoice XML and returns its readable view as a PDF/A-3 file that is also PDF/UA-1,
     * with the received XML attached as its source.
     *
     * The built-in layout is set in the font. A template of your own binds the data of
     * {@see viewEInvoiceData()}; the font is then embedded for each standard face the template still
     * uses. This is a locked feature: it reads the XML.
     *
     * @param string $xml The invoice XML.
     * @param Template|null $template An AXT template of your own, or null for the built-in layout.
     * @param string|null $optionsJson The options as a JSON object, such as {"language":"de","validate":true}, or null for the defaults.
     * @param string|null $font The bytes of a TrueType or OpenType font, or null to give $fontFile or no font.
     * @param string|null $fontFile The path of the font file, or null to give $font or no font.
     * @return string The PDF.
     * @throws AwaziraPdfException DataException when the XML cannot be read, InvalidArgumentException
     *     for the built-in layout without a font or an option that is not valid.
     */
    public static function viewEInvoicePdf(
        string $xml,
        ?Template $template = null,
        ?string $optionsJson = null,
        ?string $font = null,
        ?string $fontFile = null,
    ): string {
        $face = Options::bytesOrFile($font, $fontFile, 'font') ?? '';
        $data = Native::bytes($xml);
        $fontData = Native::bytes($face);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_view_pdf(
            $data,
            strlen($xml),
            $template?->nativeHandle(),
            Native::text($optionsJson),
            $fontData,
            strlen($face),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Reads an invoice XML and returns its readable view as one HTML page, with the styles inline
     * and no scripts. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $optionsJson The options as for {@see viewEInvoicePdf()}, or null for the defaults.
     * @return string The HTML page.
     */
    public static function viewEInvoiceHtml(string $xml, ?string $optionsJson = null): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_view_html($data, strlen($xml), Native::text($optionsJson), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Reads an invoice XML and returns the data an AXT template of the view binds, as JSON in the
     * form of invoice-view-1.schema.json. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $optionsJson The options as for {@see viewEInvoicePdf()}, or null for the defaults.
     * @return string The JSON.
     */
    public static function viewEInvoiceData(string $xml, ?string $optionsJson = null): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_view_data($data, strlen($xml), Native::text($optionsJson), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Reads an invoice XML, writes it again in a profile of the registry and a syntax, and returns
     * the XML with the conversion report.
     *
     * The report lists in lost_terms the terms the target cannot carry. With $failOnLoss, a
     * conversion that would lose terms throws ConformanceException instead. This is a locked feature.
     *
     * @param string $xml The invoice XML.
     * @param string|null $profile The identifier of the profile, such as "basic-wl"; null for the one the XML names.
     * @param EInvoiceSyntax $syntax The syntax to write.
     * @param string|null $language "en", "de" or "fr"; null for English.
     * @param bool $failOnLoss Whether to fail when a term would be lost.
     * @param string|null $profilesJson Further profiles as JSON in the format of the profile registry, or null.
     * @param string|null $rulePacksJson Further rule packs as JSON in the format of {@see einvoiceRulePacks()}, or null.
     * @param string|null $pins Pinned packs as family=pack items, comma-separated, such as "peppol=3.0.21", or null.
     * @param string|null $date The day the packs are selected for, yyyy-MM-dd, or null for the issue date.
     * @return array{xml: string, report: string} The XML and the report as JSON.
     * @throws AwaziraPdfException ConformanceException when the invoice breaks a rule or a term would be lost with $failOnLoss.
     */
    public static function convertEInvoiceXmlReport(
        string $xml,
        ?string $profile = null,
        EInvoiceSyntax $syntax = EInvoiceSyntax::Cii,
        ?string $language = null,
        bool $failOnLoss = false,
        ?string $profilesJson = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): array {
        $data = Native::bytes($xml);
        [$block, $blockLength] = Native::outBytes();
        [$text, $textLength] = Native::outText();
        if ($rulePacksJson !== null || $pins !== null || $date !== null) {
            Native::check(Native::ffi()->awz_einvoice_convert_xml_report_rule_packs(
                $data,
                strlen($xml),
                Native::text($profile),
                Native::text($profilesJson),
                Native::text($rulePacksJson),
                Native::text($pins),
                Native::text($date),
                $syntax->value,
                Native::text($language),
                $failOnLoss ? 1 : 0,
                \FFI::addr($block),
                \FFI::addr($blockLength),
                \FFI::addr($text),
                \FFI::addr($textLength),
            ));

            return ['xml' => Native::take($block, $blockLength), 'report' => Native::take($text, $textLength)];
        }

        Native::check(Native::ffi()->awz_einvoice_convert_xml_report(
            $data,
            strlen($xml),
            Native::text($profile),
            Native::text($profilesJson),
            $syntax->value,
            Native::text($language),
            $failOnLoss ? 1 : 0,
            \FFI::addr($block),
            \FFI::addr($blockLength),
            \FFI::addr($text),
            \FFI::addr($textLength),
        ));

        return ['xml' => Native::take($block, $blockLength), 'report' => Native::take($text, $textLength)];
    }

    /**
     * Reads an invoice status message: a Peppol Invoice Response or Message Level Response, a CDAR
     * message or an SDI notification. This is a locked feature.
     *
     * @param string $xml The status XML.
     * @return string JSON with syntax ("peppol-invoice-response", "cdar", "sdi" or "peppol-mlr"), kind
     *     and message, the message in the form of invoice-status-1.schema.json.
     * @throws AwaziraPdfException DataException when the XML is not a status message the library can read.
     */
    public static function readInvoiceStatus(string $xml): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_status_read($data, strlen($xml), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Reads every record of an invoice status message. A Croatian e-reporting request can hold up to
     * 100 records; every other status message holds one. This is a locked feature.
     *
     * @param string $xml The status XML.
     * @return string A JSON array with one object per record, in the order of the file; each object
     *     is the JSON of readInvoiceStatus for one record.
     * @throws AwaziraPdfException DataException when the XML is not a status message the library can read.
     */
    public static function readAllInvoiceStatus(string $xml): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_status_read_all($data, strlen($xml), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Writes an invoice status message from its JSON form in a syntax. This is a locked feature.
     *
     * @param string $messageJson The message, or the JSON of readInvoiceStatus.
     * @param string $syntax "peppol-invoice-response", "cdar" or "sdi".
     * @return string The XML.
     * @throws AwaziraPdfException DataException for a malformed message, InvalidArgumentException when the syntax cannot write it.
     */
    public static function writeInvoiceStatus(string $messageJson, string $syntax): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_status_write(Native::text($messageJson), Native::text($syntax), \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Writes several invoice statuses in one message from a JSON array: a Spanish message or a
     * Croatian request, up to 100 statuses. This is a locked feature.
     *
     * @param string $statusesJson The statuses as a JSON array, one object per status, as readAllInvoiceStatus returns them.
     * @param string $syntax "spain-ubl" or "croatia-ereporting".
     * @return string The XML.
     * @throws AwaziraPdfException DataException for a malformed array, InvalidArgumentException when the statuses cannot share one message.
     */
    public static function writeAllInvoiceStatus(string $statusesJson, string $syntax): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_status_write_all(Native::text($statusesJson), Native::text($syntax), \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Reads the answer to a status call: of the Croatian Tax Administration to an e-reporting
     * request, or the DocumentStatus of the Spanish SPFE, on its own or in its SOAP envelope. This is
     * a locked feature.
     *
     * @param string $xml The answer XML.
     * @return string JSON with syntax ("croatia-ereporting" or "spain-spfe"), kind and the fields of the answer.
     * @throws AwaziraPdfException DataException when the XML is neither answer.
     */
    public static function readInvoiceStatusAnswer(string $xml): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_status_read_answer($data, strlen($xml), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Writes the SOAP envelope with the ebXML header of a call to a status service of the Spanish
     * SPFE. The body stays empty; attach the status message. This is a locked feature.
     *
     * @param string $headerJson timestamp, messageId, senderNif, action ("customer-party" or
     *     "supplier-party"), conversationId and payloadName.
     * @return string The XML of the envelope.
     * @throws AwaziraPdfException DataException for malformed JSON.
     */
    public static function writeSpfeHeader(string $headerJson): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_status_write_spfe_header(Native::text($headerJson), \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    /**
     * Reads an invoice status message and writes it in another syntax, with a report of what the
     * target cannot carry in English, German or French. This is a locked feature.
     *
     * @param string $xml The status XML.
     * @param string $syntax "peppol-invoice-response", "cdar" or "sdi".
     * @param string|null $language "en", "de" or "fr"; null for English.
     * @return array{xml: string, report: string} The XML and the report as JSON: report
     *     ("status-conversion"), version, language, source, target, lossless and losses.
     * @throws AwaziraPdfException InvalidArgumentException when the syntax cannot write the message.
     */
    public static function convertInvoiceStatus(string $xml, string $syntax, ?string $language = null): array
    {
        $data = Native::bytes($xml);
        [$block, $blockLength] = Native::outBytes();
        [$text, $textLength] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_status_convert(
            $data,
            strlen($xml),
            Native::text($syntax),
            Native::text($language),
            \FFI::addr($block),
            \FFI::addr($blockLength),
            \FFI::addr($text),
            \FFI::addr($textLength),
        ));

        return ['xml' => Native::take($block, $blockLength), 'report' => Native::take($text, $textLength)];
    }

    /**
     * Creates the Peppol envelope (SBDH) of a business document. The parties, the document type and
     * the process come from the document; the instance identifier is a new UUID and the creation
     * time is now, in UTC. This is a locked feature.
     *
     * @param string $payload A Peppol invoice or credit note in UBL or CII, a self-billed document or an Invoice Response.
     * @param string $countryC1 The country of the original sender, such as "BE".
     * @return string The envelope as JSON, in the form of peppol-envelope-1.schema.json.
     */
    public static function createPeppolEnvelope(string $payload, string $countryC1): string
    {
        $data = Native::bytes($payload);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_envelope_create($data, strlen($payload), Native::text($countryC1), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Writes the envelope JSON with its business document: the whole Peppol message. The same JSON
     * and payload give the same bytes as .NET. This is a locked feature.
     *
     * @param string $envelopeJson The envelope as JSON.
     * @param string $payload The business document, or binary data or a text with $contentJson.
     * @param string|null $contentJson For binary data or a text, its description, such as
     *     {"kind":"binary","mimeType":"application/pdf"}; null for an XML document.
     * @return string The message.
     * @throws AwaziraPdfException DataException for malformed JSON, InvalidArgumentException when the envelope breaks a fatal rule such as BR-SBDH-1.
     */
    public static function writePeppolEnvelope(string $envelopeJson, string $payload, ?string $contentJson = null): string
    {
        $data = Native::bytes($payload);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_einvoice_envelope_write(
            Native::text($envelopeJson),
            $data,
            strlen($payload),
            Native::text($contentJson),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Reads a Peppol message. This is a locked feature.
     *
     * @param string $xml The message.
     * @param string|null $language "en", "de" or "fr"; null for English.
     * @return string JSON with envelope, valid, violations and either payload (an XML business document
     *     as text) or content (a binary or text payload, with its data in Base64; payload is then left
     *     out), each violation with the rule text in the language.
     * @param string|null $rulePacksJson Further rule packs as JSON, as for validateEInvoiceXml.
     * @param string|null $pins Pinned packs such as "peppol=3.1.0": the Peppol release of BR-SBDH-1 to 4.
     * @param string|null $date The date the packs are selected for, yyyy-MM-dd; null for the issue date.
     * @throws AwaziraPdfException DataException when the XML is no envelope.
     */
    public static function readPeppolEnvelope(
        string $xml,
        ?string $language = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): string {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        if ($rulePacksJson === null && $pins === null && $date === null) {
            Native::check(Native::ffi()->awz_einvoice_envelope_read($data, strlen($xml), Native::text($language), \FFI::addr($text), \FFI::addr($length)));
        } else {
            Native::check(Native::ffi()->awz_einvoice_envelope_read_rule_packs(
                $data,
                strlen($xml),
                Native::text($language),
                Native::text($rulePacksJson),
                Native::text($pins),
                Native::text($date),
                \FFI::addr($text),
                \FFI::addr($length),
            ));
        }

        return Native::take($text, $length);
    }

    /**
     * Checks the envelope JSON against its business document or payload. This is a locked feature.
     *
     * $rulePacksJson, $pins (such as "peppol=3.1.0") and $date select the Peppol release of
     * BR-SBDH-1 to 4, as for validateEInvoiceXml.
     *
     * @return string JSON with valid and violations, each with the rule text in the language.
     */
    public static function checkPeppolEnvelope(
        string $envelopeJson,
        string $payload,
        ?string $contentJson = null,
        ?string $language = null,
        ?string $rulePacksJson = null,
        ?string $pins = null,
        ?string $date = null,
    ): string {
        $data = Native::bytes($payload);
        [$text, $length] = Native::outText();
        if ($rulePacksJson === null && $pins === null && $date === null) {
            Native::check(Native::ffi()->awz_einvoice_envelope_check(
                Native::text($envelopeJson),
                $data,
                strlen($payload),
                Native::text($contentJson),
                Native::text($language),
                \FFI::addr($text),
                \FFI::addr($length),
            ));
        } else {
            Native::check(Native::ffi()->awz_einvoice_envelope_check_rule_packs(
                Native::text($envelopeJson),
                $data,
                strlen($payload),
                Native::text($contentJson),
                Native::text($language),
                Native::text($rulePacksJson),
                Native::text($pins),
                Native::text($date),
                \FFI::addr($text),
                \FFI::addr($length),
            ));
        }

        return Native::take($text, $length);
    }

    /**
     * Normalises and checks a Peppol participant identifier such as "0208:0477.472.701". Free.
     *
     * @return string JSON with the normalised id, scheme, value, uri, valid and violations.
     * @throws AwaziraPdfException InvalidArgumentException when the text is no scheme:value pair.
     */
    public static function checkPeppolParticipant(string $id, ?string $language = null): string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_participant_check(Native::text($id), Native::text($language), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    private static function einvoiceJson(string $function, string $xml, ?string $profilesJson): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->$function($data, strlen($xml), Native::text($profilesJson), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Registers the Awazira.PDF licence and returns the licence in use, as {@see licenseStatus()} does.
     *
     * Call it before the first licensed call; a later call replaces the licence. A rejected licence
     * does not throw: the status has valid set to false and gives the problem, and locked calls
     * throw {@see LicenseRequiredException}.
     *
     * @param string $licence The licence file: its bytes, or its text as PEM or one Base64 line.
     * @throws AwaziraPdfException When the call fails for another reason.
     */
    public static function registerLicense(string $licence): LicenseStatus
    {
        $data = Native::bytes($licence);
        try {
            Native::check(Native::ffi()->awz_license_register($data, strlen($licence)));
        } catch (LicenseRequiredException) {
            // The licence is in use, rejected; the status says why.
        }

        return self::licenseStatus();
    }

    /**
     * Registers the licence from a file. See {@see registerLicense()}.
     *
     * @param string $path The path of the licence file.
     * @throws AwaziraPdfException FileAccessException when the file cannot be read.
     */
    public static function registerLicenseFile(string $path): LicenseStatus
    {
        return self::registerLicense(Internal\Options::readFile($path));
    }

    /**
     * States the app id of this application, for an OEM licence, and returns the licence in use.
     *
     * An OEM licence works only in a process that states the app id it names, whatever the source
     * of the licence. A licence without an app id ignores it. Call it once at startup, before or
     * after {@see registerLicense()}. One process serves one app id: the same app id again does
     * nothing. Stating the app id also makes the library read the replacement licence files of
     * that app id. A licence that does not fit the app id does not throw: the status says why.
     *
     * @param string $appId The app id, exactly as the licence names it. The comparison is
     *     case-sensitive.
     * @throws AwaziraPdfException InvalidArgumentException when the app id is empty or only white
     *     space, or the process already uses another app id.
     */
    public static function registerAppId(string $appId): LicenseStatus
    {
        $keep = [];
        $id = Native::cString($appId, $keep);
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_license_register_app_id($id, \FFI::addr($block), \FFI::addr($length)));

        return LicenseStatus::fromJson(Native::take($block, $length));
    }

    /**
     * Imports a replacement licence file for the app id of this application, and returns the
     * imported licence.
     *
     * Use it when the licence file of your product is embedded and must change without a new
     * build. The file is stored only when it is valid for this release, names the same app id and
     * takes the place of the licence in use. A rejected file does not throw: the status has valid
     * set to false, gives the problem, and nothing is stored. The process uses the app id from now
     * on, as {@see registerAppId()} does.
     *
     * @param string $appId The app id of this application, exactly as the licence names it.
     * @param string $licence The replacement licence file: its bytes, or its text, or the same as
     *     one Base64 line.
     * @throws AwaziraPdfException InvalidArgumentException when the app id is empty or only white
     *     space, or the process already uses another app id; FileAccessException when the file
     *     cannot be stored; UnsupportedException when the platform cannot store it.
     */
    public static function importReplacementLicense(string $appId, string $licence): LicenseStatus
    {
        $keep = [];
        $id = Native::cString($appId, $keep);
        $data = Native::bytes($licence);
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_license_import_replacement(
            $id,
            $data,
            strlen($licence),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return LicenseStatus::fromJson(Native::take($block, $length));
    }

    /**
     * Returns the licence in use. Use it for a health check.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public static function licenseStatus(): LicenseStatus
    {
        [$block, $length] = Native::outText();
        Native::check(Native::ffi()->awz_license_status(\FFI::addr($block), \FFI::addr($length)));

        return LicenseStatus::fromJson(Native::take($block, $length));
    }

    /**
     * Loads the library for opcache preloading. Call it from the opcache.preload script.
     *
     * Each request then uses the parsed declarations, and ffi.enable=preload is enough. PHP refuses
     * this call when opcache.preload_user is set (as when PHP runs as root); use
     * {@see writePreloadHeader()} and ffi.preload there.
     *
     * @param string|null $library The library file. Without it, the package looks in the usual places.
     * @throws LibraryException When the library cannot be loaded.
     */
    public static function preload(?string $library = null): void
    {
        Native::preload($library);
    }

    /**
     * Writes a header file for the php.ini setting ffi.preload, at deploy time.
     *
     * PHP then loads the library at startup, before any request. The file names the library by its
     * full path, so write it again when the library moves.
     *
     * @param string $path Where to write the header file.
     * @param string|null $library The library file. Without it, the package looks in the usual places.
     * @throws LibraryException When the library cannot be loaded.
     */
    public static function writePreloadHeader(string $path, ?string $library = null): void
    {
        if (file_put_contents($path, Native::preloadHeader($library)) === false) {
            throw new LibraryException("cannot write $path");
        }
    }
}
