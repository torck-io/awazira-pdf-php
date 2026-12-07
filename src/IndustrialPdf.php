<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Internal\Native;

/**
 * The documents of the industrial add-on packages (awazira/pdf#1980): logistics labels, trade
 * documents, safety data sheets, medical, aviation and conformity documents, made from the JSON of
 * their data.
 */
final class IndustrialPdf
{
    private function __construct()
    {
    }

    /**
     * Makes a document from its data as JSON. This is a locked feature. Throws a DataException when
     * the data has problems and an InvalidArgumentException for an unknown kind.
     *
     * @param string $kind The document as package/document, such as "logistics/transport-labels",
     *     "trade/commercial-invoice", "chemicals/safety-data-sheet", "medical/udi-label",
     *     "aviation/easa-form-1" or "conformity/inspection-certificate".
     * @param string $dataJson The data as JSON.
     * @param string|null $optionsJson Null for the defaults; the trade documents take the trade options
     *     ({"language":"german"}) and the logistics labels a label format ({"format":"A5"}).
     * @return string The PDF.
     * @throws Exception\AwaziraPdfException when the call fails.
     */
    public static function make(string $kind, string $dataJson, ?string $optionsJson = null): string
    {
        [$block, $length] = Native::outBytes();
        Native::check(Native::ffi()->awz_industrial_pdf(
            Native::text($kind),
            Native::text($dataJson),
            Native::text($optionsJson),
            \FFI::addr($block),
            \FFI::addr($length),
        ));

        return Native::take($block, $length);
    }
}
