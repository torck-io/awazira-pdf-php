<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A property that the PDF/A conversion writes into the XMP metadata, such as
 * new XmpProperty('urn:example:archive:1#', 'arc', 'Batch', '2026-11-A').
 *
 * The prefix and the name use ASCII letters, digits, _, - and ., start with a letter or _, and do
 * not start with xml. Each namespace takes one prefix. The library checks them.
 */
final class XmpProperty
{
    /**
     * @param string $namespaceUri The namespace of the schema.
     * @param string $prefix The prefix of the namespace, such as arc.
     * @param string $name The property name, such as Batch.
     * @param string $value The text value.
     */
    public function __construct(
        public readonly string $namespaceUri,
        public readonly string $prefix,
        public readonly string $name,
        public readonly string $value,
    ) {
    }
}
