<?php

namespace Illuminate\Tests\Foundation\Console\Audit;

use Illuminate\Foundation\Console\Audit\AuditedPackage;
use Illuminate\Foundation\Console\Audit\AuditException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AuditedPackageTest extends TestCase
{
    #[DataProvider('mappedVersions')]
    public function testItMapsFledgeVersionsToLaravelVersions(string $fledge, string $laravel): void
    {
        $this->assertSame($laravel, AuditedPackage::release(AuditedPackage::FRAMEWORK, $fledge)->laravelVersion);
    }

    public static function mappedVersions(): iterable
    {
        yield ['v13.47.0.3', '13.47.0'];
        yield ['13.47.2.12', '13.47.2'];
        yield ['13.47.0', '13.47.0'];
        yield ['14.0.0.1-beta1', '14.0.0-beta1'];
    }

    #[DataProvider('unreleasedVersions')]
    public function testItRejectsVersionsThatAreNotReleases(string $version): void
    {
        $this->expectException(AuditException::class);

        AuditedPackage::release(AuditedPackage::FRAMEWORK, $version);
    }

    public static function unreleasedVersions(): iterable
    {
        yield ['dev-fledge-13'];
        yield ['13.x-dev'];
        yield ['13.47.0-dev'];
        yield ['1.0.0+no-version-set'];
        yield ['13.47'];
        yield [''];
    }

    public function testTheInstalledFrameworkReleaseIsUsedWhenItMatchesTheCode(): void
    {
        $package = AuditedPackage::installedFramework('v13.47.0.3', '13.47.0');

        $this->assertSame('v13.47.0.3', $package->release);
        $this->assertNull($package->warning);
    }

    #[DataProvider('untrustworthyFrameworkVersions')]
    public function testTheApplicationVersionIsUsedWhenTheInstalledVersionSaysNothing(?string $version): void
    {
        $package = AuditedPackage::installedFramework($version, '13.43.0');

        $this->assertNull($package->release);
        $this->assertSame('13.43.0', $package->laravelVersion);
        $this->assertStringContainsString('Checked as Laravel 13.43.0', (string) $package->warning);
    }

    public static function untrustworthyFrameworkVersions(): iterable
    {
        yield 'branch' => ['dev-fledge-13'];
        yield 'path repository pinned to another version' => ['13.47.0.3'];
        yield 'no version' => [null];
    }

    public function testItComparesReleasesOnAllFourSegments(): void
    {
        $package = AuditedPackage::installedFiber('v13.47.0.1');

        $this->assertTrue($package->isOlderThan('13.47.0.2'));
        $this->assertFalse($package->isOlderThan('13.47.0.1'));
        $this->assertFalse($package->isOlderThan('13.9.0.5'));
    }

    public function testADevInstallIsOnlyComparedWhenTheLaravelVersionDecides(): void
    {
        $framework = AuditedPackage::installedFramework('dev-fledge-13', '13.47.0');

        $this->assertTrue($framework->isOlderThan('13.48.0.1'));
        $this->assertFalse($framework->isOlderThan('13.46.0.3'));
        $this->assertNull($framework->isOlderThan('13.47.0.2'));
        $this->assertNull(AuditedPackage::installedFiber('dev-main')->isOlderThan('13.46.0.3'));
    }
}
