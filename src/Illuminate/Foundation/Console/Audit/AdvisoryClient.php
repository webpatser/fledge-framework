<?php

namespace Illuminate\Foundation\Console\Audit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Throwable;

use function is_array;
use function is_string;
use function sprintf;

/**
 * Reads public data from Packagist and GitHub. Requests carry nothing but public package names.
 *
 * Give it a Factory of its own. The one behind the Http facade can carry global middleware
 * and options of the application, such as an Authorization header.
 */
final readonly class AdvisoryClient
{
    public const string ADVISORIES_URL = 'https://packagist.org/api/security-advisories/';

    public const string METADATA_URL = 'https://repo.packagist.org/p2/%s.json';

    /** "HEAD" is the default branch of the repository. */
    public const string REGISTER_URL = 'https://raw.githubusercontent.com/%s/HEAD/security-advisories.json';

    public function __construct(private Factory $http)
    {
    }

    /**
     * Get all advisories for the given packages, keyed by advisory ID.
     *
     * Packagist answers with an empty list for a package without advisories and leaves
     * out a package it does not know, so the second list holds what was not checked.
     *
     * @param  list<string>  $packages
     * @return array{array<string, Advisory>, list<string>}
     *
     * @throws AuditException
     */
    public function advisories(array $packages): array
    {
        $payload = json_decode($this->get(self::ADVISORIES_URL, ['packages' => $packages]), true);

        if (! is_array($payload) || ! is_array($payload['advisories'] ?? null)) {
            throw new AuditException('Packagist returned a malformed advisory list.');
        }

        $advisories = [];

        foreach ($payload['advisories'] as $list) {
            if (! is_array($list)) {
                throw new AuditException('Packagist returned a malformed advisory list.');
            }

            foreach ($list as $item) {
                $advisory = Advisory::fromPayload($item);
                $advisories[$advisory->id] = $advisory;
            }
        }

        return [$advisories, array_values(array_diff($packages, array_keys($payload['advisories'])))];
    }

    /**
     * Get the highest stable release of a package.
     *
     * @throws AuditException
     */
    public function latestRelease(string $package): string
    {
        $payload = json_decode($this->get(sprintf(self::METADATA_URL, $package)), true);
        $releases = is_array($payload) && is_array($payload['packages'] ?? null) ? $payload['packages'][$package] ?? null : null;
        $latest = null;

        foreach (is_array($releases) ? $releases : [] as $release) {
            $version = is_array($release) ? $release['version'] ?? null : null;

            if (is_string($version) && AuditedPackage::isRelease($version) && ! str_contains($version, '-')
                && ($latest === null || version_compare(ltrim($version, 'v'), ltrim($latest, 'v'), '>'))) {
                $latest = $version;
            }
        }

        return $latest ?? throw new AuditException(sprintf('Packagist lists no release of %s.', $package));
    }

    /**
     * Get the current register from the default branch of a package's repository.
     *
     * @throws AuditException
     */
    public function register(string $package): Register
    {
        return Register::fromJson($this->get(sprintf(self::REGISTER_URL, $package)));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function get(string $url, array $query = []): string
    {
        try {
            $response = $this->http
                ->withUserAgent('fledge-audit')
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->retry([500, 2000], when: static fn (Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && ($e->response->serverError() || $e->response->tooManyRequests())))
                ->get($url, $query);
        } catch (RequestException $e) {
            throw new AuditException(sprintf('HTTP %d from %s.', $e->response->status(), $url), previous: $e);
        } catch (Throwable $e) {
            throw new AuditException(sprintf('Could not reach %s: %s', $url, $e->getMessage()), previous: $e);
        }

        if (! $response->ok()) {
            throw new AuditException(sprintf('HTTP %d from %s.', $response->status(), $url));
        }

        return $response->body();
    }
}
