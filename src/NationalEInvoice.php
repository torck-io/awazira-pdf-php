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
}
