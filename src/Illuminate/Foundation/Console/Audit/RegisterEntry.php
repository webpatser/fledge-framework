<?php

namespace Illuminate\Foundation\Console\Audit;

/**
 * Our own verdict on one upstream advisory.
 */
final readonly class RegisterEntry
{
    /**
     * @param  string  $id  the Packagist advisory ID, or the GHSA ID when Packagist had none
     */
    public function __construct(
        public string $id,
        public string $package,
        public string $title,
        public RegisterStatus $status,
        public ?string $cve = null,
        public ?string $ghsa = null,
        public ?string $fixedIn = null,
        public ?string $note = null,
    ) {
    }

    /**
     * Determine if the advisory has another ID but shares a CVE or GHSA ID with this entry.
     *
     * Two different CVEs are never the same: Packagist's source IDs are not always right.
     */
    public function isAliasOf(Advisory $advisory): bool
    {
        if ($this->cve !== null && $advisory->cve !== null && strcasecmp($this->cve, $advisory->cve) !== 0) {
            return false;
        }

        return array_uintersect(
            array_filter([$this->id, $this->cve, $this->ghsa]),
            $advisory->identifiers(),
            strcasecmp(...),
        ) !== [];
    }
}
