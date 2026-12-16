<?php

namespace Illuminate\Tests\Foundation\Console\Audit;

use Composer\Semver\Semver;
use Illuminate\Foundation\Console\Audit\AuditException;
use Illuminate\Foundation\Console\Audit\VersionRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function sprintf;

class VersionRangeTest extends TestCase
{
    #[DataProvider('ranges')]
    public function testItMatchesExactly(string $range, string $version, bool $expected): void
    {
        $this->assertSame($expected, (new VersionRange($range))->contains($version));
    }

    public static function ranges(): iterable
    {
        yield 'lower bound is included' => ['>=13.0.0,<13.46.0', '13.0.0', true];
        yield 'last version below the upper bound' => ['>=13.0.0,<13.46.0', '13.45.99', true];
        yield 'upper bound is excluded' => ['>=13.0.0,<13.46.0', '13.46.0', false];
        yield 'below the lower bound' => ['>=13.0.0,<13.46.0', '12.99.0', false];
        yield 'segments compare as numbers' => ['<13.10.0', '13.9.0', true];
        yield 'exclusive lower bound' => ['>13.19.0,<13.45.0', '13.19.0', false];
        yield 'above an exclusive lower bound' => ['>13.19.0,<13.45.0', '13.19.1', true];
        yield 'inclusive upper bound' => ['>=5.5.0,<=5.5.44', '5.5.44', true];
        yield 'above an inclusive upper bound' => ['>=5.5.0,<=5.5.44', '5.5.45', false];
        yield 'first branch of an or' => ['>=13.0.0,<13.46.0|<12.77.0', '13.1.0', true];
        yield 'second branch of an or' => ['>=13.0.0,<13.46.0|<12.77.0', '12.76.9', true];
        yield 'between the branches of an or' => ['>=13.0.0,<13.46.0|<12.77.0', '12.77.0', false];
        yield 'double pipe with spaces' => ['<12.77.0 || >=13.0.0,<13.46.0', '13.1.0', true];
        yield 'space as and' => ['>=2.0.0 <=2.0.4|<=1.0.3', '2.0.5', false];
        yield 'space after the operator' => ['>= 2.0.0, < 2.0.4', '2.0.3', true];
        yield 'short bounds' => ['>=4,<4.4', '4.3.9', true];
        yield 'bare version' => ['13.5.0', '13.5.0', true];
        yield 'equals another version' => ['=13.5.0', '13.5.1', false];
        yield 'not equal' => ['>=13.0.0,!=13.5.0', '13.5.0', false];
        yield 'everything' => ['*', '13.5.0', true];
        yield 'pre-release of the upper bound' => ['<13.5.0', '13.5.0-RC1', false];
        yield 'pre-release of the lower bound' => ['>=13.5.0', '13.5.0-beta1', true];
        yield 'pre-release of an inclusive upper bound' => ['<=13.5.0', '13.5.0-beta1', true];
        yield 'pre-release as lower bound' => ['>=3.0.0-beta.2,<3.4.4', '3.0.0-beta1', false];
        yield 'dotted pre-release equals undotted' => ['>=3.0.0-beta.1,<=3.1.1', '3.0.0-beta1', true];
        yield 'pre-release as exclusive upper bound' => ['<4.0.0-rc10', '4.0.0-RC9', true];
        yield 'stable above a pre-release bound' => ['<4.0.0-rc10', '4.0.0', false];
        yield 'alpha sorts before beta' => ['<2.0.0-beta1', '2.0.0-alpha5', true];
        yield 'v prefix' => ['<v13.5.0', 'v13.4.0', true];
    }

    #[DataProvider('ranges')]
    public function testComposerGivesTheSameAnswer(string $range, string $version, bool $expected): void
    {
        if (! class_exists(Semver::class)) {
            $this->markTestSkipped('composer/semver is not installed.');
        }

        $this->assertSame($expected, Semver::satisfies($version, $range), sprintf('%s in %s', $version, $range));
    }

    #[DataProvider('unsupportedRanges')]
    public function testItRejectsWhatItDoesNotUnderstand(string $range): void
    {
        $this->expectException(AuditException::class);

        new VersionRange($range);
    }

    public static function unsupportedRanges(): iterable
    {
        yield [''];
        yield ['^13.0'];
        yield ['~13.0'];
        yield ['13.*'];
        yield ['1.0 - 2.0'];
        yield ['dev-main'];
        yield ['<13.5.0|'];
        yield ['<13.5.0|something'];
        yield ['>=13.0.0,'];
    }

    #[DataProvider('fixes')]
    public function testItFindsTheFixedVersion(string $range, string $version, ?string $expected): void
    {
        $this->assertSame($expected, (new VersionRange($range))->fixedAfter($version));
    }

    public static function fixes(): iterable
    {
        yield 'upper bound of the matching branch' => ['<12.77.0|>=13.0.0,<13.46.0', '13.1.0', '13.46.0'];
        yield 'adjacent branches' => ['>=12.0.0,<13.0.0|>=13.0.0,<13.10.0', '12.5.0', '13.10.0'];
        yield 'inclusive bound' => ['<=13.5.0', '13.1.0', 'after 13.5.0'];
        yield 'no upper bound' => ['>=13.0.0', '13.1.0', null];
        yield 'not affected' => ['<13.0.0', '13.1.0', null];
    }
}
