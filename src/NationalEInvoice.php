<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;

/**
 * The national e-invoice formats without a PDF form, Poland's KSeF FA(3) ("ksef-fa3") and Italy's
 * FatturaPA ("fatturapa"), and the payment and fiscal codes: the Swiss QR-bill check, the
 * Portuguese fiscal QR code and the KSeF verification codes (awazira/pdf#1817, #1837, #1848). The
 * invoice travels in the EN 16931 JSON form; the results come as JSON.
 */
final class NationalEInvoice
{
    private function __construct()
    {
    }

    /**
     * Writes an FA(3) or FatturaPA invoice from invoice data in the EN 16931 JSON form. The same JSON
     * gives the same bytes as .NET. This is a locked feature.
     *
     * @param string $format "ksef-fa3" or "fatturapa".
     * @param string $invoiceJson The invoice in the EN 16931 JSON form.
     * @param string|null $optionsJson A JSON object such as {"created_at":"2026-11-23T10:00:00+01:00"} for
     *     FA(3) or {"progressive_number":"00001"} for FatturaPA; null for the defaults.
     * @return array{xml: string, report: string} The XML and the report as JSON.
     * @throws AwaziraPdfException ConformanceException when the invoice breaks a rule of the format, InvalidArgumentException for an unknown format or option.
     */
    public static function write(string $format, string $invoiceJson, ?string $optionsJson = null): array
    {
        [$block, $blockLength] = Native::outBytes();
        [$text, $textLength] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_national_write(
            Native::text($format),
            Native::text($invoiceJson),
            Native::text($optionsJson),
            \FFI::addr($block),
            \FFI::addr($blockLength),
            \FFI::addr($text),
            \FFI::addr($textLength),
        ));

        return ['xml' => Native::take($block, $blockLength), 'report' => Native::take($text, $textLength)];
    }

    /**
     * Reads an FA(3) or FatturaPA invoice (also a signed .xml.p7m). This is a locked feature.
     *
     * @param string $data The file.
     * @param string|null $format "ksef-fa3" or "fatturapa"; null finds it from the root element of the XML.
     * @return string JSON with the invoice in the EN 16931 JSON form, the elements the model does not
     *     hold (unread_elements) and the checks of the file.
     * @throws AwaziraPdfException DataException when the data is not an invoice of the format.
     */
    public static function read(string $data, ?string $format = null): string
    {
        $bytes = Native::bytes($data);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_national_read(Native::text($format), $bytes, strlen($data), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Builds or checks a payment or fiscal code.
     *
     * @param string $operation "qr-bill-check", "portugal-fiscal-qr", "portugal-fiscal-qr-read",
     *     "ksef-invoice-url" or "ksef-certificate-url".
     * @param string $requestJson The request as a JSON object.
     * @param string|null $data The invoice XML of the KSeF operations; null for the others.
     * @return string The result as JSON.
     * @throws AwaziraPdfException InvalidArgumentException for an unknown operation or a wrong member.
     */
    public static function paymentCode(string $operation, string $requestJson, ?string $data = null): string
    {
        $bytes = $data === null ? null : Native::bytes($data);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_payment_code(
            Native::text($operation),
            Native::text($requestJson),
            $bytes,
            $data === null ? 0 : strlen($data),
            \FFI::addr($text),
            \FFI::addr($length),
        ));

        return Native::take($text, $length);
    }

    /**
     * Builds the KSeF certificate code (KOD II) with a signer of the caller, for a key the library
     * cannot read, such as a key in a hardware security module (awazira/pdf#2105).
     *
     * @param string $requestJson The request of "ksef-certificate-url" with certificate_serial
     *     instead of pkcs12 and password.
     * @param string $xml The invoice XML.
     * @param callable(string): string $sign Gets the bytes of ksefSigningInput and
     *     returns the signature: RSASSA-PSS with SHA-256, or ECDSA P-256 with SHA-256 in the IEEE
     *     P1363 format (r and s of 32 bytes each).
     * @return string The result as JSON: url and hash.
     * @throws AwaziraPdfException InvalidArgumentException for a wrong member or an empty signature.
     */
    public static function ksefCertificateUrl(string $requestJson, string $xml, callable $sign): string
    {
        $signature = $sign(self::ksefSigningInput($requestJson, $xml));
        if (!is_string($signature)) {
            throw new \TypeError('The signer must return the signature as a string of bytes.');
        }

        return self::ksefCertificateUrlSigned($requestJson, $xml, $signature);
    }

    /**
     * Gets the bytes a signer signs for the KSeF certificate code (KOD II): the UTF-8 bytes of the URL
     * without "https://" and without the signature (awz_ksef_signing_input). Pass the signature to
     * ksefCertificateUrlSigned with the same request and XML. Another request or XML there gives a
     * URL with a signature over other bytes, without an error.
     *
     * @param string $requestJson The request, as for ksefCertificateUrl.
     * @param string $xml The invoice XML.
     * @return string The bytes to sign.
     * @throws AwaziraPdfException InvalidArgumentException for a wrong member.
     */
    public static function ksefSigningInput(string $requestJson, string $xml): string
    {
        $bytes = $xml === '' ? null : Native::bytes($xml);
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_ksef_signing_input(
            Native::text($requestJson),
            $bytes,
            strlen($xml),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }

    /**
     * Builds the KSeF certificate code (KOD II) with the signature over the bytes of ksefSigningInput
     * (awz_ksef_certificate_url).
     *
     * @param string $requestJson The request, as for ksefSigningInput.
     * @param string $xml The invoice XML, as for ksefSigningInput.
     * @param string $signature The signature.
     * @return string The result as JSON: url and hash.
     * @throws AwaziraPdfException InvalidArgumentException for a wrong member or an empty signature.
     */
    public static function ksefCertificateUrlSigned(string $requestJson, string $xml, string $signature): string
    {
        $bytes = $xml === '' ? null : Native::bytes($xml);
        $signed = $signature === '' ? null : Native::bytes($signature);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_ksef_certificate_url(
            Native::text($requestJson),
            $bytes,
            strlen($xml),
            $signed,
            strlen($signature),
            \FFI::addr($text),
            \FFI::addr($length),
        ));

        return Native::take($text, $length);
    }
}
