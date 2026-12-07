<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * How Document::saveEncryptedForRecipients() wraps the file key for an RSA recipient (awz_key_transport).
 *
 * EC recipients always get key agreement, so this value does not apply to them.
 */
enum KeyTransport: int
{
    /** RSAES-PKCS1-v1_5, which every PDF viewer supports; the default. */
    case RsaPkcs1 = 0;

    /** RSAES-OAEP with SHA-256. Check that each viewer of the recipients supports it. */
    case RsaOaepSha256 = 1;
}
