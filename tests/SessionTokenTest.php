<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use EugeneErg\Sessions\SessionCookie;
use EugeneErg\Sessions\SessionToken;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
#[CoversNamespace('EugeneErg\Sessions')]
final class SessionTokenTest extends TestCase
{
    /** @param null|list<string>|string $header */
    #[DataProvider('provideATokenComesByTheHeaderOrTheCookieCases')]
    public function testATokenComesByTheHeaderOrTheCookie(string $expected, array|string|null $header): void
    {
        $request = (new ServerRequest('GET', '/', $header === null ? [] : ['Authorization' => $header]))->withCookieParams(['__Host-session' => 'of-the-cookie']);

        self::assertSame($expected, (new SessionToken())->read($request));
    }

    /** @return iterable<string, array{string, null|list<string>|string}> */
    public static function provideATokenComesByTheHeaderOrTheCookieCases(): iterable
    {
        yield 'a browser' => ['of-the-cookie', null];

        yield 'a mobile application' => ['of-the-header', 'Bearer of-the-header'];

        yield 'the scheme is of any case' => ['of-the-header', 'bearer  of-the-header'];

        yield 'an empty header is a guest' => ['', 'Bearer'];

        yield 'two headers are nobody\'s token' => ['one, Bearer two', ['Bearer one', 'Bearer two']];

        yield 'a password for a proxy' => ['of-the-cookie', 'Basic YTpi'];

        yield 'another scheme that begins so' => ['of-the-cookie', 'BearerPlus a'];

        yield 'another scheme that ends so' => ['of-the-cookie', 'Not Bearer a'];
    }

    public function testACookieOfAnotherName(): void
    {
        $token = new SessionToken(new SessionCookie('session', isSecure: false));

        self::assertSame('a', $token->read((new ServerRequest('GET', '/'))->withCookieParams(['session' => 'a'])));
        self::assertSame('', $token->read(new ServerRequest('GET', '/')));
    }
}
