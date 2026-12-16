<?php

namespace Illuminate\Tests\Integration\Console;

use Closure;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\Audit\AdvisoryClient;
use Illuminate\Foundation\Console\Audit\AuditedPackage;
use Illuminate\Foundation\Console\Audit\Auditor;
use Illuminate\Foundation\Console\Audit\Report;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function in_array;

class AuditCommandTest extends TestCase
{
    private const string ADVISORIES = 'packagist.org/api/security-advisories/*';

    private const string FRAMEWORK_REGISTER = 'raw.githubusercontent.com/webpatser/fledge-framework/HEAD/security-advisories.json';

    private const string FIBER_REGISTER = 'raw.githubusercontent.com/webpatser/fledge-fiber/HEAD/security-advisories.json';

    private Factory $http;

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        $this->http = (new Factory)->preventStrayRequests();
        $this->app->instance(AdvisoryClient::class, new AdvisoryClient($this->http));
    }

    public function testItReportsAnAffectedFrameworkVersion(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', range: '<12.77.0|>=13.0.0,<13.46.0', cve: 'CVE-2026-1', severity: 'high')]);

        [$exitCode, $report] = $this->audit(['--framework-version' => 'v13.45.0.2']);

        $this->assertSame(1, $exitCode);
        $this->assertSame('vulnerable', $report['status']);
        $this->assertSame('Laravel 13.45.0', $report['packages'][0]['checked_as']);
        $this->assertCount(1, $report['findings']);
        $this->assertSame('CVE-2026-1', $report['findings'][0]['cve']);
        $this->assertSame('high', $report['findings'][0]['severity']);
        $this->assertSame('Laravel 13.46.0', $report['findings'][0]['fixed_in']);
    }

    public function testItIsCleanFromTheFixedVersionOn(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', range: '>=13.0.0,<13.46.0')]);

        [$exitCode, $report] = $this->audit(['--framework-version' => '13.46.0.1']);

        $this->assertSame(0, $exitCode);
        $this->assertSame('clean', $report['status']);
        $this->assertSame([], $report['findings']);
    }

    public function testItAsksForAllReplacedPackagesAndSendsNothingElse(): void
    {
        $this->fakeSources();

        $this->audit();

        $this->http->assertSent(function (Request $request): bool {
            $packages = $request->data()['packages'] ?? [];

            return in_array('laravel/framework', $packages, true)
                && in_array('illuminate/database', $packages, true)
                && in_array('illuminate/view', $packages, true)
                && ! in_array('spatie/once', $packages, true)
                && array_keys($request->data()) === ['packages'];
        });
    }

    public function testItReportsOneVulnerabilityFiledUnderTwoPackagesOnce(): void
    {
        $this->fakeSources([
            $this->advisory('PKSA-1', cve: 'CVE-2026-1'),
            $this->advisory('PKSA-2', package: 'illuminate/database', cve: 'CVE-2026-1', severity: 'medium'),
            $this->advisory('PKSA-3', package: 'illuminate/view', cve: 'CVE-2026-3'),
        ]);

        [, $report] = $this->audit();

        $this->assertCount(2, $report['findings']);
        $this->assertSame(['laravel/framework', 'illuminate/database'], $report['findings'][0]['upstream_packages']);
        $this->assertSame('medium', $report['findings'][0]['severity']);
    }

    public function testTheFrameworkRegisterOverridesTheVersionMapping(): void
    {
        $this->fakeSources(
            [
                $this->advisory('PKSA-not-affected'),
                $this->advisory('PKSA-fixed-before'),
                $this->advisory('PKSA-fixed-later', range: '<1.0.0'),
                $this->advisory('PKSA-affected', range: '<1.0.0'),
            ],
            frameworkRegister: [
                'PKSA-not-affected' => $this->entry('not-affected'),
                'PKSA-fixed-before' => $this->entry('fixed', '13.45.0.2'),
                'PKSA-fixed-later' => $this->entry('fixed', '13.45.0.3'),
                'PKSA-affected' => $this->entry('affected'),
            ],
        );

        [$exitCode, $report] = $this->audit(['--framework-version' => '13.45.0.2']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(['PKSA-fixed-later', 'PKSA-affected'], array_column($report['findings'], 'advisory_id'));
        $this->assertSame('Fledge 13.45.0.3', $report['findings'][0]['fixed_in']);
    }

    public function testTheFiberRegisterDecidesForFiber(): void
    {
        $advisories = [
            $this->advisory('PKSA-not-affected', package: 'amphp/http', cve: 'CVE-2026-1'),
            $this->advisory('PKSA-fixed', package: 'amphp/http-server'),
        ];

        $register = [
            'PKSA-not-affected' => $this->entry('not-affected', package: 'amphp/http'),
            'PKSA-fixed' => $this->entry('fixed', '13.47.0.2', 'amphp/http-server'),
        ];

        $this->fakeSources($advisories, fiberRegister: $register);

        $this->assertSame(0, $this->audit(['--fiber-version' => '13.47.0.2'])[0]);

        [$exitCode, $report] = $this->audit(['--fiber-version' => '13.47.0.1']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(['PKSA-fixed'], array_column($report['findings'], 'advisory_id'));
        $this->assertSame('affected', $report['findings'][0]['status']);
    }

    public function testAnUntriagedFiberAdvisoryIsAFindingEvenWhenItsCveIsTriagedForAnotherPackage(): void
    {
        $this->fakeSources(
            [
                $this->advisory('PKSA-1', package: 'amphp/http', range: '<1.0.0', cve: 'CVE-2026-1'),
                $this->advisory('PKSA-2', package: 'amphp/http-server', range: '<1.0.0', cve: 'CVE-2026-1'),
            ],
            fiberRegister: ['PKSA-1' => $this->entry('not-affected', package: 'amphp/http')],
        );

        [$exitCode, $report] = $this->audit();

        $this->assertSame(1, $exitCode);
        $this->assertSame(['PKSA-2'], array_column($report['findings'], 'advisory_id'));
        $this->assertSame('untriaged', $report['findings'][0]['status']);
    }

    public function testARegisterEntryCountsWithoutAnUpstreamAdvisory(): void
    {
        $this->fakeSources(fiberRegister: [
            'GHSA-aaaa-bbbb-cccc' => $this->entry('fixed', '13.47.0.2', 'amphp/http'),
            'GHSA-dddd-eeee-ffff' => $this->entry('affected', package: 'amphp/http'),
        ]);

        [$exitCode, $report] = $this->audit(['--fiber-version' => '13.47.0.1']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(['GHSA-aaaa-bbbb-cccc', 'GHSA-dddd-eeee-ffff'], array_column($report['findings'], 'advisory_id'));

        [, $report] = $this->audit(['--fiber-version' => '13.47.0.2']);

        $this->assertSame(['GHSA-dddd-eeee-ffff'], array_column($report['findings'], 'advisory_id'));
    }

    #[DataProvider('aliases')]
    public function testARegisterEntryMatchesAnAdvisoryUnderAnotherId(string $key, array $entry, array $advisory): void
    {
        $this->fakeSources(
            [[...$this->advisory('PKSA-new', package: 'amphp/http'), 'sources' => [], 'link' => null, ...$advisory]],
            fiberRegister: [$key => [...$this->entry('fixed', '13.47.0.2', 'amphp/http'), ...$entry]],
        );

        $this->assertSame(0, $this->audit(['--fiber-version' => '13.47.0.2'])[0]);

        [$exitCode, $report] = $this->audit(['--fiber-version' => '13.47.0.1']);

        $this->assertSame(1, $exitCode);
        $this->assertCount(1, $report['findings']);
        $this->assertSame('affected', $report['findings'][0]['status']);
    }

    public static function aliases(): iterable
    {
        $link = ['link' => 'https://github.com/amphp/http/security/advisories/GHSA-aaaa-bbbb-cccc'];
        $source = ['sources' => [['name' => 'GitHub', 'remoteId' => 'GHSA-aaaa-bbbb-cccc']]];

        yield 'GHSA key, GHSA in the link' => ['GHSA-aaaa-bbbb-cccc', [], $link];
        yield 'GHSA key, GHSA in the sources' => ['GHSA-aaaa-bbbb-cccc', [], $source];
        yield 'ghsa field' => ['PKSA-old-id', ['ghsa' => 'GHSA-aaaa-bbbb-cccc'], $source];
        yield 'cve field' => ['PKSA-old-id', ['cve' => 'CVE-2026-1'], ['cve' => 'CVE-2026-1']];
    }

    public function testASharedGitHubIdDoesNotMatchADifferentCve(): void
    {
        $this->fakeSources(
            [$this->advisory('PKSA-1', package: 'amphp/http', cve: 'CVE-2026-1')],
            fiberRegister: ['PKSA-2' => [
                ...$this->entry('not-affected', package: 'amphp/http'), 'cve' => 'CVE-2026-2', 'ghsa' => 'GHSA-PKSA-1',
            ]],
        );

        [$exitCode, $report] = $this->audit();

        $this->assertSame(1, $exitCode);
        $this->assertSame('untriaged', $report['findings'][0]['status']);
    }

    public function testTwoAdvisoriesOfOnePackageStayApartWhenTheyShareASource(): void
    {
        $shared = ['sources' => [['name' => 'GitHub', 'remoteId' => 'GHSA-aaaa-bbbb-cccc']]];

        $this->fakeSources([
            [...$this->advisory('PKSA-1', package: 'amphp/http-client'), ...$shared],
            [...$this->advisory('PKSA-2', package: 'amphp/http-client'), ...$shared],
        ]);

        $this->assertCount(2, $this->audit()[1]['findings']);
    }

    public function testAFrameworkVerdictOnlyHoldsForItsOwnPackage(): void
    {
        $this->fakeSources(
            [
                $this->advisory('PKSA-1', cve: 'CVE-2026-1'),
                $this->advisory('PKSA-2', package: 'illuminate/database', cve: 'CVE-2026-1'),
            ],
            frameworkRegister: ['PKSA-1' => [...$this->entry('not-affected'), 'cve' => 'CVE-2026-1']],
        );

        $this->assertSame(['PKSA-2'], array_column($this->audit()[1]['findings'], 'advisory_id'));
    }

    public function testAnExactIdWinsOverASharedAlias(): void
    {
        $shared = ['sources' => [['name' => 'GitHub', 'remoteId' => 'GHSA-aaaa-bbbb-cccc']], 'link' => null];
        $entry = [...$this->entry('affected', package: 'amphp/http-client'), 'ghsa' => 'GHSA-aaaa-bbbb-cccc'];

        $this->fakeSources(
            [
                [...$this->advisory('PKSA-1', package: 'amphp/http-client'), ...$shared],
                [...$this->advisory('PKSA-2', package: 'amphp/http-client'), ...$shared],
            ],
            fiberRegister: ['PKSA-1' => $entry, 'PKSA-2' => [...$entry, 'status' => 'not-affected']],
        );

        $this->assertSame(['PKSA-1'], array_column($this->audit()[1]['findings'], 'advisory_id'));
    }

    #[DataProvider('entryOrders')]
    public function testASharedAliasTakesTheMostSevereOutcome(array $order): void
    {
        $alias = ['cve' => null, 'ghsa' => 'GHSA-aaaa-bbbb-cccc'];
        $entries = [
            'GHSA-1' => [...$this->entry('not-affected', package: 'amphp/http-client'), ...$alias],
            'GHSA-2' => [...$this->entry('fixed', '13.47.0.2', 'amphp/http-client'), ...$alias],
            'GHSA-3' => [...$this->entry('fixed', '13.4.0.1', 'amphp/http-client'), ...$alias],
        ];

        $this->fakeSources(
            [[
                ...$this->advisory('PKSA-new', package: 'amphp/http-client'),
                'sources' => [['name' => 'GitHub', 'remoteId' => 'GHSA-aaaa-bbbb-cccc']],
            ]],
            fiberRegister: array_replace(array_flip($order), $entries),
        );

        [$exitCode, $report] = $this->audit(['--fiber-version' => '13.47.0.1']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(['PKSA-new'], array_column($report['findings'], 'advisory_id'));
        $this->assertSame('Fledge 13.47.0.2', $report['findings'][0]['fixed_in']);

        $this->assertSame(0, $this->audit(['--fiber-version' => '13.47.0.2'])[0]);
    }

    public static function entryOrders(): iterable
    {
        yield 'most severe in the middle' => [['GHSA-1', 'GHSA-2', 'GHSA-3']];
        yield 'most severe first' => [['GHSA-2', 'GHSA-3', 'GHSA-1']];
        yield 'most severe last' => [['GHSA-3', 'GHSA-1', 'GHSA-2']];
    }

    public function testASharedAliasDoesNotHideAnotherAffectedEntry(): void
    {
        $entry = [...$this->entry('affected', package: 'amphp/http-client'), 'ghsa' => 'GHSA-PKSA-new'];

        $this->fakeSources(
            [$this->advisory('PKSA-new', package: 'amphp/http-client')],
            fiberRegister: ['PKSA-1' => $entry, 'PKSA-2' => $entry],
        );

        $this->assertSame(['PKSA-new', 'PKSA-2'], array_column($this->audit()[1]['findings'], 'advisory_id'));
    }

    public function testFiberFindingsWithTheSameCveStayApart(): void
    {
        $this->fakeSources([
            $this->advisory('PKSA-1', package: 'amphp/http', cve: 'CVE-2024-2653'),
            $this->advisory('PKSA-2', package: 'amphp/http-client', cve: 'CVE-2024-2653'),
        ]);

        $this->assertCount(2, $this->audit()[1]['findings']);
    }

    public function testFrameworkFindingsWithDifferentFixesStayApart(): void
    {
        $this->fakeSources([
            $this->advisory('PKSA-1', range: '<13.46.0', cve: 'CVE-2026-1'),
            $this->advisory('PKSA-2', package: 'illuminate/database', range: '<13.47.0', cve: 'CVE-2026-1'),
        ]);

        $this->assertCount(2, $this->audit()[1]['findings']);
    }

    public function testItNamesThePackagesThatPackagistLeavesOut(): void
    {
        $this->fakeSources();

        [$exitCode, $report] = $this->audit();

        $this->assertSame(0, $exitCode);
        $this->assertSame(['illuminate/concurrency'], $report['packages'][0]['unknown_upstream']);
        $this->assertSame([], $report['packages'][1]['unknown_upstream']);
    }

    #[DataProvider('ignoreOptions')]
    public function testItIgnoresAnAdvisory(string $ignore): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', cve: 'CVE-2026-1')]);

        [$exitCode, $report] = $this->audit(['--ignore' => [$ignore]]);

        $this->assertSame(0, $exitCode);
        $this->assertSame([], $report['findings']);
        $this->assertSame(['PKSA-1'], array_column($report['ignored'], 'advisory_id'));
    }

    public static function ignoreOptions(): iterable
    {
        yield 'advisory ID' => ['PKSA-1'];
        yield 'CVE in lower case' => ['cve-2026-1'];
        yield 'GitHub ID' => ['GHSA-PKSA-1'];
    }

    public function testIgnoringOneAdvisoryKeepsTheOthers(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1'), $this->advisory('PKSA-2')]);

        [$exitCode, $report] = $this->audit(['--ignore' => ['PKSA-1']]);

        $this->assertSame(1, $exitCode);
        $this->assertSame(['PKSA-2'], array_column($report['findings'], 'advisory_id'));
    }

    #[DataProvider('brokenAnswers')]
    public function testABrokenAnswerFromPackagistIsNeverClean(mixed $body, int $status): void
    {
        $this->http->fake([
            self::ADVISORIES => Http::response($body, $status),
            '*' => Http::response(['advisories' => []]),
        ]);

        [$exitCode, $report] = $this->audit();

        $this->assertSame(2, $exitCode);
        $this->assertSame('incomplete', $report['status']);
        $this->assertNotEmpty(preg_grep('/^webpatser\/fledge-framework: /', $report['errors']));
        $this->assertNotEmpty(preg_grep('/^webpatser\/fledge-fiber: /', $report['errors']));
    }

    public static function brokenAnswers(): iterable
    {
        yield 'server error' => ['', 503];
        yield 'client error' => ['', 404];
        yield 'no JSON' => ['<html></html>', 200];
        yield 'other JSON' => [['message' => 'hello'], 200];
        yield 'no advisories for Laravel at all' => [['advisories' => []], 200];
        yield 'advisory without a range' => [['advisories' => ['laravel/framework' => [['advisoryId' => 'PKSA-1', 'packageName' => 'laravel/framework']]]], 200];
    }

    public function testARangeInAnUnknownSyntaxIsNeverClean(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', range: '^13.0')]);

        [$exitCode, $report] = $this->audit();

        $this->assertSame(2, $exitCode);
        $this->assertStringContainsString('PKSA-1: Unsupported version range', $report['errors'][0]);
    }

    public function testANetworkFailureIsNeverClean(): void
    {
        $this->http->fake(['*' => Http::failedConnection()]);

        [$exitCode, $report] = $this->audit();

        $this->assertSame(2, $exitCode);
        $this->assertFalse($report['complete']);
    }

    public function testItRetriesAServerError(): void
    {
        $attempts = 0;
        $answer = $this->answer([$this->advisory('PKSA-old', range: '<5.0.0')]);

        $this->fakeSources(extra: [self::ADVISORIES => function (Request $request) use (&$attempts, $answer) {
            return $attempts++ === 0 ? Http::response('', 503) : $answer($request);
        }]);

        $this->assertSame(0, $this->audit()[0]);
        $this->assertSame(3, $attempts);
    }

    #[DataProvider('brokenRegisters')]
    public function testItFallsBackToTheBundledRegisterWithAWarning(string $body, int $status): void
    {
        $this->http->fake([
            self::ADVISORIES => $this->answer([$this->advisory('PKSA-1', package: 'amphp/http')]),
            '*' => Http::response($body, $status),
        ]);

        $path = sys_get_temp_dir().'/fledge-audit-'.bin2hex(random_bytes(6));
        mkdir($path);
        file_put_contents($path.'/security-advisories.json', json_encode([
            'advisories' => ['PKSA-1' => $this->entry('affected', package: 'amphp/http')],
        ]));

        try {
            $report = new Report;

            (new Auditor($this->app->make(AdvisoryClient::class), [AuditedPackage::FIBER => $path]))
                ->audit([AuditedPackage::release(AuditedPackage::FIBER, '13.47.0.1')], $report);
        } finally {
            unlink($path.'/security-advisories.json');
            rmdir($path);
        }

        $this->assertSame('bundled', $report->packages[0]['register']);
        $this->assertStringContainsString('may be outdated', $report->warnings[0]);
        $this->assertCount(1, $report->findings);
        $this->assertSame([], $report->errors);
    }

    public static function brokenRegisters(): iterable
    {
        yield 'missing' => ['404: Not Found', 404];
        yield 'malformed' => ['{', 200];
        yield 'unknown status' => ['{"advisories":{"PKSA-1":{"package":"amphp/http","title":"A","status":"fine"}}}', 200];
        yield 'fixed without a version' => ['{"advisories":{"PKSA-1":{"package":"amphp/http","title":"A","status":"fixed","fixed_in":null}}}', 200];
    }

    public function testTheFrameworkShipsAValidRegister(): void
    {
        $this->fakeSources(extra: [self::FRAMEWORK_REGISTER => Http::response('', 404)]);

        [, $report] = $this->audit();

        $this->assertSame('bundled', $report['packages'][0]['register']);
        $this->assertStringNotContainsString('register', implode(' ', preg_grep('/malformed|invalid/', $report['errors'])));
    }

    /**
     * @param  Closure(array<string, list<array<string, mixed>>>): array<string, list<array<string, mixed>>>  $filter
     */
    #[DataProvider('incompleteAnswers')]
    public function testAnIncompleteAnswerIsNeverClean(Closure $filter, string $named): void
    {
        $this->fakeSources(
            [$this->advisory('PKSA-client', package: 'amphp/http-client'), $this->advisory('PKSA-server', package: 'amphp/http-server')],
            fiberRegister: [
                'PKSA-client' => $this->entry('fixed', '13.4.0.1', 'amphp/http-client'),
                'PKSA-server' => $this->entry('fixed', '13.4.0.1', 'amphp/http-server'),
            ],
            filter: $filter,
        );

        [$exitCode, $report] = $this->audit();

        $this->assertSame(2, $exitCode);
        $this->assertSame('incomplete', $report['status']);
        $this->assertStringContainsString($named, implode("\n", $report['errors']));
        $this->assertStringNotContainsString('illuminate/concurrency', implode("\n", $report['errors']));
    }

    public static function incompleteAnswers(): iterable
    {
        $fiber = static fn (Closure $filter): Closure => static fn (array $answer): array => isset($answer['amphp/amp']) ? $filter($answer) : $answer;

        yield 'fiber with only amphp/amp' => [$fiber(static fn (array $answer): array => ['amphp/amp' => []]), 'amphp/http-server'];
        yield 'fiber without two packages' => [
            $fiber(static fn (array $answer): array => array_diff_key($answer, ['amphp/http-client' => 1, 'amphp/http-server' => 1])),
            'Packagist gave no answer for amphp/http-client, amphp/http-server.',
        ];
        yield 'fiber with empty lists' => [$fiber(static fn (array $answer): array => array_map(static fn (): array => [], $answer)), 'PKSA-server'];
        yield 'framework without illuminate packages' => [
            static fn (array $answer): array => array_filter($answer, static fn (string $name): bool => ! str_starts_with($name, 'illuminate/'), ARRAY_FILTER_USE_KEY),
            'illuminate/database',
        ];
    }

    public function testFindingsShowNextToAnIncompleteAnswer(): void
    {
        $this->fakeSources(
            [$this->advisory('PKSA-1')],
            filter: static fn (array $answer): array => array_diff_key($answer, ['illuminate/database' => 1]),
        );

        [$exitCode, $report] = $this->audit();

        $this->assertSame(1, $exitCode);
        $this->assertFalse($report['complete']);
        $this->assertCount(1, $report['findings']);
        $this->assertStringContainsString('illuminate/database', $report['errors'][0]);
    }

    public function testItDoesNotUseTheHttpConfigurationOfTheApplication(): void
    {
        $used = [];

        Http::globalRequestMiddleware(function ($request) use (&$used) {
            $used[] = 'middleware';

            return $request->withHeader('Authorization', 'Bearer secret');
        });
        Http::globalOptions(['on_stats' => function () use (&$used): void {
            $used[] = 'options';
        }]);
        Event::listen(function (RequestSending $event) use (&$used): void {
            $used[] = 'events';
        });

        // The client the command makes itself, behind a proxy that refuses every connection.
        unset($this->app[AdvisoryClient::class]);
        $proxy = getenv('HTTPS_PROXY');
        putenv('HTTPS_PROXY=http://127.0.0.1:1');

        try {
            [$exitCode, $report] = $this->audit();
        } finally {
            putenv($proxy === false ? 'HTTPS_PROXY' : 'HTTPS_PROXY='.$proxy);
        }

        $this->assertSame([], $used);
        $this->assertSame(2, $exitCode);
        $this->assertStringContainsString('127.0.0.1', implode("\n", [...$report['errors'], ...$report['warnings']]));
    }

    public function testNoRegisterAtAllIsNeverClean(): void
    {
        $this->http->fake([
            self::ADVISORIES => Http::response(['advisories' => []]),
            '*' => Http::response('', 404),
        ]);

        $report = new Report;

        (new Auditor($this->app->make(AdvisoryClient::class), []))
            ->audit([AuditedPackage::release(AuditedPackage::FIBER, '13.47.0.1')], $report);

        $this->assertSame(2, $report->exitCode());
    }

    public function testAFixThatCannotBeComparedWithADevInstallIsNeverClean(): void
    {
        $this->fakeSources(fiberRegister: ['PKSA-1' => $this->entry('fixed', '13.47.0.2', 'amphp/http')]);

        $report = new Report;

        (new Auditor($this->app->make(AdvisoryClient::class), []))
            ->audit([AuditedPackage::installedFiber('dev-main')], $report);

        $this->assertCount(1, $report->undetermined);
        $this->assertStringContainsString('--fiber-version', $report->warnings[0]);
        $this->assertSame(2, $report->exitCode());
    }

    public function testItChecksTheInstalledFrameworkByDefault(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', range: '<='.Application::VERSION)]);

        [$exitCode, $report] = $this->audit(['--framework-version' => null]);

        $this->assertSame(1, $exitCode);
        $this->assertSame('Laravel '.Application::VERSION, $report['packages'][0]['checked_as']);
        $this->assertSame('Laravel after '.Application::VERSION, $report['findings'][0]['fixed_in']);
    }

    public function testItResolvesTheLatestRelease(): void
    {
        $this->fakeSources(extra: [
            'repo.packagist.org/p2/webpatser/fledge-framework.json' => Http::response(['packages' => ['webpatser/fledge-framework' => [
                ['version' => 'v13.9.0.1'], ['version' => 'v13.47.0.2'], ['version' => 'v14.0.0.1-beta1'], ['version' => 'dev-fledge-13'],
            ]]]),
            'repo.packagist.org/p2/webpatser/fledge-fiber.json' => Http::response(['packages' => ['webpatser/fledge-fiber' => [
                ['version' => 'v13.47.0.1'],
            ]]]),
        ]);

        [$exitCode, $report] = $this->audit(['--framework-version' => 'latest', '--fiber-version' => 'latest']);

        $this->assertSame(0, $exitCode);
        $this->assertSame(['v13.47.0.2', 'v13.47.0.1'], array_column($report['packages'], 'version'));
    }

    public function testItRejectsAVersionThatIsNotARelease(): void
    {
        $this->fakeSources();

        [$exitCode, $report] = $this->audit(['--framework-version' => '']);

        $this->assertSame(2, $exitCode);
        $this->assertStringContainsString('not a released version', $report['errors'][0]);
    }

    public function testItRendersATable(): void
    {
        $this->fakeSources([$this->advisory('PKSA-1', range: '>=13.0.0,<13.46.0', title: 'A <info>title</info>')]);

        $this->artisan('fledge:audit', ['--framework-version' => '13.45.0.1', '--fiber-version' => '13.47.0.1'])
            ->expectsOutputToContain('A <info>title</info>')
            ->expectsOutputToContain('Known vulnerabilities found: 1')
            ->assertExitCode(1);

        $this->artisan('fledge:audit', ['--framework-version' => '13.46.0.1', '--fiber-version' => '13.47.0.1'])
            ->expectsOutputToContain('No known vulnerabilities found')
            ->assertExitCode(0);
    }

    public function testItRejectsAnInvalidFormat(): void
    {
        $this->artisan('fledge:audit', ['--format' => 'xml'])
            ->expectsOutputToContain('Format must be')
            ->assertExitCode(2);
    }

    /**
     * Fake Packagist and both registers. Laravel always has one advisory that is long fixed,
     * and illuminate/concurrency is left out, as in the real answer.
     */
    private function fakeSources(array $advisories = [], array $frameworkRegister = [], array $fiberRegister = [], array $extra = [], ?Closure $filter = null): void
    {
        $advisories[] = $this->advisory('PKSA-old', range: '<5.0.0');

        $this->http->fake([
            self::ADVISORIES => $this->answer($advisories, $filter),
            self::FRAMEWORK_REGISTER => Http::response(['advisories' => $frameworkRegister]),
            self::FIBER_REGISTER => Http::response(['advisories' => $fiberRegister]),
            ...$extra,
        ]);
    }

    /**
     * Answer like Packagist: a list for every requested package it knows, empty or not.
     */
    private function answer(array $advisories, ?Closure $filter = null): Closure
    {
        return static function (Request $request) use ($advisories, $filter) {
            $answer = collect($request->data()['packages'] ?? [])
                ->reject(fn (string $package): bool => $package === 'illuminate/concurrency')
                ->mapWithKeys(fn (string $package): array => [
                    $package => collect($advisories)->where('packageName', $package)->values()->all(),
                ])
                ->all();

            return Http::response(['advisories' => $filter === null ? $answer : $filter($answer)]);
        };
    }

    private function advisory(
        string $id,
        string $package = 'laravel/framework',
        string $range = '<99.0.0',
        ?string $cve = null,
        ?string $severity = null,
        string $title = 'A title',
    ): array {
        return [
            'advisoryId' => $id,
            'packageName' => $package,
            'title' => $title,
            'link' => 'https://github.com/advisories/GHSA-'.$id,
            'cve' => $cve,
            'affectedVersions' => $range,
            'severity' => $severity,
            'sources' => [['name' => 'GitHub', 'remoteId' => 'GHSA-'.$id]],
        ];
    }

    private function entry(string $status, ?string $fixedIn = null, string $package = 'laravel/framework'): array
    {
        return ['package' => $package, 'cve' => null, 'title' => 'A title', 'status' => $status, 'fixed_in' => $fixedIn, 'note' => 'A note.'];
    }

    /**
     * @return array{int, array<string, mixed>}
     */
    private function audit(array $options = []): array
    {
        $exitCode = $this->withoutMockingConsoleOutput()->artisan('fledge:audit', [
            '--framework-version' => '13.45.0.1',
            '--fiber-version' => '13.47.0.1',
            ...$options,
            '--format' => 'json',
        ]);

        return [$exitCode, json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)];
    }
}
