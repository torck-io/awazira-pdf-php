<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Internal\Native;

/**
 * The country helpers for e-invoices: Germany (the § 14 UStG check, final invoices with partial
 * payments and gross-price invoices), the French e-reporting of Flux 10, Spanish Facturae and
 * Portugal. An invoice is always in the EN 16931 JSON form of AwaziraPdf::writeEInvoiceJson. The
 * same input gives the bytes of .NET. The rule texts are in English, German or French ("en", "de"
 * or "fr"; null for English).
 */
final class CountryInvoices
{
    private function __construct()
    {
    }

    /**
     * Checks an invoice for the mandatory data of § 14 (4) UStG that its structured part lacks.
     *
     * @return string JSON with complete and findings, each with provision, terms, text (in the language), german, english and french.
     * @throws AwaziraPdfException
     */
    public static function checkGermany(string $invoiceJson, ?string $language = null): string
    {
        return self::text('awz_einvoice_germany_check', $invoiceJson, $language);
    }

    /**
     * Turns an invoice into a final invoice that deducts the partial payments of a JSON array.
     *
     * @return string The invoice JSON.
     * @throws AwaziraPdfException
     */
    public static function germanyPartialPayments(string $invoiceJson, string $paymentsJson): string
    {
        return self::text('awz_einvoice_germany_partial_payments', $invoiceJson, $paymentsJson);
    }

    /**
     * Turns an invoice into a gross-price invoice with the items of itemsJson.
     *
     * @return string The invoice JSON.
     * @throws AwaziraPdfException
     */
    public static function germanyGrossPrices(string $invoiceJson, string $itemsJson): string
    {
        return self::text('awz_einvoice_germany_gross_prices', $invoiceJson, $itemsJson);
    }

    /**
     * Writes a French e-reporting transmission of block 10.1 (Flux 10) from the header JSON and a JSON array of invoices.
     *
     * @throws AwaziraPdfException
     */
    public static function writeFranceTransactions(string $headerJson, string $invoicesJson): string
    {
        return self::bytes('awz_einvoice_france_ereporting_transactions', $headerJson, $invoicesJson);
    }

    /**
     * Writes a French e-reporting transmission of block 10.2 (Flux 10) from the header JSON and a JSON array of payments.
     *
     * @throws AwaziraPdfException
     */
    public static function writeFrancePayments(string $headerJson, string $paymentsJson): string
    {
        return self::bytes('awz_einvoice_france_ereporting_payments', $headerJson, $paymentsJson);
    }

    /**
     * Checks a Flux 10 transmission against the rules of Annex 7.
     *
     * @return string JSON with valid and violations, each with the rule text in the language.
     * @throws AwaziraPdfException
     */
    public static function checkFranceEReporting(string $xml, ?string $language = null): string
    {
        $data = Native::bytes($xml);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->awz_einvoice_france_ereporting_check($data, strlen($xml), Native::text($language), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    /**
     * Writes a Facturae 3.2.2 invoice from invoice JSON with the Facturae options JSON (null for the defaults).
     *
     * @throws AwaziraPdfException
     */
    public static function writeFacturae(string $invoiceJson, ?string $optionsJson = null): string
    {
        return self::bytes('awz_einvoice_facturae_write', $invoiceJson, $optionsJson);
    }

    /**
     * Reads a Facturae file and every invoice in it.
     *
     * @return string JSON with facturaeVersion, signed, buyerCentres and invoices.
     * @throws AwaziraPdfException
     */
    public static function readFacturae(string $xml): string
    {
        return self::read('awz_einvoice_facturae_read', $xml);
    }

    /**
     * Reads a Portuguese PDF invoice: the fiscal QR code with its ATCUD, the attached e-invoice and the problems.
     *
     * @return string JSON with atcud, fiscalQr, einvoice, invoice, consistent and problems.
     * @throws AwaziraPdfException
     */
    public static function readPortugal(string $pdf): string
    {
        return self::read('awz_einvoice_portugal_read', $pdf);
    }

    /**
     * Compares invoice JSON with the payload of a Portuguese fiscal QR code.
     *
     * @return string JSON with atcud, consistent and problems.
     * @throws AwaziraPdfException
     */
    public static function comparePortugal(string $invoiceJson, string $qrPayload): string
    {
        return self::text('awz_einvoice_portugal_compare', $invoiceJson, $qrPayload);
    }

    private static function text(string $function, string $first, ?string $second): string
    {
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->$function(Native::text($first), Native::text($second), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }

    private static function bytes(string $function, string $first, ?string $second): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->$function(Native::text($first), Native::text($second), \FFI::addr($block), \FFI::addr($length)));

        return Native::take($block, $length);
    }

    private static function read(string $function, string $input): string
    {
        $data = Native::bytes($input);
        [$text, $length] = Native::outText();
        Native::check(Native::ffi()->$function($data, strlen($input), \FFI::addr($text), \FFI::addr($length)));

        return Native::take($text, $length);
    }
}
