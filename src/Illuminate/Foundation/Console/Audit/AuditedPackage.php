<?php

namespace Illuminate\Foundation\Console\Audit;

use function sprintf;

/**
 * A Fledge package and the version it is checked as.
 *
 * The release is null when the install is not a tagged release (a dev branch or
 * a path repository). The framework then still has its Application::VERSION.
 */
final readonly class AuditedPackage
{
    public const string FRAMEWORK = 'webpatser/fledge-framework';

    public const string FIBER = 'webpatser/fledge-fiber';

    private const string RELEASE = '/^v?(\d+\.\d+\.\d+)(?:\.\d+)?(-(?!dev)[a-z0-9.-]+)?$/i';

    private function __construct(
        public string $name,
        public string $version,
        public ?string $release,
        public ?string $laravelVersion,
        public ?string $warning = null,
    ) {
    }

    /**
     * Describe an explicitly given release of a package.
     *
     * @throws AuditException
     */
    public static function release(string $name, string $version): self
    {
        if (! self::isRelease($version)) {
            throw new AuditException(sprintf('"%s" is not a released version of %s.', $version, $name));
        }

        return new self($name, $version, $version, $name === self::FRAMEWORK ? self::toLaravelVersion($version) : null);
    }

    /**
     * Describe the installed framework from its Composer version and its Application::VERSION.
     */
    public static function installedFramework(?string $version, string $laravelVersion): self
    {
        if ($version !== null && self::isRelease($version) && self::toLaravelVersion($version) === $laravelVersion) {
            return self::release(self::FRAMEWORK, $version);
        }

        return new self(
            self::FRAMEWORK,
            $version ?? 'unknown',
            null,
            $laravelVersion,
            sprintf(
                '%s is installed as "%s", which is not a tagged release of this code. Checked as Laravel %s (Application::VERSION).',
                self::FRAMEWORK, $version ?? 'unknown', $laravelVersion,
            ),
        );
    }

    /**
     * Describe the installed fledge-fiber from its Composer version.
     */
    public static function installedFiber(?string $version): self
    {
        if ($version !== null && self::isRelease($version)) {
            return self::release(self::FIBER, $version);
        }

        return new self(
            self::FIBER,
            $version ?? 'unknown',
            null,
            null,
            sprintf(
                '%s is installed as "%s", which is not a tagged release. Pass --fiber-version with the release it is based on.',
                self::FIBER, $version ?? 'unknown',
            ),
        );
    }

    public static function isRelease(string $version): bool
    {
        return preg_match(self::RELEASE, $version) === 1;
    }

    /**
     * Map a Fledge version to the Laravel version it is based on: 13.47.0.3 is Laravel 13.47.0.
     */
    public static function toLaravelVersion(string $version): string
    {
        return (string) preg_replace(self::RELEASE, '$1$2', $version);
    }

    /**
     * Determine if the package predates the release with a fix, or null when that cannot be told.
     */
    public function isOlderThan(string $fixedIn): ?bool
    {
        if ($this->release !== null) {
            return version_compare(VersionRange::normalize($this->release), VersionRange::normalize($fixedIn), '<');
        }

        if ($this->laravelVersion === null) {
            return null;
        }

        return match (version_compare(
            VersionRange::normalize($this->laravelVersion),
            VersionRange::normalize(self::toLaravelVersion($fixedIn)),
        )) {
            -1 => true,
            1 => false,
            default => null,
        };
    }
}
