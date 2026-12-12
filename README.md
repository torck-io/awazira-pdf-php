# Awazira.PDF for PHP

The Composer package `torck/awazira-pdf` calls the Awazira.PDF engine through the PHP extension
FFI. It needs PHP 8.2 or later and no compiled PHP extension.

- Build documents with `DocumentBuilder`, or render AXT templates with JSON data.
- Make ZUGFeRD and Factur-X e-invoices, and convert files to PDF/A.
- Merge, split, stamp and fill PDF files, and extract their text.
- Encrypt PDF files with passwords or for certificate holders, decrypt and sign them, and check
  their signatures.

## Install

Install this package and the library package of the platform that runs PHP, from Packagist. For
Linux x64:

```sh
composer require torck/awazira-pdf torck/awazira-pdf-native-linux-x64
```

The library packages are `torck/awazira-pdf-native-<platform>`, with the platforms `linux-x64`,
`linux-arm64`, `linux-musl-x64`, `win-x64`, `osx-arm64` and `osx-x64`. Use the same version for
both packages. FFI must be on: `ffi.enable=true` in `php.ini`, or preloading for PHP-FPM and other
servers. The [PHP guide](https://awazira.com/products/pdf/docs/languages/php.html#install) covers
FFI, preloading and installing from zips without network access.

## A first PDF

A complete script that writes `hello.pdf`. It uses only free features, so it needs no licence:

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use Awazira\Pdf\DocumentBuilder;

$document = new DocumentBuilder(title: 'Hello');
$document->page()->content()->heading('Hello from PHP');
$document->saveFile('hello.pdf');
```

## Common tasks

Merge files and extract their text:

```php
use Awazira\Pdf\Document;

$cover = Document::openFile('cover.pdf');
$contract = Document::openFile('contract.pdf');
$merged = Document::merge([$cover, $contract]);
$merged->saveFile('merged.pdf');

echo $merged->text();     // every page; text(0) reads the first page
```

Fill a form and flatten it, so the values become page content:

```php
use Awazira\Pdf\Document;

$form = Document::openFile('application.pdf');
$form->setField('name', 'Jane Doe');
$form->flattenForm();
$form->saveFile('application-filled.pdf');
```

A failed call throws an `Awazira\Pdf\Exception\AwaziraPdfException`, such as a
`NotFoundException` for an unknown field, with the message of the engine.

## Editions and licences

- The PHP code is under the Apache License 2.0.
- The native engine in `torck/awazira-pdf-native-<platform>` is closed source, under the
  Awazira.PDF licence terms (`LicenseRef-Awazira-PDF`):
  [Awazira.PDF licence terms](https://awazira.com/products/pdf/docs/licence-terms/LT-2026-12-05.txt).

The file `NOTICE` names both. The file `LICENSE` holds the text of the Apache License 2.0.

The free features are free for everyone under the Core Licence: no licence file, no account.
PDF/A validation and e-invoicing are licensed features and need a paid edition (Essentials,
Professional, Enterprise, OEM or OEM Start). Creating and converting PDF/A files is free. Provide
the licence with `AwaziraPdf::registerLicense()`, or with the environment variables
`AWAZIRA_PDF_LICENSE` and `AWAZIRA_PDF_LICENSE_FILE`.
[Licences and editions](https://awazira.com/products/pdf/docs/security/licensing.html) says which
edition includes which feature.

## Documentation

- [PHP guide](https://awazira.com/products/pdf/docs/languages/php.html): install, the builder,
  templates, forms, editing, conformance, e-invoices, security and error handling
- [Packages per platform](https://awazira.com/products/pdf/docs/languages/packages.html): the
  packages for .NET, JavaScript, Python, Java, PHP, Go, Rust, C and C++
- [Awazira.PDF documentation](https://awazira.com/products/pdf/docs/)
- [Third-party notices](https://awazira.com/products/pdf/docs/overview/third-party-notices.html)
- For AI assistants and coding agents: [llms.txt of the docs](https://awazira.com/products/pdf/docs/llms.txt)
  and [llms.txt of awazira.com](https://awazira.com/llms.txt)
