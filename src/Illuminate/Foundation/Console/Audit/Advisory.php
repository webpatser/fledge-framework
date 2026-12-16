<?php

namespace Illuminate\Foundation\Console\Audit;

use function is_array;
use function sprintf;

/**
 * A security advisory as published by the Packagist API.
 */
final readonly class Advisory
{
    /**
     * @param  list<string>  $remoteIds
     */
    public function __construct(
        public string $id,
        public string $package,
        public string $title,
        public string $affectedVersions,
        public ?string $cve = null,
        public ?string $severity = null,
        public ?string $link = null,
        public array $remoteIds = [],
    ) {
    }

    /**
     * @throws AuditException
     */
    public static function fromPayload(mixed $payload): self
    {
        if (! is_array($payload)) {
            throw new AuditException('Packagist returned a malformed advisory.');
        }

        $remoteIds = [];

        foreach (is_array($payload['sources'] ?? null) ? $payload['sources'] : [] as $source) {
            if (is_array($source) && ($remoteId = self::text($source, 'remoteId')) !== null) {
                $remoteIds[] = $remoteId;
            }
        }

        return new self(
            id: self::required($payload, 'advisoryId'),
            package: self::required($payload, 'packageName'),
            title: self::text($payload, 'title') ?? 'Untitled advisory',
            affectedVersions: self::required($payload, 'affectedVersions'),
            cve: self::text($payload, 'cve'),
            severity: self::text($payload, 'severity'),
            link: self::text($payload, 'link'),
            remoteIds: $remoteIds,
        );
    }

    /**
     * Get every ID the advisory is known by, its own ID first.
     *
     * @return non-empty-list<string>
     */
    public function identifiers(): array
    {
        $identifiers = [$this->id];

        if ($this->cve !== null) {
            $identifiers[] = $this->cve;
        }

        if (preg_match('/GHSA(?:-[a-z0-9]{4}){3}/i', $this->link ?? '', $matches) === 1) {
            $identifiers[] = $matches[0];
        }

        return array_values(array_unique([...$identifiers, ...$this->remoteIds]));
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private static function required(array $payload, string $key): string
    {
        return self::text($payload, $key)
            ?? throw new AuditException(sprintf('Packagist returned an advisory without "%s".', $key));
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private static function text(array $payload, string $key): ?string
    {
        return Text::clean($payload[$key] ?? null);
    }
}
