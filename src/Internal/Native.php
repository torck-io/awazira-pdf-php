<?php

declare(strict_types=1);

namespace Awazira\Pdf\Internal;

use Awazira\Pdf\AwaziraPdf;
use Awazira\Pdf\Exception\AwaziraPdfException;
use Awazira\Pdf\Exception\InvalidArgumentException;
use Awazira\Pdf\Exception\LibraryException;
use Awazira\Pdf\Status;
use FFI;
use FFI\CData;

/**
 * Loads the native library and turns its results into PHP values and exceptions.
 *
 * Every other class calls the library through this class. It loads the library on the first call,
 * once per process (or per request, where PHP starts fresh for each request).
 *
 * @internal
 */
final class Native
{
    /** The variable that names the library file, or the folder that holds it. */
    public const LIBRARY_VARIABLE = 'AWAZIRA_PDF_LIBRARY';

    /** The FFI scope name of a preloaded library (see {@see Native::preload()}). */
    public const SCOPE = 'awazira_pdf';

    /**
     * The Composer name of the library package of a platform, without the platform: the package of
     * linux-x64 is torck/awazira-pdf-native-linux-x64.
     */
    public const NATIVE_PACKAGE_PREFIX = 'torck/awazira-pdf-native-';

    private static ?FFI $ffi = null;

    private function __construct()
    {
    }

    /**
     * Returns the loaded library. It loads on the first call.
     *
     * @throws LibraryException When FFI is off, the library is missing or it has another ABI.
     */
    public static function ffi(): FFI
    {
        return self::$ffi ??= self::load();
    }

    /**
     * Returns the path of the FFI declarations that ship with the package.
     */
    public static function declarationsFile(): string
    {
        return dirname(__DIR__, 2) . '/resources/awazira_pdf.ffi.h';
    }

    /**
     * Returns the folder of the library package of a platform, next to this package.
     *
     * Composer installs torck/awazira-pdf-native-linux-x64 into vendor/torck/awazira-pdf-native-linux-x64,
     * beside vendor/torck/awazira-pdf, and the library sits at the root of that package.
     *
     * @param string $rid The runtime identifier of the platform, such as linux-x64.
     */
    public static function nativePackageFolder(string $rid): string
    {
        return dirname(__DIR__, 3) . '/' . basename(self::NATIVE_PACKAGE_PREFIX) . $rid;
    }

    /**
     * Returns the file name of the library on this operating system.
     */
    public static function libraryName(): string
    {
        return match (PHP_OS_FAMILY) {
            'Windows' => 'awazira_pdf.dll',
            'Darwin' => 'libawazira_pdf.dylib',
            default => 'libawazira_pdf.so',
        };
    }

    /**
     * Returns the places to look for the library, first match wins.
     *
     * On Linux and macOS, the last place is the bare file name, which the dynamic loader looks up
     * on its search path. Windows does not get the bare name: LoadLibrary also searches the current
     * folder, which for a web server is often the document root, so a planted DLL could load.
     *
     * @return list<string>
     */
    public static function candidates(): array
    {
        $name = self::libraryName();
        $found = [];
        $explicit = getenv(self::LIBRARY_VARIABLE);
        if (is_string($explicit) && $explicit !== '') {
            $found[] = is_dir($explicit) ? rtrim($explicit, '/\\') . DIRECTORY_SEPARATOR . $name : $explicit;
        }
        $rid = Platform::current();
        if ($rid !== null) {
            // native/<platform> of a local build, then the library package of the platform.
            foreach ([dirname(__DIR__, 2) . '/native/' . $rid, self::nativePackageFolder($rid)] as $folder) {
                $bundled = $folder . '/' . $name;
                if (is_file($bundled)) {
                    $found[] = $bundled;
                }
            }
        }
        if (PHP_OS_FAMILY !== 'Windows') {
            $found[] = $name; // the search path of the dynamic loader
        }

        return $found;
    }

    /**
     * Returns the declarations with a scope and the library path, for FFI::load and ffi.preload.
     *
     * @param string|null $library The library file. Without it, the first candidate that loads.
     * @throws LibraryException When no library loads.
     */
    public static function preloadHeader(?string $library = null): string
    {
        Globalization::prepare();
        $library ??= self::firstLoadable();
        if (!str_contains($library, "\0")) {
            $library = realpath($library) ?: $library;
        }
        // FFI_LIB takes paths literally and rejects whitespace, control bytes and quotes.
        if (preg_match('/["\x00-\x20]/', $library) === 1) {
            throw new LibraryException('use a library path without spaces, control characters or quotes for FFI preload');
        }

        return '#define FFI_SCOPE "' . self::SCOPE . "\"\n"
            . '#define FFI_LIB "' . $library . "\"\n"
            . (string) file_get_contents(self::declarationsFile());
    }

