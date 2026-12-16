<?php

namespace Illuminate\Support;

use Closure;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Stringable as SupportStringable;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Dumpable;
use Illuminate\Support\Traits\Macroable;
use Illuminate\Support\Traits\Tappable;
use JsonSerializable;
use SensitiveParameter;
use Stringable;
use Uri\InvalidUriException;
use Uri\Rfc3986\Uri as NativeUri;

use function call_user_func;
use function function_exists;
use function in_array;
use function is_array;
use function is_null;
use function strlen;

class Uri implements Htmlable, JsonSerializable, Responsable, Stringable
{
    use Conditionable, Dumpable, Macroable, Tappable;

    /**
     * The URI instance.
     */
    protected NativeUri $uri;

    /**
     * The URL generator resolver.
     */
    protected static ?Closure $urlGeneratorResolver = null;

    /**
     * Create a new parsed URI instance.
     */
    public function __construct(NativeUri|Stringable|string $uri = '')
    {
        $this->uri = $uri instanceof NativeUri ? $uri : new NativeUri(static::normalizeForRfc3986(static::normalizeAuthorityBackslashes((string) $uri)));

        static::ensureWebUriHasHost($this->uri);
    }

    /**
     * Reject web URIs without a host, such as "https:///evil.com" and "https:/evil.com".
     *
     * RFC 3986 reads the remainder as a path, but browsers skip any number of
     * slashes after these schemes and read "evil.com" as the host.
     *
     * @throws \Uri\InvalidUriException
     */
    protected static function ensureWebUriHasHost(NativeUri $uri): void
    {
        if ((string) $uri->getHost() !== '') {
            return;
        }

        if (in_array($uri->getScheme(), ['http', 'https', 'ws', 'wss', 'ftp'], true)) {
            throw new InvalidUriException('The specified URI must have a host');
        }
    }

    /**
     * Convert backslashes delimiting the URI authority into forward slashes, as browsers do.
     */
    protected static function normalizeAuthorityBackslashes(string $uri): string
    {
        if (! str_contains($uri, '\\')) {
            return $uri;
        }

        return preg_replace_callback(
            '/^((?:https?|wss?|ftp):)([\/\\\\]+)([^\/\\\\?#]*)(\\\\?)/i',
            fn ($matches): string => $matches[1]
                .(str_contains($matches[2], '\\') ? '//' : $matches[2])
                .$matches[3]
                .($matches[4] === '' ? '' : '/'),
            $uri,
            1,
        );
    }

    /**
     * Normalize a URI string for RFC 3986 compliance.
     *
     * RFC 3986 is stricter than what many applications expect. This method
     * handles common cases that would otherwise be rejected:
     * - Internationalized domain names (IDN) → converted to punycode
     * - Characters such as "é", "{", "|", "[", a space or a lone "%" in the path,
     *   query or fragment → percent-encoded
     */
    protected static function normalizeForRfc3986(string $uri): string
    {
        if ($uri === '') {
            return $uri;
        }

        $uri = static::encodeBackslashes($uri);
        $uri = static::encodePathQueryAndFragment($uri);

        return static::encodeIdnHost($uri);
    }

    /**
     * Percent-encode any backslash left after authority normalization.
     *
     * RFC 3986 has no place for a raw backslash; league/uri encoded them as "%5C",
     * whereas PHP's native Uri\Rfc3986\Uri rejects the whole URI.
     */
    protected static function encodeBackslashes(string $uri): string
    {
        return str_replace('\\', '%5C', $uri);
    }

    /**
     * Convert internationalized domain names (IDN) to ASCII punycode.
     *
     * Domains like "bébé.be" become "xn--bb-bjab.be" for RFC 3986 compliance.
     */
    protected static function encodeIdnHost(string $uri): string
    {
        if (! preg_match('~^([a-zA-Z][a-zA-Z0-9+.-]*://)([^/:?#]+)(.*)$~u', $uri, $matches)) {
            return $uri;
        }

        [, $schemeAndSlashes, $authority, $rest] = $matches;

        // Split off any userinfo so IDN mapping only ever runs on the real host
        // label. Folding userinfo through UTS-46 can relocate the host boundary
        // (e.g. a fullwidth "@" collapsing into a real "@") and corrupts legit
        // unicode credentials.
        $userInfoBoundary = strrpos($authority, '@');

        if ($userInfoBoundary !== false) {
            $userInfo = substr($authority, 0, $userInfoBoundary + 1);
            $host = substr($authority, $userInfoBoundary + 1);
        } else {
            $userInfo = '';
            $host = $authority;
        }

        if (! preg_match('/[^\x00-\x7F]/', $host)) {
            return $uri;
        }

        $asciiHost = static::idnHostToAscii($host);

        // A host that cannot be mapped safely is passed through untouched, so the
        // native RFC 3986 parser rejects it like any other invalid host.
        return $asciiHost === null ? $uri : $schemeAndSlashes.$userInfo.$asciiHost.$rest;
    }

