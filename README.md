# Awazira.PDF for PHP

The Composer package `torck/awazira-pdf` calls the Awazira.PDF engine through the PHP extension
FFI. It needs PHP 8.2 or later and no compiled PHP extension.

- Build documents with `DocumentBuilder`, or render AXT templates with JSON data.
- Make ZUGFeRD and Factur-X e-invoices, and convert files to PDF/A.
- Merge, split, stamp and fill PDF files, and extract their text.
- Encrypt PDF files with passwords or for certificate holders, decrypt and sign them, and check
  their signatures.

```php
use Awazira\Pdf\DocumentBuilder;

$document = new DocumentBuilder(title: 'Hello');
$document->page()->content()->heading('Hello from PHP');
$document->saveFile('hello.pdf');
```

The guide is the page `docs/languages/php.md` of the Awazira.PDF documentation.

## Install

Install this package and the library package of your platform, such as
`torck/awazira-pdf-native-linux-x64`. Both come as zips. Put the two zips into the folder
`packages/` of your project and add that folder as an artifact repository:

```json
{
    "repositories": [{ "type": "artifact", "url": "packages/" }]
}
```

Then require both packages:

```sh
composer require torck/awazira-pdf torck/awazira-pdf-native-linux-x64
```

The platforms are `linux-x64`, `linux-arm64`, `linux-musl-x64`, `win-x64`, `osx-arm64` and
`osx-x64`.

## Licences

- The PHP code is under the Apache License 2.0.
- The native engine in `torck/awazira-pdf-native-<platform>` is closed source, under the
  Awazira.PDF licence terms.

The file `NOTICE` names both. The file `LICENSE` holds the text of the Apache License 2.0. PDF/A validation and e-invoicing need a licence. Creating and converting PDF/A files is free. Provide the licence with
`AwaziraPdf::registerLicense()`, or with the environment variables `AWAZIRA_PDF_LICENSE` and
`AWAZIRA_PDF_LICENSE_FILE`.
