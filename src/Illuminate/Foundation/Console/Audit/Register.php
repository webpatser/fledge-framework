<?php

namespace Illuminate\Foundation\Console\Audit;

use function is_array;
use function is_string;
use function sprintf;

/**
 * The contents of a "security-advisories.json" file, keyed by Packagist advisory ID or GHSA ID.
 */
final readonly class Register
{
    /**
     * @param  array<string, RegisterEntry>  $entries
     */
    public function __construct(public array $entries = [])
    {
    }

    /**
     * Parse a register. One invalid entry rejects the whole file: skipping it could hide a finding.
     *
     * @throws AuditException
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);

        if (! is_array($data) || ! is_array($data['advisories'] ?? null)) {
            throw new AuditException('The advisory register is malformed.');
        }

        $entries = [];

        foreach ($data['advisories'] as $id => $entry) {
            $id = Text::clean((string) $id) ?? throw new AuditException('The advisory register has an entry without an ID.');
            $entries[$id] = self::parseEntry($id, $entry);
        }

        return new self($entries);
    }

    /**
     * Find the entries for an advisory: the one with its ID, otherwise all that share a CVE or GHSA ID.
     *
     * Aliases are not unique, so there can be several. They only count within one upstream
     * package: a verdict on one package says nothing about another one with the same CVE.
     *
     * @return list<RegisterEntry>
     */
    public function find(Advisory $advisory): array
    {
        if (isset($this->entries[$advisory->id])) {
            return [$this->entries[$advisory->id]];
        }

        return array_values(array_filter(
            $this->entries,
            static fn (RegisterEntry $entry): bool => $entry->package === $advisory->package && $entry->isAliasOf($advisory),
        ));
    }

    private static function parseEntry(string $id, mixed $entry): RegisterEntry
    {
        $package = is_array($entry) ? Text::clean($entry['package'] ?? null) : null;
        $title = is_array($entry) ? Text::clean($entry['title'] ?? null) : null;
        $status = is_array($entry) && is_string($entry['status'] ?? null)
            ? RegisterStatus::tryFrom($entry['status'])
            : null;

        if (! is_array($entry) || $package === null || $title === null || $status === null) {
            throw new AuditException(sprintf('The advisory register has an invalid entry "%s".', $id));
        }

        $fixedIn = Text::clean($entry['fixed_in'] ?? null);

        if ($status === RegisterStatus::Fixed) {
            if ($fixedIn === null) {
                throw new AuditException(sprintf('The advisory register entry "%s" is fixed without "fixed_in".', $id));
            }

            VersionRange::normalize($fixedIn);
        }

        return new RegisterEntry(
            id: $id,
            package: $package,
            title: $title,
            status: $status,
            cve: Text::clean($entry['cve'] ?? null),
            ghsa: Text::clean($entry['ghsa'] ?? null),
            fixedIn: $fixedIn,
            note: Text::clean($entry['note'] ?? null),
        );
    }
}
