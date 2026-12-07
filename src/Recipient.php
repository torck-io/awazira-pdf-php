<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * A recipient of a file that Document::saveEncryptedForRecipients() encrypts for certificate holders.
 *
 * The recipient opens the file with the private key of the certificate, for example with
 * Document::open($pdf, pkcs12: ..., pkcs12Password: ...). The certificate is enough to encrypt.
 */
final class Recipient
{
    /**
     * @param string $certificate The certificate as PEM or DER, with an RSA or EC public key.
     * @param int|null $permissions What this recipient may do once the file is open: Permission
     *     values combined with |; every permission when null, Permission::NONE for view only.
     */
    public function __construct(
        public readonly string $certificate,
        public readonly ?int $permissions = null,
    ) {
    }
}
