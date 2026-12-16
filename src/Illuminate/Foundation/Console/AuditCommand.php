<?php

namespace Illuminate\Foundation\Console;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\Audit\AdvisoryClient;
use Illuminate\Foundation\Console\Audit\AuditedPackage;
use Illuminate\Foundation\Console\Audit\AuditException;
use Illuminate\Foundation\Console\Audit\Auditor;
use Illuminate\Foundation\Console\Audit\Finding;
use Illuminate\Foundation\Console\Audit\Report;
use Illuminate\Http\Client\Factory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Formatter\OutputFormatter;

use function count;
use function dirname;
use function in_array;
use function is_string;
use function sprintf;

#[AsCommand(name: 'fledge:audit')]
class AuditCommand extends Command
{
    protected $signature = 'fledge:audit
        {--format=table : table or json}
        {--ignore=* : advisory ID or CVE to ignore, repeatable}
        {--framework-version= : check this fledge-framework release instead of the installed one, or "latest"}
        {--fiber-version= : check this fledge-fiber release instead of the installed one, or "latest"}';

    protected $description = 'Check Fledge against the security advisories of Laravel and amphp, which "composer audit" cannot see.';

    protected $help = 'Exit codes: 0 no known vulnerabilities, 1 vulnerabilities found, 2 the check could not be completed.';

    public function handle(): int
    {
        // Not the factory behind the Http facade: its global middleware, options and events belong to the application.
        $client = $this->laravel->bound(AdvisoryClient::class)
            ? $this->laravel->make(AdvisoryClient::class)
            : new AdvisoryClient(new Factory);

        $format = $this->option('format');

        if (! in_array($format, ['table', 'json'], true)) {
            $this->components->error('Format must be "table" or "json".');

            return Report::INCOMPLETE;
        }

        $report = new Report(array_values(array_filter((array) $this->option('ignore'), is_string(...))));

        $auditor = new Auditor($client, [
            AuditedPackage::FRAMEWORK => dirname(__DIR__, 4),
            AuditedPackage::FIBER => InstalledVersions::isInstalled(AuditedPackage::FIBER)
                ? InstalledVersions::getInstallPath(AuditedPackage::FIBER)
                : null,
        ]);

        $auditor->audit($this->packages($client, $report), $report);

        if ($format === 'json') {
            $this->output->writeln(
                json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                $this->output::OUTPUT_RAW,
            );
        } else {
            $this->render($report);
        }

        return $report->exitCode();
    }

    /**
     * @return list<AuditedPackage>
     */
    protected function packages(AdvisoryClient $client, Report $report): array
    {
        $packages = [];

        foreach ([
            AuditedPackage::FRAMEWORK => $this->option('framework-version'),
            AuditedPackage::FIBER => $this->option('fiber-version'),
        ] as $name => $version) {
            try {
                $package = is_string($version)
                    ? AuditedPackage::release($name, $version === 'latest' ? $client->latestRelease($name) : $version)
                    : $this->installedPackage($name);
            } catch (AuditException $e) {
                $report->errors[] = sprintf('%s: %s', $name, $e->getMessage());

                continue;
            }

            if ($package !== null) {
                $packages[] = $package;
            }
        }

        return $packages;
    }

    protected function installedPackage(string $name): ?AuditedPackage
    {
        $version = InstalledVersions::isInstalled($name) ? InstalledVersions::getPrettyVersion($name) : null;

        if ($name === AuditedPackage::FRAMEWORK) {
            return AuditedPackage::installedFramework($version, Application::VERSION);
        }

        return InstalledVersions::isInstalled($name) ? AuditedPackage::installedFiber($version) : null;
    }

    protected function render(Report $report): void
    {
        foreach ($report->packages as $package) {
            $this->components->twoColumnDetail(
                $package['name'].' '.$package['version'],
                $package['checked_as'] === null ? 'no release to compare' : 'checked as '.$package['checked_as'],
            );

            if ($package['unknown_upstream'] !== []) {
                $this->line('  Not known to Packagist: '.implode(', ', $package['unknown_upstream']));
            }
        }

        foreach ($report->warnings as $warning) {
            $this->components->warn($warning);
        }

        $this->renderFindings('Known vulnerabilities', $report->findings);
        $this->renderFindings('Could not be determined for this version', $report->undetermined);

        if ($report->ignored !== []) {
            $this->components->info(sprintf(
                'Ignored: %s.',
                implode(', ', array_map(static fn (Finding $finding): string => $finding->cve ?? $finding->identifiers[0], $report->ignored)),
            ));
        }

        foreach ($report->errors as $error) {
            $this->components->error($error);
        }

        if ($report->findings !== []) {
            $this->components->error(sprintf('Known vulnerabilities found: %d.', count($report->findings)));
        }

        if (! $report->isComplete()) {
            $this->components->error('The check could not be completed, so this result is not a clean one.');
        } elseif ($report->findings === []) {
            $this->components->info('No known vulnerabilities found.');
        }
    }

    /**
     * @param  list<Finding>  $findings
     */
    protected function renderFindings(string $heading, array $findings): void
    {
        if ($findings === []) {
            return;
        }

        $this->newLine();
        $this->line('  '.$heading);

        $this->table(['Severity', 'CVE / advisory', 'Title', 'Fixed in', 'Link'], array_map(
            static fn (Finding $finding): array => array_map(OutputFormatter::escape(...), [
                $finding->severity ?? 'unknown',
                $finding->cve ?? $finding->identifiers[0],
                wordwrap($finding->title.($finding->note === null ? '' : ' ('.$finding->note.')'), 50),
                $finding->fixedIn ?? 'unknown',
                $finding->link ?? '',
            ]),
            $findings,
        ));
    }
}
