<?php

namespace Illuminate\Tests\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Uri;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Uri\InvalidUriException;
use Uri\Rfc3986\Uri as NativeUri;

use function ini_get;

/**
 * Covers behavior of the native RFC 3986 parser that league/uri does not have.
 */
class FledgeUriTest extends TestCase
{
    #[DataProvider('hostlessUriProvider')]
    public function test_uris_without_a_host_never_serialize_to_one_with_an_authority(string $uri, string $expected)
    {
        $uri = Uri::of($uri);

        $this->assertSame('', (string) $uri->host());
        $this->assertSame($expected, (string) $uri);
        $this->assertSame($expected, $uri->value());
        $this->assertSame($expected, $uri->toHtml());
        $this->assertSame($expected, $uri->decode());
        $this->assertSame($expected, $uri->jsonSerialize());
        $this->assertSame($expected, (string) $uri->toStringable());
        $this->assertSame($expected, $uri->redirect()->getTargetUrl());
        $this->assertSame($expected, $uri->toResponse(new Request)->getTargetUrl());
        $this->assertSame($expected, (string) Uri::of((string) $uri));
        $this->assertSame($expected.'?q=1', (string) $uri->withQuery(['q' => 1]));
        $this->assertSame($expected.'#f', (string) $uri->withFragment('f'));
        $this->assertSame($expected, (string) $uri->withFragment('f')->withoutFragment());
    }

    public static function hostlessUriProvider(): array
    {
        return [
            'dot segment' => ['/..//evil.com', '/..//evil.com'],
            'single dot segment' => ['/.//evil.com', '/.//evil.com'],
            'encoded dot segment' => ['/x/%2e%2e//evil.com', '/x/%2e%2e//evil.com'],
            'several dot segments' => ['/a/../..//evil.com/x', '/a/../..//evil.com/x'],
            'relative path' => ['..//evil.com', '..//evil.com'],
            'relative path with encoded dots' => ['x/%2e%2e//evil.com', 'x/%2e%2e//evil.com'],
            'segment that would become a scheme' => ['x/../javascript:alert(1)', 'x/../javascript:alert(1)'],
            'dot segment before a colon' => ['./javascript:alert(1)', './javascript:alert(1)'],
            'scheme without authority' => ['foo:/..//evil.com', 'foo:/..//evil.com'],
            'backslash' => ['/\evil.com', '/%5Cevil.com'],
            'leading backslashes' => ['\\\\evil.com', '%5C%5Cevil.com'],
            'backslash after dot segment' => ['/..\\\\evil.com', '/..%5C%5Cevil.com'],
            'empty host' => ['///evil.com', '/evil.com'],
            'empty host and more slashes' => ['////evil.com', '/.//evil.com'],
            'empty host with port' => ['//:80/evil.com', '/evil.com'],
            'uppercase scheme' => ['MAILTO:taylor@laravel.com', 'mailto:taylor@laravel.com'],
        ];
    }

    public function test_file_uris_keep_their_empty_host()
    {
        $this->assertSame('file:///etc/hosts', (string) Uri::of('file:///etc/hosts'));
    }

    public function test_protocol_relative_uris_keep_their_host()
    {
        $this->assertSame('//laravel.com/docs', (string) Uri::of('//laravel.com/docs'));
    }

    public function test_with_path_does_not_introduce_an_authority()
    {
        $this->assertSame('/..//evil.com', (string) Uri::of('/a')->withPath('/..//evil.com'));
        $this->assertSame('/..//evil.com', (string) Uri::of('/a')->withPath('..//evil.com'));
        $this->assertSame('/evil.com', (string) Uri::of('/a')->withPath('//evil.com'));
    }

    public function test_with_empty_host_does_not_introduce_an_authority()
    {
        $this->assertSame('/evil.com', (string) Uri::of('/evil.com')->withHost(''));
    }

    public function test_decoding_the_query_does_not_decode_the_path()
    {
        $this->assertSame('/%2Fevil.com?/evil.com', Uri::of('/%2Fevil.com?%2Fevil.com')->decode());
    }

    public function test_path_matches_the_serialized_path_of_uris_without_a_host()
    {
        $this->assertSame('..//evil.com', Uri::of('/..//evil.com')->path());
        $this->assertSame('x/../javascript:alert(1)', Uri::of('x/../javascript:alert(1)')->path());
    }

    #[DataProvider('webUriWithoutHostProvider')]
    public function test_web_uris_without_a_host_are_rejected(string $uri)
    {
        $this->expectException(InvalidUriException::class);

        Uri::of($uri);
    }