    /**
     * Map an internationalized host to its ASCII form, or null when it is unsafe.
     *
     * UTS-46 with IDNA_DEFAULT maps fullwidth lookalikes such as "＠", "？", "／"
     * and "＃" onto their ASCII URI delimiters without reporting an error, which
     * would move the host boundary (e.g. "victim.com＠evil.com" parsing to host
     * "evil.com"). STD3 rules reject those code points, any reported error is
     * fatal, and the result must be a plain LDH host name.
     */
    protected static function idnHostToAscii(string $host): ?string
    {
        if (! function_exists('idn_to_ascii')) {
            return null;
        }

        $info = [];

        $asciiHost = idn_to_ascii(
            $host,
            IDNA_NONTRANSITIONAL_TO_ASCII | IDNA_USE_STD3_RULES | IDNA_CHECK_BIDI | IDNA_CHECK_CONTEXTJ,
            INTL_IDNA_VARIANT_UTS46,
            $info,
        );

        if ($asciiHost === false || ($info['errors'] ?? 0) !== 0) {
            return null;
        }

        return preg_match('/^[A-Za-z0-9.-]+$/D', $asciiHost) === 1 ? $asciiHost : null;
    }

    /**
     * Percent-encode the characters RFC 3986 does not allow after the authority.
     *
     * The scheme and authority are left alone, so encoding can never move the host.
     */
    protected static function encodePathQueryAndFragment(string $uri): string
    {
        // Most URIs need no encoding at all.
        if (substr_count($uri, '#') < 2 &&
            preg_match('~[^A-Za-z0-9\-._\~!$&\'()*+,;=:@/?#%\x00-\x1F\x7F]|%(?![A-Fa-f0-9]{2})~', $uri) === 0) {
            return $uri;
        }

        if (preg_match('~^(?:[a-z][a-z0-9+.\-]*:)?(?://[^/?#]*)?~i', $uri, $matches) !== 1) {
            throw new InvalidUriException('The specified URI is malformed');
        }

        $parts = explode('#', substr($uri, strlen($matches[0])), 2);

        return $matches[0]
            .static::encodeComponent($parts[0], ':@/?')
            .(isset($parts[1]) ? '#'.static::encodeComponent($parts[1], ':@/?') : '');
    }

