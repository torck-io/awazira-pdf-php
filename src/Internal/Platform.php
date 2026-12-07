<?php

declare(strict_types=1);

namespace Awazira\Pdf\Internal;

/**
 * Names the platform of the running PHP as a .NET runtime identifier, such as linux-x64.
 *
 * Each platform has a library package, torck/awazira-pdf-native-<runtime identifier>. A local build
 * keeps the library in native/<runtime identifier>/.
 *
 * @internal
 */
final class Platform
{
    /**
     * The platforms that get packages. The list must match build/packages/platforms.json;
     * build/packages/test_packages.py checks that.
     */
    public const PACKAGED = ['linux-x64', 'linux-arm64', 'linux-musl-x64', 'win-x64', 'osx-arm64', 'osx-x64'];

    private function __construct()
    {
    }

    /**
     * Returns the runtime identifier of this machine, or null when no package exists for it.
     */
    public static function current(): ?string
    {
        return self::identify(PHP_OS_FAMILY, php_uname('m'), self::isMusl());
    }

    /**
     * Returns the runtime identifier of an operating system family and a machine name.
     *
     * @param string $family The value of PHP_OS_FAMILY.
     * @param string $machine The value of php_uname('m'), such as x86_64, AMD64 or aarch64.
     * @param bool $musl Whether the C library is musl, as on Alpine Linux.
     */
    public static function identify(string $family, string $machine, bool $musl): ?string
    {
        $architecture = match (strtolower($machine)) {
            'x86_64', 'amd64', 'x64' => 'x64',
            'aarch64', 'arm64' => 'arm64',
            default => null,
        };
        if ($architecture === null) {
            return null;
        }
        $rid = match ($family) {
            'Windows' => 'win-' . $architecture,
            'Darwin' => 'osx-' . $architecture,
            'Linux' => ($musl ? 'linux-musl-' : 'linux-') . $architecture,
            default => null,
        };

        return $rid !== null && in_array($rid, self::PACKAGED, true) ? $rid : null;
    }

    private static function isMusl(): bool
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            return false;
        }

        return is_file('/etc/alpine-release') || glob('/lib/ld-musl-*') !== [];
    }
}
