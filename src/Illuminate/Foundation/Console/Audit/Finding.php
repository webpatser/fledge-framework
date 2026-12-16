<?php

namespace Illuminate\Foundation\Console\Audit;

use function in_array;

/**
 * An advisory that applies to a checked package.
 */
final readonly class Finding
{
    /**
     * @param  non-empty-list<string>  $identifiers  advisory ID first, then the CVE and the source IDs
     * @param  non-empty-list<string>  $upstreamPackages
     */
    public function __construct(
        public string $package,
        public FindingStatus $status,
        public array $identifiers,
        public array $upstreamPackages,
        public string $title,
        public ?string $cve = null,
        public ?string $severity = null,
        public ?string $fixedIn = null,
        public ?string $link = null,
        public ?string $note = null,
    ) {
    }

    /**
     * Determine if both findings are the same vulnerability, filed under two upstream packages.
     *
     * Only for the framework, where laravel/framework and illuminate/* are the same code.
     * CVE and GHSA IDs are not unique, so findings stay apart when anything else differs.
     */
    public function isSameAs(self $other): bool
    {
        return $this->package === AuditedPackage::FRAMEWORK
            && $other->package === AuditedPackage::FRAMEWORK
            && $this->status === $other->status
            && $this->fixedIn === $other->fixedIn
            && array_intersect($this->upstreamPackages, $other->upstreamPackages) === []
            && ($this->cve === null || $other->cve === null || $this->cve === $other->cve)
            && array_intersect($this->identifiers, $other->identifiers) !== [];
    }

    public function mergedWith(self $other): self
    {
        return new self(
            $this->package,
            $this->status,
            array_values(array_unique([...$this->identifiers, ...$other->identifiers])),
            array_values(array_unique([...$this->upstreamPackages, ...$other->upstreamPackages])),
            $this->title,
            $this->cve ?? $other->cve,
            $this->severity ?? $other->severity,
            $this->fixedIn ?? $other->fixedIn,
            $this->link ?? $other->link,
            $this->note ?? $other->note,
        );
    }

    /**
     * @param  list<string>  $ignore
     */
    public function isIgnoredBy(array $ignore): bool
    {
        $ignore = array_map(strtoupper(...), $ignore);

        return array_any(
            $this->identifiers,
            static fn (string $identifier): bool => in_array(strtoupper($identifier), $ignore, true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'package' => $this->package,
            'status' => $this->status->value,
            'advisory_id' => $this->identifiers[0],
            'identifiers' => $this->identifiers,
            'cve' => $this->cve,
            'severity' => $this->severity,
            'title' => $this->title,
            'upstream_packages' => $this->upstreamPackages,
            'fixed_in' => $this->fixedIn,
            'link' => $this->link,
            'note' => $this->note,
        ];
    }
}
