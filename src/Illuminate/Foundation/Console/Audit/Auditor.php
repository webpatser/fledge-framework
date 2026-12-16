<?php

namespace Illuminate\Foundation\Console\Audit;

use Throwable;

use function is_array;
use function sprintf;

/**
 * Checks Fledge packages against the advisories of the upstream packages their code comes from.
 *
 * The framework follows Laravel's version numbers, so Packagist's ranges apply to it
 * directly and its register only holds exceptions. fledge-fiber has its own numbers:
 * only its register can tell, and an advisory the register does not list is a finding.
 */
final readonly class Auditor
{
    /**
     * Packages that Packagist's advisory API leaves out of its answer, also when it is complete.
     *
     * Any other package that is missing means that it was not checked.
     *
     * @var list<string>
     */
    private const array NOT_IN_ADVISORY_API = ['illuminate/concurrency'];

    /**
     * The packages fledge-fiber was ported from, see UPSTREAM.md in that repository.
     *
     * @var list<string>
     */
    private const array FIBER_UPSTREAM = [
        'amphp/amp',
        'amphp/byte-stream',
        'amphp/cache',
        'amphp/dns',
        'amphp/file',
        'amphp/hpack',
        'amphp/http',
        'amphp/http-client',
        'amphp/http-server',
        'amphp/http-server-form-parser',
        'amphp/http-server-router',
        'amphp/http-server-session',
        'amphp/http-server-static-content',
        'amphp/mysql',
        'amphp/parallel',
        'amphp/parser',
        'amphp/pipeline',
        'amphp/postgres',
        'amphp/process',
        'amphp/redis',
        'amphp/serialization',
        'amphp/socket',
        'amphp/sql',
        'amphp/sql-common',
        'amphp/sync',
        'amphp/websocket',
        'amphp/websocket-client',
        'amphp/websocket-server',
    ];

    /**
     * @param  array<string, string|null>  $paths  install path per package name
     */
    public function __construct(private AdvisoryClient $client, private array $paths)
    {
    }

    /**
     * @param  list<AuditedPackage>  $packages
     */
    public function audit(array $packages, Report $report): void
    {
        foreach ($packages as $package) {
            try {
                $this->auditPackage($package, $report);
            } catch (Throwable $e) {
                $report->errors[] = sprintf('%s: %s', $package->name, $e->getMessage());
            }
        }
    }

    private function auditPackage(AuditedPackage $package, Report $report): void
    {
        if ($package->warning !== null) {
            $report->warnings[] = $package->warning;
        }

        [$register, $source] = $this->register($package, $report);

        [$advisories, $unknown] = $this->client->advisories($this->upstreamPackages($package, $register));

        $report->packages[] = [
            'name' => $package->name,
            'version' => $package->version,
            'checked_as' => $package->laravelVersion === null ? $package->release : 'Laravel '.$package->laravelVersion,
            'register' => $source,
            'unknown_upstream' => $unknown,
        ];

        // The errors below do not stop the audit, so findings in the rest of the answer still show.
        if (($missing = array_diff($unknown, self::NOT_IN_ADVISORY_API)) !== []) {
            $report->errors[] = sprintf('%s: Packagist gave no answer for %s.', $package->name, implode(', ', $missing));
        }

        // Laravel has published advisories, so a list without any is a broken answer, not a clean one.
        if ($package->name === AuditedPackage::FRAMEWORK
            && ! array_any($advisories, static fn (Advisory $advisory): bool => $advisory->package === 'laravel/framework')) {
            $report->errors[] = sprintf('%s: Packagist returned no advisories for laravel/framework at all.', $package->name);
        }

        $unmatched = $register->entries;

        foreach ($advisories as $advisory) {
            $entry = $this->mostSevere($package, $register->find($advisory));

            // Only the entry that was used is done. Others with the same alias are still evaluated.
            if ($entry !== null) {
                unset($unmatched[$entry->id]);
            }

            try {
                $finding = $this->evaluate($package, $advisory, $entry);
            } catch (AuditException $e) {
                $report->errors[] = sprintf('%s: %s: %s', $package->name, $advisory->id, $e->getMessage());

                continue;
            }

            if ($finding !== null) {
                $report->add($finding);
            }
        }

        // Entries that are not in the answer still count. With a GHSA ID that is expected, Packagist
        // never had them. A Packagist ID was there once, so without it the answer is not trusted.
        foreach ($unmatched as $entry) {
            if (str_starts_with($entry->id, 'PKSA-')) {
                $report->errors[] = sprintf(
                    '%s: %s (%s) is in the register but not in the answer of Packagist. The advisory may be withdrawn, or the answer is incomplete.',
                    $package->name, $entry->id, $entry->package,
                );
            }

            $advisory = new Advisory(
                $entry->id, $entry->package, $entry->title, '*', $entry->cve,
                remoteIds: $entry->ghsa === null ? [] : [$entry->ghsa],
            );

            if (($finding = $this->evaluate($package, $advisory, $entry)) !== null) {
                $report->add($finding);
            }
        }
    }

    private function evaluate(AuditedPackage $package, Advisory $advisory, ?RegisterEntry $entry): ?Finding
    {
        if ($entry !== null) {
            $status = $this->verdict($package, $entry);
            $fixedIn = $entry->fixedIn === null ? null : 'Fledge '.ltrim($entry->fixedIn, 'v');

            return $status === null ? null : $this->finding($package, $advisory, $status, $fixedIn, $entry->note);
        }

        if ($package->laravelVersion === null) {
            return $this->finding($package, $advisory, FindingStatus::Untriaged, null, 'Not assessed for fledge-fiber yet.');
        }

        $range = new VersionRange($advisory->affectedVersions);

        if (! $range->contains($package->laravelVersion)) {
            return null;
        }

        $fixedIn = $range->fixedAfter($package->laravelVersion);

        return $this->finding($package, $advisory, FindingStatus::Affected, $fixedIn === null ? null : 'Laravel '.$fixedIn);
    }

    private function verdict(AuditedPackage $package, RegisterEntry $entry): ?FindingStatus
    {
        return match ($entry->status) {
            RegisterStatus::NotAffected => null,
            RegisterStatus::Affected => FindingStatus::Affected,
            RegisterStatus::Fixed => match ($package->isOlderThan((string) $entry->fixedIn)) {
                true => FindingStatus::Affected,
                false => null,
                null => FindingStatus::Undetermined,
            },
        };
    }

    /**
     * Get the entry with the worst outcome for the package.
     *
     * @param  list<RegisterEntry>  $entries
     */
    private function mostSevere(AuditedPackage $package, array $entries): ?RegisterEntry
    {
        $rank = fn (RegisterEntry $entry): int => match ($this->verdict($package, $entry)) {
            FindingStatus::Affected => 2,
            FindingStatus::Undetermined => 1,
            default => 0,
        };

        usort($entries, static fn (RegisterEntry $a, RegisterEntry $b): int => $rank($b) <=> $rank($a));

        return $entries[0] ?? null;
    }

    private function finding(AuditedPackage $package, Advisory $advisory, FindingStatus $status, ?string $fixedIn, ?string $note = null): Finding
    {
        return new Finding(
            package: $package->name,
            status: $status,
            identifiers: $advisory->identifiers(),
            upstreamPackages: [$advisory->package],
            title: $advisory->title,
            cve: $advisory->cve,
            severity: $advisory->severity,
            fixedIn: $fixedIn,
            link: $advisory->link,
            note: $note,
        );
    }

    /**
     * Get the current register, or the one that came with the installed release.
     *
     * @return array{Register, string}
     */
    private function register(AuditedPackage $package, Report $report): array
    {
        try {
            return [$this->client->register($package->name), 'remote'];
        } catch (AuditException $remote) {
            $path = $this->paths[$package->name] ?? null;
            $file = $path === null ? null : $path.'/security-advisories.json';

            if ($file === null || ! is_file($file)) {
                throw new AuditException(sprintf(
                    'No advisory register available. %s There is no bundled register either.', $remote->getMessage(),
                ), previous: $remote);
            }

            $register = Register::fromJson((string) file_get_contents($file));

            $report->warnings[] = sprintf(
                '%s: using the bundled advisory register, which may be outdated. %s', $package->name, $remote->getMessage(),
            );

            return [$register, 'bundled'];
        }
    }

    /**
     * @return list<string>
     */
    private function upstreamPackages(AuditedPackage $package, Register $register): array
    {
        $packages = $package->name === AuditedPackage::FRAMEWORK ? $this->replacedPackages() : self::FIBER_UPSTREAM;

        foreach ($register->entries as $entry) {
            $packages[] = $entry->package;
        }

        return array_values(array_unique($packages));
    }

    /**
     * Get the Laravel packages that the framework replaces, from its own composer.json.
     *
     * @return list<string>
     */
    private function replacedPackages(): array
    {
        $file = ($this->paths[AuditedPackage::FRAMEWORK] ?? '').'/composer.json';
        $composer = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $replace = is_array($composer) && is_array($composer['replace'] ?? null) ? $composer['replace'] : [];

        $packages = array_values(array_filter(
            array_map(strval(...), array_keys($replace)),
            static fn (string $name): bool => $name === 'laravel/framework' || str_starts_with($name, 'illuminate/'),
        ));

        return $packages === []
            ? throw new AuditException(sprintf('Could not read the replaced packages from %s.', $file))
            : $packages;
    }
}
