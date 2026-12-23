<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use EugeneErg\Sessions\Lifetime;
use EugeneErg\Sessions\SessionCookie;
use EugeneErg\Sessions\Sessions;
use EugeneErg\Sessions\Testing\MemorySessionRepository;
use InvalidArgumentException;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
#[CoversNamespace('EugeneErg\Sessions')]
final class SessionCookieTest extends TestCase
{
    public function testItIsWrittenReadAndCleared(): void
    {
        $started = (new Sessions(new MemorySessionRepository(), new Watch(), new Lifetime(100, 300, 0)))->start('anna');
        $cookie = new SessionCookie();
        $response = $cookie->write(new Response(headers: ['Set-Cookie' => 'theme=dark', 'Cache-Control' => 'public']), $started);

        self::assertSame(['theme=dark', "__Host-session={$started->token}; Path=/; Max-Age=300; HttpOnly; SameSite=Lax; Secure"], $response->getHeader('Set-Cookie'));
        self::assertSame(['no-store'], $response->getHeader('Cache-Control'));
        self::assertSame(['__Host-session=; Path=/; Max-Age=0; HttpOnly; SameSite=Lax; Secure'], $cookie->clear(new Response())->getHeader('Set-Cookie'));

        $request = new ServerRequest('GET', '/');
        self::assertSame($started->token, $cookie->read($request->withCookieParams(['__Host-session' => $started->token])));
        self::assertSame('', $cookie->read($request));
        self::assertSame('', $cookie->read($request->withCookieParams(['__Host-session' => ['a']])));
    }

    public function testADevelopmentWithoutHttps(): void
    {
        self::assertSame(['s=; Path=/; Max-Age=0; HttpOnly; SameSite=Lax'], (new SessionCookie('s', isSecure: false))->clear(new Response())->getHeader('Set-Cookie'));
    }

    #[DataProvider('provideWrongNamesAreRefusedCases')]
    public function testWrongNamesAreRefused(string $name, bool $isSecure): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SessionCookie($name, $isSecure);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function provideWrongNamesAreRefusedCases(): iterable
    {
        yield 'empty' => ['', true];

        yield 'an attribute after the name' => ['a; Domain', true];

        yield 'a space before' => [' a', true];

        yield 'a new line' => ["a\n", true];

        yield 'a browser would not take it' => ['__Host-session', false];
    }
}
