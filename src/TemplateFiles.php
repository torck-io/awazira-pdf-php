<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\InvalidArgumentException;
use Awazira\Pdf\Internal\Native;
use Awazira\Pdf\Internal\Options;
use FFI\CData;

/**
 * Where a template reads its includes, images and style sheets.
 *
 * The defaults read files under the working directory of the process. They refuse absolute paths,
 * paths outside that folder and URLs. Data URIs always work.
 */
final class TemplateFiles
{
    /**
     * @param string|null $basePath The folder that relative paths start from; null for the working directory.
     * @param bool $filesOff Reads no files: only data URIs, and URLs with $allowUrls.
     * @param bool $allowAbsolutePaths Reads absolute paths and file: URIs too.
     * @param bool $allowOutsideBasePath Reads relative paths that lead out of the base path, such as ../shared/logo.png.
     * @param bool $allowUrls Loads https:// URLs. Without $allowedBaseUrls every https:// URL loads.
     * @param bool $allowHttp Loads http:// URLs too. It needs $allowUrls.
     * @param list<string> $allowedBaseUrls The URLs that references must start with, such as https://cdn.example.com/assets/.
     * @param int|null $maxDataUriBytes The largest decoded data URI in bytes; null for 16 MiB. 0 refuses data URIs that hold data.
     * @param array<string, string> $resources Files held in memory: the bytes by the reference a template uses, such as
     *     "img/logo.png" or "parts/footer.axt". A template looks a reference up here before it reads a file, also with $filesOff.
     * @param array<string, string> $resourceTypes The media types of $resources by reference, such as "image/png"; a
     *     reference without one takes the type of its extension.
     * @param string|null $translations The translations of the t:key keys as JSON: each culture, such as "de" or "de-AT",
     *     holds an object of namespaces, and each namespace holds the content of a locales file. Null for none.
     */
    public function __construct(
        public readonly ?string $basePath = null,
        public readonly bool $filesOff = false,
        public readonly bool $allowAbsolutePaths = false,
        public readonly bool $allowOutsideBasePath = false,
        public readonly bool $allowUrls = false,
        public readonly bool $allowHttp = false,
        public readonly array $allowedBaseUrls = [],
        public readonly ?int $maxDataUriBytes = null,
        public readonly array $resources = [],
        public readonly array $resourceTypes = [],
        public readonly ?string $translations = null,
    ) {
    }

    /**
     * Fills an awz_template_options struct.
     *
     * @internal
     * @param list<CData> $keep Holds the C strings until the call ends.
     * @throws InvalidArgumentException When a value is not valid.
     */
    public function struct(array &$keep): CData
    {
        foreach ($this->allowedBaseUrls as $url) {
            if (!is_string($url) || strpbrk($url, "\r\n") !== false) {
                throw Native::invalidArgument('an allowed base URL must be a text without a line break');
            }
        }
        if ($this->maxDataUriBytes !== null && $this->maxDataUriBytes < 0) {
            throw Native::invalidArgument('the data URI limit may not be negative');
        }
        $resources = $this->resources();

        return Options::struct('awz_template_options', 'AWZ_TEMPLATE_SET_', [
            'files_off' => $this->filesOff,
            'base_path' => $this->basePath,
            'allow_absolute_paths' => $this->allowAbsolutePaths,
            'allow_outside_base_path' => $this->allowOutsideBasePath,
            'allow_urls' => $this->allowUrls,
            'allow_http' => $this->allowHttp,
            'allowed_base_urls' => $this->allowedBaseUrls === [] ? null : implode("\n", $this->allowedBaseUrls),
            'max_data_uri_bytes' => $this->maxDataUriBytes,
            'translations' => $this->translations,
            'resources' => $resources === null ? null : $resources($keep),
            'resource_count' => $this->resources === [] ? null : count($this->resources),
        ], $keep);
    }

    /**
     * Returns a function that fills the awz_template_resource array, or null for no files.
     *
     * @return (callable(list<CData>): CData)|null
     * @throws InvalidArgumentException When a reference or a file is not a text.
     */
    private function resources(): ?callable
    {
        if ($this->resources === []) {
            return null;
        }
        foreach ($this->resources as $reference => $data) {
            if (!is_string($data)) {
                throw Native::invalidArgument("the resource '$reference' must hold its bytes as a string");
            }
        }

        return function (array &$keep): CData {
            $ffi = Native::ffi();
            $count = count($this->resources);
            $entries = $ffi->new("awz_template_resource[$count]");
            $index = 0;
            foreach ($this->resources as $reference => $data) {
                $reference = (string) $reference;
                $type = $this->resourceTypes[$reference] ?? null;
                // An empty reference stays NULL, so the library names the entry that has none.
                $entries[$index++] = Options::struct('awz_template_resource', null, [
                    'reference' => $reference === '' ? null : $reference,
                    'data' => $data === '' ? null : Options::buffer($data, $keep),
                    'length' => strlen($data),
                    'media_type' => $type,
                ], $keep);
            }
            $keep[] = $entries;

            return $ffi->cast('awz_template_resource*', \FFI::addr($entries));
        };
    }
}
