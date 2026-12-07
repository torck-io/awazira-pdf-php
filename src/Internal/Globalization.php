<?php

declare(strict_types=1);

namespace Awazira\Pdf\Internal;

use FFI;

/**
 * Switches the library to the invariant culture when Linux has no ICU.
 *
 * Without ICU, the .NET runtime in the library ends the process the first time it needs culture
 * data. So on Linux, before the first call into the library, this looks for ICU. The other
 * bindings do the same.
 *
 * PHP-FPM undoes putenv() at the end of each request, so this runs again in each request. It
 * first looks for the ICU files in the folders of the dynamic loader, which costs a few file
 * checks. When FFI may load libraries, it then confirms the find with dlopen(). Only when no file
 * is found does it ask dlopen() for each ICU name. APCu (when enabled) keeps that answer. Without
 * APCu, a "no ICU" answer is kept as an empty marker file in the temporary folder, so the dlopen()
 * calls run once and not in every request. The marker name holds a fingerprint of the loader
 * folders, so installing ICU makes it stale. A host can skip all of this: set
 * DOTNET_SYSTEM_GLOBALIZATION_INVARIANT itself.
 *
 * @internal
 */
final class Globalization
{
    /** The variable that switches the .NET runtime in the library to the invariant culture. */
    public const INVARIANT_VARIABLE = 'DOTNET_SYSTEM_GLOBALIZATION_INVARIANT';

    /** Set to 0 next to the invariant variable, so a culture name such as de-DE still works. */
    public const PREDEFINED_CULTURES_VARIABLE = 'DOTNET_SYSTEM_GLOBALIZATION_PREDEFINED_CULTURES_ONLY';

    /** The APCu key that holds whether the host has ICU. */
    private const CACHE_KEY = 'awazira_pdf.icu_found';

    /** The start of the marker file names that keep a "no ICU" answer without APCu. */
    public const MARKER_PREFIX = 'awazira_pdf-no-icu-';

    /** Files whose change time joins the fingerprint: the loader cache and the musl loader paths. */
    private const LOADER_FILES = ['/etc/ld.so.cache', '/etc/ld.so.conf', '/etc/ld-musl-*.path'];

    /** The answer for this request. */
    private static ?bool $found = null;

    private function __construct()
    {
    }

    /**
     * Returns the names the .NET runtime looks for ICU under on Linux, newest first.
     *
     * @return list<string>
     */
    public static function icuNames(): array
    {
        $names = ['libicuuc.so'];
        for ($major = 100; $major >= 50; $major--) {
            $names[] = "libicuuc.so.$major";
        }

        return $names;
    }

    /**
     * Sets the invariant culture variables when Linux has no ICU. Returns whether it set them.
     *
     * When the host has set DOTNET_SYSTEM_GLOBALIZATION_INVARIANT, this keeps that value and does
     * not look for ICU. The check runs only on Linux.
     *
     * @param string $family The operating system family, PHP_OS_FAMILY by default.
     * @param (callable(list<string>): bool)|null $icuFound Tells whether one of the ICU names loads.
     */
    public static function prepare(string $family = PHP_OS_FAMILY, ?callable $icuFound = null): bool
    {
        if ($family !== 'Linux' || getenv(self::INVARIANT_VARIABLE) !== false) {
            return false;
        }
        $icuFound ??= self::icuFound(...);
        if ($icuFound(self::icuNames())) {
            return false;
        }
        putenv(self::INVARIANT_VARIABLE . '=1');
        if (getenv(self::PREDEFINED_CULTURES_VARIABLE) === false) {
            putenv(self::PREDEFINED_CULTURES_VARIABLE . '=0');
        }

        return true;
    }

    /**
     * Returns the ICU names that exist as files in the folders, in the order of the names.
     *
     * @param list<string> $names The file names, such as libicuuc.so.74.
     * @param list<string> $folders The folders to look in.
     * @return list<string>
     */
    public static function icuFiles(array $names, array $folders): array
    {
        $present = [];
        foreach ($folders as $folder) {
            foreach (@glob(rtrim($folder, '/') . '/libicuuc.so*', GLOB_NOSORT) ?: [] as $path) {
                $present[basename($path)] = true;
            }
        }

        return array_values(array_filter($names, static fn (string $name): bool => isset($present[$name])));
    }

    /**
     * Returns the folders the dynamic loader of Linux searches.
     *
     * These are the folders of LD_LIBRARY_PATH, the folders that ld.so.conf names (with its
     * include lines) and the default folders.
     *
     * @param string $configFile The loader configuration, /etc/ld.so.conf by default.
     * @return list<string>
     */
    public static function libraryFolders(string $configFile = '/etc/ld.so.conf'): array
    {
        $folders = [];
        foreach (explode(':', (string) getenv('LD_LIBRARY_PATH')) as $folder) {
            if ($folder !== '') {
                $folders[] = $folder;
            }
        }
        array_push($folders, ...self::configuredFolders($configFile, 0));
        array_push($folders, '/lib', '/lib64', '/usr/lib', '/usr/lib64', '/usr/local/lib');
        foreach (['/lib', '/usr/lib'] as $base) {
            array_push($folders, ...(@glob($base . '/*-linux-*', GLOB_ONLYDIR) ?: []));
        }

        return array_values(array_unique($folders));
    }

    /**
     * Reads the folders of a loader configuration file and of the files it includes.
     *
     * @return list<string>
     */
    private static function configuredFolders(string $file, int $depth): array
    {
        $lines = $depth > 4 ? false : @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }
        $folders = [];
        foreach ($lines as $line) {
            $line = trim((string) preg_replace('/#.*/', '', $line));
            if (str_starts_with($line, 'include')) {
                $pattern = trim(substr($line, strlen('include')));
                if ($pattern !== '' && $pattern[0] !== '/') {
                    $pattern = dirname($file) . '/' . $pattern;
                }
                foreach (@glob($pattern) ?: [] as $included) {
                    array_push($folders, ...self::configuredFolders($included, $depth + 1));
                }
            } elseif (str_starts_with($line, '/')) {
                $folders[] = (string) preg_split('/[\s:,=]+/', $line)[0];
            }
        }

