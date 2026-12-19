# Fledge Changelog

All Fledge-specific changes on top of Laravel upstream. For Laravel's own changelog, see [CHANGELOG.md](CHANGELOG.md).

## v13.48.0.3 - 2026-12-19

### Changed
- `ramsey/uuid` is replaced by `webpatser/uuid` (`^4.0.1`), behind the new adapter `Fledge\Support\Uuid`. The adapter keeps the ramsey-style API (`uuid4()`, `uuid7()`, `ordered()`, `fromString()`, `fromBytes()`, `isValid()`, `isVersion()`, `toString()`, `getBytes()`, `getHex()`, `getUrn()`, `getVersion()`, `equals()`, `compareTo()`, `getDateTime()`), so `Str::uuid()`, `Str::uuid7()`, `Str::orderedUuid()` and `Str::freezeUuids()` behave as before. `orderedUuid()` keeps the ramsey timestamp-first COMB layout.
- `Str::uuid()`, `uuid7()`, `orderedUuid()`, `freezeUuids()`, `InteractsWithData::uuid()` and the `Request` facade now return `Fledge\Support\Uuid` instead of `Ramsey\Uuid\UuidInterface`. `BinaryCodec::encode()` accepts `Uuid|Ulid|string|null`.

### Breaking
- `instanceof Ramsey\Uuid\UuidInterface` checks and type hints on it no longer match. `getHex()` returns a string instead of `Hexadecimal`. Ramsey-only methods such as `getFields()`, `getInteger()` and `getNumberConverter()` are gone. Invalid input throws `InvalidArgumentException` (ramsey's exception was a subclass, so `catch (InvalidArgumentException)` keeps working).
- `Str::isUuid($value, $version)` with a version argument now accepts only the canonical hyphenated form (same as without a version). ramsey also accepted the unhyphenated form, braces and the `urn:uuid:` prefix.
- Still working: `(string) Str::uuid()`, `->toString()`, `->getBytes()`, `->equals()`, `->getDateTime()`, `json_encode` and `serialize`.

## v13.48.0.2 - 2026-12-17

### Changed
- PHP 8.6 optimizations on code that arrived with v13.48.0. No behavior change.
- `Database/Eloquent/Collection::withRelationshipAutoloading()` and `__wakeup()`: the partial `$this->loadMissingRelationshipChain(?)` replaces an arrow-function forwarder.

## v13.48.0.1 - 2026-12-17

### Changed
- Sync with Laravel v13.48.0.
- Notable upstream changes: `Eloquent\Collection::__wakeup()` restores automatic relation eager loading after unserialize (#62970); `RouteCacheCommand::buildRouteCacheFile(RouteCollection)` is restored (#62967); `CompiledRouteCollection` returns 404 instead of a HEAD-only 405 (#62980); the `missing_unless` and `present_unless` messages use `replaceWhileKeepingCase` (#62971); native types on private methods, closures and tests (#62874), including `array` parameters on `failsMinRatioCheck` and `failsMaxRatioCheck` and `: void` in `InteractsWithQueue`.

## v13.47.0.3 - 2026-12-16

### Security
- `Support\Uri` no longer turns a path such as `/..//example.com` into the protocol-relative URL `//example.com`, which allowed an open redirect when an application redirected to a user-supplied path passed through `Uri`. All earlier Fledge releases are affected; Laravel is not. Web URIs without a host are now rejected, as in Laravel.
- `Uri::query()` follows `parse_str()` for conflicting, unbalanced and deeply nested keys. Crafted query strings could cause an exception or excessive memory use.
- `Uri::withUser()` percent-encodes reserved characters in the user and password again.
- `Uri` percent-encodes characters such as `{`, `|`, a space or a lone `%` in paths, queries and fragments again, as Laravel does. A request path containing them caused an exception in `request()->uri()`.

### Added
- `php artisan fledge:audit` checks the installed `fledge-framework` and `fledge-fiber` against the security advisories of `laravel/framework`, `illuminate/*` and `amphp/*`. `composer audit` cannot see these, because it only looks up the Fledge package names. Options: `--format=json`, `--ignore` (advisory ID, CVE or GHSA ID), `--framework-version` and `--fiber-version`. Exit codes: 0 clean, 1 vulnerabilities found, 2 the check could not be completed.
- `security-advisories.json`: the register with exceptions to the Laravel version mapping, empty for now. `fledge-fiber` has its own register in the same format.
- A daily workflow that runs the command against the latest releases of both packages.

## v13.47.0.2 - 2026-12-16

### Changed
- PHP 8.6 optimizations on code that arrived with or was touched by v13.47.0. No behavior change.
- `Collections/Collection::unique()`: the native `array_all()` replaces the loop that checks for a strings-only collection.
- `Validation/Concerns/ValidatesAttributes::validateInArray()` and `Routing/ResolvesRouteDependencies::alreadyInParameters()`: the native `array_any()` replaces an early-return loop and an `Arr::first()` null check.
- The native `array_find()` replaces `Arr::first()` with a callback in `Database/Eloquent/Concerns/HasRelationships`, `Database/Eloquent/Relations/Concerns/SupportsInverseRelations`, `Database/Schema/Grammars/SQLiteGrammar`, `Foundation/Console/BroadcastingInstallCommand`, `Routing/RouteAction` and `View/Factory::getExtension()`.
- `Testing/TestResponseAssert::injectResponseContext()`: a pipe chain with a `?` partial replaces the nested calls.
- Partial application and first-class callables replace forwarder closures in `Collections/Arr::onlyValues()`, `Foundation/Console/Kernel::load()` and `Http/Middleware/HandleCors::getPathsByHost()`.
- The same for `tap()` closures that only forward the tapped value: `Auth/Access/Gate`, `Cache/FileStore`, `SessionStore` and `StorageStore`, `Database/DatabaseManager`, `Database/Eloquent/Concerns/HasAttributes`, `Log/Context/Repository`, `Process/PendingProcess`, `Queue/Queue` and `QueueServiceProvider`, `Session/Store`, `View/Factory`, and the `Bus`, `Cache`, `Exceptions`, `Facade`, `Http`, `Mail`, `Notification` and `Queue` classes in `Support/Facades`.
- Fledge-only files follow upstream's new `use function` import convention: `TaskConnectionScope`, `FiberDriver`, `PersistentCurlShareManager`, `ConcurrentMiddlewareGroup`, `BenchCommand`, `PolyfillsScenario` and `RedisScenario`.

## v13.47.0.1 - 2026-12-16

### Changed
- Sync with Laravel v13.47.0 (62 upstream commits, 1,576 files, mostly mechanical: `use function` imports, closure return types and constructor promotion).
- Notable upstream changes: the phpredis connection retries once when the connection is lost while connecting, and `causedByLostConnection()` moved to the new `Illuminate\Redis\DetectsLostConnections` trait; MariaDB JSON selectors return objects and arrays; `UniqueJobSkipped` for queued listeners; validation of date comparisons against wildcard fields; `eachSpread` and `mapSpread` on lazy chunks; `assertBatchedJob`.
- 14 conflicts resolved. Fledge idioms (`array_all`, `array_any`, `array_first`, `array_last`, `array_is_list`, the `?` partial, the typed constants) stay and take upstream's new closure return types. `Queue/Worker`, `Database/DatabaseServiceProvider` and `Cache/RedisTaggedCache` keep their Fledge logic and gain the same return types.
- `Redis/Connections/PhpRedisConnection` now uses upstream's `DetectsLostConnections` trait. Our own copy of `causedByLostConnection()` and the `LOST_CONNECTION_MESSAGES` constant are gone.

### Fixed
- `Foundation/Cloud/QueueConnector::configureWorker()` registered the `LostConnectionDetector` extension twice, so the detector was wrapped in `AgentAwareLostConnectionDetector` twice. The duplicate is removed.

## v13.46.0.3 - 2026-12-15

### Security
- `predis/predis` is now `^3.8.1` (was `^2.3 || ^3.0`) in `require-dev` and in the `suggest` text of the root `composer.json` and the Redis split package. The old range allowed versions with these advisories:
  - GHSA-v32q-pmmw-cf38 (critical, up to 3.6.0): Redis command injection on cluster and replication connections.
  - GHSA-w6f5-v2h6-g786 (critical, 3.x below 3.3.0): Redis command injection through pipelined commands on cluster and replication connections.
  - GHSA-8hxw-46gv-qcm9 (medium, up to 3.7.0): CPU exhaustion in MONITOR event parsing.
  - GHSA-9gpg-4h23-3w4q (medium, 3.x below 3.7.0): an aborted cluster transaction leaves MULTI open.
  - GHSA-wv76-v8xg-gx83 (low, 3.x below 3.8.1): CPU exhaustion in RESP3 set parsing.
- There is no `conflict` rule, so Composer does not force the upgrade. Apps that use the `predis` client should require `predis/predis: ^3.8.1` themselves.
- These constraint lines are a Fledge hunk in upstream files; keep them on the next sync.

### Fixed
- `Redis/Connections/PredisConnection`: `command()` and `idempotentPipeline()` retry again after a refused connection or a read timeout. Predis throws `StreamInitException` (since 3.0.0) and `TimeoutException` (since 3.4.0) for these instead of `ConnectionException`, so the automatic retry and `command_retries` were skipped. `PredisClusterConnection` inherits the fix.
- `Broadcasting/Broadcasters/RedisBroadcaster`: both exceptions are wrapped in a `BroadcastException` again.
- A read timeout does not tell whether Redis ran the command, so a retry can run it twice, as it did on predis 2. By default only commands that are safe to repeat are retried; `command_retries` applies to every command except pipelines and transactions.
- The catch blocks are a Fledge hunk in upstream files; keep them on the next sync.

## v13.46.0.2 - 2026-12-08

### Changed
- PHP 8.6 optimizations on code that arrived with v13.46.0. No behavior change.
- `Translation/Translator::localeForChoice()`: the native `array_find()` replaces an early-return loop.
- `MariaDbGrammar::compileInsertOrIgnoreReturning()` (query) and `MariaDbGrammar::compileColumns()` (schema) carry `#[\Override]`.
- `Testing/TestResponse::hasJsonContentType()`: a pipe chain with a `?` partial replaces the nested calls.

## v13.46.0.1 - 2026-12-08

### Changed
- Sync with Laravel v13.46.0 (64 upstream commits, mostly docblock removal, constructor promotion and `::class` over `get_class()`).
- Notable upstream features: MariaDB `insertOrIgnoreReturning`, `Worker::reportUsing()`, and `RedirectResponse::enforceSameOrigin()` now rebuilding the target from the parsed URI with user info stripped.
- Two conflicts resolved: `Foundation/Application.php` keeps the typed `const string VERSION`; `Http/RedirectResponse.php` takes upstream's same-origin rebuild.

### Fixed
- `Support\Uri::toString()` writes IPv6 hosts in compressed form (`[::1]`), because PHP 8.6's native `Uri\Rfc3986\Uri` serializes them fully expanded. This affected `value()` and string casts with IPv6 hosts before this sync too, and surfaced through upstream's new `testEnforceSameOriginWithIpv6Host`.

## v13.45.0.3 - 2026-12-02

### Changed
- PHPStan 2.3.7: its turbo extension is built for PHP 8.6.0 final, and it supports partial function application.
- The src static-analysis leg ("Source Code", `phpstan.src.neon.dist`) is re-enabled in CI, now that PHPStan no longer crashes on the `?` placeholder of partial application.

## v13.45.0.2 - 2026-12-02

### Changed
- PHP 8.6 optimizations on code that arrived with v13.45.0. No behavior change.
- `Console/FakeBufferedOutput` and `FakeOutputStyle`: `array_first()` replaces `reset()`, so no internal array pointer is mutated.
- `Validation/Concerns/ValidatesAttributes::validateNotIn()`, `valueMatchesAnyParameter()` and `validateDoesntContain()`: the native `array_any()` replaces early-return loops.

## v13.45.0.1 - 2026-12-02

### Changed
- Sync with Laravel v13.45.0.
- Upstream laravel/framework#62718 (authority-backslash normalization for `Uri`) is merged into Fledge's native `Uri\Rfc3986\Uri` normalization.
- Fledge-only `encodeBackslashes()` step: remaining backslashes are percent-encoded as `%5C`, for league/uri parity. The native parser would otherwise reject them.
- `RedirectResponse::enforceSameOrigin()` rejects targets with backslashes or control characters before parsing, and catches `InvalidUriException|InvalidArgumentException`.
- `JobAttempted` carries the worker's peak `memoryUsage`.
- SVG dimensions are opt-in.
- The `distinct` validation rule is reworked.
- `MatchesEnum` compares strictly.
- `PendingCommand` works without Mockery, through the new `FakeBufferedOutput` and `FakeOutputStyle`.

## v13.44.1.6 - 2026-12-01

### Security
- All `symfony/*` requirements now need `^8.1.12`: the root `composer.json` and the split packages Console, Cookie, Filesystem, Http, Mail, Process, Queue, Routing, Session and Validation. They were `^7.4.0 || ^8.0.0`, and `symfony/process` was `^7.4.5 || ^8.0.5`. This is the floor for the Symfony security releases of 2026-11-24 (CVEs in http-foundation, http-kernel, routing, mailer and filesystem). Symfony 7.4 is no longer supported; Symfony 8.2 is allowed. These constraint lines are a Fledge hunk in upstream files; keep them on the next sync.

### Changed
- Port of upstream laravel/framework#62654: `Illuminate\Http\Response` passes the header bag through the Symfony constructor, because on Symfony 8.2 setting `headers` directly raises a deprecation. Upstream has it on 13.x but not in a release yet, so the next sync brings the identical change.

## v13.44.1.5 - 2026-11-27

### Changed
- First-class callables replace string callbacks in `array_map()` and similar calls, so PHP 8.6 can compile them. No behavior change.
- Touched: `Collections/Traits/EnumeratesValues`, `Database/Query/Grammars/MySqlGrammar`, `PostgresGrammar` and `SQLiteGrammar`, `JsonSchema/Deserializer`, `Serializer`, `Types/UnionType` and `ValidationRules`, `Routing/RouteUrlGenerator` and `UrlGenerator`.

## v13.44.1.4 - 2026-11-27

### Changed
- The 22 forwarder closures that v13.44.1.3 kept as closures are partial application again (`f(?, $x)`), in `Collections/Arr`, `Collections/Traits/EnumeratesValues`, `Console/Scheduling/CronExpressionTimezoneConverter`, `Database/Concerns/ParsesSearchPath`, `Database/Connectors/PostgresConnector`, `Database/Eloquent/Builder`, `Database/Query/Builder`, `Mail/Transport/SesTransport` and `SesV2Transport`, `Routing/Route`, `Routing/RouteSignatureParameters`, `Support/Number`, `Support/Str`, `Support/Traits/InteractsWithData` and `Validation/Concerns/ReplacesAttributes`.
- The "Source Code" leg of the `static analysis` workflow is disabled until PHPStan can analyse the `?` placeholder. The "Types" leg and `fledge static analysis` still run.

## v13.44.1.3 - 2026-11-27

### Changed
- PHP 8.6 idioms. No behavior change.
- Native `clamp()` replaces `max($lo, min($hi, $value))` where the bounds are literals: `Image/Image::blur()`, `sharpen()` and `quality()`. `Number::clamp()` keeps `min(max())`, because native `clamp()` throws a `ValueError` when `$min > $max`.
- `SortDirection` replaces the internal `'asc'`/`'desc'` string arguments to `orderBy()` in `Database/Migrations/DatabaseMigrationRepository`, `Queue/DatabaseQueue` and `Queue/Failed/DatabaseFailedJobProvider` / `DatabaseUuidFailedJobProvider`. The compiled SQL is unchanged; the `orders` arrays and grammars keep their `'asc'`/`'desc'` strings.
- Partial application and first-class callable syntax replace closures that only forward their arguments to a single call. Partials with a `?` placeholder are not used because PHPStan cannot analyse them yet (it crashes on any call into a method that contains one), so those forwarders stay closures.
- `Time\Duration` is accepted wherever a delay or TTL goes through `Illuminate\Support\InteractsWithTime` (cache TTLs, queue delays): it becomes whole seconds rounded up, a negated Duration becomes 0. This is one Fledge hunk in an upstream file, `Illuminate\Support\InteractsWithTime::parseDateInterval()` (with its `@param` docblock); keep it on the next sync. Requires `webpatser/fledge-fiber ^13.44.1.2` and `webpatser/fledge-loop ^0.1.1`.

## v13.44.1.2 - 2026-11-25

### Changed
- PHP 8.6 optimizations on code that arrived with v13.44.1. No behavior change.
- `Redis/Connections/PhpRedisConnection` and `PredisConnection`: `idempotentPipeline()` uses `array_last()` instead of `end()`.
- `#[\Override]` on `Foundation\Cloud\LineFormatter::format()`.
- `Cache/RedisStore::putManyViaPipeline()` and `JsonSchema/Rules/MatchesEnum::matches()`: the native `array_any()` replaces a hand-rolled loop.

## v13.44.1.1 - 2026-11-25

### Synced
- Synced with Laravel v13.44.0 and v13.44.1 (91 upstream files).
- Fledge code kept through conflicts:
  - `Collections/Collection.php`: kept `sortByMany()`, dropped upstream's PHP 8.6 workaround variables.
  - `Validation/Concerns/ValidatesAttributes.php`: merged the `hasUntrimmableNumber()` guards and Fledge checks with upstream's reworked numeric and size rules.
  - `Cache/RedisStore.php`: kept `putManyConcurrent()` next to upstream's new `putManyViaPipeline()`, `foreverMany()` and `forgetManyKeys()`.
  - `JsonSchema/Rules/DistinctArrayItems.php`: the loop now uses upstream's `normalize()` with strict comparison.
- CI: new `pgsql_19` database job on PHP 8.6; the tests matrix stays PHP 8.6 only.
- New dev dependency `jasonmccreary/double ^1.2.1`.

## v13.43.0.3 - 2026-11-22

### Changed
- PHP 8.6 is required: `"php": "^8.6"` in the root `composer.json` and in all 37 `src/Illuminate/*/composer.json`. CI runs PHP 8.6 only, with `zend.assertions=1` and `assert.exception=1` in the test jobs. `rector.php` targets the PHP 8.6 sets.
- `webpatser/fledge-loop` (`^0.1`) replaces `revolt/event-loop` as the event loop (root and `Cache/composer.json`); the `webpatser/fledge-fiber` floor is now `^13.43.0.3`. `Revolt\EventLoop` becomes `Fledge\Loop` in `Queue/Worker.php`, `Cache/Concerns/SuspendsFibers.php`, `Support/Concerns/SuspendsFibers.php` and `Fledge/Concurrency/RunTimeout.php`. Select the driver with `FLEDGE_EVENT_LOOP` (`auto`, `poll`, `select`); `REVOLT_DRIVER` is gone.
- `Worker::supportsRevoltSignals()` is renamed `supportsLoopSignals()`. It was a Fledge-only protected method; an application `Worker` subclass that overrides the old name (for example to turn loop signal handling off) silently stops applying and must rename its override. No alias: an alias method would not be called by the worker, so it would not keep such an override working. `Worker::supportsJobSignalChaining()` is true for both `Fledge\Loop` drivers (`PollDriver`, `StreamSelectDriver`), which install plain pcntl handlers; it no longer calls `getHandle()`, which on the poll driver would open a kqueue or epoll descriptor. Mid-job SIGTERM, SIGINT and SIGQUIT notification therefore works on the default poll driver too.
- Dropped `symfony/polyfill-php86` (root and `Collections/composer.json`): `clamp()` and `ARRAY_FILTER_USE_VALUE` are native.
- `mockery/mockery` (dev) is `^1.6.15`: 1.6.15 fixes the 1.6.13/1.6.14 partial-mock regression the old `<1.6.13` cap avoided and no longer returns a value from generated constructors (deprecated in PHP 8.6).
- `nesbot/carbon` is `^3.13.3` (root and `Support/composer.json`) and `laravel/serializable-closure` is `^2.1.0` (root, `Concurrency`, `Database`, `Queue` and the `Support` suggestion): the older releases call `spl_object_hash()`, deprecated in PHP 8.6, so prefer-lowest installs raised deprecations on every Carbon instance and serialized closure.

### Fixed
- Validation: PHP 8.6 `trim()` also strips form feed. Upstream laravel/framework 13.x (b9bb152, "Supports for PHP 8.6") added `isNumeric()`, which does not count numeric strings containing a vertical tab or form feed as numbers. Fledge takes that change and tightens it: numeric validation rules now agree on which strings are numbers. Ordinary whitespace around numbers (`" 5"`, `"5\n"`) is accepted as before.
- `Collection::sortBy()` with several comparisons and `SORT_LOCALE_STRING` no longer uses the deprecated `SORT_LOCALE_STRING` constant and `strcoll()`.

### Behaviour changes
- `Collection::sortBy([...], SORT_LOCALE_STRING)` (several comparisons) compares with one ICU `Collator` created for the process's `LC_COLLATE` locale (`setlocale(LC_COLLATE, 0)`; `C` and `POSIX` map to ICU's root collation) instead of `strcoll()`. ICU and the C library order some strings differently (case, accents, ligatures), so results can differ from PHP 8.5. Without ext-intl the strings compare byte-wise with `strcmp()` instead of failing. Upstream uses `Collator::create('')` (ICU's default locale from `intl.default_locale` or the environment, which ignores `setlocale()`) and has no fallback: without intl it fails with "Class Collator not found" at call time; its `version_compare` guard only covers PHP versions before 8.6. `ext-intl` is now suggested in the root and `Collections/composer.json`.
- `webpatser/fledge-portable-ascii` is `^2.0`, the PHP 8.6 only line (1.0.0 requires `^8.5` and would still install on 8.6). Public API unchanged.
- `Queue/composer.json` and `Support/composer.json` now require `webpatser/fledge-loop ^0.1`: their own code calls `Fledge\Loop` (Cache already did).
- `Concurrency/composer.json` now requires `webpatser/fledge-fiber ^13.43.0.3` and `webpatser/fledge-loop ^0.1`, like Cache: `FiberDriver` uses `Fledge\Async` and runs on the loop (`Fledge\Concurrency\RunTimeout` calls `Fledge\Loop`).

### Stock files diverged from upstream (check at the next sync)
- `src/Illuminate/Collections/Collection.php` (`use Collator;`, the docblock, the `$collator` setup and the locale branch in `sortByMany()`): differs from upstream's PHP 8.6 change (no `version_compare()` guard, `LC_COLLATE` locale, one collator per sort, strcmp() fallback without intl); keep ours when upstream's version arrives.
- `src/Illuminate/Validation/Concerns/ValidatesAttributes.php` and `tests/Validation/ValidationValidatorTest.php`: upstream's `isNumeric()` change plus Fledge additions, marked `Fledge:` in comments, so the field comparison rules `gt`, `gte`, `lt`, `lte` share the numeric check used by the other numeric rules, with matching tests; keep them when upstream's version arrives.
- `src/Illuminate/Concurrency/composer.json` (fledge-fiber, fledge-loop and the serializable-closure floor).
- `tests/Broadcasting/Ably2BroadcasterTest.php`, `tests/Foundation/Cloud/ExceptionReportingTest.php`, `tests/Http/HttpRequestTest.php`, `tests/Redis/RedisEventsTest.php`, `tests/Support/SupportCollectionTest.php`: upstream's PHP 8.6 test changes verbatim (ably deprecations ignored, no constructor return, no object values through `http_build_query()`, skip without ext-redis, `Collator` expectations).
- `src/Illuminate/Cache/composer.json` (fledge-loop instead of revolt/event-loop), `src/Illuminate/Queue/composer.json` (fledge-loop, serializable-closure floor), `src/Illuminate/Support/composer.json` (fledge-loop, Carbon and serializable-closure floors), `src/Illuminate/Database/composer.json` (serializable-closure floor), `src/Illuminate/Collections/composer.json` (no polyfill-php86, ext-intl suggested), the `php` floor in all 37 component `composer.json`, `rector.php` (`php86: true`), `.github/actions/setup-php-project/action.yml` (default 8.6) and `.github/workflows/{tests,queues,databases-extra}.yml`.
- Fledge-owned or already diverged: `Queue/Worker.php`, both `SuspendsFibers` traits, `Fledge/Concurrency/*`, `tests/Queue/QueueWorkerSignalTest.php` (new poll-driver mid-job test), `tests/Integration/Concurrency/FiberDriver*Test.php`.

## v13.43.0.2 - 2026-11-19

### Changed
- PHP 8.5 optimizations on code that arrived with v13.43.0. No behavior change.
- `JsonSchema/Rules/DistinctArrayItems`: one pass over a seen-list instead of an `array_slice` per item, so no array is copied per item. The comparison is the same loose one as before.
- `JsonSchema/Rules/MatchesAnyOf` and `JsonSchema/ValidationRules::enumRules`: use the native `array_any`.
- `#[\Override]` on `validate()` in the four JsonSchema rules (`DistinctArrayItems`, `MatchesAnyOf`, `MatchesEnum`, `RejectEmptyString`) and on `PredisConnection::command()`.
- `readonly` on `Queue\Attributes\RetryFor::$retryFor` and `View\RawTemplate::$template`.

## v13.43.0.1 - 2026-11-19

### Synced
- Synced with Laravel v13.43.0 (59 upstream `src/` files, 15 of them overlapping Fledge changes).
- Conflicts (5):
  - `Cache/RedisStore.php`: kept Fledge's fiber-adapted `many()` next to upstream's new `manyViaPipeline()`.
  - `Cache/RedisTaggedCache.php`: took upstream's new `many()`; kept the `getPrefix()` based `flush()` and no connection class imports.
  - `Foundation/Application.php`: kept the typed `const string VERSION`, took value 13.43.0.
  - `Redis/Connections/PhpRedisConnection.php`: accepted upstream's move of `RETRYABLE_COMMANDS` and `isRetryable()` to the base class; kept the typed `LOST_CONNECTION_MESSAGES` constant and appended upstream's new 'Connection closed' entry; kept `getPrefix()`.
  - `Redis/Connections/PredisConnection.php`: took upstream's changes; kept `getPrefix()`.
- `Redis/Connections/Connection.php`: upstream's moved `RETRYABLE_COMMANDS` (now including `del`) is kept as a typed `protected const array`.
- New upstream files: `Queue/Attributes/RetryFor.php` (the `#[RetryFor]` queue attribute), `View/RawTemplate.php`, `JsonSchema/ValidationRules.php` and `JsonSchema/Rules/{DistinctArrayItems,MatchesAnyOf,MatchesEnum,RejectEmptyString}.php`, `Foundation/Console/stubs/view-component.inline.stub`.
- Not carried: upstream's new `.github/workflows/split.yml` (hourly subtree split, laravel/framework only) and `.agents/setup`.
- Tests: 16955 tests, 59722 assertions, 0 failures, 597 skipped; phpstan src and types configs clean.

## v13.42.0.4 - 2026-11-18

### Changed
- The `webpatser/fledge-fiber` floor is now `^13.42.0.3`. The framework itself has no source change in this release.
- fledge-fiber v13.42.0.3 default change: `pool_wait_timeout` is 30 seconds on the MySQL, MariaDB and Postgres amphp pools when unset. A value of 0, '0' or '' means no limit. A timeout throws a `QueryException` (code 2002), not a lost connection.
- fledge-fiber v13.42.0.3 default change: MySQL and Redis connects fail at once instead of retrying with backoff (about 6 s before).
- Native driver: a fiber whose pinned connection with changed session state was replaced now gets one `LostConnectionException` and continues on a fresh session.
- MySQL PDO shim: `MATCH ... AGAINST` (as emitted by `whereFullText`) no longer pins a connection.
- Postgres: closing a connection while a statement is still running no longer freezes the process (ext-sockets recommended).
- `LOAD DATA LOCAL INFILE` works without ext-parallel, ext-uv and ext-eio.
- Redis subscriber reconnect handling is tightened, and Livewire skips unchanged reactive children as stock Livewire does.

## v13.42.0.3 - 2026-11-18

### Changed
- `schedule:work` runs the stock Laravel loop again: the Fledge command calls the parent `handle()` and only adds the `schedule:terminate` check to `sleep()`. The earlier override replaced the loop, which skipped the base command's SIGINT, SIGTERM and SIGQUIT trap and the drain of running `schedule:run` processes.
- The failover cache store no longer has the Fledge-only concurrent read path: `FailoverStore` is identical to stock Laravel again. Reads go to the primary store and reach the next store only when the primary fails. Before, every `get`, `many` and `getPrefix` made inside a fiber also called every secondary store.
- `Concurrency::run()` on the fiber driver waits for every task, returns the results keyed and ordered like the tasks, and rethrows the first failure in task order, like the process driver. A failing task does not cancel its siblings. On a timeout the call throws `Fledge\Async\CancelledException` (with a `TimeoutException` as previous); tasks still running finish in the background unless they honour their cancellation (next entry), and their results are discarded. A `run()` with a timeout keeps the event loop alive until the timeout fires or the call ends, so a call whose tasks all wait on something that never completes ends with the timeout exception (before, it could end with an "Event loop terminated" Error).
- Fiber-driver tasks can be cancelled cooperatively. `Fledge\Concurrency\TaskCancellation::current()` returns the running task's cancellation (null outside a task), requested when the run's timeout fires and, for a nested `run()`, also when the enclosing task's is. A task that passes it to its awaits (`delay()`, `Future::await()`, fledge-fiber calls taking a `Cancellation`) or calls `throwIfRequested()` in a loop stops there and unwinds through its `finally` blocks, closing its database connections. CPU-bound code, blocking calls and awaits that do not receive it are not stopped.
- Each fiber-driver task gets its own database connection per connection name, opened lazily on first use and closed when the task ends. Connections of the fledge-fiber native pool and in-memory SQLite stay shared. Under the `RefreshDatabase` / `DatabaseTransactions` test traits, tasks use the test's connection.
- `afterCommit` jobs, listeners and events dispatched inside a fiber-driver task follow that task's own transaction; when the task has none open they run at once.
- Concurrent middleware groups: each member gets its own copy of the request input. Changes to query, form and JSON input, attributes, headers, cookies, server values, files and the user, route and session resolvers are merged back (later registration wins per key; nested arrays merge recursively, lists are replaced). Response headers and cookies are merged per member. Members use the request's connections, not per-task ones.

### Fixed
- HTTP client persistent connections now take effect. `Http::persistentConnections()` / `withPersistentConnections()` stored their options but never applied them. On Guzzle 8 the default handler is now built with `transport_sharing` set to the persistent-prefer mode; on Guzzle 7 the persistent share handle is passed as `CURLOPT_SHARE`.
- HTTP client persistent requests no longer throw `Undefined constant GuzzleHttp\TransportSharing::PERSISTENT_PREFER` on Guzzle 7.11 to 7.15, which ship `TransportSharing` without the persistent modes. The handler path is chosen by that constant now, not by the class, so those versions use the Guzzle 7 `CURLOPT_SHARE` path.
- Queue workers now honour SIGTERM, SIGINT, SIGQUIT, SIGUSR2 and SIGCONT while busy. The Revolt signal watchers only ran while the worker slept, so a worker draining a backlog never saw the stop signal and was killed mid-job on deploy. `Worker::daemon()` now gives the event loop one non-blocking pass at the top of every iteration and after each job (once that job's timeout alarm is cleared, so a finished job cannot be timed out while other fibers delay the resume); this works in the main context and inside a fiber (Horizon, torque).
- A queue worker cancels its Revolt signal watchers and unchains its mid-job pcntl handlers when `daemon()` returns or throws, and in `stop()` and `kill()`. Before, a finished worker stayed registered: it kept the event loop referenced and itself in memory, and its leftover watcher kept the Revolt driver from installing its pcntl handler again, so a later worker in the same process (or after another handler had replaced the SIGTERM handler) never saw SIGTERM, SIGINT or SIGQUIT.

### Known differences
- HTTP client persistent connections apply only to Guzzle's own cURL handler. A custom or global handler, including the Fledge fiber handler (which pools its own connections), is left unchanged. On Guzzle 8 the shared locks are fixed at DNS, connections and SSL sessions.
- Fiber-driver tasks compared with the sync driver:
  - Tasks do not run inside the parent's open transaction and do not see its uncommitted writes. A task that writes a row the parent's open transaction has locked waits for the lock timeout.
  - Models, query builders and connection objects created in the parent keep the parent's connection when used in a task.
  - A nested `Concurrency::run()` gives each subtask its own connections.
  - `DB::purge()`, `disconnect()` and `reconnect()` inside a task act on the shared connection.
  - Redis connections are shared between tasks. `MULTI`/`EXEC`, `WATCH`, `SELECT` and blocking commands issued by concurrent tasks on the same connection interleave, so a task that needs them should use its own connection name or not run them concurrently.
  - A task cannot be killed from outside, unlike the process driver's child processes: on a timeout it stops only at an await that receives `TaskCancellation::current()`, otherwise it finishes in the background.
  - The timeout bounds the whole `run()` call and stops tasks only cooperatively; the process driver applies it per process and kills the process, and the sync driver ignores it. On a timeout the fiber driver throws `Fledge\Async\CancelledException` (with a `TimeoutException` as previous), the process driver `Illuminate\Process\Exceptions\ProcessTimedOutException`.
- When Revolt is available, SIGTERM, SIGINT and SIGQUIT still reach a running job mid-run: a pcntl handler chained in front of the Revolt driver's dispatches `WorkerInterrupted` and calls `Interruptible::interrupted()` (with `JobInterrupted`) while the job runs, and the Revolt watcher skips the delivery it already handled. Jobs that yield to the loop are handled by the watcher during the job. Without Revolt the worker falls back to `pcntl_signal()` as before. What stays different from stock:
  - With ext-uv, ext-ev or ext-event loaded the chaining is off and signals are seen at event-loop ticks between jobs (or when the job yields), as before.
  - A listener or `interrupted()` that does fiber I/O while a CPU-bound job runs gets a reported `FiberError`, does not finish, and breaks the worker's event loop: in the main context the worker exits at the next tick with an uncaught `Error`, inside a fiber the leftover I/O watcher resumes the worker at the wrong point and the loop fails. Keep such code free of fiber I/O, or override `supportsJobSignalChaining()` to return `false` for between-jobs handling.
  - `WorkerPausing` / `WorkerResuming` fire at the next event-loop tick, not mid-job.
  - CPU-bound code inside a fiber the job started itself is notified at the next tick or after the job.

## v13.42.0.2 - 2026-11-11

### Fixed
- No runtime changes. `SleepFiberTest::testSleepOutsideFiberStillBlocks` floor loosened from 29 ms to 20 ms to absorb Windows timer resolution.
- `Uri::origin()`, the fiber pairing and the other v13.42.0 changes stay in v13.42.0.1.

## v13.42.0.1 - 2026-11-11

### Synced
- Synced with Laravel v13.42.0.
- `Support/Uri.php`: the new upstream `Uri::origin()` is implemented natively on PHP 8.5 `Uri\Rfc3986\Uri` instead of league/uri. It returns the WHATWG tuple origin for http, https, ws, wss and ftp, omits the default port, lowercases scheme and host, and returns null for opaque origins.

### Changed
- Requires `webpatser/fledge-fiber` ^13.42.0.1: upstream now nulls the connection PDO on a lost-connection commit failure, which in fledge-fiber's native driver would drop the shared pool. fledge-fiber 13.42.0.1 keeps the pool and discards only the failing fiber's write lease.
- Fledge-only `CacheFailoverStoreTest` cases converted to `JMac\Testing\Double`, following upstream's move off Mockery.
- CI: the Redis Cluster jobs start their nodes from the `redis:8.0` Docker image instead of apt, and use `redis-cli` via `docker exec`.
- Removed the stale `webpatser/fledge-fiber-database`, `-http` and `-redis` suggestions (those packages never existed; fledge-fiber is required directly).

## v13.40.0.1 - 2026-11-04

### Synced
- Merged Laravel v13.39.0..v13.40.0 (47 upstream commits, 105 files).
- Conflicts (2): `Foundation/Application.php` (kept the typed `const string VERSION`, took value 13.40.0) and the import block of `tests/Support/SupportUriTest.php`. `Cache/RedisTaggedCache.php` (per-tag flush), `Console/Scheduling/Schedule.php` (`whenTaskRunsLongerThan`) and `Support/Facades/Request.php` applied cleanly on top of Fledge's changes.
- New upstream files: `Foundation/Cloud/SocketHandler.php`.
- Optimizations: the PHP 8.x scan of the upstream delta found nothing worth changing, so there is no `.2` release.
- Tests: 16624 tests, 16041 passed, 583 skipped, 0 failures; phpstan src and types configs clean; all CI workflows green.

## v13.39.0.2 - 2026-10-28

### Optimized
- `Routing/Router.php`: the excluded-middleware subclass check in `resolveMiddleware()` now uses `array_any()` instead of building a `Collection` per middleware.
- Upstream v13.39.0 delta otherwise contained no further PHP 8.5 optimization candidates.

## v13.39.0.1 - 2026-10-28

### Synced
- Merged Laravel v13.38.0..v13.39.0 (62 upstream commits, 174 files).
- Conflicts (2): `Foundation/Application.php` (kept the typed `const string VERSION`, took value 13.39.0) and `Redis/Connections/PhpRedisConnection.php` (kept Fledge's `LOST_CONNECTION_MESSAGES` constant, appended upstream's new 'Broken pipe' entry). `Queue/Worker.php` (upstream try/finally so JobAttempted always receives a duration), `Cache/RedisStore.php` (SCAN_PREFIX-aware currentTags match) and the Http client files applied cleanly on top of Fledge's fiber-aware and persistent-cURL code.
- New upstream files: `Foundation/Testing/Attributes/WithoutMigrationEvents.php`, `Session/Console/SessionGarbageCollectCommand.php`.
- Optimizations: deferred to v13.39.0.2.
- Tests: 16451 tests, 15878 passed, 573 skipped, 0 failures; phpstan src, types and fledge configs clean.

### Behaviour changes
- `BelongsToMany::forceCreate()` (laravel/framework#62136, first released in Laravel 13.39) now also attaches the pivot row; before, it only inserted the related row. Code that also calls `attach()` now links twice: remove that call, or use `forceCreate()` on the related model when no link is wanted. The attach fails when the pivot table has a required column without a default; pass its value through `$joining`.

## v13.38.0.4 - 2026-10-27

### Added
- Static analysis: `phpstan.fledge.neon.dist` runs PHPStan level 8 over the Fledge-only code that has no upstream counterpart (`src/Fledge`, the bench command and scenarios, `Concurrency/FiberDriver`, `Routing/ConcurrentMiddlewareGroup`, `Http/Client/PersistentCurlShareManager`, and the `SuspendsFibers` traits through host classes in `tests/Fledge/PHPStan/`). A new `fledge-static-analysis` GitHub Actions workflow runs it on every push; `composer.json` gains the matching script (`analyse:fledge`).

### Fixed
- Console: `fledge:bench --scenario` without a value now reports an unknown scenario instead of throwing a `TypeError`.
- Type issues reported by the new level 8 config fixed in `ScheduleWorkCommand`, `FiberDriver`, the bench scenarios, `BenchCommand`, `PersistentCurlShareManager` and `ConcurrentMiddlewareGroup`.

## v13.38.0.3 - 2026-10-24

### Security
- Support: `Uri` now hardens IDN host handling against fullwidth delimiter smuggling (fullwidth lookalikes of `/`, `?`, `#`, `@` or `:` in a host could normalize into URI delimiters and change the effective host). IDNA conversion is nontransitional (so `ß` becomes `xn--strae-oqa.de`, not `strasse.de`), conversion errors reject the host, and IDN hosts containing `_` are rejected, matching `league/uri`. Plain ASCII hosts are unaffected.
- Http: `RedirectResponse::enforceSameOrigin()` falls back instead of throwing `Uri\InvalidUriException` when the target host is rejected by the IDN hardening (e.g. `example.com／evil.com`).
- Http: persistent cURL share handles now reject `CURL_LOCK_DATA_COOKIE`, so cookies can no longer leak between unrelated requests sharing a persistent handle.

### Added
- Http: `Http\Client\Factory::flushState()` resets the global handler and other static state for long-running workers. `Factory::$globalHandler` is documented as boot-time only.

### Fixed
- Cache: `RedisTagSet` and `RedisTaggedCache` now issue the tag set `ZADD` and the tagged flush `DEL` sequentially instead of concurrently on one socket.
- Tests: regression tests added for each of the above.

## v13.38.0.1 - 2026-10-21

### Synced
- Merge upstream Laravel v13.36.0 -> v13.38.0.
- Conflicts: `Cache/Limiters/ConcurrencyLimiter.php` keeps the fiber-aware `SuspendsFibers` sleep and takes upstream's `Carbon::now()->getTimestamp()`; `Collections/Traits/EnumeratesValues.php` `whereBetween()` takes upstream's `getArrayableItems` and keeps native `array_first()`/`array_last()`; `composer.json` takes `intervention/image ^4.2`; `Foundation/Application.php` `VERSION` stays a typed `const string`; `Support/Facades/App.php` docblock regenerated with the facade documenter.
- New upstream files accepted: `Foundation/Http/HealthCheck.php` and `Foundation/Http/Middleware/PreventStaleDatabaseReads.php`. `Foundation/LaravelCloudJsonFormatter.php` was removed upstream and is removed here too.
- No new PHP 8.5 optimizations in this upstream range.
- Tests: 16,350 tests in the full suite (15,777 passed, 573 skipped, 0 failures).

## v13.36.0.3 - 2026-10-21

### Fixed
- Queue: statement-level `push()`, `pushRaw()` and `later()` calls whose job id is ignored are now cast to `(void)`, so drivers that mark those methods `#[\NoDiscard]` (Torque up to 0.18.0) no longer turn a PHP 8.5 warning into an `ErrorException`. Affected for real: `queue:retry` (`Console/RetryCommand.php`, `pushRaw()`) and the base `Queue::bulk()` (`push()`, used by `Bus::batch()` and `Batch::add()` on drivers without their own `bulk()`). The `(void)` casts remain only in `Queue.php` and `Console/RetryCommand.php`; the concrete drivers' `bulk()` loops (`RedisQueue`, `BeanstalkdQueue`, `FailoverQueue`) keep plain calls because their methods carry no `#[\NoDiscard]` and PHPStan rejects the cast there (`method.inVoidCast`). Ternary call sites (`QueueFake`, `Events\Dispatcher`) and `pushOn()`/`laterOn()` callers do not trip the check and are unchanged.
- Pipeline: `send()`, `through()`, `pipe()` and `via()` no longer carry `#[\NoDiscard]`, because they implement `Contracts\Pipeline\Pipeline` and are mutating fluent setters; a bare `$pipeline->send($x);` statement in third-party code no longer turns a PHP 8.5 warning into an `ErrorException`. Covered by `tests/Pipeline/PipelineNoDiscardTest.php`.
- Tests: `tests/Queue/QueueNoDiscardTest.php` runs `queue:retry all` and `Queue::bulk()` against a `#[\NoDiscard]` queue double with warnings promoted to exceptions.
- Tests: `tests/Support/SleepFiberTest.php` `testSleepOutsideFiberStillBlocks` lower bound loosened by 1 ms (29 instead of 30) to tolerate Windows timer resolution.

## v13.36.0.2 - 2026-10-14

### Optimized
- `Broadcasting/Mercure/CreatesMercureDrivers.php`: `broadcastsToSynchronousMercureConnections()` foreach-with-early-return replaced by `array_all()` (empty list still false).
- `Support/Number.php`: `pairs()` uses `array_last()` instead of `end()` (no internal pointer move).
- `Validation/Rules/IpAddress.php`: allowed versions moved from a private array property to `private const array ALLOWED_VERSIONS`, with strict `in_array()`.
- `View/Compilers/BladeCompiler.php`: `DEFAULT_ECHO_FORMAT` is now a typed `const string`; `#[\Override]` on `getCompiledPath()`.
- `Database/Eloquent/Relations/HasOneOrManyThrough.php`: `#[\Override]` on `touch()`.
- Tests: scoped Broadcasting, Support, View, Validation and Database suites green (2,942 passing); phpstan clean.

## v13.36.0.1 - 2026-10-14

### Synced
- Merge upstream Laravel v13.35.0 -> v13.36.0. Headline upstream changes: parameterized validation rule classes for the remaining rules plus the `ParameterizedRule` contract; `Worker::$flushStickyConnections` to flush sticky connections between jobs; `MySqlConnection::olap()`; case-insensitive `Schema::getColumn()`; and the FrankenPHP Mercure hub guard with synchronous Mercure broadcasting by default.
- Conflicts (5): `composer.json` (took `phpstan/phpstan 2.3.1`, up from Fledge's 2.2.15 pin; both phpstan configs clean on it); `Foundation/Application.php` typed `const string VERSION` bumped to `13.36.0`; `Redis/Connections/PhpRedisConnection.php` new "Can't communicate with any node in the cluster" message added to the typed `LOST_CONNECTION_MESSAGES` constant; `Database/Schema/Builder.php` `getColumn()` keeps `array_find()` with upstream's case-insensitive match; `Support/Facades/Blade.php` upstream docblock order. `install-nightly.yml` stays deleted.
- Note: merged as a 3-way merge against v13.35.0 instead of git's ancient squash merge-base, which cut 67 noisy conflicts down to 5.
- No new dependencies and no polyfills.
- Tests: 15,684 passing in the full suite (16,242 tests, 48,620 assertions, 0 failures). Both phpstan configs clean.

## v13.35.0.2 - 2026-10-07

### Optimized
- `Support/Testing/Fakes/MatchesProperties.php`: `resolveTruthTest()` wrapped the expected-properties array in a `Collection` just to call `every()`; replaced by a native `array_all()` (same value, key argument order), dropping the per-call Collection allocation and the now unused import.

## v13.35.0.1 - 2026-10-07

### Synced
- Merge upstream Laravel v13.34.0 -> v13.35.0. Headline upstream changes: the `HasDefaultAttributes` Eloquent trait; the `MatchesProperties` fake helper; `Worker::memoryExceeded()` accepting a percentage; the QUERY HTTP verb on the router; and `Schedule::alwaysOnOneServer()`.
- Conflicts (3): `Foundation/Application.php` kept the typed `const string VERSION`, bumped to `13.35.0`; `.github/workflows/databases-nightly.yml` and `install-nightly.yml` stay deleted (no-nightly-CI policy).
- No new dependencies and no polyfills.
- Tests: 16,056 passing in the full suite (47,946 assertions, 0 failures).

## v13.34.0.3 - 2026-10-03

### Fixed
- `Support/Sleep.php` plus new `Support/Concerns/SuspendsFibers.php`: every `Sleep` (so `retry()`, sync `Http::retry()`, `Timebox`, the Redis limiters, `LazyCollection::throttle`) now suspends the current Revolt fiber instead of calling blocking `usleep()`, which froze every other fiber of a torque worker during a retry backoff; main-context and `Sleep::fake()` behaviour unchanged.
- Tests: `tests/Support/SleepFiberTest.php` added, 5 tests.

## v13.34.0.2 - 2026-09-30

### Optimized
- `Database/Schema/Builder.php`: `getColumn()` filtered the whole column list with `array_filter()` and then took `array_first()`; replaced by a single native `array_find()` that stops at the first match.
- Tests: 15,944 passing in the full suite. Both phpstan configs clean.

## v13.34.0.1 - 2026-09-30

### Synced
- Merge upstream Laravel v13.33.0 -> v13.34.0.
- `phpstan/phpstan` moves to upstream's `2.2.15` (replacing the `2.2.14` pin) and `orchestra/testbench-core` to `^11.5.0`.
- `.github/workflows/install-nightly.yml` and `databases-nightly.yml` stay deleted (no-nightly-CI policy).

## v13.33.0.2 - 2026-09-23

### Optimized
- `Cache/MemoizedTaggedCache.php`: `many()` called `array_is_list($defaults)` on every iteration of its `foreach`; hoisted to `$isList` once before the loop.
- `Database/Connectors/PostgresConnector.php`: `getDsn()`'s nested `addServerOptions(addKeepaliveOptions(addSslOptions(...)))` calls rewritten as a `|>` pipe chain, reading top to bottom in the order the options are applied.
- `Foundation/Cloud/FailedJobProvider.php`: `failedJobsIterator()`'s `while (array_shift($payload->data))` popped and re-indexed the whole array on every job; replaced by a `foreach` over the current page, with an outer `while ($payload->data !== [])` handling pagination.
- `Foundation/Http/FormRequest.php`: `nearestClassWithAttribute()`'s two inner `foreach` loops with early returns replaced by `array_any()`.
- `Queue/Worker.php`: `$killOnTimeout`/`$killCallback` typed (`bool`, `?Closure`); `killUsing()` now wraps its argument in `Closure::fromCallable()`; `kill()` invokes `(static::$killCallback)($status)` directly instead of `call_user_func()`.
- `Redis/Connections/PhpRedisConnection.php`: `causedByLostConnection()`'s inline message array moved to `protected const array LOST_CONNECTION_MESSAGES` so it is not rebuilt on every call.
- `Redis/Connections/PredisConnection.php`: `getPrefix()` moved back above `parseParametersForEvent()`, so that method's docblock sits on the method it documents again (the two had drifted apart in an earlier merge).
- Tests: unchanged by the rewrites at 15,162 passing (15,705 total, 543 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs clean. All 7 GitHub workflows green.

## v13.33.0.1 - 2026-09-23

### Synced
- Merge upstream Laravel v13.32.0 -> v13.33.0 (49 commits, 44 files under `src/`, 137 files in the full delta).
- Conflicts (4): `composer.json` kept `webpatser/fledge-fiber`, took upstream's `brick/math ^0.20 || ^1.0` widening; `Foundation/Application.php` bumped the typed `const string VERSION` to `13.33.0`; `Queue/Worker.php` kept Fledge's closure form for the SIGALRM `$timeoutHandler`, folded in upstream's `killOnTimeout`/`killUsing()` support inside it, and dropped the `true` restart_syscalls argument from `pcntl_signal(SIGALRM, $timeoutHandler)` per upstream #61590 (the callback itself gets typed in v13.33.0.2); `.github/workflows/databases-nightly.yml` stays deleted (no-nightly-CI policy).
- `phpstan/phpstan` pinned to `2.2.14`: `2.2.15` loosens inferred types on `Arr`/`Collection`/`LazyCollection` and breaks 7 assertions in `types/Support`; this is an upstream phpstan issue, the pin lifts once upstream adapts.
- Companion release: `webpatser/fledge-fiber` v13.33.0.0 adds pgsql `server_options` support to `FledgePostgresConnector`, mirroring upstream `PostgresConnector::addServerOptions()`.
- Tests: 15,162 passing (15,705 total, 543 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs clean (after pinning to 2.2.14). All 7 GitHub workflows green on the sync commit before tagging.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, the pipe-operator `Pipeline`, typed class constants, `#[\NoDiscard]`, and the Fiber concurrency files all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.32.0.2 - 2026-09-16

### Optimized
- `Broadcasting/Broadcasters/MercureBroadcaster.php`: `auth()` validated the channel list by building an `array_filter()` copy and comparing it back to the full array, allocating a second array and walking every name even when the first one already disqualified the request; replaced by a short-circuiting `! array_all($channelNames, fn ($name) => is_string($name))`. This runs on every `/broadcasting/auth` request.
- `Database/Schema/Builder.php`: `hasIndex()` searched the index list with a `foreach` and an early return; replaced by `array_any()`, matching the `array_any()` form `hasColumns()` already uses in the same file.
- `Foundation/Console/EnvironmentEncryptCommand.php`: `encryptWhileMaintainingReadability()` located the matching line with a nested `foreach` and a `break`; replaced by `array_find_key()`.
- Nothing else qualified: the four new Mercure classes declare no class constants to type, upstream's `containsStrict()` rewrite already uses `array_any()`, `QueueManager`'s pause/resume enum support already goes through `enum_value()`, and the new `once()` memoisation in `Job::payload()` is left exactly as upstream wrote it.
- Tests: unchanged by the rewrites at 15,051 passing (15,597 total, 542 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs clean. All 7 GitHub workflows green.

## v13.32.0.1 - 2026-09-16

### Synced
- Merge upstream Laravel v13.31.0 -> v13.32.0 (37 commits, 42 files under `src/`, 76 files in the full delta). Headline upstream changes: a Mercure broadcast driver (`Broadcasting/Broadcasters/MercureBroadcaster.php` plus `Broadcasting/Mercure/{CachingTokenProvider,ChannelEncrypter,CreatesMercureDrivers}.php`, wired into `broadcasting:install` with an `echo-js-mercure` stub); `\UnitEnum` queue names accepted by queue pause/resume; the exception now passed as a third argument to the Eloquent violation callbacks; `copyToDisk()`/`moveToDisk()` on the filesystem adapter; `RedisTaggedCache::touch()` re-syncing the tag entry TTL; `collapseWithKeys()` no longer dropping outer string keys; `containsStrict()` matching nulls correctly; multibyte fixes in `Str::password()` and `Str::camel()`; an `addToMiddlewarePriorityAfter()` placement fix; lowercase comparison in `hasIndex`; `Factory::raw()` with a zero count; `SessionHandlerInterface` stubs for PHP 9; `Authorizable` accepting a `UnitEnum`; `isManagedQueue` on `CloudManager`; the SQS FIFO message group id; `Job::payload()` memoised with `once()`; and `env:encrypt` preserving unchanged values.
- Conflicts: 28 outside the upstream delta restored from `fledge-13`, 15 inside the delta but untouched by Fledge taken from upstream wholesale, 5 auto-merged and verified by hand (`Collections/Collection.php`, `Collections/Traits/EnumeratesValues.php`, `Database/Eloquent/Concerns/HasAttributes.php`, `Foundation/Http/Kernel.php`, `Broadcasting/composer.json`), 6 hand-merged:
  - `composer.json` (root): phpstan raised to `^2.2.14` and the new `symfony/mercure ^0.8.0` / `web-token/jwt-library ^4.1` require-dev entries plus their matching `suggest` lines taken; `php: ^8.5`, the fledge-fiber deps, the absent `league/uri` and the removed polyfills kept.
  - `Cache/RedisTaggedCache.php`: upstream's new `touch($key, $ttl)` override added, re-writing the tag entry with the new TTL; the Fledge body (`SuspendsFibers`, the polymorphic `$connection->getPrefix()` in `flush()`, the fiber-concurrent `flushValues()`/`deleteChunk()`) kept.
  - `Database/Eloquent/Model.php`: the three third-argument docblocks for the violation callbacks taken; upstream's `fill()` rewrite auto-merged cleanly.
  - `Filesystem/FilesystemAdapter.php`: upstream's `copyToDisk()`/`moveToDisk()` and the `FilesystemFactory` import landed; the shared `static $pathNormalizer` from v13.30.1.2 kept.
  - `Foundation/Application.php`: keep the typed `const string VERSION`, bumped to `13.32.0`.
  - `Queue/SqsQueue.php`: upstream's separate `if ($isFifo && is_null($messageGroupId))` FIFO branch taken; exactly one typed `MAX_MESSAGES_PER_BATCH` after de-duplicating the squash copy.
- Squash-merge artifacts (the usual suspects): `install-nightly.yml` and `databases-nightly.yml` both resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again (eleventh sync in a row, reduced back to a single block), and `Database/Schema/MySqlSchemaState.php` and `Routing/RouteUrlGenerator.php` checked back to identical with `fledge-13`. One new variant: `Session/ArraySessionHandler.php` came out of the merge with a duplicated `create_sid()` stub and was reset to upstream, which Fledge had never touched. `config/broadcasting.php` takes the upstream Mercure connection. The three between-sync v13.31.0.2 optimizations (`SupportsPivotInverseRelations.php`, `RedisQueue.php`, `AssertableJsonString.php`) all survived the squash.
- Tests: 15,051 passing (15,597 total, 542 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs (src and types) clean. All 7 GitHub workflows green on the sync commit before tagging.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, the pipe-operator `Pipeline`, typed class constants, `#[\NoDiscard]`, and the Fiber concurrency files all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.31.0.2 - 2026-09-10

### Optimized
- `Testing/AssertableJsonString.php`: `assertMissingPath()` built two `Collection`s per call (one to walk the dotted keys, one to join the pattern) just to answer a yes/no question; both round-trips are gone in favour of `array_any()` over `array_keys(Arr::dot(...))` and a plain `implode()`/`array_map()` for the pattern.
- `Database/Eloquent/Relations/Concerns/SupportsPivotInverseRelations.php`: upstream's new `guessPivotInverseRelation()` searched the candidate list with `Arr::first()` and a callback; replaced by native `array_find()`, and the now-unused `Arr` import dropped.
- `Queue/RedisQueue.php`: `scanQueueKeys()` grew the result with `array_merge()` inside the SCAN loop, re-copying the accumulated array on every page; replaced by `array_push($keys, ...$batch)` so each page is appended in place.

## v13.31.0.1 - 2026-09-10

### Synced
- Merge upstream Laravel v13.30.1 -> v13.31.0 (49 commits, 194 files). Headline upstream changes: `totalSize()` on every queue driver plus `Foundation/Cloud/Queue`; a new `Queue\Events\JobInterrupted` event dispatched from the worker signal path; `Worker::registerTimeoutHandler()`/`kill()` now carry the connection name and queue into `WorkerStopping`; `SupportsPivotInverseRelations` (pivot inverse relation guessing); cluster-safe `RedisQueue::bulk()` chunking; `Container::buildSelfBuildingInstance()` wrapped in try/finally; `Model::resolveCustomBuilderClass()` via `resolveClassAttribute()`; the `PhpRedisConnection::command()` retry also catching `ErrorException` and "Connection reset by peer"; `command_retries` on the `PhpRedisConnector` cluster path; `Database\Connection::getName()` returning `name::direct` for the direct read/write type; `assertSentOnDemandOnce`/`assertSentToOnce` on the Notification fake; and the `releases.yml` action-gh-release pin bumped to v3.0.3.
- Conflicts: 5 hand-merged:
  - `Queue/Worker.php`: upstream's `registerTimeoutHandler($connectionName, $queue, ...)` and 5-argument `kill()` taken; the Fledge SIGALRM closure now captures connection and queue and calls the new `kill()` arity, and the `JobInterrupted` dispatch in `notifyJobOfSignal()` added. The typed `EXIT_*` constants, `$signalWatchers` and the Revolt `listenForSignals()`/`sleep()` implementations kept.
  - `Foundation/Application.php`: keep the typed `const string VERSION`, bumped to `13.31.0`.
  - `Foundation/Cloud/Queue.php`: upstream's new `totalSize()` taken but written as `array_sum(array_map($this->size(...), ...))` to match the three v13.30.1.2 aggregates; the `Collection` import stays removed.
  - `Queue/SqsQueue.php`: upstream's `totalSize()` added; exactly one typed `MAX_MESSAGES_PER_BATCH` after de-duplicating the squash copy.
  - `Redis/Connections/PhpRedisConnection.php`: upstream's retry change merged; the typed `RETRYABLE_COMMANDS` constant kept.
- Squash-merge artifacts (the usual suspects): `install-nightly.yml` and `databases-nightly.yml` both resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again (tenth sync in a row), the stale `@phpstan-ignore` in `MySqlSchemaState.php` resurrected again (re-deleted), and a duplicated `use function enum_value` import in `Routing/RouteUrlGenerator.php` (removed). Upstream's test fixture move to `tests/Routing/Fixtures/` was taken as-is.
- Tests: 14,904 passing (15,450 total, 542 skipped, 45,161 assertions); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs (src and types) clean. All 7 GitHub workflows green on the sync commit before tagging.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, the pipe-operator `Pipeline`, typed class constants, `#[\NoDiscard]`, and the Fiber concurrency files all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.30.1.2 - 2026-09-02

### Optimized
- `Foundation/Cloud/Queue.php`: the three new `totalPendingSize()`/`totalDelayedSize()`/`totalReservedSize()` aggregates dropped the `new Collection(...)->sum(closure)` wrapper for `array_sum(array_map($this->pendingSize(...), ...))`, using first-class callables and removing a Collection allocation per call on what Cloud polls on a loop. The `Illuminate\Support\Collection` import went with it.
- `Filesystem/FilesystemAdapter.php`: upstream's new `Storage::path()` root confinement allocated a `WhitespacePathNormalizer` on every call; the normalizer is stateless, so it now lives in a shared `static $pathNormalizer` populated with `??=`. `path()` is a hot local-disk call.
- Nothing else qualified: upstream added no untyped class constants this cycle (`Application::VERSION` stays the typed Fledge constant), `WorkerStopReason::description()` is already a `match`, `SqlServerConnector::escapeSqlSrvDsnValue(...)` and `Cloud\Events::connect()` already use first-class callables, and the three `foreach` loops in the new `ParsesSqlServerConfigurationUrls` trait all build transformed maps rather than search for a single element, so `array_find`/`array_any` do not apply.

## v13.30.1.1 - 2026-09-02

### Synced
- Merge upstream Laravel v13.29.0 -> v13.30.1 (42 commits, 73 files; 1,425 insertions, 67 deletions). Headline upstream changes: the queue worker stop reason now surfaces in `queue:work` output (`Worker::stop()` and the `WorkerStopping` event both gain `$connectionName`/`$queue`, plus `WorkerStopReason::description()`); `DevCommands::withoutVendorCommands()`/`withoutDefaultCommands()` opt-outs; `Storage::path()` confined to the configured disk root via Flysystem's `WhitespacePathNormalizer`; Microsoft SQL Server DSN connection strings (new `Support/Traits/ParsesSqlServerConfigurationUrls.php` trait wired into `ConfigurationUrlParser`, plus connection-string escaping in `SqlServerConnector`); `route:cache` restoring the facade application after booting a fresh one; `Collection::chunkBy()`; `dropVectorIndex()` on the Blueprint and the Postgres/MariaDB grammars; `spl_object_id` replacing `spl_object_hash` in the container, global scopes and `Onceable`; `RedisTaggedCache` only writing tag entries after the underlying store write succeeds; `Kernel::findCommand()`; `QueueManager::createPayloadUsing()`; `Handler::contextForException()`; a bool return and injectable socket factory on Cloud `Events::emit()`; a quadratic wildcard-rule expansion fix in validation; and a recaller hash check in `SessionGuard`.
- Conflicts: 44 files conflicted off the ancient squash base; 23 outside the upstream delta kept from Fledge, 16 inside the delta but untouched by Fledge taken from upstream wholesale, 5 hand-merged:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.30.1`.
  - `Cache/RedisTaggedCache.php`: upstream's write-then-tag reordering taken across `add`/`put`/`increment`/`decrement`/`forever`; the `SuspendsFibers` trait, the polymorphic `$connection->getPrefix()` in `flush()`, and the fiber-concurrent `flushValues()`/`deleteChunk()` kept. The auto-merge left the old pre-call `addEntry()` in `decrement()` next to upstream's new post-call one, which would have double-counted every decrement; the stale copy was removed.
  - `Foundation/DevCommands.php`: upstream's vendor/default command opt-outs taken; Fledge's `array_find()` in `resolveSource()` kept.
  - `Foundation/Exceptions/Handler.php`: upstream's new `contextForException()` auto-merged; the first-class-callable conversions and `array_any` in `shouldStopRetries()`/`shouldntReport()` kept.
  - `Queue/Worker.php`: upstream's wider `stop()` signature and its two `daemon()` call sites taken, along with the `int|float $startTime` docblock; the typed `EXIT_*` constants, `$signalWatchers`, the Revolt `listenForSignals()`/`sleep()` implementations and the pcntl SIGALRM rationale comment kept.
- Squash-merge artifacts (the usual suspects): `install-nightly.yml` and `databases-nightly.yml` both resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again (ninth sync in a row), the typed `MAX_MESSAGES_PER_BATCH` in `SqsQueue.php` duplicated by an untyped upstream copy, and the stale `@phpstan-ignore` in `MySqlSchemaState.php` resurrected again. All four were caught by a systematic sweep comparing the merged tree against `fledge-13` for files outside the upstream delta, which is a faster check than waiting for phpstan or the test suite to trip over them.
- A rename/rename conflict on the test enum fixtures (`tests/Integration/Database/Enums.php` renamed on both sides) cross-wired the namespaces of `tests/Database/Fixtures/Enums/Enums.php` and `tests/Integration/Database/Fixtures/Enums.php`; both were restored from upstream, where the two layouts are already identical.
- Tests: 14,834 passing (15,377 total, 539 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs clean. All 7 GitHub workflows green on the sync commit before tagging.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.29.0.2 - 2026-08-27

### Optimized
- `Queue/AwsCredentialCache.php`: typed the three new class constants (`const int REFRESH_WINDOW`/`LOCK_SECONDS`/`LOCK_WAIT_SECONDS`), matching the typed-constant pattern used across Fledge.
- Nothing else qualified: `AsVector` already uses first-class callables and named arguments, `NotificationSkipped` uses promoted constructor properties, `CloudManager` is thin macro plumbing, and the new `FormRequest::dotInputKeys()` / `QueueFake::totalPendingSize()` additions carry no replaceable loop shapes.

## v13.29.0.1 - 2026-08-27

### Synced
- Merge upstream Laravel v13.26.1 -> v13.29.0 (63 commits, 329 files; 326 files changed in the squash, 4,186 insertions, 622 deletions). Note: upstream tagged v13.28.0 directly on a merge commit with no release notes, and v13.29.0 adds only the version-bump commit on top of it, so the v13.29.0 GitHub release looks empty; everything landed in v13.27.0/v13.28.0. Headline upstream changes: an AWS credential cache for SQS queues (`AwsCredentialCache`, cross-process refresh locking); `Model::refreshForUpdate()`; a `NotificationSkipped` event; the `AsVector` Eloquent cast plus a MariaDB vector-distance SQL fix; a macroable `CloudManager` with `Cloud` facade docblocks; opt-in query-binding masking in `QueryException` (`mask_bindings_in_exception_messages`); Postgres keepalive DSN options; PhpRedis `mget`/`hmget` false-guards; `FormRequest` unknown-field validation now escaping literal dots in keys; scoped singleton dedup in the container; and strict `in_array` in `validateDoesntContain`.
- Conflicts: 76 files conflicted off the ancient squash base; 17 outside the upstream delta kept from Fledge, 46 inside the delta but untouched by Fledge taken from upstream wholesale, 7 hand-merged:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.29.0`.
  - `Queue/SqsQueue.php`: upstream's new `totalPendingSize()`/`totalDelayedSize()`/`totalReservedSize()` taken; the auto-merge duplicated `MAX_MESSAGES_PER_BATCH` again (typed Fledge constant + upstream's untyped addition), caught by the test suite and de-duplicated.
  - `Redis/Connections/PhpRedisConnection.php`: kept the typed `RETRYABLE_COMMANDS` constant; upstream's `mget`/`hmget` guards auto-merged.
  - `Validation/Concerns/ValidatesAttributes.php`: upstream's strict `in_array` taken into Fledge's `array_all` form of `validateDoesntContain`.
  - `composer.json`: rector pinned to `2.6.3` and the test fixture path move taken; PHP 8.5 pins, polyfill removals, no `league/uri`, fledge-fiber and `laravel/pao` kept.
  - `.github/workflows/databases.yml` / `redis.yml`: upstream's timeout bumps and the retry-wrapped Redis cluster setup taken onto the Fledge matrices.
- Squash-merge artifacts (the usual suspects): `install-nightly.yml` resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again (eighth sync in a row, this time caught locally), the stale `@phpstan-ignore` in `MySqlSchemaState.php` resurrected again (re-deleted, caught by phpstan).
- Tests: 14,778 passing (15,318 total, 536 skipped); only the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors remain. Both phpstan configs clean. All 7 GitHub workflows green on the sync commit before tagging.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`, including upstream's `data_set` -> `Arr::set` swap in `withQuery()` carried into the Fledge implementation), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.26.1.2 - 2026-08-19

### Optimized
- `Redis/Connections/PhpRedisConnection.php`: typed the new `RETRYABLE_COMMANDS` constant (`const array`), matching the typed-constant pattern used across Fledge.
- `Queue/QueueRoutes.php`: `getRoute()` foreach-with-early-return -> `array_find()` over the class/parent/interface/trait list, matching the `array_find` usage in `DevCommands` and `NodePackageManager`.
- Nothing else qualified: `Worker::raisePausedQueueEvents()` is already minimal `array_diff` work, the Guzzle 7/8 `responseFromException()` shim in `PendingRequest` deliberately uses runtime capability checks, and the new `ReadThroughFilesystem`/`FluentPromise`/`LazyPromise` classes already use promoted constructor properties and first-class callables.

## v13.26.1.1 - 2026-08-19

### Synced
- Merge upstream Laravel v13.25.0 -> v13.26.1 (62 commits, 113 files; 112 files changed in the squash, 3,634 insertions, 367 deletions). Headline upstream changes: Guzzle 8 support (constraints widened to `guzzlehttp/guzzle ^7.8.2 || ^8.0` with `promises ^3`, `psr7 ^3`, `uri-template ^2`, and the `PendingRequest` exception marshaling rewritten around `responseFromException()` / `marshalTransportException*()` to cover Guzzle 8's `ResponseException`); a PhpRedis command-retry mechanism (`RETRYABLE_COMMANDS` allow-list, `command_retries` config, retry loop on dropped connections, `discard()` cleanup when `pipeline()`/`transaction()` callbacks throw); `WorkerQueuePaused`/`WorkerQueueResumed`/`JobReleased` queue events; a read-through filesystem driver (`ReadThroughFilesystem` + adapter); process idle timeouts (`ProcessIdleTimedOutException`); lazy/fluent HTTP client promises; `throwUnless()` accepting callables; an `expandUrlParameters()` fast path; and `artisan dev` refinements (unpinned `@laravel/multiplex`, Pail/`package.json` presence checks).
- Conflicts: 67 files conflicted off the ancient squash base; 15 outside the upstream delta kept from Fledge, 43 inside the delta but untouched by Fledge taken from upstream wholesale, 9 hand-merged:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.26.1`.
  - `Http/Client/PendingRequest.php`: upstream's Guzzle 8 marshaling rewrite taken (only the `ResponseInterface` import conflicted); persistent-cURL wiring lives in `Factory`/`PersistentCurlShareManager` and carried through untouched.
  - `Queue/SqsQueue.php`: upstream's `resolveQueue()` calls in `getQueueableOptions()`/`getQueue()` taken; Fledge's typed constants kept (the auto-merge duplicated `MAX_MESSAGES_PER_BATCH`, caught by the test suite and de-duplicated).
  - `Cache/RedisTagSet.php`: kept the fiber-concurrent `addEntry()`; upstream's stringified cursor comparison in `entries()` auto-merged.
  - `Cache/RedisStore.php`: upstream's new `flushStaleTags` cursor test mocks `_prefix('')` directly, so `currentTags()` returns to upstream's per-client prefix `match` with Fledge's polymorphic `$connection->getPrefix()` as the default arm for fiber connections.
  - `Foundation/Console/DevCommand.php` / `Foundation/DevCommands.php`: upstream's multiplex unpinning and Pail/`package.json` guards taken; Fledge's `array_find()` in `resolveSource()` kept.
  - `composer.json` (root + Http package): Guzzle 8 constraint widening and `psr/http-message` promotion to `require` taken; PHP 8.5 pins, polyfill removals, no `league/uri`, fledge-fiber and `laravel/pao` kept.
  - `.github/workflows/databases.yml` / `tests.yml`: upstream's MySQL 8.4 + 9.7 matrix and 9.7 image bump taken onto the PHP 8.5-only Fledge matrices.
- Squash-merge artifacts (the usual suspects): `install-nightly.yml` resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again and caught by CI (restored, seventh sync in a row), the stale `@phpstan-ignore` in `MySqlSchemaState.php` resurrected again (re-deleted).
- Tests: 14,550 passing (15,085 total, 526 skipped). Besides the four known-environmental `RedisConnectionTest::*scansForKeys` cursor errors, four failures from dev-dependency drift appeared (`DatabaseEloquentBelongsToManyCreateOrFirstTest` partial-mock constructor with current Mockery, `DatabaseMigrationRefreshCommandTest` x3 on symfony/console's uninitialized `$defaultCommand`); all four reproduce identically on a pristine v13.25.0.2 worktree with fresh dependencies and on upstream laravel/framework's own 13.x CI (red since 2026-08-19). Root cause: Mockery 1.6.13/1.6.14 (released 2026-08-15/18) broke partial-mock constructors; `mockery/mockery` is capped at `^1.6.10 <1.6.13` in require-dev until a fixed release lands. With the cap, the suite is fully green except the four known cursor errors. Both phpstan configs clean.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.25.0.2 - 2026-08-17

### Optimized
- `Foundation/DevCommands.php`: `resolveSource()` foreach-with-early-return -> `array_find()` with a `?? []` fallback, matching the `array_find` usage in `NodePackageManager` and `InterventionDriver`.
- `Foundation/Console/DevCommand.php`: typed the new `MULTIPLEX_VERSION` constant (`const string`).
- Nothing else qualified: the `artisan dev` machinery is cold-path console code that already leans modern (enums, first-class callables), `Str::substrReplace()`'s new array handling is closure-driven, and the `DatabaseQueue`/`CallQueuedHandler` after-commit changes carry no replaceable loop shapes.

## v13.25.0.1 - 2026-08-17

### Synced
- Merge upstream Laravel v13.24.0 -> v13.25.0 (449 files, 10,576 insertions, 9,096 deletions; 54 of them under `src/`). Headline upstream changes: the new `artisan dev` command suite (`DevCommands` registry with priorities and backtrace-resolved sources, `DevCommandMode` enum for tabs/stream/inline output, `Console/DevCommand` orchestrating via `@laravel/multiplex`); queue pause/resume controls with `QueuesPaused`/`QueuesResumed`/`UniqueJobSkipped` events; `Http::withoutGlobalConfiguration()` for callback-scoped middleware/option suppression; `\UnitEnum` queue names across `SqsQueue` via `enum_value()` (and `partitionJobsByAfterCommit()` hoisted out); after-commit-aware bulk inserts in `DatabaseQueue`; `Image` driver `dimensions()`; array-aware `Str::substrReplace()`; `Response::withoutCookies()`; the HTTP retry callback now receiving the request method; a stricter stream-resource check in `Factory::psr7Response()`; and `brick/math ^0.19`.
- Conflicts: 121 files conflicted off the ancient squash base; 97 non-Fledge files taken from upstream wholesale, 24 Fledge-modified files hand-merged:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.25.0`.
  - `Http/Client/Factory.php`: upstream's `withoutGlobalConfiguration()` and the stream-resource `psr7Response()` check taken; persistent-cURL wiring (`persistentConnections()`, `newPendingRequest()` hook) and the fiber `globalHandler` API kept. `Facades/Http.php` docblock merged for both sides.
  - `Queue/SqsQueue.php`: upstream's `enum_value()` refactor taken wholesale, Fledge's three typed constants re-applied.
  - `Image/Drivers/InterventionDriver.php`: upstream's `dimensions()` taken, Fledge's `array_find()` in `transformationHandlerFor()` re-applied.
  - `Collections/Arr.php`: upstream's `prependKeysWith()` docblock generics taken, the merged `hasAny()` guard kept.
  - `composer.json` (root + Database/Image/Log/Pipeline/Validation packages): `brick/math ^0.19` taken; PHP 8.5 pins, polyfill removals, no `league/uri`, fledge-fiber and `laravel/pao` kept.
  - `RedisTagSet`, `Exceptions/Handler`, `Queue/Console/ClearCommand`, `NodePackageManager(s)`, `Facades/Request`: outside the upstream delta, Fledge's versions kept.
- Squash-merge artifacts (tree-level drift audit clean afterwards): `install-nightly.yml` resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again and caught by CI (restored, sixth sync in a row), the stale `@phpstan-ignore` in `MySqlSchemaState.php` resurrected again (re-deleted), and `CacheFailoverStoreTest` broke because upstream renamed `use Mockery as m;` to `use Mockery;` while the auto-merge kept Fledge's fiber-concurrency tests calling `m::mock()` (aligned to `Mockery::`).
- Tests: 14,455 passing (14,985 total, 523 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain. Both phpstan configs clean.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.24.0.1 - 2026-08-04

### Synced
- Merge upstream Laravel v13.23.0 -> v13.24.0 (381 files, 7,398 insertions, 1,674 deletions; 192 of them under `src/`). Headline upstream changes: a new `array_keys` validation rule (`Rules\ArrayKeys` with enum support, `validateArrayKeys`, and an `:unexpected` message placeholder); owner-aware unique job locks (`UniqueLock::acquire()` stamps `uniqueLockOwner` on Queueable jobs so `release()` can `restoreLock()->release()` instead of `forceRelease()`, with `CallQueuedHandler::uniqueJobLockShouldBeReleased()` guarding retries); a big console sweep migrating commands from `$name` + `getArguments()`/`getOptions()` to `$signature`; memoized route-name caches in `CompiledRouteCollection` (`routeNamesByMethod`/`routeNameByAction`) so `get()` and `getByAction()` no longer materialize every route; Unicode-safe case-insensitive `Str::replace()`/`Str::remove()` via `replaceWhileIgnoringCase()`; HEIC encoding, avif/heic/heif input support, and dominant-color sampling in the image drivers; circular container alias detection (`getAlias()` now throws `LogicException` instead of recursing forever); `Relation::noConstraintsForRelation()` for nested relation attributes; and `laravel/prompts ^0.3.11`.
- Conflicts in Fledge-modified files, all resolved small:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.24.0`.
  - `Collections/Arr.php`: dropped the redundant `$keys === []` re-check upstream still carries in `hasAny()` (Fledge's merged guard covers it); upstream's `forget()` reset-ordering fix taken. Upstream now ships `array_any()` in `hasAny()` itself, matching Fledge's earlier optimization.
  - `Foundation/Exceptions/Handler.php`: kept the first-class-callable and `array_any()` forms in `dontRetryWhen()`/`shouldStopRetries()`; upstream's `Collection::diff()` rewrite of `stopIgnoring()` taken.
  - `Queue/Console/ClearCommand.php`: kept the pipe-operator queue-name parsing from v13.22.0.2 while adopting upstream's `$signature` migration and dropped `getArguments()`/`getOptions()`; the now-unused `Stringable` import removed.
  - `Cache/RedisTagSet.php`: kept the fiber-concurrent `addEntry()` (`async`/`await` over `zaddEntry()`); upstream's hoisted `$connection`/`$prefix` locals in `entries()` and `flushStaleEntries()` taken.
  - `Container/Container.php`: upstream's `BindWhen` re-check in `getConcreteBindingFromAttributes()` and the new loop-based `getAlias()` taken; Fledge's `ReflectionClass` cache carried through.
  - `Image/*`: upstream's HEIC/dominant-color rewrite taken wholesale, Fledge's `array_find()` in `transformationHandlerFor()` and the typed `DEFAULT_QUALITY` constant re-applied.
  - `composer.json` (root + Image/Log/Pipeline packages): `laravel/prompts ^0.3.11` and the new `illuminate/conditionable`/`macroable` package deps taken; PHP 8.5 pins, no `league/uri`, fledge-fiber refs kept.
  - `Queue/SqsQueue.php`: dropped the untyped `MAX_MESSAGES_PER_BATCH` duplicate the auto-merge re-added next to Fledge's `const int` (fifth sync in a row).
  - `Database/Schema/MySqlSchemaState.php`: re-deleted the stale `@phpstan-ignore classConstant.notFound` the squash merge resurrected (same artifact as the last four syncs).
- Squash-merge artifacts caught by a tree-level drift audit (every file the upstream delta did not touch must match `fledge-13`, every upstream-only file must match `v13.24.0`): `install-nightly.yml` resurrected (re-deleted), the `permissions:` block in `tests.yml` duplicated again (restored), and the auto-merge silently dropped upstream's new `$job->shouldReceive('attempts')` expectation from `QueuedEventsTest` (restored, it backs the new unique-lock release guard).
- Tests: 14,387 passing (14,914 total, 523 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain. Both phpstan configs clean.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched (none were in the upstream delta). No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.
- No `.2` optimization tag this round: upstream's new code already leans modern (`array_all()` in `Str::replaceWhileIgnoringCase()`, first-class callables, memoized caches in `CompiledRouteCollection`), and the remaining candidates are cold-path console commands.

## v13.23.0.2 - 2026-07-30

### Optimized
- `Console/Scheduling/CronExpressionTimezoneConverter.php`: `end($values)` -> `array_last($values)` in `collapse()`, dropping the array-pointer mutation and matching the `array_last` usage in `Arr`.
- Nothing else qualified: upstream's rewritten timezone converter already leans modern (first-class callables via `intval(...)`, `str_contains`, named arguments), and the `CookieJar`, `LogManager`, `SesV2Transport`, and `CallQueuedHandler` deltas are too thin to benefit.

## v13.23.0.1 - 2026-07-30

### Synced
- Merge upstream Laravel v13.22.0 -> v13.23.0 (37 files, 847 insertions, 168 deletions; 24 of them under `src/`). Headline upstream changes: `CronExpressionTimezoneConverter` rewritten from scratch (full cron field expansion with ranges and steps, DST-aware offsets probed at the next two run dates, day-of-month shifting across month boundaries, bail-out to the original expression when a shift cannot be represented); a `monthly` log driver (`RotatingFileHandler::FILE_PER_MONTH` with `max_files`, and `daily` now also honoring `max_files`); SES v2 tenant support via the `X-SES-TENANT-NAME` header; unique job locks now released on every attempt, not just the first (`CallQueuedHandler` dropped its `attempts() <= 1` guards); path-aware `CookieJar::queued()` lookups; a Postgres `using()` clause for column type changes; monolog bumped to `^3.10`.
- Conflicts in Fledge-modified files, all resolved small:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.23.0`.
  - `Collections/Arr.php`: upstream's `last()` null guard was already present (carried early from PR #60887 in the v13.22.0.1 sync), so it merged to no net change; dropped the redundant `$keys === []` re-check upstream added to `hasAny()`, which Fledge's guard already covers.
  - `composer.json`: monolog `^3.10` taken; no `league/uri`, fledge-fiber and `laravel/pao` kept.
  - `Queue/SqsQueue.php`: dropped the untyped `MAX_MESSAGES_PER_BATCH` duplicate the auto-merge re-added next to Fledge's `const int` (fourth sync in a row).
  - `Database/Schema/MySqlSchemaState.php`: re-deleted the stale `@phpstan-ignore classConstant.notFound` the squash merge resurrected (same artifact as the last three syncs).
- CI workflows: upstream's only workflow change (the `actions/checkout` v7.0.1 pin) was already on `fledge-13` via dependabot, so the trees matched, but the squash merge still resurrected `install-nightly.yml` (re-deleted, no-nightly-CI policy, `databases-nightly.yml` also kept deleted) and duplicated the top-level `permissions:` block in `tests.yml`. GitHub rejects the duplicate YAML key at workflow startup with zero jobs, which local phpunit and phpstan cannot catch; the CI gate caught it and the fix landed as a follow-up commit before tagging, so the tag points at a fully green run set.
- Tests: 14,174 passing (14,698 total, 520 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain. Both phpstan configs clean, all seven CI runs green.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.22.0.2 - 2026-07-25

### Optimized
- `Queue/Console/ClearCommand.php`: rewrite the new multi-queue name parsing from a `collect()` chain to the pipe operator (`explode` |> `array_map(trim(...))` |> `array_filter` |> `array_unique` |> `array_values`), same family as the `Pipeline` rewrite, and replace the `(new Stringable('queue'))->plural(...)` allocation with the already-imported `Str::plural('queue', $queues)`.
- `Validation/FakeDnsGetRecordWrapper.php`: add `#[\Override]` on `getRecords()` (overrides egulias' `DNSGetRecordWrapper`), matching the existing usage in `Eloquent\Collection`, `MorphTo`, and `SQLiteGrammar`.
- Nothing else qualified: upstream's own delta already modernized in Fledge's direction (`Str::of()` -> `new Stringable(...)` across 12 files, `pow()` -> `**` in `Number`, and `Str::ucfirst`/`lcfirst` now delegate to PHP 8.4's `mb_ucfirst`/`mb_lcfirst`). The new `BindWhen` attribute keeps the unpromoted style of its `Bind` sibling.

## v13.22.0.1 - 2026-07-25

### Synced
- Merge upstream Laravel v13.21.1 -> v13.22.0 (45 source files, 323 insertions, 108 deletions). Headline upstream changes: the `#[BindWhen]` container attribute (closure-conditional bindings, with `Container::resolveConcreteFromAttributes()` rewritten to honor declaration order); `Validator::fakeDnsLookups()` plus the `FakeDnsGetRecordWrapper` for DNS-free `active_url`/`email:dns` validation in tests; queue `bulk()` methods now honoring the `#[Delay]` job attribute (SQS, Redis, database, Beanstalkd); `queue:clear` accepting comma-separated queue names; `QueueFake` tracking job creation timestamps for `creationTimeOfOldestPendingJob()`; `JobReleasedAfterException` carrying the exception; `RateLimiter` becoming macroable; and `Http::fake()` accepting `StreamInterface`/resource bodies.
- Carried the fix for upstream's `Arr::last()` regression: #60881 (merged the day before the tag) routes every input through `Arr::from()`, which throws on `null`, fataling five Cookie/Auth tests via `CookieJar::queued()` on a missing key. Applied the null-early-return from the still-open upstream PR #60887, so the next sync merges clean.
- Conflicts in Fledge-modified files, all resolved small:
  - `Foundation/Application.php`: keep the typed VERSION constant, bumped to `13.22.0`.
  - `Collections/Arr.php`: keep Fledge's merged `hasAny()` guard; upstream's iterable restorations in `every()`/`some()`/`last()` auto-merged (they wrap Fledge's `array_all`/`array_any` with an `is_array` fast path).
  - `Foundation/Exceptions/Handler.php`: keep Fledge's first-class-callable `dontRetryWhen()` and `array_any` `shouldStopRetries()`; upstream's `Stringable` swap in `renderForConsole()` auto-merged.
  - `Http/Client/Factory.php`: keep Fledge's persistent-cURL and global-handler additions, take upstream's widened `psr7Response()` body types (flagged for fledge-fiber review).
  - `Queue/SqsQueue.php`: take upstream's `#[Delay]` attribute support in `prepareBatchMessages()`; drop the untyped `MAX_MESSAGES_PER_BATCH` duplicate the auto-merge re-added next to Fledge's `const int` (third sync in a row; it fataled the queue tests until removed).
  - `Database/Schema/MySqlSchemaState.php`: re-deleted the stale `@phpstan-ignore classConstant.notFound` the squash merge resurrected (caught by the phpstan gate, as in the last two syncs).
- CI workflows: adopted upstream's new `setup-php-project` composite action (deduplicates PHP setup across all workflows) with Fledge's defaults baked in (PHP 8.5, newer `setup-php` pin), re-applied the `fledge-*` branch triggers, kept the trimmed PHP 8.5-only test matrix, and kept `databases-nightly.yml` deleted (no-nightly-CI policy).
- Squash merge-base drift conflicts resolved by ownership: kept Fledge's `composer.json`, `Support/Facades/Request.php`, `Foundation/DevCommand.php`, the `Image` files, and the NodePackageManager files; took upstream's versions of files Fledge does not modify (`Foundation/Cloud/Queue.php`, `Foundation/Console/DevListCommand.php`, `Support/Number.php`, `Support/Testing/Fakes/QueueFake.php`, `rector.php`, `CHANGELOG.md`, and six test files).
- Tests: 14,133 passing (14,658 total, 521 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain. Both phpstan configs clean.

### Preserved
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.21.1.1 - 2026-07-22

### Synced
- Merged upstream Laravel v13.20.0 -> v13.21.1, two releases in one window (55 source files changed, 289 insertions, 88 deletions). Headline upstream changes: the `Image` component gained PNG/GIF/AVIF/BMP output (`toPng()`/`toGif()`/`toAvif()`/`toBmp()`, new Intervention encoders, wider `ImageOutputOptions::$format`); the `#[RouteKey]` Eloquent class attribute and `#[RequestAttribute]` container attribute; `validateBase64()` validation rule; `DatabaseTransactionsManager` now runs rollback callbacks for committed child transactions in level order; a swappable `Application::$applicationBuilder`; and `RedisTaggedCache` enum-key support via `enum_value()`.
- Fledge-modified files that conflicted, all resolved small:
  - `Foundation/Application.php`: keep the typed VERSION constant (bumped to `13.21.1`) and take upstream's `$applicationBuilder` property and `new static::$applicationBuilder(...)` in `configure()`.
  - `Image/ImageOutputOptions.php`: keep Fledge's `const int DEFAULT_QUALITY`, take upstream's widened `$format` PHPDoc.
  - `Image/Drivers/InterventionDriver.php`: keep Fledge's `array_find()` in `transformationHandlerFor()`, take upstream's four new encoders in the `match`.
  - `Image/composer.json`: keep `php ^8.5`, take upstream's `ext-fileinfo` suggest.
  - `Queue/SqsQueue.php`: drop the untyped `MAX_MESSAGES_PER_BATCH` duplicate the auto-merge re-added next to Fledge's `const int` (same artifact as the v13.20.0 sync; it fataled the queue tests until removed).
  - `Database/Schema/MySqlSchemaState.php`: re-deleted the stale `@phpstan-ignore classConstant.notFound` the squash merge resurrected (caught by the phpstan gate, as in v13.20.0).
- Squash merge-base drift conflicts resolved by ownership: kept Fledge's `composer.json`, `Collections/Arr.php`, `Foundation/Exceptions/Handler.php`, `Support/Facades/Request.php`, `Foundation/DevCommand.php`, and the NodePackageManager files; took upstream's versions of files Fledge does not modify (`Database/DatabaseTransactionsManager.php`, `Http/Resources/JsonApi/Concerns/ResolvesJsonApiElements.php`, `Image/Image.php`, `Image/ImageManager.php`, `Support/Facades/Image.php`, `CHANGELOG.md`, `bin/release.sh`, `rector.php`, and eight test files). Removed the re-added `databases-nightly.yml` (no-nightly-CI policy); merged upstream's `Image` facade entry and action SHA-pin bump into Fledge's `facades.yml`/`releases.yml`.
- Tests: 14,098 passing (14,623 total, 521 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain (phpredis cursor typing under PHP 8.5). Both phpstan configs clean.
- Optimization scan over the window: nothing qualified. The two new attribute classes match the untyped promoted-property style of their 16 `Container/Attributes` siblings, upstream's new Image and transaction code already uses `match`/collections idioms, and `validateBase64()` has no array-function equivalent.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.21.1`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.20.0.2 - 2026-07-15

### Optimized
- Type the new `DEFAULT_QUALITY` constant in `Image/ImageOutputOptions.php` (`const int`), matching `Application::VERSION`, `Worker::EXIT_*`, and the `SqsQueue` constants.
- Replace the find-first `foreach` in `InterventionDriver::transformationHandlerFor()` with PHP 8.4's `array_find()`, the same family as the `array_any` rewrites in `Handler` and `FormRequest`. All 228 Image tests pass.
- Nothing else qualified: the new `Illuminate/Image` component already uses readonly promoted properties, `match`, first-class callables, and `once()`; its remaining loops are side-effecting iterations.

## v13.20.0.1 - 2026-07-15

### Synced
- Merge upstream Laravel v13.19.0 -> v13.20.0 (80 source files, 1,677 insertions, 186 deletions). Headline: the new `Illuminate/Image` component (26 files, optional `intervention/image ^4.0`). Also: `Model::incrementEachQuietly()`/`decrementEachQuietly()`, worker memory usage on the `WorkerStopping` event, `#[\SensitiveParameter]` on the HTTP client auth methods, the `WithoutMiddleware` controller attribute, and the `SqsQueue` size-method precedence fix.
- Upstream again adopted Fledge idioms: `Model::isIgnoringTouch()`, `Handler::shouldStopRetries()`, `PendingRequest::isAllowedRequestUrl()`, and `ValidatesAttributes::validateRequiredArrayKeys()` moved to `array_any`/`array_all`.
- Conflicts in Fledge-modified files, all resolved small:
  - `Foundation/Application.php`: keep the typed VERSION constant (bumped) and take upstream's `image` container alias.
  - `Foundation/Exceptions/Handler.php`: keep Fledge's first-class-callable `dontRetryWhen()` and `array_any` `shouldStopRetries()`.
  - `Queue/Worker.php`: take upstream's `currentMemoryUsage()` argument on both `WorkerStopping` dispatches; disjoint from Fledge's Revolt signal watchers.
  - `Queue/SqsQueue.php`: drop the untyped `MAX_MESSAGES_PER_BATCH` duplicate the auto-merge re-added next to Fledge's `const int`.
- Resolve squash merge-base drift conflicts by ownership: keep Fledge's `composer.json` (php ^8.5, fledge-fiber, no polyfills, plus upstream's new `intervention/image` and `illuminate/image` entries), `Collections/Arr.php`, `Foundation/DevCommand.php`, and the NodePackageManager files; take upstream's `rector.php`, `Foundation/DevCommands.php`, `Queue/Events/WorkerStopping.php`, `Support/Facades/Queue.php`, `Support/Testing/Fakes/QueueFake.php`, `CHANGELOG.md`, and eight test files it alone changed. Remove the re-added `databases-nightly.yml` (no-nightly-CI policy).
- Bump `Image/composer.json` from upstream's `php ^8.3` to `^8.5`, aligning the new package with the other 37 sub-packages.
- Tests: 14,047 passing (14,572 total, 521 skipped). Only the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors remain (phpredis cursor typing under PHP 8.5).

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.20.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.19.0.2 - 2026-07-07

### Optimized
- `Queue/SqsQueue.php`: typed the class constants (`const int MAX_SQS_PAYLOAD_SIZE`, `const int MAX_MESSAGES_PER_BATCH`, `const string EXTENDED_PAYLOAD_CACHE_PREFIX`), matching the convention already used on `Application::VERSION` and `DevCommand::PRIORITY_*`. `MAX_MESSAGES_PER_BATCH` is new in v13.19.0; the two siblings were typed alongside it for consistency. Nothing else in the window qualified: upstream's new code already uses `array_any`/`array_all` natively, and the remaining new loops (`SqsQueue::chunkBatchEntries()`, `CommandInput::all()`, `Collection::reduceInto()`) are accumulators with no clean array-function equivalent.

## v13.19.0.1 - 2026-07-07

### Synced
- Merged upstream Laravel v13.18.0 -> v13.19.0, two releases in one window (50 source files changed, 1,100 insertions, 332 deletions). Headline upstream changes: `SqsQueue::bulk()` rewritten onto the SQS `SendMessageBatch` API with count/byte-aware chunking and after-commit partitioning; HTTP QUERY method support (`Http::query()`, `PendingRequest::query()`, `MakesHttpRequests::query()`/`queryJson()`); `Collection::reduceInto()`; a new `Console/CommandInput` container backing `input()` on commands; Cloud queue agent-aware lost-connection handling (`AgentAwareLostConnectionDetector`, `AgentUnreachableException`, `CloudJob`); the `Release` queue middleware; and scalar Predis retry config for `config:cache`.
- Notably, upstream adopted Fledge's own idioms this window: `Arr::hasAll()`/`hasAny()`, `Router::has()`/`uses()`, `ValidatesAttributes::anyFailingRequired()`/`allFailingRequired()`, `Bun::matches()`, and `whereInstanceOf()` all moved to `array_all`/`array_any` upstream, converging with rewrites Fledge shipped months ago.
- Fledge-modified files that conflicted, all resolved small:
  - `Foundation/Application.php`: VERSION constant (typed-constant conflict, see Preserved).
  - `Collections/Arr.php`: dropped upstream's now-redundant standalone `$keys === []` guard in `hasAny()`; Fledge's combined `! $array || $keys === []` guard already covers it.
  - `Http/Client/PendingRequest.php`: upstream's new `query()` method auto-merged next to Fledge's persistent-cURL hunks.
- Squash merge-base drift again produced conflicts in files upstream did NOT change this window; kept Fledge's `composer.json` (php ^8.5, `webpatser/fledge-fiber`, no polyfills), `Foundation/Exceptions/Handler.php`, `Foundation/DevCommand.php`, `Support/NodePackageManager.php`, and `Support/NodePackageManagers/Bun.php`; took upstream's versions of files Fledge does not modify (`Foundation/Cloud/QueueConnector.php`, `Log/LogManager.php`, `Redis/Connectors/PredisConnector.php`, `Support/Testing/Fakes/QueueFake.php`, `CHANGELOG.md`, and four test files) and verified them byte-identical to v13.19.0.
- `.github/workflows/*`: kept Fledge's CI customizations; the squash re-added upstream's `databases-nightly.yml`, removed again to keep Fledge's no-nightly-CI policy.
- Tests: 13,783 passing (14,307 total, 520 skipped). The only failures are the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors (phpredis cursor typing under PHP 8.5).

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.19.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.18.0.2 - 2026-07-01

### Optimized
- `Foundation/DevCommand.php`: typed the new `PRIORITY_DEFAULT`/`PRIORITY_VENDOR`/`PRIORITY_USERLAND` class constants (`const int`), matching the convention already used on `Application::VERSION` (`const string`) and `Worker::EXIT_*` (`const int`).

## v13.18.0.1 - 2026-07-01

### Synced
- Merged upstream Laravel v13.17.0 -> v13.18.0 (35 source files changed, 243 insertions, 101 deletions). Headline upstream changes: the queue `Worker` now tracks `jobsProcessed`/`lastJobProcessedAt` as instance properties and forwards them to the `WorkerStopping` event; a new command-registration priority system (`DevCommand::PRIORITY_*`, `DevCommands::resolvePriority()`); `Number::fileSize()`/`summarize()` guard against non-finite input; and the `schedule:work` command gained graceful-shutdown signal handling.
- Four Fledge-modified files conflicted, all resolved small:
  - `Foundation/Application.php`: VERSION constant (typed-constant conflict, see Preserved).
  - `Routing/Route.php`: accepted upstream's conditional `@return` PHPDoc on `getMetadata()`; disjoint from Fledge's `concurrentMiddleware` additions.
  - `Collections/Arr.php` and `Foundation/Http/Kernel.php`: upstream touched only `@return` PHPDoc (`random()`, `getGlobalMiddleware()`), disjoint from Fledge's `array_all`/`array_any` and `concurrentMiddleware` hunks; auto-merged.
  - `Queue/Worker.php`: auto-merged cleanly. Upstream's `jobsProcessed`/`lastJobProcessedAt` instance-property refactor and new `WorkerStopping` arguments live in disjoint methods from Fledge's Revolt signal watchers, `sleep()`, and `const int` typing.
- Squash merge-base drift produced add/add conflicts in files upstream did NOT change this window; resolved by keeping whichever side actually owns them: kept Fledge's `composer.json` (php ^8.5, `webpatser/fledge-fiber`, no polyfills), `Foundation/Exceptions/Handler.php` (array_any/first-class-callable rewrites), `Support/NodePackageManager.php`, and `Support/NodePackageManagers/Bun.php`; took upstream's `CHANGELOG.md` (Fledge maintains its own release notes here). The `DevCommand` suite (`Foundation/Console/DevCommand.php`, `Foundation/Console/DevListCommand.php`, `Foundation/DevCommand.php`, `Foundation/DevCommands.php`) and their tests are unmodified by Fledge, so upstream's versions were taken wholesale.
- `.github/workflows/*`: kept Fledge's CI customizations. Upstream's only real delta this window was `releases.yml` (two action SHA-pin bumps targeting Laravel's own splitter/release infra, which Fledge does not run). The squash re-added upstream's `databases-nightly.yml`; removed again to keep Fledge's no-nightly-CI policy.
- Tests: 13,676 passing. The only failures are the four known-environmental `RedisConnectionTest::*scansForKeys` "ERR invalid cursor" errors (phpredis cursor typing under PHP 8.5); upstream made no Redis changes this window.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.18.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

## v13.17.0.2 - 2026-06-24

### Optimized
- `Foundation/Exceptions/Handler.php`: the new v13.17.0 job-retry methods now match the idioms already used elsewhere in this file. `dontRetryWhen()` uses first-class callable syntax (`$dontRetryWhen(...)`) instead of `Closure::fromCallable()`, mirroring `reportable()`/`renderable()`/`dontReportWhen()`. `shouldStopRetries()` collapses `! is_null(Arr::first(...))` plus a manual `foreach` into two PHP 8.5 `array_any()` calls, the same rewrite already applied to `shouldntReport()`.

## v13.17.0.1 - 2026-06-24

### Synced
- Merged upstream Laravel v13.16.1 -> v13.17.0 (80 source files changed, 2,912 insertions, 266 deletions). The headline upstream feature is direct/pooled PDO connections; four Fledge-modified files conflicted, all resolved small:
  - `Foundation/Application.php`: VERSION constant (typed-constant conflict, see Preserved).
  - `Foundation/Providers/ArtisanServiceProvider.php`: kept Fledge's `BenchCommand` registration alongside upstream's new `DevListCommand` (`dev:list`).
  - `Http/Client/Factory.php` + `Http/Client/PendingRequest.php`: upstream added `@throws \InvalidArgumentException` docblocks to header/multipart/body normalizers. Accepted on top of Fledge's persistent-cURL hunks, which live in disjoint methods.
  - `composer.json`: kept Fledge's `webpatser/fledge-fiber` requirement and `php: ^8.5`; adopted upstream's `brick/math ^0.18` range bump (also applied to the `Database` and `Validation` sub-package composer files).
- Auto-merged cleanly because upstream's edits landed in regions Fledge never touched: `Queue/Worker.php` (new `markJobAsFailedIfItShouldntBeRetried()` next to Fledge's Revolt signal watchers), `Foundation/Exceptions/Handler.php` (new `dontRetry`/`dontRetryWhen`/`shouldStopRetries` alongside Fledge's `array_any` and first-class-callable rewrites), `Support/Facades/Route.php` (new `metadata()` next to Fledge's `concurrentMiddleware` docblocks), `Validation/Concerns/ValidatesAttributes.php` (loosened `array{0?:}` param docblocks next to Fledge's dynamic `DateTimeZone::{...}` const fetch), and `Reflection/helpers.php`.
- New upstream features accepted as-is: direct/pooled PDO connections (`Database/Connectors/Concerns/ConfiguresPooledConnections.php`, `Database/Console/Concerns/InteractsWithPooledConnections.php`, the `directPdo` routing on `Database/Connection.php`, and `PostgresConnection::prepareBindings()`/`usesEmulatedPrepares()`), the `bench` command, and the `dev:list` command (`Foundation/Console/DevListCommand.php`).
- `.github/workflows/*`: kept Fledge's CI customizations (PHP 8.5, `fledge-*` triggers, custom matrix). Upstream's only delta this window was an `actions/checkout` v6 -> v7 SHA pin bump, which does not affect the published package. Upstream's nightly workflows were re-pruned: the squash merge re-added `databases-nightly.yml` and pulled in the new `install-nightly.yml`; both were removed to keep Fledge's no-nightly-CI policy.
- `CHANGELOG.md`: took upstream's Laravel changelog. Add/add conflicts from the older squash merge-base (`NodePackageManager.php`, `NodePackageManagers/Bun.php`, the `DevCommand` suite, several test and type files) were resolved by keeping whichever side actually changed in this window.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.17.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.
- Tests: 13,657 passing. The only failures are the four `RedisConnectionTest` SCAN cases, which fail identically on stock Laravel here: the local server rejects PhpRedis's prefixed non-integer SCAN cursors with `ERR invalid cursor`. Not a framework or Fledge issue.

## v13.16.1.2 - 2026-06-18

### Optimized
- `Support/NodePackageManagers/Bun.php`: `matches()` lock-file scan rewritten from a `foreach` early-return loop to PHP 8.5 `array_any()`, matching the idiom already used across `Arr`.
- `Support/NodePackageManager.php`: `detect()` rewritten from a `foreach` early-return loop to PHP 8.4 `array_find()`, expressing the "first matching manager, else npm" intent in one expression. The new `DevCommands::preventVendorRegistration()` stack-walk and `commands()` filter were left as loops; their per-frame reflection fallback and dual `in_array` membership checks do not map cleanly to the new array callbacks.

## v13.16.1.1 - 2026-06-18

### Synced
- Merged upstream Laravel v13.15.0 -> v13.16.1, two releases in one window (108 source files changed, 3,674 insertions, 1,016 deletions). Three Fledge-modified source files conflicted, all resolved small:
  - `Foundation/Application.php`: VERSION constant (typed-constant conflict, see Preserved).
  - `Http/Client/Factory.php`: upstream added `psr7Response()` body validation, `JSON_THROW_ON_ERROR` encoding, and a `normalizeScalarString()` helper that guards PHP 8.5 non-finite-float `(string)` coercion. Adopted alongside Fledge's persistent-cURL `persistentConnections()` and `globalHandler()` additions, which live in disjoint methods.
  - `Http/Client/PendingRequest.php`: upstream reworked request body/query/multipart normalization (`normalizeNonFiniteFloatValues()`, `normalizeScalarString()`, `ensureValidRequestBody()`, `withBody()` validation). Rebuilt on upstream's version with Fledge's three persistent-cURL hunks (`persistentCurlOptions` property, `withPersistentConnections()`, the `Factory::getGlobalHandler()` fallback in `buildHandlerStack()`) re-applied on top. Verified byte-for-byte against upstream plus exactly those hunks.
- New upstream files accepted as-is: the Node package-manager system (`Support/NodePackageManager.php`, `Support/Contracts/NodePackageManager.php`, `Support/NodePackageManagers/{Bun,Npm,Pnpm,Yarn}.php`), the `dev` command suite (`Foundation/DevCommand.php`, `Foundation/DevCommands.php`, `Foundation/DevCommandColor.php`, `Foundation/Console/DevCommand.php`), `Foundation/ArrayMaintenanceMode.php`, and `JsonSchema/Types/AnyOfType.php`.
- `JsonSchema/{Deserializer,JsonSchemaTypeFactory}.php`, `Contracts/JsonSchema/JsonSchema.php`, and their tests surfaced as add/add conflicts purely because the squash merge-base predates them; Fledge never modified them, so upstream was taken verbatim.
- `.github/workflows/*`: kept Fledge's CI customizations (PHP 8.5, `fledge-*` branch triggers, `:php-psr`, the extra MySQL-9 matrix, deleted `databases-nightly.yml`). Upstream's only delta was a `shivammathur/setup-php` action SHA pin bump, which does not affect the published package.
- `CHANGELOG.md`: took upstream's Laravel changelog.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.16.1`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.
- Tests: 13,573 passing. The only failures are the four `RedisConnectionTest` SCAN cases, which fail identically on stock Laravel here: the local server is Valkey 9.1.0, which rejects PhpRedis's prefixed non-integer SCAN cursors with `ERR invalid cursor`. Not a framework or Fledge issue.

## v13.15.0.2 - 2026-06-12

### Fixed
- `.github/workflows/tests.yml`: removed a duplicate top-level `permissions:` block introduced by the v13.15.0 squash merge. GitHub Actions rejects workflows with duplicate YAML keys, which failed the `tests` workflow at parse time (0s runs).
- `Database/Schema/MySqlSchemaState.php`: re-removed the unmatched `@phpstan-ignore classConstant.notFound` comment above the `Mysql::ATTR_SSL_VERIFY_SERVER_CERT` check. This is the same fix as v13.13.0.2; the v13.14.0 sync silently re-introduced upstream's comment, turning the `static analysis` workflow red from v13.14.0 onward. Fledge runs PHP 8.5 with `pdo_mysql`, where the constant resolves cleanly, so the ignore is unmatched under our strict config (`phpstan.src` and `phpstan.types` both green).

## v13.15.0.1 - 2026-06-12

### Synced
- Merged upstream Laravel v13.14.0 -> v13.15.0 (48 source files changed, 349 insertions, 64 deletions). Seven Fledge-modified files were also touched upstream; only `Foundation/Application.php` (VERSION constant) produced a real conflict. The other six auto-merged cleanly because upstream's edits landed in regions Fledge never touched:
  - `Container/Container.php` + `Support/Facades/App.php`: `resolveFromAttribute()` gained a `ReflectionParameter $parameter` argument threaded through to the contextual-attribute handler.
  - `Queue/Worker.php`: `listenForSignals()` parameter typed `?WorkerOptions $options`.
  - `Support/Facades/Lang.php`: new `string()` / `array()` docblock methods.
  - `Database/Eloquent/Concerns/HasAttributes.php`: `castAttributeAsEncryptedString()` return type widened to `string|null`.
  - `Validation/Concerns/ValidatesAttributes.php`: `compare()` `=` arm hardened against loose null equality.
- New upstream files accepted as-is: `JsonSchema/Types/UnionType.php` and the multi-type union support added to `JsonSchema/Deserializer.php` (add/add, took upstream); `Translation/Translator.php` gained typed `string()` / `array()` accessors.
- `Foundation/LaravelCloudJsonFormatter.php`: git's rename detection mis-paired this new top-level formatter against the pre-existing `Foundation/Cloud/JsonFormatter`, so the squash merge silently dropped both the new file and the `Cloud.php` switch to it. Restored both from v13.15.0 by hand; cloud logging now references `LaravelCloudJsonFormatter::class` as upstream intends (the old `Cloud\JsonFormatter` stays for back-compat).
- `.github/workflows/databases-nightly.yml`: kept Fledge's deletion (upstream left it unchanged in this window).
- `CHANGELOG.md`: took upstream's Laravel changelog.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.15.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced (`polyfill-php86` retained, it backfills PHP 8.6 features for the 8.5 runtime).

### Optimized
- None. The v13.15.0 delta is small bugfix guards (`Number::fileSize`/`pairs`/`trim` infinity and zero checks, `BladeCompiler` mtime touch) and new typed accessors that are already idiomatic for PHP 8.5. The new `JsonSchema` union loops are membership validation with precise per-element error messages that `array_all`/`array_any` would degrade; `in_array()` uses are callback-free membership checks. Nothing maps cleanly to `array_find` or the pipe operator.

## v13.14.0.1 - 2026-06-09

### Synced
- Merged upstream Laravel v13.13.0 -> v13.14.0 (20 source files changed, 634 insertions, 47 deletions). Three Fledge-modified files were also touched upstream; only `Foundation/Application.php` (VERSION constant) plus the `Http/Client/Factory.php` and `PendingRequest.php` header-normalization match arms produced real conflicts, all small:
  - `Http/Client/Factory.php` + `PendingRequest.php`: upstream added `null => ''` arms to the header / multipart / fake-response normalization `match` expressions (null header values now coerce to an empty string instead of throwing). Fledge's persistent-cURL share manager and global-handler fallback merged alongside untouched.
  - New upstream file accepted as-is: `JsonSchema/Deserializer.php` (524 lines); `JsonSchema/JsonSchema.php` gained the matching deserialize entry point.
  - `Support/Traits/ReadsClassAttributes.php`, `Queue/RedisQueue.php`, `Queue/Jobs/InspectedJob.php`, `Support/Testing/Fakes/QueueFake.php`: upstream's child-property-overrides-attribute logic and `InspectedJob::fromPayload(queue:)` threading merged disjoint from Fledge's optimizations.
  - Upstream renamed `Foundation/LaravelCloudJsonFormatter` -> `Foundation/Cloud/JsonFormatter` (and its test); rename adopted.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.14.0`.
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through the merge untouched. No `league/uri` or `symfony/polyfill-php8[45]` reintroduced.

### Optimized
- None. The merged upstream code is already idiomatic for PHP 8.5: the new `null => ''` arms slot into existing `match` expressions, and the new `JsonSchema/Deserializer` / `RedisQueue` / `ReadsClassAttributes` loops are stateful accumulation/transformation (carry-over enum inference, union-branch collapsing, reflection walks) that do not map to `array_any`/`array_all`/`array_find`. `in_array()` uses are membership checks without callbacks.

## v13.13.0.2 - 2026-06-04

### Fixed
- `Database/Schema/MySqlSchemaState.php`: removed the `@phpstan-ignore classConstant.notFound` comment that upstream v13.13.0 added above the `Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT` check. Upstream's PHPStan CI runs without the `pdo_mysql` extension loaded, so the constant is unresolved there and the ignore is needed. Fledge requires PHP 8.5 with `pdo_mysql`, where `Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT` resolves cleanly, making the ignore unmatched and tripping `ignore.unmatchedIdentifier` under our stricter static-analysis config (the "Source Code" job). Removing the dead ignore is the correct resolution; both `phpstan.src` and `phpstan.types` are green.

## v13.13.0.1 - 2026-06-04

### Synced
- Merged upstream Laravel v13.12.0 -> v13.13.0 (28 source files changed, 407 insertions, 44 deletions). Eight Fledge-modified files were also touched upstream; only `Foundation/Application.php` (VERSION constant) and `Http/Response.php` (constructor) produced real conflicts, the other six auto-merged cleanly:
  - `Http/Client/PendingRequest.php` + `Factory.php`: upstream added header/multipart normalization helpers (`normalizeHeaderValues()`, `normalizeMultipartOption()`, `normalizeResponseHeaders()`); Fledge's persistent-cURL share manager and global-handler fallback merged alongside untouched
  - `Bus/Dispatcher.php`: new `bulk()` method grouping queued jobs by connection/queue
  - `Notifications/Messages/MailMessage.php`: new `attachFromStorage()` / `attachFromStorageDisk()` helpers
  - `Console/Scheduling/Schedule.php`: new `$pausable` / `$interruptible` static toggles + `withoutInterruptionPolling()`; Fledge's typed day constants (`const int SUNDAY`) preserved
  - `Container/Attributes/Cache.php`: new `memo` flag on the contextual attribute
  - `Mail/Mailable.php`, `Foundation/Exceptions/Handler.php`, `Validation/Concerns/ValidatesAttributes.php`: upstream logic merged disjoint from Fledge's `array_is_list` / first-class-callable / dynamic class-const optimizations

### Changed
- `Http/Response.php`: **adopted upstream's official fix** for the symfony 8.1 `ResponseHeaderBag` property-hook deprecation, retiring the bespoke Fledge fix from v13.12.0.2. The constructor now guards on `method_exists($this, 'setHeaders')`, passing a `ResponseHeaderBag` through `parent::__construct()` on symfony 8.1+ and falling back to direct assignment on older releases. Restores the `ResponseHeaderBag` import. Functionally equivalent to the prior Fledge fix but tracks upstream going forward, removing a divergence.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.13.0`
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through the merge untouched

### Optimized
- None. The merged upstream code is already idiomatic for PHP 8.5: the new code is grouping/transformation `foreach` loops (header normalization, bulk job grouping) that do not map to `array_any`/`array_all`/`array_find`, `Cache.php` already uses typed constructor promotion, and the new `Schedule::$pausable`/`$interruptible` statics match the existing untyped static-property style of that file

### Known failures
- Pre-existing environment-gated skips only (DB/Redis-requiring integration tests). Full suite green under `--fail-on-deprecation`; the symfony 8.1 deprecation failure resolved in v13.12.0.2 stays resolved under upstream's fix

## v13.12.0.2 - 2026-05-30

### Fixed
- `Http/Response.php`: `symfony/http-foundation 8.1` added a PHP 8.4 property hook that deprecates direct writes to the `Response::$headers` property. Laravel's constructor assigned `$this->headers = new ResponseHeaderBag(...)` directly, tripping the deprecation (a hard failure under CI's `--fail-on-deprecation`). The constructor now passes the headers **array** through `parent::__construct()`; Symfony builds the `ResponseHeaderBag` via its internal `setHeaders()`, avoiding the deprecation. The array is passed as-is (not pre-wrapped in a `ResponseHeaderBag`) so older symfony releases, whose constructor types the third argument as `array`, still accept it (`prefer-lowest` CI stays green). Resolves the `ExceptionsFacadeTest::testWithoutDeprecationHandler` failure noted under v13.12.0.1. Full suite green under `--fail-on-deprecation`.

## v13.12.0.1 - 2026-05-30

### Synced
- Merged upstream Laravel v13.11.2 -> v13.12.0 (58 files, 396 insertions, 175 deletions)
  - `Http/Client/PendingRequest.php`: retry handling reworked to support array-based per-attempt delays via new `getMaximumAttempts()` and `retryDelayInMilliseconds()` helpers; Fledge's persistent-cURL share manager merged cleanly alongside
  - `Queue/Worker.php`: new `$stopOnLostConnection` static toggle gating `stopWorkerIfLostConnection()`
  - `Console/Scheduling/ManagesAttributes.php` + `PendingEventAttributes.php`: scheduled events gained arbitrary `withAttributes()` storage, merged into the event in `Schedule::mergePendingAttributes()` (reordered to apply pending attributes before group attributes)
  - `Redis/Connectors/PhpRedisConnector.php` + `PredisConnector.php`: `formatHost()` now validates the host scheme and throws `InvalidArgumentException` on an empty host or a scheme/host mismatch
  - New files: `Contracts/Events/ShouldBeDiscovered.php`, `Foundation/Cloud/ManagedQueueNotFoundException.php`
  - Widespread `compact()` -> array-literal cleanups (Mail, FormRequest, `Database/Connection::logQuery()`), already matching Fledge style

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.12.0`
- Native URI (`Uri\Rfc3986\Uri`), persistent cURL, `Arr` `array_all`/`array_any`, and the pipe-operator `Pipeline` all carried through the merge untouched

### Optimized
- None. The merged upstream code is already idiomatic for PHP 8.5; the new `Worker::$stopOnLostConnection` matches the existing untyped static-bool style of its siblings (`$reportJobExceptions`, `$restartable`, `$pausable`), and the new `PendingRequest` retry helpers are already clean

### Known failures
- `ExceptionsFacadeTest::testWithoutDeprecationHandler`: `symfony/http-foundation v8.1.0` added a deprecation for directly setting the `headers` property of `Illuminate\Http\Response`. **Fixed in v13.12.0.2** by routing the header bag through `parent::__construct()`
- Pre-existing dependency-drift failures remain (symfony/mime address wording, Predis connection tests)

## v13.11.2.1 - 2026-05-21

### Synced
- Merged upstream Laravel v13.11.1 -> v13.11.2 (4 files, 12 insertions, 8 deletions)
  - `Console/Scheduling/Schedule.php`: `__call()` now also defers methods listed in `PendingEventAttributes::DEFERRED_EVENT_METHODS`
  - `Console/Scheduling/PendingEventAttributes.php`: `DEFERRED_EVENT_METHODS` visibility raised `protected` -> `public`
  - `Foundation/Cloud.php`: `bootManagedQueues()` moved to `bootstrapperBootstrapping()` and now keys off the `queue.connections.cloud.driver` config instead of the `LARAVEL_CLOUD_MANAGED_QUEUES` env var
  - 13,105 framework tests passing (685 skipped, 1 known dependency failure, see below)

### Optimized
- `PendingEventAttributes::DEFERRED_EVENT_METHODS` is now a typed class constant (`public const array`), matching Fledge's existing typed-constant style in the same scheduling area (`Schedule::SUNDAY` etc.)

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.11.2`
- `Schedule` weekday constants stay typed (`const int SUNDAY` ... `SATURDAY`); upstream's new `__call()` deferral merged cleanly alongside them

### Known failures
- `MailMailerTest::testMailerRejectsSymfonyAddressesContainingLineBreaks` asserts on Symfony's internal exception text. `symfony/mime v8.0.12` reworded it from "Email addresses may not contain line break characters." to "Email address contains control characters." This is a Symfony dependency change, not a Fledge or Laravel regression; the upstream test will need updating.

## v13.11.1.1 - 2026-05-20

### Synced
- Merged upstream Laravel v13.9.0 -> v13.11.1 (80 files, 2,531 insertions, 298 deletions; covers 13.10.0, 13.11.0, 13.11.1)
  - New `Cache/StorageStore.php` cache store
  - New `Queue/Events/WorkerIdle.php` event; `Worker` gained the `stopWhenEmptyFor` option, a batched `getPausedQueues()` lookup (replaces per-queue `queuePaused()`), and a `currentTime()` helper
  - New `Foundation/LaravelCloudJsonFormatter.php`
  - `ValidatesAttributes`: `validateEmail()` now rejects CR/LF; `validateStartsWith()` / `validateEndsWith()` (and their `Doesnt*` variants) accept numeric values
  - `Mail/Message.php` address-safety hardening
  - 13,788 framework tests passing

### Changed
- `Queue\Worker::listenForSignals()` updated for the new upstream `$options` parameter. Fledge's Revolt/pcntl signal branching is kept; the `WorkerOptions` instance is now threaded through every signal closure and into every `WorkerInterrupted` / `WorkerPausing` / `WorkerResuming` dispatch.

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`), bumped to `13.11.1`

## v13.9.0.1 - 2026-05-14

### Synced
- Merged upstream Laravel v13.9.0 (57 files, 1,350 insertions, 118 deletions)
  - New `Foundation/Cloud/` queue integration (`Events`, `FailedJobProvider`, `Queue`, `QueueConnector`) and `Contracts/Queue/PreparesForDispatch` contract
  - Concurrency `Driver::run()` contract gained a `CarbonInterval|int|null $timeout` parameter
  - `Worker::$timedOutExitCode` static property, used by the timeout handler
  - `Http\Client\PendingRequest::parseMultipartBodyFormat()` refactored (`flatMap` to `map`); `guzzlehttp/psr7` bumped to `^2.9`
  - `ValidatesAttributes` dropped the unused `$parameters` argument from `validateLowercase()` / `validateUppercase()`
  - 13,727 framework tests passing

### Changed
- `Concurrency\FiberDriver::run()` updated to match the new `Driver` contract signature. The `$timeout` parameter is honored via `Fledge\Async\TimeoutCancellation` (`CarbonInterval` converted through `->totalSeconds`, `int` taken as seconds).

### Preserved
- `Application::VERSION` stays a typed class constant (`const string VERSION`, PHP 8.3 typed constants)
- `PendingRequest` persistent cURL share handle support kept intact through the upstream multipart refactor
- `Worker::registerTimeoutHandler()` keeps the Fledge SIGALRM / Revolt fiber-safe signal handling; upstream's `$timedOutExitCode` lookup was integrated into the Fledge closure
- `composer.json` keeps `laravel/pao` in `require-dev`; accepted the upstream `guzzlehttp/psr7 ^2.9` bump

## v13.8.0.1 - 2026-05-08

### Synced
- Merged upstream Laravel v13.8.0 (62 files, 854 insertions, 161 deletions)
  - `SortDirection` enum support across query builder classes
  - `all*` queue inspection methods and enum support for `QueueFake::assertPushedOn()`
  - Environment filter for the `schedule:list` command
  - Mail default driver accepts enums; custom on delete/update strings for foreign keys

## v13.7.0.4 - 2026-05-02

### Fixed
- `schedule:work` Fledge subclass override now actually takes effect. The previous binding swap in `ScheduleServiceProvider::register()` ran during eager bootstrap, but `Illuminate\Foundation\Providers\ArtisanServiceProvider` is a deferred provider whose lazy registration re-bound `Illuminate\Console\Scheduling\ScheduleWorkCommand` to its own auto-resolution after the Fledge provider's `register()`. The override now happens in `boot()` by registering the Fledge subclass via `$this->commands([...])`, which queues a `Console\Application::starting` callback that runs after the framework's. Symfony Console's `Application::add()` overwrites by command name, so the Fledge subclass wins for `schedule:work`. Smoke-tested end-to-end against the `webpatser/fledge` skeleton.

## v13.7.0.3 - 2026-05-02

### Added
- `schedule:terminate` command: graceful reload analogue of `horizon:terminate` for the `schedule:work` daemon. Writes a timestamp to the `illuminate:schedule:work:terminate` cache key; the daemon compares the value against its boot timestamp on each loop iteration and exits cleanly after draining any in-flight `schedule:run` subprocesses. Closes the gap left by `schedule:interrupt`, which only short-circuits the sub-minute `repeatEvents()` loop and never the outer daemon.
- New `Fledge\` PSR-4 namespace (`src/Fledge/`) for Fledge-specific additions that should not touch upstream files. Auto-discovered via `extra.laravel.providers`, so the new `Fledge\Console\Scheduling\ScheduleServiceProvider` boots without modifications to upstream service providers.
- `php artisan reload` now also runs `schedule:terminate` via `Illuminate\Support\ServiceProvider::$reloadCommands`, no edits to `ReloadCommand`.

## v13.7.0.2 - 2026-04-30

### Added
- `laravel/pao` (^1.0.6) in `require-dev` for agent-friendly test output. Detects Claude Code, Cursor, Devin, Gemini CLI, and others, and replaces verbose PHPUnit/Pest/Paratest/PHPStan output with compact JSON. Zero impact on humans running tools directly. Upstream `laravel/framework` does not include this; the upstream `laravel/laravel` skeleton does.

## v13.7.0.1 - 2026-04-30

### Synced
- Merged upstream Laravel v13.7.0 (squashed 59 files, 902 insertions, 154 deletions)
  - New `Interruptible` queue contract and `WorkerInterrupted` event
  - `$pausable` flag on Worker for managed queues (Laravel Cloud)
  - `runningCommand` tracking in `CallQueuedHandler`
  - `ReadsClassAttributes::getAttributeInstance()` helper (used by `DebounceLock` and `PendingDispatch`)
  - SQS connector now memoizes credential providers (`CredentialProvider::memoize`)
  - `Factory::hasAttached()` adds `array_is_list` guard
  - 13,623 tests passing (up from 13,535)

### Added
- `symfony/polyfill-php86` (^1.36) - required for the new `SortDirection` enum (PHP 8.6 feature, Fledge runs on 8.5+)

### Preserved
- `Worker::listenForSignals()` - kept the Revolt fiber-safe signal branch and extended both branches to dispatch `WorkerInterrupted` and call `notifyJobOfSignal()`
- `Application::VERSION` stays a typed class constant (`const string VERSION`, PHP 8.3 typed constants)
- `FormRequest::isKnownField()` keeps `array_any()` (PHP 8.5 native)
- `PrefersJsonResponses::acceptHeaderIsBroad()` keeps `array_all()` (PHP 8.5 native)
- `FailoverStore` keeps `Fledge\Async\async` and `awaitFirst` imports

## v13.5.0.2 - 2026-04-17

### Optimized
- `Container::build()`, `Container::getScopedTyped()`, `Container::getConcreteBindingFromAttributes()`: cache `ReflectionClass` instances in a static array keyed by class name. Avoids re-reflecting the same class on every resolve. Expected 5-15% speedup on hot-path container resolves.
- `Collection::mapToDictionary()`: replaced `reset()` with `array_first()` (PHP 8.5 native, no internal pointer side effect).
- `EnumeratesValues::whereBetween()`, `EnumeratesValues::whereNotBetween()`: replaced `reset()`/`end()` with `array_first()`/`array_last()` (PHP 8.5 native).

## v13.5.0.1 - 2026-04-16

### Synced
- Merged upstream Laravel v13.5.0
  - Full Redis Cluster support (`isCluster()`, `hasHashTag()`, normalized SSL context)
  - Enum support for Manager drivers (`AuthManager`, `CacheManager`, `MailManager`, `RedisManager`, etc.)
  - `#[Delay]` attribute on queued mailables
  - `RebindsCallbacksToSelf` trait for safer closure binding in managers
  - FormRequest strict mode with `flushState()` for test isolation
  - Controller middleware attribute inheritance
  - Various bug fixes (validation null handling, Str::markdown null input, queue job attributes)
  - 13,429 tests passing

### Removed
- `spatie/fork` suggestion (Fledge uses native Fiber concurrency)
- `league/uri` suggestion (Fledge uses native PHP 8.5 URI)

### Fixed
- Replaced remaining `amphp` references with `webpatser/fledge-fiber`

## v13.4.0.2 - 2026-04-08

### Optimized
- `FormRequest::isKnownField()`: replaced `foreach` early-return with native `array_any()` (PHP 8.4+)
- `Handler::shouldntReport()`: replaced `!is_null(Arr::first(...))` with native `array_any()` (PHP 8.4+)

## v13.4.0.1 - 2026-04-08

### Synced
- Merged upstream Laravel v13.4.0
  - New `FailOnUnknownFields` attribute for FormRequest
  - New `Delay` attribute for queue jobs
  - Queue job inspection (`pendingJobs`, `delayedJobs`, `reservedJobs`)
  - Safer Closure binding in `RedisManager::extend()`, `LogManager::extend()`
  - `is_string()` guards on 9 validation methods
  - Refactored `Handler::unauthenticated()`: returns 401 when no redirect configured
  - 13,382 tests passing (4 known Predis failures)

## v13.3.0.8 - 2026-04-07

### Added
- Updated docs with `ConcurrentMiddlewareGroup`

## v13.3.0.7 - 2026-04-06

### Added
- Full fiber ecosystem: fledge-fiber-based database, Redis, HTTP, and DNS drivers

## v13.3.0.3 - 2026-04-06

### Added
- **fledge-fiber as default Redis driver**: all Redis I/O non-blocking by default
- **Fiber-aware cache layer**: locks, failover, tags use Fiber suspension
- Redis as required cache dependency

## v13.3.0.2 - 2026-04-06

### Added
- `FiberDriver` for Concurrency facade (Revolt event loop + fledge-fiber)
- `ConcurrentMiddlewareGroup` for parallel middleware execution
- `SuspendsFibers` trait for cache internals

## v13.3.0.1 - 2026-01-30

### Initial Release
- Native `Uri\Rfc3986\Uri` replacing `league/uri` (~100x faster URI ops)
- RFC 3986 normalization layer (IDN, unicode paths, bracket encoding)
- `array_all()`/`array_any()` in `Arr::hasAll`/`hasAny`
- Pipe operator `|>` in `Pipeline::then()`
- `#[\NoDiscard]` on Pipeline, Cache, Container, Validation
- Persistent cURL share manager for HTTP connection pooling
- `json_validate()` fast path
- Removed `symfony/polyfill-php84`, `polyfill-php85`, and `version_compare` guards
- Bumped all `composer.json` to `"php": "^8.5"`