    public static function webUriWithoutHostProvider(): array
    {
        return [
            ['https:///evil.com'],
            ['https:/evil.com'],
            ['https:evil.com'],
            ['HTTP:///evil.com'],
            ['https://:443/evil.com'],
            ['wss:/evil.com'],
            ['ftp:///evil.com'],
        ];
    }

    public function test_native_web_uris_without_a_host_are_rejected()
    {
        $this->expectException(InvalidUriException::class);

        Uri::of(new NativeUri('https:///evil.com'));
    }

    #[DataProvider('controlCharacterProvider')]
    public function test_control_characters_are_rejected(string $uri)
    {
        $this->expectException(InvalidUriException::class);

        Uri::of($uri);
    }

    public static function controlCharacterProvider(): array
    {
        return [
            'tab' => ["/\t/evil.com"],
            'newline' => ["/\n/evil.com"],
            'leading newline' => ["\n//evil.com"],
        ];
    }

    #[DataProvider('queryStringProvider')]
    public function test_query_strings_are_parsed_like_parse_str(string $query, array $expected)
    {
        $this->assertSame($expected, Uri::of('/?'.$query)->query()->all());
    }

    public static function queryStringProvider(): array
    {
        return [
            'array over scalar' => ['a=1&a[b]=2', ['a' => ['b' => '2']]],
            'list over scalar' => ['x=1&x[]=2', ['x' => ['2']]],
            'integer key over scalar' => ['a=1&a[5]=2', ['a' => [5 => '2']]],
            'scalar over array' => ['a[b]=2&a=1', ['a' => '1']],
            'nested array over scalar' => ['a[b]=1&a[b][]=2', ['a' => ['b' => ['2']]]],
            'leading bracket' => ['[a]=1', ['[a]' => '1']],
            'unclosed bracket' => ['a[b=1', ['a[b' => '1']],
            'unclosed second bracket' => ['a[b][c=1', ['a' => ['b' => '1']]],
            'text after bracket' => ['a[b]c=1', ['a' => ['b' => '1']]],
            'encoded next to raw bracket' => ['a%5B[b]=1', ['a' => ['[b' => '1']]],
            'empty name' => ['=1&a=2', ['a' => '2']],
            'decimal key' => ['a[1]=x&a[1.5]=y', ['a' => [1 => 'x', '1.5' => 'y']]],
            'zero padded key' => ['a[1]=x&a[01]=y', ['a' => [1 => 'x', '01' => 'y']]],
            'exponent key' => ['a[1]=x&a[1e0]=y', ['a' => [1 => 'x', '1e0' => 'y']]],
            'negative key' => ['a[-1]=x', ['a' => [-1 => 'x']]],
            'no next index' => ['a[9223372036854775807]=1&a[]=2', ['a' => [PHP_INT_MAX => '1']]],
        ];
    }

    public function test_query_variables_nested_too_deeply_are_discarded_like_parse_str()
    {
        $limit = (int) ini_get('max_input_nesting_level');

        $allowed = 'a'.str_repeat('[b]', $limit).'=1';
        parse_str($allowed, $expected);

        $this->assertNotSame([], $expected);
        $this->assertSame($expected, Uri::of('/?'.$allowed)->query()->all());
        $this->assertSame(['c' => '2'], Uri::of('/?a'.str_repeat('[b]', $limit + 1).'=1&c=2')->query()->all());
    }

    #[DataProvider('userInfoProvider')]
    public function test_with_user_encodes_reserved_characters(string $user, ?string $password, string $expected)
    {
        $uri = Uri::of('https://laravel.com/')->withUser($user, $password);

        $this->assertSame('https://'.$expected.'@laravel.com/', (string) $uri);
        $this->assertSame('laravel.com', $uri->host());
    }

    public static function userInfoProvider(): array
    {
        return [
            'colon in user' => ['u:x', 'p', 'u%3Ax:p'],
            'colon in password' => ['u', 'p:q', 'u:p:q'],
            'delimiters' => ['evil.com/', 'p@q/r?s#t', 'evil.com%2F:p%40q%2Fr%3Fs%23t'],
            'already encoded' => ['a%40b', 'p%2Fq', 'a%40b:p%2Fq'],
            'lone percent sign' => ['100%', '5%zz', '100%25:5%25zz'],
            'unicode' => ['é', null, '%C3%A9'],
            'sub delimiters' => ['a!$&\'()*+,;=', null, 'a!$&\'()*+,;='],
        ];
    }

