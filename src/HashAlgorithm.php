<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The hash algorithm of a batch signature (awz_hash_algorithm): it hashes the document and the
 * signed attributes.
 */
enum HashAlgorithm: int
{
    /** SHA-256, the default. Each hash is 32 bytes. */
    case Sha256 = 0;

    /** SHA-384. Each hash is 48 bytes. */
    case Sha384 = 1;

    /** SHA-512. Each hash is 64 bytes. */
    case Sha512 = 2;
}