    /**
     * Percent-encode the characters that may not appear in a URI component.
     *
     * Unreserved characters, sub-delimiters and the additional allowed characters
     * are kept, as are existing percent-encoded sequences. Control characters are
     * not encoded, so the native parser rejects them.
     */
    protected static function encodeComponent(#[SensitiveParameter] string $value, string $allowed = ''): string
    {
        return preg_replace_callback(
            '~[^A-Za-z0-9\-._\~!$&\'()*+,;=%\x00-\x1F\x7F'.$allowed.']+|%(?![A-Fa-f0-9]{2})~',
            fn (#[SensitiveParameter] array $matches): string => rawurlencode($matches[0]),
            $value,
        ) ?? throw new InvalidUriException('The specified URI component could not be encoded');
    }

    /**
     * Create a new URI instance.
     */
    public static function of(NativeUri|Stringable|string $uri = ''): static
    {
        return new static($uri);
    }

    /**
     * Get a URI instance of an absolute URL for the given path.
     */
    public static function to(string $path): static
    {
        return new static(call_user_func(static::$urlGeneratorResolver)->to($path));
    }

    /**
     * Get a URI instance for a named route.
     *
     * @param  \BackedEnum|string  $name
     * @param  mixed  $parameters
     * @param  bool  $absolute
     *
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException|\InvalidArgumentException
     */
    public static function route($name, $parameters = [], $absolute = true): static
    {
        return new static(call_user_func(static::$urlGeneratorResolver)->route($name, $parameters, $absolute));
    }

    /**
     * Create a signed route URI instance for a named route.
     *
     * @param  \BackedEnum|string  $name
     * @param  mixed  $parameters
     * @param  \DateTimeInterface|\DateInterval|int|null  $expiration
     * @param  bool  $absolute
     *
     * @throws \InvalidArgumentException
     */
    public static function signedRoute($name, $parameters = [], $expiration = null, $absolute = true): static
    {
        return new static(call_user_func(static::$urlGeneratorResolver)->signedRoute($name, $parameters, $expiration, $absolute));
    }

    /**
     * Create a temporary signed route URI instance for a named route.
     *
     * @param  \BackedEnum|string  $name
     * @param  \DateTimeInterface|\DateInterval|int  $expiration
     * @param  array  $parameters
     * @param  bool  $absolute
     */
    public static function temporarySignedRoute($name, $expiration, $parameters = [], $absolute = true): static
    {
        return static::signedRoute($name, $parameters, $expiration, $absolute);
    }

    /**
     * Get a URI instance for a controller action.
     *
     * @param  string|array  $action
     * @param  mixed  $parameters
     * @param  bool  $absolute
     *
     * @throws \InvalidArgumentException
     */
    public static function action($action, $parameters = [], $absolute = true): static
    {
        return new static(call_user_func(static::$urlGeneratorResolver)->action($action, $parameters, $absolute));
    }

    /**
     * Get the URI's authority.
     */
    public function authority(): ?string
    {
        $host = $this->uri->getHost();

        if ($host === null) {
            return null;
        }

        $authority = '';
        $userInfo = $this->uri->getUserInfo();

        if ($userInfo !== null) {
            $authority = $userInfo.'@';
        }

        $authority .= $host;
        $port = $this->uri->getPort();

        if ($port !== null) {
            $authority .= ':'.$port;
        }

        return $authority;
    }

    /**
     * Get the URI's scheme.
     */
    public function scheme(): ?string
    {
        return $this->uri->getScheme();
    }

    /**
     * Get the user from the URI.
     */
    public function user(bool $withPassword = false): ?string
    {
        return $withPassword
            ? $this->uri->getUserInfo()
            : $this->uri->getUsername();
    }

    /**
     * Get the password from the URI.
     */
    public function password(): ?string
    {
        return $this->uri->getPassword();
    }

    /**
     * Get the URI's host.
     */
    public function host(): ?string
    {
        return $this->uri->getHost();
    }

    /**
     * Get the URI's port.
     */
    public function port(): ?int
    {
        return $this->uri->getPort();
    }

    /**
     * Get the URI's origin.
     *
     * Opaque origins, such as those of relative or "mailto:" URIs, are returned as null.
     */
    public function origin(): ?string
    {
        $scheme = $this->uri->getScheme();
        $host = $this->uri->getHost();

        if ($scheme === null || $host === null || $host === '') {
            return null;
        }

        $scheme = strtolower($scheme);

        $defaultPort = match ($scheme) {
            'http', 'ws' => 80,
            'https', 'wss' => 443,
            'ftp' => 21,
            default => null,
        };

        if ($defaultPort === null) {
            return null;
        }

        $origin = $scheme.'://'.strtolower($host);
        $port = $this->uri->getPort();

        if ($port !== null && $port !== $defaultPort) {
            $origin .= ':'.$port;
        }

        return $origin;
    }

    /**
     * Get the URI's path.
     *
     * Empty or missing paths are returned as a single "/".
     *
     * @return non-empty-string
     */
    public function path(): string
    {
        // Keep the path in line with toString(), which leaves dot segments in
        // place for URIs without a host.
        $path = trim((string) $this->uri->getHost() === ''
            ? $this->uri->getRawPath()
            : $this->uri->getPath(), '/');

        return $path === '' ? '/' : $path;
    }

    /**
     * Get the URI's path segments.
     *
     * Empty or missing paths are returned as an empty collection.
     */
    public function pathSegments(): Collection
    {
        $path = $this->path();

        return $path === '/' ? new Collection : new Collection(explode('/', $path));
    }

    /**
     * Get the URI's query string.
     */
    public function query(): UriQueryString
    {
        return new UriQueryString($this);
    }

    /**
     * Get the URI's fragment.
     */
    public function fragment(): ?string
    {
        return $this->uri->getFragment();
    }

    /**
     * Specify the scheme of the URI.
     */
    #[\NoDiscard]
    public function withScheme(Stringable|string $scheme): static
    {
        return new static($this->uri->withScheme($scheme));
    }

    /**
     * Specify the user and password for the URI.
     */
    #[\NoDiscard]
    public function withUser(Stringable|string|null $user, #[SensitiveParameter] Stringable|string|null $password = null): static
    {
        if ($user === null) {
            return new static($this->uri->withUserInfo(null));
        }

        $userInfo = static::encodeComponent((string) $user);

        if ($password !== null) {
            $userInfo .= ':'.static::encodeComponent((string) $password, ':');
        }

        return new static($this->uri->withUserInfo($userInfo));
    }

    /**
     * Specify the host of the URI.
     */
    #[\NoDiscard]
    public function withHost(Stringable|string $host): static
    {
        return new static($this->uri->withHost($host));
    }

    /**
     * Specify the port of the URI.
     */
    #[\NoDiscard]
    public function withPort(?int $port): static
    {
        return new static($this->uri->withPort($port));
    }

    /**
     * Specify the path of the URI.
     */
    #[\NoDiscard]
    public function withPath(Stringable|string $path): static
    {
        return new static($this->uri->withPath(static::encodeComponent(Str::start((string) $path, '/'), ':@/')));
    }

    /**
     * Merge new query parameters into the URI.
     */
    #[\NoDiscard]
    public function withQuery(array $query, bool $merge = true): static
    {
        foreach ($query as $key => $value) {
            if ($value instanceof UrlRoutable) {
                $query[$key] = $value->getRouteKey();
            }
        }

        if ($merge) {
            $mergedQuery = $this->query()->all();

            foreach ($query as $key => $value) {
                Arr::set($mergedQuery, $key, $value);
            }

            $newQuery = $mergedQuery;
        } else {
            $newQuery = [];

            foreach ($query as $key => $value) {
                Arr::set($newQuery, $key, $value);
            }
        }

        return new static($this->uri->withQuery(Arr::query($newQuery) ?: null));
    }

    /**
     * Merge new query parameters into the URI if they are not already in the query string.
     */
    #[\NoDiscard]
    public function withQueryIfMissing(array $query): static
    {
        $currentQuery = $this->query();

        foreach ($query as $key => $value) {
            if (! $currentQuery->missing($key)) {
                Arr::forget($query, $key);
            }
        }

        return $this->withQuery($query);
    }

    /**
     * Push a value onto the end of a query string parameter that is a list.
     */
    #[\NoDiscard]
    public function pushOntoQuery(string $key, mixed $value): static
    {
        $currentValue = data_get($this->query()->all(), $key);

        $values = Arr::wrap($value);

        return $this->withQuery([$key => match (true) {
            is_array($currentValue) && array_is_list($currentValue) => array_values(array_unique([...$currentValue, ...$values])),
            is_array($currentValue) => [...$currentValue, ...$values],
            ! is_null($currentValue) => [$currentValue, ...$values],
            default => $values,
        }]);
    }

    /**
     * Remove the given query parameters from the URI.
     */
    #[\NoDiscard]
    public function withoutQuery(array|string $keys): static
    {
        return $this->replaceQuery(Arr::except($this->query()->all(), $keys));
    }

    /**
     * Specify new query parameters for the URI.
     */
    #[\NoDiscard]
    public function replaceQuery(array $query): static
    {
        return $this->withQuery($query, merge: false);
    }

    /**
     * Specify the fragment of the URI.
     */
    #[\NoDiscard]
    public function withFragment(string $fragment): static
    {
        return new static($this->uri->withFragment(static::encodeComponent($fragment, ':@/?')));
    }

    /**
     * Remove the fragment from the URI.
     */
    public function withoutFragment(): static
    {
        return new static($this->uri->withFragment(null));
    }

    /**
     * Create a redirect HTTP response for the given URI.
     */
    public function redirect(int $status = 302, array $headers = []): RedirectResponse
    {
        return new RedirectResponse($this->value(), $status, $headers);
    }

    /**
     * Get the URI as a Stringable instance.
     *
     * @return \Illuminate\Support\Stringable
     */
    public function toStringable()
    {
        return new SupportStringable($this->value());
    }

    /**
     * Create an HTTP response that represents the URI object.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        return new RedirectResponse($this->value());
    }

    /**
     * Get the URI as a string of HTML.
     *
     * @return string
     */
    public function toHtml()
    {
        return $this->value();
    }

    /**
     * Get the decoded string representation of the URI.
     */
    public function decode(): string
    {
        if (empty($this->query()->toArray())) {
            return $this->value();
        }

        // Only decode the query itself: the same text may also occur in the path,
        // where decoding "/%2Fevil.com" would produce a protocol-relative URL.
        return preg_replace_callback(
            '/^([^?#]*\?)([^#]*)/',
            fn (array $matches): string => $matches[1].rawurldecode($matches[2]),
            $this->value(),
        );
    }

    /**
     * Get the string representation of the URI.
     */
    public function value(): string
    {
        return $this->toString();
    }

    /**
     * Get the string representation of the URI.
     */
    public function toString(): string
    {
        $host = $this->uri->getHost();

        return $host === null || $host === ''
            ? static::recomposeWithoutHost($this->uri)
            : static::compressIpv6Host($this->uri->toString(), $host);
    }

    /**
     * Recompose a URI without a host so that it can never be read as having one.
     *
     * Native toString() removes dot segments, which turns the path "/..//evil.com"
     * into the protocol-relative URL "//evil.com" and "x/../javascript:alert(1)"
     * into a URI with a scheme. The raw form keeps the path as it was given.
     */
    protected static function recomposeWithoutHost(NativeUri $uri): string
    {
        $value = $uri->toRawString();
        $scheme = $uri->getScheme();

        if ($scheme !== null) {
            $rest = substr($value, strlen($scheme) + 1);

            return $scheme.':'.($uri->getHost() === null && str_starts_with($rest, '//') ? '/.'.$rest : $rest);
        }

        // Browsers read "///evil.com" as "//evil.com", so drop the empty authority.
        if ($uri->getHost() === '') {
            $value = substr($value, 2 + strcspn($value, '/?#', 2));
        }

        return str_starts_with($value, '//') ? '/.'.$value : $value;
    }

    /**
     * Restore the compressed form of an IPv6 host literal in a recomposed URI string.
     *
     * PHP's native Uri\Rfc3986\Uri recomposes IPv6 literals fully expanded
     * ("[::1]" becomes "[0000:...:0001]") while getHost() keeps the compressed
     * form, so the string would no longer match the host league/uri emitted.
     */
    protected static function compressIpv6Host(string $uri, ?string $host): string
    {
        if ($host === null || ! str_starts_with($host, '[') || ! str_ends_with($host, ']')) {
            return $uri;
        }

        $packed = @inet_pton(substr($host, 1, -1));

        if ($packed === false || strlen($packed) !== 16) {
            return $uri;
        }

        $expanded = '['.implode(':', str_split(bin2hex($packed), 4)).']';

        // The authority precedes the path, query and fragment, so the first
        // occurrence is the host itself; brackets elsewhere are percent-encoded.
        $position = stripos($uri, $expanded);

        return $position === false ? $uri : substr_replace($uri, strtolower($host), $position, strlen($expanded));
    }

    /**
     * Determine if the URI is currently an empty string.
     */
    public function isEmpty(): bool
    {
        return trim($this->value()) === '';
    }

    /**
     * Determine if the URI is not an empty string.
     */
    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    /**
     * Dump the string representation of the URI.
     *
     * @param  mixed  ...$args
     * @return $this
     */
    public function dump(...$args)
    {
        dump($this->value(), ...$args);

        return $this;
    }

    /**
     * Set the URL generator resolver.
     */
    public static function setUrlGeneratorResolver(Closure $urlGeneratorResolver): void
    {
        static::$urlGeneratorResolver = $urlGeneratorResolver;
    }

    /**
     * Get the underlying URI instance.
     */
    public function getUri(): NativeUri
    {
        return $this->uri;
    }

    /**
     * Convert the object into a value that is JSON serializable.
     */
    public function jsonSerialize(): string
    {
        return $this->value();
    }

    /**
     * Get the string representation of the URI.
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