    /**
     * Loads the declarations under a scope. Call it from the opcache.preload script.
     *
     * FFI::load reads a file, so the declarations go to a new file in the system temporary folder.
     * Only the current user can read or replace that file, and it is deleted after the load.
     * PHP refuses FFI::load when opcache.preload_user is set; use ffi.preload there.
     *
     * @param string|null $library The library file. Without it, the first candidate that loads.
     * @throws LibraryException When the library cannot be loaded.
     */
    public static function preload(?string $library = null): void
    {
        $file = self::temporaryHeader(self::preloadHeader($library));
        try {
            try {
                $ffi = FFI::load($file);
            } catch (\FFI\Exception $error) {
                throw new LibraryException('FFI::load failed: ' . $error->getMessage(), 0, $error);
            }
            if ($ffi === null) {
                throw new LibraryException("FFI::load could not read $file");
            }
        } finally {
            @unlink($file);
        }
        self::checkAbi((int) $ffi->awz_abi_version(), 'the preloaded library');
    }

    /**
     * Writes a header to a new file that only the current user can read or replace.
     *
     * The file has a name nobody can predict, and PHP creates it with mode 0600, and only when no
     * file of that name exists. So another user of the host cannot plant the file, rewrite it or
     * point it elsewhere with a link. The caller deletes the file.
     *
     * @throws LibraryException When the file cannot be written.
     */
    public static function temporaryHeader(string $text): string
    {
        $file = @tempnam(sys_get_temp_dir(), 'awazira_pdf-');
        if ($file === false) {
            throw new LibraryException('cannot create a temporary file for FFI::load in ' . sys_get_temp_dir());
        }
        if (@file_put_contents($file, $text) !== strlen($text)) {
            @unlink($file);
            throw new LibraryException("cannot write the temporary file $file for FFI::load");
        }

        return $file;
    }

    /**
     * Throws the exception of a failed call. It reads the message first: other calls may clear it.
     *
     * @throws AwaziraPdfException When the status is not AWZ_OK.
     */
    public static function check(int $status): void
    {
        if ($status === 0) {
            return;
        }
        $ffi = self::ffi();
        $message = self::string($ffi->awz_last_error_message());
        $name = self::string($ffi->awz_status_name($status));
        throw AwaziraPdfException::fromStatus($status, $name, $message);
    }

    /**
     * Makes the exception for an argument PHP refuses before the call.
     */
    public static function invalidArgument(string $message): InvalidArgumentException
    {
        return new InvalidArgumentException(Status::ErrorInvalidArgument->value, 'AWZ_ERROR_INVALID_ARGUMENT', $message);
    }

    /**
     * Checks a text for a call and returns it.
     *
     * The C interface would cut a text at a NUL byte, so that is refused. So is a text that is not
     * valid UTF-8.
     *
     * @throws InvalidArgumentException When the text has a NUL byte or is not UTF-8.
     */
    public static function text(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        if (str_contains($text, "\0")) {
            throw self::invalidArgument('the text contains a NUL byte');
        }
        if (preg_match('//u', $text) !== 1) {
            throw self::invalidArgument('the text is not valid UTF-8');
        }

        return $text;
    }

    /**
     * Checks a number for an int32_t parameter and returns it.
     *
     * @throws InvalidArgumentException When the number does not fit.
     */
    public static function int32(int $value, string $name): int
    {
        if ($value < -2147483648 || $value > 2147483647) {
            throw self::invalidArgument("$name $value is out of range");
        }

        return $value;
    }

    /**
     * Copies bytes into a C buffer for a const uint8_t* parameter. Keep the buffer until the call ends.
     */
    public static function bytes(string $data): CData
    {
        $length = strlen($data);
        $buffer = self::ffi()->new('uint8_t[' . max($length, 1) . ']');
        if ($length > 0) {
            FFI::memcpy($buffer, $data, $length);
        }

        return $buffer;
    }

    /**
     * Returns a char* to a NUL-terminated copy of a text, for a field of an option struct.
     *
     * @param list<CData> $keep Holds the buffer until the call ends.
     * @throws InvalidArgumentException When the text has a NUL byte or is not UTF-8.
     */
    public static function cString(string $text, array &$keep): CData
    {
        self::text($text);
        $ffi = self::ffi();
        $buffer = $ffi->new('char[' . (strlen($text) + 1) . ']');
        if ($text !== '') {
            FFI::memcpy($buffer, $text, strlen($text));
        }
        $keep[] = $buffer;

        return $ffi->cast('char*', FFI::addr($buffer));
    }

    /**
     * Overwrites each C buffer and struct in a keep list with zeros, and empties the list.
     *
     * Call it in a finally block after a native call that took a password or key material, so the
     * FFI copies do not stay in memory until the garbage collector frees them. The PHP strings of
     * the caller are not changed: PHP cannot clear them.
     *
     * @param list<CData> $keep The buffers that Options::struct, Options::buffer and cString kept.
     */
    public static function clear(array &$keep): void
    {
        foreach ($keep as $buffer) {
            if ($buffer instanceof CData) {
                $size = FFI::sizeof($buffer);
                if ($size > 0) {
                    FFI::memset($buffer, 0, $size);
                }
            }
        }
        $keep = [];
    }

