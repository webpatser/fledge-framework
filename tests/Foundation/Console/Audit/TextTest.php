<?php

namespace Illuminate\Tests\Foundation\Console\Audit;

use Illuminate\Foundation\Console\Audit\Advisory;
use Illuminate\Foundation\Console\Audit\Register;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextTest extends TestCase
{
    #[DataProvider('unsafeText')]
    public function testAdvisoryAndRegisterTextIsSafeForATerminal(string $unsafe): void
    {
        $advisory = Advisory::fromPayload([
            'advisoryId' => 'PKSA-1', 'packageName' => 'amphp/http', 'affectedVersions' => '<1.0.0', 'title' => $unsafe,
        ]);

        $entry = Register::fromJson((string) json_encode(['advisories' => ['PKSA-1' => [
            'package' => 'amphp/http', 'title' => $unsafe, 'status' => 'affected', 'note' => $unsafe,
        ]]]))->entries['PKSA-1'];

        $this->assertSame('Café title', $advisory->title);
        $this->assertSame('Café title', $entry->title);
        $this->assertSame('Café title', $entry->note);
    }

    public static function unsafeText(): iterable
    {
        yield 'escape' => ["Café\u{1B}title"];
        yield 'newline' => ["Café\r\ntitle"];
        yield 'C1 control sequence introducer' => ["Café\u{9B}title"];
        yield 'first and last C1' => ["\u{80}Café title\u{9F}"];
        yield 'bidi override' => ["Café\u{202E}title\u{202C}"];
        yield 'bidi isolate' => ["\u{2066}Café\u{2069}title"];
        yield 'bidi mark' => ["Café\u{200F}title"];
    }
}
