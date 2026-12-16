<?php

namespace Illuminate\Foundation\Console\Audit;

use function count;
use function in_array;
use function sprintf;

/**
 * Matches versions against the "affectedVersions" ranges of Packagist advisories.
 *
 * Follows composer/semver, which is not a runtime dependency of the framework:
 * "|" or "||" means or, a comma or a space means and, and the bounds of "<" and
 * ">=" include the pre-releases of their version ("<13.5.0" excludes 13.5.0-RC1).
 * Any other syntax is rejected, so an unknown range is never taken for "no match".
 */
final readonly class VersionRange
{
    private const string MODIFIER = '[._-]?(?:(stable|beta|b|rc|alpha|a|patch|pl|p)((?:[.-]?\d+)*+)?)?([.-]?dev)?';

    /**
     * @var non-empty-list<list<array{operator: string, version: string, bound: string}>>
     */
    private array $branches;

    public function __construct(private string $range)
    {
        $branches = [];

        foreach (preg_split('/\s*\|\|?\s*/', trim($range)) ?: [''] as $branch) {
            $branches[] = $this->parseBranch($branch);
        }

        $this->branches = $branches;
    }

    /**
     * Determine if the version lies in the range.
     */
    public function contains(string $version): bool
    {
        return $this->matchingBranch(self::normalize($version)) !== null;
    }

    /**
     * Describe the first version after the given affected version that is outside the range.
     */
    public function fixedAfter(string $version): ?string
    {
        $current = self::normalize($version);
        $fixed = null;

        // The end of one branch can be the start of the next: ">=12,<13.0.0|>=13.0.0,<13.10.0".
        while (($branch = $this->matchingBranch($current)) !== null) {
            $upper = null;

            foreach ($branch as $comparator) {
                if (in_array($comparator['operator'], ['<', '<='], true)
                    && ($upper === null || version_compare($comparator['bound'], $upper['bound'], '<'))) {
                    $upper = $comparator;
                }
            }

            if ($upper === null) {
                return null;
            }

            if ($upper['operator'] === '<=') {
                return 'after '.$upper['version'];
            }

            $fixed = $upper['version'];
            $current = self::normalize($fixed);
        }

        return $fixed;
    }

    /**
     * Normalize a version the way Composer does, so version_compare() orders it correctly.
     *
     * @throws AuditException
     */
    public static function normalize(string $version): string
    {
        $pattern = '/^v?(\d{1,5}(?:\.\d+){0,3})'.self::MODIFIER.'$/i';

        if (preg_match($pattern, trim($version), $matches) !== 1) {
            throw new AuditException(sprintf('Unsupported version "%s".', $version));
        }

        $segments = explode('.', $matches[1]);
        $normalized = implode('.', [...$segments, ...array_fill(0, 4 - count($segments), '0')]);

        $stability = match (strtolower($matches[2] ?? '')) {
            '', 'stable' => '',
            'a', 'alpha' => 'alpha',
            'b', 'beta' => 'beta',
            'rc' => 'RC',
            default => 'patch',
        };

        if ($stability !== '') {
            $normalized .= '-'.$stability.ltrim($matches[3] ?? '', '.-');
        }

        return ($matches[4] ?? '') === '' ? $normalized : $normalized.'-dev';
    }

    /**
     * @return list<array{operator: string, version: string, bound: string}>
     */
    private function parseBranch(string $branch): array
    {
        $branch = (string) preg_replace('/(<>|!=|[<>=]=?)\s+/', '$1', $branch);
        $comparators = [];

        foreach (preg_split('/\s*,\s*|\s+/', $branch) ?: [''] as $comparator) {
            if ($comparator === '*') {
                continue;
            }

            if (preg_match('/^(<>|!=|==|<=|>=|<|>|=)?(v?\d.*)$/i', $comparator, $matches) !== 1) {
                throw new AuditException(sprintf('Unsupported version range "%s".', $this->range));
            }

            $operator = match ($matches[1]) {
                '', '==' => '=',
                '<>' => '!=',
                default => $matches[1],
            };

            $bound = self::normalize($matches[2]);

            if (in_array($operator, ['<', '>='], true)
                && preg_match('/-'.self::MODIFIER.'$/i', $matches[2]) !== 1) {
                $bound .= '-dev';
            }

            $comparators[] = ['operator' => $operator, 'version' => $matches[2], 'bound' => $bound];
        }

        return $comparators;
    }

    /**
     * @return list<array{operator: string, version: string, bound: string}>|null
     */
    private function matchingBranch(string $normalizedVersion): ?array
    {
        return array_find($this->branches, static fn (array $branch): bool => array_all(
            $branch,
            static fn (array $comparator): bool => match ($comparator['operator']) {
                '<' => version_compare($normalizedVersion, $comparator['bound'], '<'),
                '<=' => version_compare($normalizedVersion, $comparator['bound'], '<='),
                '>' => version_compare($normalizedVersion, $comparator['bound'], '>'),
                '>=' => version_compare($normalizedVersion, $comparator['bound'], '>='),
                '!=' => version_compare($normalizedVersion, $comparator['bound'], '!='),
                default => version_compare($normalizedVersion, $comparator['bound'], '=='),
            },
        ));
    }
}