        return $folders;
    }

    /**
     * Returns a fingerprint of the loader state: the folders, their change times and the change
     * times of the loader files.
     *
     * Installing ICU into one of the folders, or running ldconfig, changes the fingerprint.
     *
     * @param list<string> $folders The folders of the dynamic loader.
     * @param list<string> $loaderFiles The loader files, as glob patterns.
     */
    public static function loaderFingerprint(array $folders, array $loaderFiles = self::LOADER_FILES): string
    {
        $parts = [PHP_OS, (string) getenv('LD_LIBRARY_PATH')];
        $files = [];
        foreach ($loaderFiles as $pattern) {
            array_push($files, ...(@glob($pattern, GLOB_NOSORT) ?: []));
        }
        sort($files);
        foreach ([...$folders, ...$files] as $path) {
            $parts[] = $path . '=' . (string) @filemtime($path);
        }

        return hash('sha256', implode("\n", $parts));
    }

    /**
     * Tells whether an earlier request of this user found no ICU for this fingerprint.
     *
     * The marker must be a plain file, not a link, owned by the user of this process. Without the
     * posix extension, the owner is unknown and this returns false.
     *
     * @param string $fingerprint The fingerprint from {@see loaderFingerprint()}.
     * @param string|null $folder The folder of the marker, the temporary folder by default.
     */
    public static function noIcuRemembered(string $fingerprint, ?string $folder = null): bool
    {
        $user = self::effectiveUser();
        if ($user === null) {
            return false;
        }
        $marker = self::markerPath($folder, $user, $fingerprint);

        return is_file($marker) && !is_link($marker) && @fileowner($marker) === $user;
    }

    /**
     * Keeps a "no ICU" answer for this fingerprint, and removes the markers of older fingerprints.
     *
     * Failures are ignored: the next request then asks dlopen() again.
     *
     * @param string $fingerprint The fingerprint from {@see loaderFingerprint()}.
     * @param string|null $folder The folder of the marker, the temporary folder by default.
     */
    public static function rememberNoIcu(string $fingerprint, ?string $folder = null): void
    {
        $user = self::effectiveUser();
        if ($user === null) {
            return;
        }
        $marker = self::markerPath($folder, $user, $fingerprint);
        foreach (@glob(self::markerPath($folder, $user, '*'), GLOB_NOSORT) ?: [] as $old) {
            if ($old !== $marker && !is_link($old) && @fileowner($old) === $user) {
                @unlink($old);
            }
        }
        // A new private file, renamed into place: no half-written or foreign file is ever used.
        $temporary = @tempnam(dirname($marker), self::MARKER_PREFIX . 'tmp-');
        if ($temporary === false) {
            return;
        }
        @chmod($temporary, 0600);
        if (!@rename($temporary, $marker)) {
            @unlink($temporary);
        }
    }

    /** Returns the path of the marker for this user and fingerprint. */
    private static function markerPath(?string $folder, int $user, string $fingerprint): string
    {
        return rtrim($folder ?? sys_get_temp_dir(), '/\\') .DIRECTORY_SEPARATOR
            . self::MARKER_PREFIX . $user . '-' . $fingerprint;
    }

    /** Returns the effective user id of this process, or null without the posix extension. */
    private static function effectiveUser(): ?int
    {
        return function_exists('posix_geteuid') ? posix_geteuid() : null;
    }

    /**
     * Tells whether the host has ICU. The answer holds for the request, and with APCu for the process.
     *
     * @param list<string> $names
     */
    private static function icuFound(array $names): bool
    {
        if (self::$found !== null) {
            return self::$found;
        }
        $cache = function_exists('apcu_enabled') && apcu_enabled();
        if ($cache) {
            $cached = apcu_fetch(self::CACHE_KEY, $success);
            if ($success && is_bool($cached)) {
                return self::$found = $cached;
            }
        }
        $found = self::icuLoads($names);
        if ($cache) {
            apcu_store(self::CACHE_KEY, $found);
        }

        return self::$found = $found;
    }

    /**
     * Tells whether the dynamic loader finds one of the ICU libraries.
     *
     * Under ffi.enable=preload, a request may not call FFI::cdef. Then the files decide alone.
     *
     * @param list<string> $names
     */
    private static function icuLoads(array $names): bool
    {
        $files = self::icuFiles($names, self::libraryFolders());
        if (!self::mayLoadLibraries()) {
            return $files !== [];
        }
        // No file: a marker from an earlier request saves the dlopen() call for each name.
        $fingerprint = $files === [] ? self::loaderFingerprint(self::libraryFolders()) : null;
        if ($fingerprint !== null && self::noIcuRemembered($fingerprint)) {
            return false;
        }
        // The files first: when one of them loads, that is a single dlopen() call.
        foreach (array_values(array_unique([...$files, ...$names])) as $name) {
            try {
                FFI::cdef('', $name);

                return true;
            } catch (\FFI\Exception) {
                continue;
            }
        }
        if ($fingerprint !== null) {
            self::rememberNoIcu($fingerprint);
        }

        return false;
    }

    /**
     * Tells whether this request may call FFI::cdef. ffi.enable=preload forbids it outside the CLI.
     */
    private static function mayLoadLibraries(): bool
    {
        try {
            FFI::cdef('');

            return true;
        } catch (\FFI\Exception) {
            return false;
        }
    }
}