    #[DataProvider('rawCharacterProvider')]
    public function test_raw_characters_are_encoded(string $raw, string $encoded)
    {
        $this->assertSame("https://laravel.com/a{$encoded}b", (string) Uri::of("https://laravel.com/a{$raw}b"));
        $this->assertSame("/a{$encoded}b?x={$encoded}b#{$encoded}b", (string) Uri::of("/a{$raw}b?x={$raw}b#{$raw}b"));
        $this->assertSame("a{$encoded}b", (string) Uri::of("a{$raw}b"));
        $this->assertSame("/a{$encoded}b", (string) Uri::of('/')->withPath("a{$raw}b"));
        $this->assertSame("/#a{$encoded}b", (string) Uri::of('/')->withFragment("a{$raw}b"));
    }

    #[DataProvider('rawCharacterProvider')]
    public function test_request_and_previous_uris_accept_raw_characters(string $raw, string $encoded)
    {
        $request = new Request(server: [
            'HTTP_HOST' => 'laravel.com',
            'SERVER_NAME' => 'laravel.com',
            'SERVER_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => "/a{$raw}b",
        ]);

        $this->assertSame("http://laravel.com/a{$encoded}b", (string) $request->uri());

        $session = new Store('test', new ArraySessionHandler(10));
        $session->setPreviousUrl("http://laravel.com/a{$raw}b");

        $this->assertSame("http://laravel.com/a{$encoded}b", (string) $session->previousUri());
    }

    public static function rawCharacterProvider(): array
    {
        return [
            'opening brace' => ['{', '%7B'],
            'closing brace' => ['}', '%7D'],
            'pipe' => ['|', '%7C'],
            'double quote' => ['"', '%22'],
            'less than' => ['<', '%3C'],
            'greater than' => ['>', '%3E'],
            'caret' => ['^', '%5E'],
            'backtick' => ['`', '%60'],
            'opening bracket' => ['[', '%5B'],
            'closing bracket' => [']', '%5D'],
            'space' => [' ', '%20'],
            'lone percent sign' => ['%', '%25'],
            'invalid percent sequence' => ['%zz', '%25zz'],
            'unicode' => ['é', '%C3%A9'],
        ];
    }

    public function test_invalid_utf8_is_encoded()
    {
        $this->assertSame('/a%FFb?x=%FF#%FF', (string) Uri::of("/a\xFFb?x=\xFF#\xFF"));
        $this->assertSame('https://xn--bb-bjab.be/%FF', (string) Uri::of("https://bébé.be/\xFF"));
    }

    public function test_enforce_same_origin_accepts_raw_characters()
    {
        $response = new RedirectResponse('http://laravel.com/a{b|c');
        $response->setRequest(Request::create('http://laravel.com/'));

        $this->assertSame('http://laravel.com/a%7Bb%7Cc', $response->enforceSameOrigin('/fallback')->getTargetUrl());
    }

    public function test_component_delimiters_are_encoded()
    {
        $this->assertSame('/a%3Fb%23c', (string) Uri::of('/')->withPath('a?b#c'));
        $this->assertSame('/%5Cevil.com', (string) Uri::of('/')->withPath('/\evil.com'));
        $this->assertSame('/#a?b%23c', (string) Uri::of('/')->withFragment('a?b#c'));
        $this->assertSame('/a#b%23c', (string) Uri::of('/a#b#c'));
    }

    public function test_encoded_characters_are_not_encoded_twice()
    {
        $this->assertSame('/a%7Bb%20c?x=%7C#%5E', (string) Uri::of('/a%7Bb%20c?x=%7C#%5E'));
        $this->assertSame('/a%7Bb', (string) Uri::of('/')->withPath('a%7Bb'));
        $this->assertSame('/#a%7Bb', (string) Uri::of('/')->withFragment('a%7Bb'));
    }

    public function test_raw_characters_in_the_authority_are_rejected()
    {
        $this->expectException(InvalidUriException::class);

        Uri::of('https://a{b.com/');
    }

    public function test_large_uris_are_encoded_completely()
    {
        $this->assertSame('/'.str_repeat('%7Ba', 500_000), (string) Uri::of('/'.str_repeat('{a', 500_000)));
        $this->assertSame('/'.str_repeat('%C3%A9', 500_000), (string) Uri::of('/'.str_repeat('é', 500_000)));
    }

    public function test_with_user_rejects_control_characters()
    {
        $this->expectException(InvalidUriException::class);

        (void) Uri::of('https://laravel.com/')->withUser("a\r\nb");
    }
}
