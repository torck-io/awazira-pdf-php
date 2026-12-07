<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * The licence in use, as awz_license_status reports it. Use it for a health check.
 */
final class LicenseStatus
{
    /**
     * @param bool $valid Whether a valid licence is in use.
     * @param string $kind The licence kind, such as "none" or "commercial".
     * @param string|null $source Where the licence came from: "code", "environment", "file",
     *     "replacement" or null.
     * @param string|null $licensee The licensee, when a licence is in use.
     * @param list<string> $features The locked features the licence enables.
     * @param string|null $updatesUntil The last release date the licence covers, as ISO 8601 text.
     * @param string|null $problem Why the licence is not valid, or a warning about the set-up, or
     *     null when there is neither. A warning does not make the licence invalid, so check
     *     $valid, not $problem.
     * @param string $summary A description of the status, such as "Licensed to Example Corp",
     *     followed by the problem if there is one.
     * @param string $json The whole status as JSON, with every key of the library, such as
     *     "prerelease_build" (true when this build is a prerelease).
     * @param string|null $appId The app id an OEM licence names, or null.
     * @param list<string> $deliveredReleases The release lines a replacement licence lists, or an
     *     empty list.
     * @param list<array{kind: string, value: string}> $appIdentities The signed applications the
     *     licence is bound to, each with its kind (such as "apple-app") and value, or an empty list.
     * @param list<string> $previewEntitlements The preview entitlement ids a prerelease licence
     *     names, or an empty list.
     * @param list<string> $previewSeries The preview series a prerelease licence names, such as
     *     "2.1-preview", or an empty list.
     * @param bool $prereleaseBuild Whether the native library is a prerelease build.
     * @param string|null $buildPreviewEntitlement The preview entitlement id of a prerelease
     *     build, or null in a stable build.
     * @param string|null $buildPreviewSeries The preview series of a prerelease build, or null.
     * @param string|null $buildPreviewSecurityUntil The last day of security support of a
     *     prerelease build, as ISO 8601 text, or null.
     */
    public function __construct(
        public readonly bool $valid,
        public readonly string $kind,
        public readonly ?string $source,
        public readonly ?string $licensee,
        public readonly array $features,
        public readonly ?string $updatesUntil,
        public readonly ?string $problem,
        public readonly string $summary,
        public readonly string $json,
        public readonly ?string $appId = null,
        public readonly array $deliveredReleases = [],
        public readonly array $appIdentities = [],
        public readonly array $previewEntitlements = [],
        public readonly array $previewSeries = [],
        public readonly bool $prereleaseBuild = false,
        public readonly ?string $buildPreviewEntitlement = null,
        public readonly ?string $buildPreviewSeries = null,
        public readonly ?string $buildPreviewSecurityUntil = null,
    ) {
    }

    /**
     * Reads the JSON of awz_license_status.
     *
     * @param string $json The status as JSON.
     * @throws \JsonException When the text is not JSON.
     */
    public static function fromJson(string $json): self
    {
        /** @var array<string, mixed> $status */
        $status = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        $text = static fn (string $key): ?string => isset($status[$key]) && is_scalar($status[$key]) ? (string) $status[$key] : null;
        $list = static fn (string $key): array => is_array($status[$key] ?? null)
            ? array_values(array_map('strval', array_filter($status[$key], 'is_scalar')))
            : [];

        return new self(
            (bool) ($status['valid'] ?? false),
            $text('kind') ?? 'none',
            $text('source'),
            $text('licensee'),
            $list('features'),
            $text('updates_until'),
            $text('problem'),
            $text('summary') ?? '',
            $json,
            $text('app_id'),
            $list('delivered_releases'),
            self::identities($status['app_identities'] ?? null),
            $list('preview_entitlements'),
            $list('preview_series'),
            ($status['prerelease_build'] ?? false) === true,
            $text('build_preview_entitlement'),
            $text('build_preview_series'),
            $text('build_preview_security_until'),
        );
    }

    /**
     * Reads the app_identities key of the status.
     *
     * @param mixed $value The value of the key.
     * @return list<array{kind: string, value: string}>
     */
    private static function identities(mixed $value): array
    {
        $identities = [];
        foreach ((is_array($value) ? $value : []) as $identity) {
            if (is_array($identity) && is_string($identity['kind'] ?? null) && is_string($identity['value'] ?? null)) {
                $identities[] = ['kind' => $identity['kind'], 'value' => $identity['value']];
            }
        }

        return $identities;
    }

    /**
     * Returns the whole status as an array, with every key of the library.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        /** @var array<string, mixed> */
        return json_decode($this->json, true, 16, JSON_THROW_ON_ERROR);
    }
}