    /**
     * Returns a fresh out-parameter for a block of bytes and its length.
     *
     * @return array{CData, CData}
     */
    public static function outBytes(): array
    {
        $ffi = self::ffi();

        return [$ffi->new('uint8_t*'), $ffi->new('size_t')];
    }

    /**
     * Returns a fresh out-parameter for a text and its length.
     *
     * @return array{CData, CData}
     */
    public static function outText(): array
    {
        $ffi = self::ffi();

        return [$ffi->new('char*'), $ffi->new('size_t')];
    }

    /**
     * Copies a block of the library into a PHP string and frees the block.
     */
    public static function take(CData $block, CData $length): string
    {
        try {
            return FFI::isNull($block) ? '' : FFI::string($block, (int) $length->cdata);
        } finally {
            self::ffi()->awz_free($block);
        }
    }

    /**
     * Turns a const char* result into a PHP string. FFI already does that for most builds.
     */
    public static function string(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if ($value instanceof CData) {
            return FFI::isNull($value) ? '' : FFI::string($value);
        }

        return '';
    }

    private static function load(): FFI
    {
        if (!extension_loaded('ffi')) {
            throw new LibraryException('the PHP extension FFI is not loaded. Enable it in php.ini (extension=ffi), or install it in the image (docker-php-ext-install ffi).');
        }
        // Before any call, also for a preloaded scope: variables set while preloading do not reach
        // the request, and the runtime in the library reads them when it first needs culture data.
        Globalization::prepare();
        try {
            $scoped = FFI::scope(self::SCOPE);
        } catch (\FFI\Exception) {
            $scoped = null; // Not preloaded: load the declarations now.
        }
        if ($scoped !== null) {
            self::checkAbi((int) $scoped->awz_abi_version(), 'the preloaded scope ' . self::SCOPE);

            return $scoped;
        }
        $declarations = (string) file_get_contents(self::declarationsFile());
        $failures = [];
        foreach (self::candidates() as $candidate) {
            // One dlopen in the usual case. Only when that fails does the probe below tell a
            // missing library from one of another ABI, which may lack some functions.
            try {
                $ffi = FFI::cdef($declarations, $candidate);
            } catch (\FFI\Exception $error) {
                $version = self::abiVersion($candidate, $failures);
                if ($version === null) {
                    continue;
                }
                self::checkAbi($version, $candidate);
                throw new LibraryException("the library $candidate does not match the package; the package and the library are from different builds: " . $error->getMessage(), 0, $error);
            }
            self::checkAbi((int) $ffi->awz_abi_version(), $candidate);

            return $ffi;
        }

        throw self::notFound($failures);
    }

    /**
     * Returns the first candidate that loads and has the ABI of this package.
     *
     * @throws LibraryException When none loads, or the first one that loads has another ABI.
     */
    private static function firstLoadable(): string
    {
        $failures = [];
        foreach (self::candidates() as $candidate) {
            // The version comes first: a library of another ABI may lack other functions.
            $version = self::abiVersion($candidate, $failures);
            if ($version === null) {
                continue;
            }
            self::checkAbi($version, $candidate);

            return $candidate;
        }

        throw self::notFound($failures);
    }

    /**
     * Returns the ABI version of a library, or null when it does not load.
     *
     * @param list<string> $failures Gets the reason when the library does not load.
     */
    private static function abiVersion(string $candidate, array &$failures): ?int
    {
        try {
            return (int) FFI::cdef('uint32_t awz_abi_version(void);', $candidate)->awz_abi_version();
        } catch (\FFI\Exception $error) {
            $failures[] = "$candidate: " . $error->getMessage();

            return null;
        }
    }

    /**
     * Makes the exception for a library that was not found.
     *
     * @param list<string> $failures Why each place failed.
     */
    private static function notFound(array $failures): LibraryException
    {
        $restricted = ini_get('ffi.enable');
        if ($restricted === 'preload' && PHP_SAPI !== 'cli') {
            return new LibraryException('FFI is limited to preloading (ffi.enable=preload). Set ffi.enable=true, or call Awazira\Pdf\AwaziraPdf::preload() from the opcache.preload script.');
        }

        $rid = Platform::current();
        $install = $rid !== null
            ? 'install the package ' . self::NATIVE_PACKAGE_PREFIX . $rid . ' (composer require ' . self::NATIVE_PACKAGE_PREFIX . $rid . '), or set ' . self::LIBRARY_VARIABLE
            : 'no package exists for this platform; set ' . self::LIBRARY_VARIABLE;

        return new LibraryException('the native library was not found; ' . $install . '. Tried: ' . implode('; ', $failures));
    }

    private static function checkAbi(int $loaded, string $source): void
    {
        if ($loaded !== AwaziraPdf::ABI_VERSION) {
            throw new LibraryException('awazira/pdf expects ABI ' . AwaziraPdf::ABI_VERSION . ", the library $source has ABI $loaded");
        }
    }
}
